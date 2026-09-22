import { test, expect } from '@playwright/test';

test.describe('Authentication Flow', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/');
  });

  test('should display login page correctly', async ({ page }) => {
    // Navigate to login page
    await page.click('a[href="/login"]');
    await expect(page).toHaveURL(/.*login/);

    // Check page elements
    await expect(page.locator('h1')).toContainText('Connexion');
    await expect(page.locator('input[type="email"]')).toBeVisible();
    await expect(page.locator('input[type="password"]')).toBeVisible();
    await expect(page.locator('button[type="submit"]')).toBeVisible();
  });

  test('should show validation errors for empty form', async ({ page }) => {
    await page.goto('/login');
    
    // Try to submit empty form
    await page.click('button[type="submit"]');
    
    // Check for validation errors (HTML5 validation or custom errors)
    const emailInput = page.locator('input[type="email"]');
    await expect(emailInput).toBeFocused();
  });

  test('should show error for invalid credentials', async ({ page }) => {
    await page.goto('/login');
    
    // Fill with invalid credentials
    await page.fill('input[type="email"]', 'invalid@example.com');
    await page.fill('input[type="password"]', 'wrongpassword');
    await page.click('button[type="submit"]');

    // Wait for error message
    await expect(page.locator('[data-testid="alert"]')).toBeVisible({ timeout: 5000 });
    await expect(page.locator('[data-testid="alert"]')).toContainText(/email|mot de passe|identifiants/i);
  });

  test('should handle successful login', async ({ page }) => {
    await page.goto('/login');
    
    // This test would require valid test credentials
    // For now, we'll test the loading state
    await page.fill('input[type="email"]', 'test@example.com');
    await page.fill('input[type="password"]', 'testpassword');
    await page.click('button[type="submit"]');

    // Check loading state
    await expect(page.locator('[data-testid="loader"]')).toBeVisible();
  });

  test('should navigate to registration page', async ({ page }) => {
    await page.goto('/login');
    
    // Click registration link
    await page.click('a[href="/register"]');
    await expect(page).toHaveURL(/.*register/);
    
    // Check registration page elements
    await expect(page.locator('h1')).toContainText('Inscription');
    await expect(page.locator('input[name="name"]')).toBeVisible();
  });
});