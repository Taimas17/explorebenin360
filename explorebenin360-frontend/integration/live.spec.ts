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

test('traveler and provider exchange messages through a direct link', async ({ page, context }) => {
  await signIn(page, 'traveler@example.com', 'password')
  await page.goto('/dashboard/messages')
  await page.locator('main button:has-text("Nouveau message"),main button:has-text("New message")').first().click()
  await page.locator('#recipient').selectOption({ label: 'Provider 1' })
  const form = page.locator('form:has(#recipient)')
  const question = 'Heure du départ ' + randomUUID()
  await form.locator('input').fill('Excursion')
  await form.locator('textarea').fill(question)
  await form.locator('[type=submit]').click()
  await expect(page.getByText(question, { exact: true }).last()).toBeVisible()
  const url = page.url()
  expect(url).toMatch(/messages\/\d+$/)
  await context.clearCookies()
  await signIn(page, 'provider1@example.com', 'password')
  await page.goto(url)
  const reply = page.locator('main form')
  await expect(page.getByText(question, { exact: true }).last()).toBeVisible()
  await reply.locator('input').fill('Rendez-vous à 10 h')
  await reply.locator('button').click()
  await expect(page.getByText('Rendez-vous à 10 h').last()).toBeVisible()
  await context.clearCookies()
  await signIn(page, 'traveler@example.com', 'password')
  await page.goto(url)
  await expect(page.getByText('Rendez-vous à 10 h').last()).toBeVisible()
})

test('admin can navigate to the second page of bookings', async ({ page }) => {
  await signIn(page, 'admin@example.com', 'password')
  await page.goto('/admin/reservations')
  const nav = page.getByRole('navigation', { name: 'Pages de réservations' })
  await nav.getByRole('button').last().click()
  await expect(nav).toContainText('2 /')
})

test('guest favorites follow only the first account and survive reload', async ({ page, context }) => {
  await page.goto('/destinations')
  const heart = page.locator('main article [role=switch]').first()
  await heart.click()
  await expect(heart).toHaveAttribute('aria-checked', 'true')
  await signIn(page, 'traveler@example.com', 'password')
  await page.goto('/dashboard/favorites')
  const saved = page.locator('main article [role=switch]').first()
  await expect(saved).toHaveAttribute('aria-checked', 'true')
  await page.reload()
  await expect(saved).toBeVisible()
  await page.getByRole('button', { name: /Logout|Déconnexion/ }).first().click()
  await expect(page).toHaveURL('/')
  await signIn(page, 'provider1@example.com', 'password')
  const favorites = await (await context.request.get('/api/v1/favorites')).json()
  expect(favorites.data.destination).toEqual([])
  await context.clearCookies()
  await signIn(page, 'traveler@example.com', 'password')
  await page.goto('/dashboard/favorites')
  const remove = page.waitForResponse('**/favorites/remove')
  await saved.click()
  expect((await remove).ok()).toBeTruthy()
  await expect(saved).toHaveCount(0)
})

test('editorial drafts open with sources and precise coordinates', async ({ page, context }) => {
  await signIn(page, 'admin@example.com', 'password')
  for (const [type, slug, source] of [
    ['places', 'place-singbodji-abomey', 'listesindicatives/6512/'],
    ['articles', 'abomey-lire-les-palais', 'list/323/'],
  ]) {
    const list = await context.request.get('/api/v1/admin/' + type + '?status=draft&per_page=50')
    expect(list.ok()).toBeTruthy()
    const draft = (await list.json()).data.find((row: { slug: string }) => row.slug === slug)
    expect(draft).toBeTruthy()
    await page.goto('/admin/' + type + '/' + draft.id + '/edit')
    const form = page.locator('main form')
    await expect(form.locator('select:has(option[value=draft])')).toHaveValue('draft')
    await expect(form.locator('textarea').filter({ visible: true }).first()).toBeVisible()
    const fields = await form.locator('textarea').evaluateAll(nodes => nodes.map(n => n.value))
    expect(fields.join(' ')).toContain('https://whc.unesco.org/fr/' + source)
    expect(await form.evaluate((el: HTMLFormElement) => el.checkValidity())).toBeTruthy()
    expect((await context.request.get('/api/v1/' + type + '/' + slug)).status()).toBe(404)
  }
})
