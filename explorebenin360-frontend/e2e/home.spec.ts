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
