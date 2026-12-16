import { test, expect, type Page } from '@playwright/test'
import { createHmac, randomUUID } from 'node:crypto'

let errors: string[]
test.afterEach(() => { expect(errors).toEqual([]) })
test.beforeEach(async ({ page }) => {
  errors = []
  await page.route('https://**', route => route.abort())
  page.on('response', res => {
    if (res.status() >= 400 && res.status() !== 401) errors.push(res.status() + ' ' + res.url())
  })
  page.on('pageerror', error => errors.push(error.message))
})

async function signIn(page: Page, email: string, password: string) {
  await page.goto('/login')
  const form = page.locator('main form')
  await form.locator('[type=email]').fill(email)
  await form.locator('[type=password]').fill(password)
  const login = page.waitForResponse('**/auth/login')
  await form.locator('[type=submit]').click()
  expect((await login).status()).toBe(200)
  await expect(page).toHaveURL('/')
}

test('register, sign back in, book and confirm a reservation', async ({ page, context }) => {
  const email = randomUUID() + '@example.test'
  const password = 'Example123!'
  await page.goto('/register')
  const form = page.locator('main form')
  await form.locator('[autocomplete=name]').fill('Alice Test')
  await form.locator('[type=email]').fill(email)
  await form.locator('[type=password]').first().fill(password)
  await form.locator('#confirmation').fill(password)
  const register = page.waitForResponse('**/auth/register')
  await form.locator('[type=submit]').click()
  const registration = await register
  expect(registration.status()).toBe(201)
  const travelerId = (await (await context.request.get("/api/v1/auth/me")).json()).user.id
  await expect(page).toHaveURL('/profile')
  await expect(page.locator('main')).toContainText('Alice Test')
  const api = context.request
  expect((await api.post('/api/v1/auth/logout')).ok()).toBeTruthy()
  expect((await api.get('/api/v1/auth/me')).status()).toBe(401)
  await signIn(page, email, password)
  const offer = (await (await api.get('/api/v1/offerings')).json()).data[0]
  await page.goto('/checkout/' + offer.slug)
  await page.locator('main input[type=date]').first().fill(new Date(Date.now() + (70 + travelerId) * 86400000).toISOString().slice(0, 10))
  const checkout = page.waitForResponse('**/checkout/session')
  await page.route('https://checkout.paystack.co/test/**', route => route.fulfill({ body: 'Test' }))
  await page.locator('main form button').click()
  const response = await checkout
  expect(response.status()).toBe(201)
  await expect(page).toHaveURL(/^https:\/\/checkout\.paystack\.co\/test\/EB360-/)
  const reference = new URL(page.url()).pathname.split('/').pop()!
  const pending = await (await api.get('/api/v1/bookings')).json()
  expect(pending.data).toMatchObject([{ status: 'pending', offering: { id: offer.id } }])
  const booking_id = pending.data[0].id
  const payload = JSON.stringify({ event: 'charge.success', data: { reference, status: 'success', amount: Math.round(Number(offer.price) * 100), currency: offer.currency } })
  const signature = createHmac('sha512', 'local-test-only').update(payload).digest('hex')
  const notify = () => api.post('/api/v1/payments/paystack/webhook', {
    data: payload, headers: { 'Content-Type': 'application/json', 'x-paystack-signature': signature },
  })
  expect((await notify()).status()).toBe(200)
  expect(await (await notify()).json()).toMatchObject({ message: 'Already handled' })
  const list = await (await api.get('/api/v1/bookings')).json()
  expect(list.data).toMatchObject([{ id: booking_id, status: 'confirmed' }])
  const pdf = await api.get('/api/v1/bookings/' + booking_id + '/receipt')
  expect(pdf.status()).toBe(200)
  expect((await pdf.body()).subarray(0, 5).toString()).toBe('%PDF-')
  await page.goto('/dashboard/reservations')
  await expect(page.locator('main')).toContainText(offer.title)
  await page.goto('/dashboard/reservations/' + booking_id)
  await expect(page.locator('a[href$="/receipt"]')).toBeVisible()
  await api.post('/api/v1/auth/logout')
  await signIn(page, 'admin@example.com', 'password')
  await page.goto('/admin/reservations')
  const row = page.locator('main [data-booking-id="' + booking_id + '"]')
  page.once('dialog', dialog => dialog.accept())
  await row.getByRole('button', { name: 'Rembourser' }).click()
  await expect(row).toContainText('Remboursement en cours')
  const refund = JSON.stringify({ event: 'refund.processed', data: {
    transaction_reference: reference, amount: String(Math.round(Number(offer.price) * 100)), currency: offer.currency,
  } })
  const result = await api.post('/api/v1/payments/paystack/webhook', {
    data: refund, headers: { 'Content-Type': 'application/json',
      'x-paystack-signature': createHmac('sha512', 'local-test-only').update(refund).digest('hex') },
  })
  expect(result.status()).toBe(200)
  const detail = await (await api.get('/api/v1/bookings/' + booking_id)).json()
  expect(detail.data.status).toBe('refunded')
  expect(Number(detail.data.commission_amount)).toBe(0)

})

test('provider dashboard', async ({ page }) => {
  await signIn(page, 'provider1@example.com', 'password')
  const analytics = page.waitForResponse('**/provider/analytics')
  await page.goto('/provider')
  expect((await analytics).status()).toBe(200)
  await expect(page.locator('main .text-3xl').first()).toHaveText(/\d+/)
})

test('admin dashboard', async ({ page }) => {
  await signIn(page, 'admin@example.com', 'password')
  await page.goto('/admin')
  await expect(page.locator('.kpi-card')).toHaveCount(4)
})
