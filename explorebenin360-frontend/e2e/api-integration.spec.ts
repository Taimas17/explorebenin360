import { test, expect, user, login } from './fixtures'

for (const failure of ['offline', 'server']) {
  test('destinations error: ' + failure, async ({ page }) => {
    await page.route('**/api/v1/places*', route => failure === 'offline'
      ? route.abort('failed') : route.fulfill({ status: 500, json: { message: 'Server error' } }))
    await page.goto('/destinations')
    await expect(page.locator('main [role=alert]')).toHaveText('Erreur de chargement')
  })
}

test('destinations loading state', async ({ page }) => {
  let release!: () => void
  const ready = new Promise<void>(resolve => { release = resolve })
  await page.route('**/api/v1/places*', async route => {
    await ready
    await route.fulfill({ json: { data: [], meta: { total: 0, current_page: 1, per_page: 10 } } })
  })
  await page.goto('/destinations')
  const status = page.getByRole('status', { name: 'Chargement' })
  try { await expect(status).toBeVisible() } finally { release() }
  await expect(status).toBeHidden()
})

test('rate limiting', async ({ page }) => {
  await page.route('**/auth/login', route => route.fulfill({ status: 429, json: { message: 'Rate limited' } }))
  await page.goto('/login')
  await login(page)
  await expect(page.getByTestId('alert-error')).toContainText('Trop de tentatives')
})

test('Laravel XSRF cookie is sent as a header', async ({ page }) => {
  await page.goto('/login')
  await page.evaluate(() => { document.cookie = 'XSRF-TOKEN=sample%3D; path=/' })
  await page.route('**/auth/login', route => route.fulfill({ status: 422, json: {} }))
  const request = page.waitForRequest('**/auth/login')
  await login(page)
  expect((await request).headers()['x-xsrf-token']).toBe('sample=')
})

test.describe('admin session', () => {
  test.beforeEach(async ({ page }) => {
    await page.route('**/auth/me', route => route.fulfill({ json: { user: { ...user, roles: ['admin'] } } }))
  })

  test('dashboard metrics on direct navigation', async ({ page }) => {
    const kpis = {
      users: { total: 123, growth: 5, new: 2 }, providers: { total: 3, active: 2, pending: 1 },
      bookings: { total: 7, confirmed: 5, conversion_rate: 71 },
      revenue: { total: 900, currency: 'XOF', commission: 90 },
    }
    await page.route('**/admin/analytics/**', route => {
      const path = new URL(route.request().url()).pathname
      const data = path.endsWith('overview') ? { kpis } : path.endsWith('timeseries')
        ? { series: [] } : path.endsWith('top-content') ? { items: [] } : []
      return route.fulfill({ json: { data } })
    })
    await page.goto('/admin')
    await expect(page.getByRole('heading', { name: "Vue d'ensemble" })).toBeVisible()
    await expect(page.locator('.kpi-card')).toHaveCount(4)
    await expect(page.locator('.kpi-card').filter({ hasText: '123' })).toBeVisible()
  })

  test('admin places table', async ({ page }) => {
    const data = ['Ganvié', 'Ouidah'].map((title, id) => ({ id: id + 1, title, status: 'published' }))
    await page.route('**/api/v1/admin/places*', route => route.fulfill({ json: { data } }))
    await page.goto('/admin/places')
    await expect(page.locator('main table tbody tr')).toHaveCount(2)
    await expect(page.locator('main a[href="/admin/places/new"]')).toBeVisible()
  })
})

test('anonymous visitors must sign in before opening admin pages', async ({ page }) => {
  await page.goto('/admin')
  await expect(page).toHaveURL(/\/login\?redirect=.*admin/)
  await expect(page.locator('.kpi-card')).toHaveCount(0)
})
