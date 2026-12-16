import { test, expect, form, login, user } from './fixtures'

test.beforeEach(async ({ page }) => { await page.goto('/login') })

test('login form', async ({ page }) => {
  await expect(page.getByRole('heading', { name: 'Connexion' })).toBeVisible()
  for (const type of ['email', 'password', 'submit'])
    await expect(form(page).locator('[type=' + type + ']')).toBeVisible()
})

test('empty credentials are rejected', async ({ page }) => {
  await form(page).locator('[type=submit]').click()
  await expect(form(page).locator('input:invalid')).toHaveCount(2)
  await expect(page).toHaveURL(/\/login$/)
})

test('invalid credentials', async ({ page }) => {
  await page.route('**/auth/login', r => r.fulfill({ status: 422, json: { message: 'Invalid credentials' } }))
  await login(page)
  await expect(page.getByTestId('alert-error')).toContainText('ne sont pas valides')
  await expect(page).toHaveURL(/\/login$/)
})

test('successful login restores session', async ({ page }) => {
  await page.route('**/auth/login', r => r.fulfill({ json: { user } }))
  await page.route('**/auth/me', r => r.fulfill({ json: { user } }))
  await login(page)
  await expect(page).toHaveURL('/')
  await expect(page.locator('header a[href="/login"]')).toHaveCount(0)
})

test('register link', async ({ page }) => {
  await page.locator('main a[href="/register"]').click()
  await expect(page).toHaveURL(/\/register$/)
})

test('registration checks confirmation and submits both fields', async ({ page }) => {
  await page.locator('main a[href="/register"]').click()
  const signup = form(page)
  await signup.locator('[autocomplete=name]').fill(user.name)
  await signup.locator('[type=email]').fill(user.email)
  await signup.locator('[type=password]').first().fill('Example123!')
  await signup.locator('#confirmation').fill('Different!')
  await expect(signup.getByRole('alert')).toBeVisible()
  await expect(signup.locator('[type=submit]')).toBeDisabled()
  await signup.locator('#confirmation').fill('Example123!')
  await page.route('**/auth/register', route => route.fulfill({ status: 201, json: { user } }))
  await page.route('**/auth/me', route => route.fulfill({ json: { user } }))
  const request = page.waitForRequest('**/auth/register')
  await signup.locator('[type=submit]').click()
  expect((await request).postDataJSON()).toEqual({
    name: user.name, email: user.email, password: 'Example123!', password_confirmation: 'Example123!',
  })
  await expect(page).toHaveURL(/\/profile$/)
})
