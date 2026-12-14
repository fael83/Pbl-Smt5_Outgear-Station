import { test, expect } from '@playwright/test';

test.describe.configure({ mode: 'serial', timeout: 60000 });

let page;

test.beforeAll(async ({ browser }) => {
  test.setTimeout(60000);
  const context = await browser.newContext();
  page = await context.newPage();

  // Login cukup 1x di awal
  await page.goto('http://127.0.0.1:8000/login');
  await page.getByRole('textbox', { name: 'Email' }).fill('owner@outgear.test');
  await page.getByRole('textbox', { name: 'Kata Sandi' }).fill('owner123');
  await page.getByRole('button', { name: 'Masuk ke Akun' }).click();
  await expect(page).toHaveURL(/\/owner\/dashboard/, { timeout: 15000 });
  await page.waitForLoadState('networkidle');
});

test.afterAll(async () => {
  await page.close();
});

test('E2E-OWN-01: Akses Dashboard Owner dan Verifikasi Ringkasan', async () => {
  await expect(page.getByRole('heading').first()).toBeVisible();
  await expect(page.getByText('Authority: Owner')).toBeVisible();
});

test('E2E-OWN-02: Kelola Harga Sewa Peralatan', async () => {
  await page.getByRole('link', { name: 'Kelola Harga Sewa' }).click();
  await page.getByRole('row', { name: /Carrier 60L/i }).getByRole('button').click();
  await page.locator('#inputTarifHari').fill('55.000');
  await page.getByRole('button', { name: 'Simpan Perubahan' }).click();
  await page.getByRole('button', { name: 'OK, Mengerti' }).click();
});

test('E2E-OWN-03: Kelola Aturan Denda', async () => {
  await page.getByRole('link', { name: 'Kelola Aturan Denda' }).click();
  await expect(page).toHaveURL(/\/owner\/.*denda/);
});

test('E2E-OWN-04: Tambah Akun Staff (Admin/Petugas) Baru', async () => {
  const uniqueId = Date.now();
  await page.getByRole('link', { name: 'Kelola Data Admin dan Petugas' }).click();
  await page.getByRole('link', { name: 'Tambah Akun Staff Baru' }).click();
  await page.getByRole('textbox', { name: 'Nama Lengkap' }).fill('Staff Testing E2E');
  await page.getByRole('textbox', { name: 'Alamat Email' }).fill(`staff_${uniqueId}@outgear.test`);
  await page.getByRole('textbox', { name: 'No. Telepon / WhatsApp' }).fill(`0812${String(uniqueId).slice(-8)}`);
  await page.getByLabel('Peran (Role)').selectOption('petugas');
  await page.getByRole('textbox', { name: /Password Sementara/i }).fill('petugas1234');
  await page.getByRole('button', { name: 'Simpan Akun Staff' }).click();
  await page.getByRole('button', { name: 'OK, Mengerti' }).click();
});

test('E2E-OWN-05: Edit & Hapus Akun Staff', async () => {
  // Sudah di halaman Kelola Staff setelah E2E-OWN-04
  const staffRow = page.getByRole('row', { name: /Staff Testing E2E/i }).first();
  await staffRow.getByRole('link', { name: 'Edit' }).click();
  await expect(page).toHaveURL(/\/owner\/kelola-staff\/\d+\/edit/);

  await page.locator('#name').fill('Staff Testing E2E Updated');
  await page.locator('#role').selectOption('admin');
  await page.getByRole('button', { name: 'Perbarui Akun' }).click();

  const okBtn = page.getByRole('button', { name: 'OK, Mengerti' });
  if (await okBtn.isVisible({ timeout: 3000 }).catch(() => false)) {
    await okBtn.click();
  }
  await expect(page.getByText('Staff Testing E2E Updated').first()).toBeVisible();

  const updatedRow = page.getByRole('row', { name: /Staff Testing E2E Updated/i }).first();
  await updatedRow.locator('button[title="Hapus Akun"]').click();
  await page.locator('#modalHapus').getByRole('button', { name: 'Ya, Hapus' }).click();

  if (await okBtn.isVisible({ timeout: 3000 }).catch(() => false)) {
    await okBtn.click();
  }
});

test('E2E-OWN-06: Update Profil & Ubah Kata Sandi Owner', async () => {
  await page.locator('header a[href*="profil"]').click();
  await expect(page).toHaveURL(/\/owner\/profil/);

  await page.locator('#name').fill('Owner Outgear');
  await page.locator('#no_telepon').fill('081234567890');
  await page.getByRole('button', { name: 'Simpan Perubahan' }).click();
  await expect(page).toHaveURL(/\/owner\/profil/);
  await expect(page.locator('#no_telepon')).toHaveValue('081234567890');

  await page.locator('#current_password').fill('owner123');
  await page.locator('#password').fill('owner1234');
  await page.locator('#password_confirmation').fill('owner1234');
  await page.getByRole('button', { name: 'Ubah Kata Sandi' }).click();
  await expect(page).toHaveURL(/\/owner\/profil/);

  await page.locator('#current_password').fill('owner1234');
  await page.locator('#password').fill('owner123');
  await page.locator('#password_confirmation').fill('owner123');
  await page.getByRole('button', { name: 'Ubah Kata Sandi' }).click();
  await expect(page).toHaveURL(/\/owner\/profil/);
});

test('E2E-OWN-07: Filter Laporan Penyewaan & Export CSV/PDF', async () => {
  await page.getByRole('link', { name: 'Laporan Penyewaan' }).click();
  await page.getByRole('button', { name: 'Harian' }).click();
  await page.getByRole('button', { name: 'Bulanan' }).click();

  const downloadCsvPromise = page.waitForEvent('download');
  await page.getByRole('link', { name: 'Unduh CSV' }).click();
  const downloadCsv = await downloadCsvPromise;
  expect(downloadCsv.suggestedFilename()).toContain('.csv');

  const downloadPdfPromise = page.waitForEvent('download');
  await page.getByRole('link', { name: 'Unduh PDF' }).click();
  const downloadPdf = await downloadPdfPromise;
  expect(downloadPdf.suggestedFilename()).toContain('.pdf');
});

test('E2E-OWN-08: Monitoring Rekap Denda & Logout', async () => {
  await page.getByRole('link', { name: 'Rekap Denda' }).click();
  await expect(page).toHaveURL(/\/owner\/laporan\/denda/);

  await page.getByRole('button', { name: 'Keluar Sistem' }).click();

  const btnYaKeluar = page.locator('#logoutModal button[type="submit"]');
  if (await btnYaKeluar.isVisible({ timeout: 3000 }).catch(() => false)) {
    await btnYaKeluar.click();
  } else {
    await page.evaluate(() => {
      const form = document.querySelector('form[action*="logout"]');
      if (form) form.submit();
    });
  }

  await expect(page).toHaveURL(/\/(login)?$/);
});

test('E2E-OWN-09: Validasi Login Owner Gagal (Password Salah)', async () => {
  await page.goto('http://127.0.0.1:8000/login');
  await page.getByRole('textbox', { name: 'Email' }).fill('owner@outgear.test');
  await page.getByRole('textbox', { name: 'Kata Sandi' }).fill('passwordsalah123');
  await page.getByRole('button', { name: 'Masuk ke Akun' }).click();

  await expect(page).toHaveURL(/\/login/);
});