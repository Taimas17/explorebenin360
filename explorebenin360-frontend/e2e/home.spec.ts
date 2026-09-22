import { test, expect } from '@playwright/test';

test.describe('Home Page', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/');
  });

  test('should load home page correctly', async ({ page }) => {
    // Check page title
    await expect(page).toHaveTitle(/ExploreBenin360/);

    // Check main heading
    await expect(page.locator('h1')).toContainText('Explore Benin en 360°');
    
    // Check description
    await expect(page.locator('p')).toContainText('Découvrez les destinations, hébergements, et guides locaux');
  });

  test('should display hero gallery', async ({ page }) => {
    // Wait for gallery to load
    await page.waitForSelector('[data-testid="gallery"]', { timeout: 5000 });
    
    // Check gallery images are visible
    const galleryItems = page.locator('[data-testid="gallery"] img');
    await expect(galleryItems).toHaveCount(3); // 3 hero items
  });

  test('should display 360 viewer section', async ({ page }) => {
    // Check for 360 viewer section
    await expect(page.locator('text=Visitez en immersion')).toBeVisible();
    await expect(page.locator('text=Un aperçu 360° d\'une plage de Cotonou')).toBeVisible();
    
    // Check 360 viewer component
    await page.waitForSelector('[data-testid="360-viewer"]', { timeout: 5000 });
  });

  test('should have working navigation', async ({ page }) => {
    // Check navigation elements
    const nav = page.locator('nav');
    await expect(nav).toBeVisible();
    
    // Check main navigation links
    await expect(page.locator('a[href="/destinations"]')).toBeVisible();
    await expect(page.locator('a[href="/hebergements"]')).toBeVisible();
    await expect(page.locator('a[href="/guides"]')).toBeVisible();
  });

  test('should handle dark mode toggle', async ({ page }) => {
    // Look for dark mode toggle (if present)
    const darkModeToggle = page.locator('[data-testid="dark-mode-toggle"]');
    
    if (await darkModeToggle.isVisible()) {
      // Click to toggle dark mode
      await darkModeToggle.click();
      
      // Check if dark mode class is added
      const html = page.locator('html');
      await expect(html).toHaveClass(/dark/);
    }
  });

  test('should be responsive on mobile', async ({ page }) => {
    // Set mobile viewport
    await page.setViewportSize({ width: 375, height: 667 });
    
    // Check mobile navigation
    const mobileMenu = page.locator('[data-testid="mobile-menu"]');
    
    if (await mobileMenu.isVisible()) {
      await mobileMenu.click();
      await expect(page.locator('[data-testid="mobile-menu-items"]')).toBeVisible();
    }
    
    // Check content is still accessible
    await expect(page.locator('h1')).toContainText('Explore Benin en 360°');
  });

  test('should handle accessibility', async ({ page }) => {
    // Check for proper heading hierarchy
    const h1 = page.locator('h1');
    await expect(h1).toBeVisible();
    await expect(await h1.getAttribute('role')).toBe('heading');

    // Check for skip links (if present)
    const skipLink = page.locator('a[href="#main-content"]');
    if (await skipLink.isVisible()) {
      await expect(skipLink).toBeVisible();
    }

    // Check for alt text on images
    const images = page.locator('img');
    const imageCount = await images.count();
    
    for (let i = 0; i < imageCount; i++) {
      const img = images.nth(i);
      const alt = await img.getAttribute('alt');
      expect(alt).toBeTruthy();
    }
  });
});