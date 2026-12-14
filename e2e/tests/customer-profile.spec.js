const { test, expect } = require('@playwright/test');

const CUSTOMER = {
  email: 'sahda@gmail.com',
  password: 'sahda123',
};

test.describe('Customer Profile & Logout', () => {
  test('customer dapat login, melihat halaman profil, dan logout', async ({ page }) => {
    // 1. Login dengan akun yang sudah ada di database
    await page.goto('/login');
    await page.fill('input[name="email"]', CUSTOMER.email);
    await page.fill('input[name="password"]', CUSTOMER.password);
    await page.locator('button[type="submit"]').click();

    await expect(page).not.toHaveURL(/\/login/);

    // 2. Buka halaman /profile dan pastikan data akun tampil
    await page.goto('/profile');
    await expect(page).toHaveURL(/\/profile/);
    await expect(page.locator('input[name="email"]')).toHaveValue(CUSTOMER.email);

    // 3. Logout
    const logoutForm = page.locator('form[action*="logout"]');
    if (await logoutForm.count()) {
      await logoutForm.first().evaluate((form) => form.submit());
    } else {
      await page
        .locator('button:has-text("Logout"), button:has-text("Keluar"), a:has-text("Logout"), a:has-text("Keluar")')
        .first()
        .click();
    }

    // 4. Pastikan sesi berakhir (akses /profile diarahkan kembali ke /login)
    await page.goto('/profile');
    await expect(page).toHaveURL(/\/login/);
  });
});