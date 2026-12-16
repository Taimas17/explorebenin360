import { test as base, expect, type Page } from '@playwright/test'

export const user = { id: 1, name: 'Alice', email: 'alice@example.test', roles: ['traveler'] }
export const test = base.extend({
  page: async ({ page }, use) => {
    await page.route('https://**', route => route.abort())
    await page.route('**/api/v1/**', route => {
      const path = new URL(route.request().url()).pathname
      if (path.endsWith('/auth/me')) return route.fulfill({ status: 401, json: {} })
      return route.fulfill({ json: { data: [], meta: { current_page: 1, total: 0, per_page: 10 } } })
    })
    await use(page)
  },
})
export { expect }
export const form = (page: Page) => page.locator('main form')
export async function login(page: Page) {
  await form(page).locator('[type=email]').fill(user.email)
  await form(page).locator('[type=password]').fill('Example123!')
  await form(page).locator('[type=submit]').click()
}
