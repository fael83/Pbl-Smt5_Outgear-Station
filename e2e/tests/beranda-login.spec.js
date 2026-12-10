const { test, expect } = require('@playwright/test');

test('guest diarahkan ke halaman login saat mengakses beranda', async ({ page }) => {
  await page.goto('/');
  await expect(page).toHaveURL(/\/login/);
  await expect(page.locator('form')).toBeVisible();
});

test('halaman login menampilkan input email dan password', async ({ page }) => {
  await page.goto('/login');
  await expect(page.locator('input[name="email"]')).toBeVisible();
  await expect(page.locator('input[name="password"]')).toBeVisible();
});