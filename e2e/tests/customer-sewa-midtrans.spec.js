import { test, expect } from '@playwright/test';

const CUSTOMER = {
  email: 'sahda@gmail.com',
  password: 'sahda123',
};

const KARTU_SANDBOX = {
  nomor: '4811 1111 1111 1114',
  expiry: '02/28',
  cvv: '123',
};

async function scrollPelan(page, jarak = 400) {
  await page.evaluate((y) => {
    window.scrollBy({ top: y, behavior: 'smooth' });
  }, jarak);
  await page.waitForTimeout(300);
}

test.describe.serial('Alur Customer: Katalog -> Login saat Checkout -> Midtrans -> Booking Saya', () => {
  /** @type {import('@playwright/test').Page} */
  let page;

  test.beforeAll(async ({ browser }) => {
    const context = await browser.newContext();
    page = await context.newPage();
  });

  test.afterAll(async () => {
    await page.context().close();
  });

  test('TC-01: guest pilih barang tersedia, buka keranjang, dan diarahkan ke /login saat checkout', async () => {
    await page.goto('/katalog');
    await expect(page).toHaveURL(/\/katalog/);
    await scrollPelan(page, 400);

    const kartuTersedia = page
      .locator('div, article')
      .filter({ has: page.getByRole('button', { name: 'Sewa Barang' }) })
      .filter({ hasNotText: /Habis|Stok Habis|Kosong/i })
      .first();

    const tombolSewa = kartuTersedia.getByRole('button', { name: 'Sewa Barang' }).first();
    await tombolSewa.scrollIntoViewIfNeeded();
    await tombolSewa.click();

    await page.getByRole('button', { name: /Sewa & Masukkan ke/i }).click();

    const tombolKeranjang = page.getByRole('button', { name: /Lihat keranjang|Keranjang/i }).first();
    await tombolKeranjang.click();

    await page.getByRole('button', { name: /Checkout & Bayar DP \(1 Item\)/i }).click();
    await expect(page).toHaveURL(/\/login/);
  });

  test('TC-02: login saat checkout, lanjut ke Midtrans Snap, isi kartu & klik Pay now', async () => {
    test.setTimeout(60000);

    // Login sekali di halaman /login dari redirect TC-01
    await page.getByRole('textbox', { name: 'Email' }).fill(CUSTOMER.email);
    await page.getByRole('textbox', { name: 'Kata Sandi' }).fill(CUSTOMER.password);
    await page.getByRole('textbox', { name: 'Kata Sandi' }).press('Enter');
    await expect(page).not.toHaveURL(/\/login/);

    // Buka keranjang lagi (item tetap tersimpan) lalu klik checkout
    const tombolKeranjang = page.getByRole('button', { name: /Keranjang 1 Item|Lihat keranjang|Keranjang/i }).first();
    if (await tombolKeranjang.isVisible().catch(() => false)) {
      await tombolKeranjang.click();
    }
    await page.getByRole('button', { name: /Checkout & Bayar DP \(1 Item\)/i }).click();

    // Isi Midtrans Snap
    const midtransFrame = page.locator('iframe[name^="popup_"], iframe[id^="snap-midtrans"]').first();
    await expect(midtransFrame).toBeVisible({ timeout: 60000 });

    const snapFrame = page
      .locator('iframe[name^="popup_"], iframe[id^="snap-midtrans"]')
      .first()
      .contentFrame();

    await snapFrame.getByRole('link', { name: 'Card Payment VISA Mastercard' }).click();
    await snapFrame.getByRole('textbox', { name: '1234 1234 1234' }).fill(KARTU_SANDBOX.nomor);
    await snapFrame.getByRole('textbox', { name: 'MM/YY' }).fill(KARTU_SANDBOX.expiry);
    await snapFrame.getByRole('textbox', { name: '123', exact: true }).fill(KARTU_SANDBOX.cvv);

    await snapFrame.getByRole('button', { name: 'Pay now' }).click();
  });

  test('TC-03: langsung cek halaman Booking Saya tanpa login ulang', async () => {
    // Jika tombol "Kembali ke Booking Saya" muncul, klik; jika tidak, langsung buka /booking-saya
    const tombolKembali = page.getByRole('button', { name: /Kembali ke Booking Saya/i });
    if (await tombolKembali.isVisible({ timeout: 3000 }).catch(() => false)) {
      await tombolKembali.click();
    } else {
      await page.goto('/booking-saya');
    }

    await expect(page).toHaveURL(/\/booking-saya/);
    await expect(page.getByText('Booking & Status Penyewaan')).toBeVisible();
  });
});