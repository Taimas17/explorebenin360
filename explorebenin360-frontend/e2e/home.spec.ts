import { test, expect } from './fixtures'

test.beforeEach(async ({ page }) => { await page.goto('/') })

test('home page', async ({ page }) => {
  await expect(page).toHaveTitle(/ExploreBenin360/)
  await expect(page.locator('main h1')).toHaveText('ExploreBenin360')
  await expect(page.getByText(/Découvrez les merveilles/)).toBeVisible()
})
test('hero carousel', async ({ page }) => {
  const hero = page.getByRole('region', { name: 'Galerie héro' })
  await expect(hero.getByRole('button', { name: /^Slide / })).toHaveCount(3)
  await hero.getByRole('button', { name: 'Slide 2' }).click()
  await expect(hero.getByText('Slide 2 sur 3')).toBeAttached()
})
test('panorama', async ({ page }) => {
  await expect(page.getByRole('heading', { name: 'Panorama 360°' })).toBeVisible()
})
test('destinations navigation', async ({ page }) => {
  await page.locator('header a[href="/destinations"]:visible').first().click()
  await expect(page).toHaveURL(/\/destinations/)
})
test('theme toggle', async ({ page }) => {
  const html = page.locator('html')
  const initial = await html.evaluate(el => el.classList.contains('dark'))
  await page.locator('header button[aria-label*="mode" i]').first().click()
  await expect.poll(() => html.evaluate(el => el.classList.contains('dark'))).toBe(!initial)
})
test('mobile navigation', async ({ page }) => {
  await page.setViewportSize({ width: 375, height: 812 })
  await expect(page.locator('main h1')).toBeVisible()
  await expect(page.locator('a[href="/destinations"]:visible').first()).toBeVisible()
})
test('accessible heading and images', async ({ page }) => {
  await expect(page.getByRole('heading', { level: 1 })).toHaveText('ExploreBenin360')
  await expect(page.locator('img:not([alt])')).toHaveCount(0)
})

test('published panorama opens a locally bundled interactive viewer', async ({ page }) => {
  const src = await page.evaluate(() => {
    const canvas = document.createElement('canvas')
    canvas.width = 512
    canvas.height = 256
    return canvas.toDataURL('image/png')
  })
  await page.route('**/test-panorama.png', route => route.fulfill({ contentType: 'image/png', body: Buffer.from(src.split(',')[1], 'base64') }))
  await page.route('**/api/v1/panorama*', route => route.fulfill({
    json: { data: { url: '/test-panorama.png', alt: 'Test 360', title: 'Test 360', slug: 'test' } },
  }))
  await page.reload()
  const region = page.getByRole('region', { name: 'Test 360' })
  await region.getByRole('button').click()
  await expect(region.locator('.pnlm-zoom-in')).toBeVisible()
  await expect(region.locator('.pnlm-error-msg')).not.toBeVisible()
  await expect(page.locator('a[href="/destinations/test"]')).toBeVisible()
})
