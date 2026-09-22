import { test, expect } from '@playwright/test';

test.describe('API Integration', () => {
  test('should handle API errors gracefully', async ({ page }) => {
    // Navigate to a page that makes API calls
    await page.goto('/destinations');
    
    // Wait for initial load
    await page.waitForLoadState('networkidle');
    
    // Mock API failure
    await page.route('**/api/v1/places*', route => {
      route.fulfill({
        status: 500,
        contentType: 'application/json',
        body: JSON.stringify({
          message: 'Internal Server Error',
          error: 'Database connection failed'
        })
      });
    });
    
    // Trigger API call (refresh or filter)
    await page.reload();
    
    // Check for error handling
    const errorAlert = page.locator('[data-testid="alert"]');
    await expect(errorAlert).toBeVisible({ timeout: 5000 });
    await expect(errorAlert).toContainText(/erreur|problème|échoué/i);
  });

  test('should handle network failures', async ({ page }) => {
    await page.goto('/destinations');
    
    // Mock network failure
    await page.route('**/api/v1/places*', route => {
      route.abort('failed');
    });
    
    // Trigger API call
    await page.reload();
    
    // Check for network error handling
    const errorAlert = page.locator('[data-testid="alert"]');
    await expect(errorAlert).toBeVisible({ timeout: 5000 });
    await expect(errorAlert).toContainText(/réseau|connexion|network/i);
  });

  test('should show loading states during API calls', async ({ page }) => {
    await page.goto('/destinations');
    
    // Slow down API response to test loading state
    await page.route('**/api/v1/places*', async route => {
      await new Promise(resolve => setTimeout(resolve, 2000));
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ data: [], meta: {} })
      });
    });
    
    // Trigger API call
    await page.reload();
    
    // Check for loading state
    const loader = page.locator('[data-testid="loader"]');
    await expect(loader).toBeVisible();
    
    // Wait for loading to complete
    await expect(loader).not.toBeVisible({ timeout: 3000 });
  });

  test('should handle rate limiting', async ({ page }) => {
    await page.goto('/login');
    
    // Mock rate limit response
    await page.route('**/api/v1/auth/login', route => {
      route.fulfill({
        status: 429,
        contentType: 'application/json',
        headers: { 'Retry-After': '60' },
        body: JSON.stringify({
          message: 'Too Many Attempts.',
          retry_after: 60
        })
      });
    });
    
    // Attempt login
    await page.fill('input[type="email"]', 'test@example.com');
    await page.fill('input[type="password"]', 'password');
    await page.click('button[type="submit"]');
    
    // Check for rate limiting message
    const errorAlert = page.locator('[data-testid="alert"]');
    await expect(errorAlert).toBeVisible({ timeout: 5000 });
    await expect(errorAlert).toContainText(/tentatives|rate limit|too many/i);
  });

  test('should handle CSRF protection', async ({ page }) => {
    await page.goto('/login');
    
    // Check for CSRF token in meta tag
    const csrfMeta = page.locator('meta[name="csrf-token"]');
    await expect(csrfMeta).toBeVisible();
    
    const csrfToken = await csrfMeta.getAttribute('content');
    expect(csrfToken).toBeTruthy();
    expect(csrfToken).toHaveLength(40); // Laravel CSRF tokens are 40 characters
  });
});

test.describe('Admin Panel', () => {
  test.beforeEach(async ({ page }) => {
    // Mock authentication for admin access
    await page.addInitScript(() => {
      window.localStorage.setItem('eb360:token', 'mock-admin-token');
    });
  });

  test('should load admin dashboard', async ({ page }) => {
    await page.goto('/admin');
    
    // Mock successful auth check
    await page.route('**/api/v1/auth/me', route => {
      route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          data: {
            id: 1,
            name: 'Admin User',
            email: 'admin@example.com',
            roles: ['admin']
          }
        })
      });
    });
    
    // Mock admin data
    await page.route('**/api/v1/admin/places*', route => {
      route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          data: [
            { id: 1, title: 'Test Place', city: 'Cotonou', status: 'published' }
          ]
        })
      });
    });
    
    await page.reload();
    
    // Check admin elements
    await expect(page.locator('h1')).toContainText('Tableau de bord');
    await expect(page.locator('[data-testid="admin-stats"]')).toBeVisible();
  });

  test('should handle admin content management', async ({ page }) => {
    await page.goto('/admin/content/places');
    
    // Mock admin places data
    await page.route('**/api/v1/admin/places*', route => {
      route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({
          data: [
            { id: 1, title: 'Ganvié', city: 'Ganvié', type: 'village', status: 'published' },
            { id: 2, title: 'Plage de Fidjrosse', city: 'Cotonou', type: 'beach', status: 'draft' }
          ]
        })
      });
    });
    
    await page.reload();
    
    // Check content table
    await expect(page.locator('[data-testid="content-table"]')).toBeVisible();
    await expect(page.locator('table tbody tr')).toHaveCount(2);
    
    // Check for create button
    await expect(page.locator('a[href*="/admin/places/create"]')).toBeVisible();
  });
});