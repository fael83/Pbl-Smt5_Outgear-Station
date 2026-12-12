const { test, expect } = require('@playwright/test');
const { readFile } = require('node:fs/promises');

const BASE_URL = process.env.BASE_URL || 'http://127.0.0.1:8000';
const ADMIN_EMAIL = process.env.ADMIN_EMAIL || 'rafael@gmail.com';
const ADMIN_PASSWORD = process.env.ADMIN_PASSWORD || 'rafael123';

async function scrollHalaman(page) {
  await page.evaluate(() => {
    window.scrollTo(0, document.body.scrollHeight);
    window.scrollTo(0, 0);
  });
}

async function bukaMenuAdmin(page, namaMenu, path) {
  const tautanMenu = page.getByRole('navigation').getByRole('link', { name: namaMenu });

  await Promise.all([
    page.waitForURL((url) => url.pathname === path),
    tautanMenu.click(),
  ]);
}

async function cariData(page, judulTombol, pathTabel, nilai) {
  const inputCari = page.locator('input[data-cari]');

  if (!(await inputCari.isVisible())) {
    await page.locator(`button[title="${judulTombol}"]`).click();
  }

  const responsTabel = page.waitForResponse((response) => (
    new URL(response.url()).pathname === pathTabel
  ), { timeout: 15000 });
  await inputCari.fill(nilai);

  const respons = await responsTabel;
  expect(respons.ok()).toBe(true);
}

async function pilihFilter(page, judulTombol, namaPilihan, pathTabel) {
  await page.locator(`button[title="${judulTombol}"]`).click();

  const responsTabel = page.waitForResponse((response) => (
    new URL(response.url()).pathname === pathTabel
  ), { timeout: 15000 });
  await page.getByRole('button', { name: namaPilihan }).click();

  const respons = await responsTabel;
  expect(respons.ok()).toBe(true);
}

function barisPelanggan(page, email) {
  return page.locator('tr[data-pelanggan-id]').filter({ hasText: email });
}

function barisPeralatan(page, nama) {
  return page.locator('tr[data-alat-id]').filter({ hasText: nama });
}

async function tambahPelanggan(page, pelanggan) {
  await page.getByRole('button', { name: /Tambah Pelanggan/i }).click();
  await expect(page.getByRole('heading', { name: 'Tambah Pelanggan' })).toBeVisible();
  await page.locator('#name').fill(pelanggan.nama);
  await page.locator('#email').fill(pelanggan.email);
  await page.locator('#password').fill(pelanggan.password);
  await page.locator('#password_confirmation').fill(pelanggan.password);

  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
    page.getByRole('button', { name: 'Simpan Pelanggan' }).click(),
  ]);

  await expect(barisPelanggan(page, pelanggan.email)).toBeVisible();
}

async function hapusPelanggan(page, pelanggan) {
  const baris = barisPelanggan(page, pelanggan.email);

  if (await baris.count() === 0) {
    return;
  }

  page.once('dialog', (dialog) => dialog.accept());

  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
    baris.getByRole('button', { name: /^Hapus pelanggan / }).click(),
  ]);

  await expect(baris).toHaveCount(0);
}

async function hapusPelangganJikaAda(page, pelanggan) {
  await page.goto(`${BASE_URL}/admin/pelanggan`, { waitUntil: 'domcontentloaded' });

  if (new URL(page.url()).pathname !== '/admin/pelanggan') {
    return;
  }

  await cariData(page, 'Cari pelanggan', '/admin/pelanggan/tabel', pelanggan.email);
  await hapusPelanggan(page, pelanggan);
}

async function tambahPeralatan(page, nama) {
  await page.getByRole('button', { name: /Tambah Peralatan/i }).click();
  await expect(page.getByRole('heading', { name: 'Tambah Alat Baru' })).toBeVisible();
  await page.locator('#nama').fill(nama);

  const nilaiKategori = await page.locator('#kategori_id option').nth(1).getAttribute('value');
  expect(nilaiKategori).toBeTruthy();
  await page.locator('#kategori_id').selectOption(nilaiKategori);
  await page.locator('#tarif_per_hari').fill('10000');
  await page.locator('#nilai_pengganti').fill('100000');
  await page.locator('#stok_total').fill('2');

  await page.getByRole('button', { name: 'Simpan Alat' }).click();
  await expect(page.getByRole('heading', { name: 'Tambah Alat Baru' })).toBeHidden();
}

async function hapusPeralatan(page, nama) {
  const baris = barisPeralatan(page, nama);

  if (await baris.count() === 0) {
    return;
  }

  page.once('dialog', (dialog) => dialog.accept());
  await baris.getByRole('button', { name: 'Hapus' }).click();
  await expect(baris).toHaveCount(0);
}

async function hapusPeralatanJikaAda(page, prefix, namaPeralatan) {
  await page.goto(`${BASE_URL}/admin/peralatan`, { waitUntil: 'domcontentloaded' });

  if (new URL(page.url()).pathname !== '/admin/peralatan') {
    return;
  }

  await cariData(page, 'Cari peralatan', '/admin/peralatan/tabel', prefix);

  for (const nama of namaPeralatan) {
    await hapusPeralatan(page, nama);
  }
}

test('Alur admin: login, CRUD pelanggan dan peralatan, ekspor laporan, lalu logout', async ({ page }) => {
  test.setTimeout(240000);

  const idTes = `E2EAdmin${Date.now()}`;
  const kataSandiPelanggan = 'E2E-Password!';
  const pelanggan = [
    {
      nama: 'E2E Pelanggan 1',
      email: 'e2e.pelanggan1@example.test',
      password: kataSandiPelanggan,
    },
    {
      nama: 'E2E Pelanggan 2',
      email: 'e2e.pelanggan2@example.test',
      password: kataSandiPelanggan,
    },
  ];
  const pelangganDiedit = 'E2E Pelanggan 1 - Edit';
  const awalanPeralatan = `${idTes} Peralatan`;
  const namaPeralatan = [
    `${awalanPeralatan} Satu`,
    `${awalanPeralatan} Dua`,
  ];
  const peralatanDiedit = `${namaPeralatan[0]} Diedit`;
  let perluBersihkanPelanggan = false;
  let perluBersihkanPeralatan = false;

  try {
    await page.setViewportSize({ width: 1366, height: 768 });
    await page.goto(`${BASE_URL}/login`, { waitUntil: 'domcontentloaded' });

    await page.locator('input[name="email"], input[type="email"]').first().fill(ADMIN_EMAIL);
    await page.locator('input[name="password"], input[type="password"]').first().fill(ADMIN_PASSWORD);

    await Promise.all([
      page.waitForURL((url) => url.pathname === '/admin'),
      page.locator('button[type="submit"]').first().click(),
    ]);

    await expect(page.getByRole('heading', { name: /Dashboard Operasional/i })).toBeVisible();
    await scrollHalaman(page);
    await expect(page.locator('body')).not.toContainText(/500\s*\|\s*server error/i);

    await hapusPelangganJikaAda(page, pelanggan[0]);
    await hapusPelangganJikaAda(page, pelanggan[1]);

    await bukaMenuAdmin(page, /^Data Pelanggan$/i, '/admin/pelanggan');
    await expect(page.getByRole('heading', { name: 'Data Pelanggan' })).toBeVisible();

    perluBersihkanPelanggan = true;
    await tambahPelanggan(page, pelanggan[0]);
    await tambahPelanggan(page, pelanggan[1]);

    await cariData(page, 'Cari pelanggan', '/admin/pelanggan/tabel', pelanggan[0].email);
    await expect(barisPelanggan(page, pelanggan[0].email)).toBeVisible();
    await barisPelanggan(page, pelanggan[0].email).getByRole('button', { name: 'Edit' }).click();
    await expect(page.getByRole('heading', { name: 'Edit Pelanggan' })).toBeVisible();
    await page.locator('#name').fill(pelangganDiedit);
    await page.locator('#status_akun').selectOption('nonaktif');

    await Promise.all([
      page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
      page.getByRole('button', { name: 'Simpan Perubahan' }).click(),
    ]);

    const barisPelangganEdit = barisPelanggan(page, pelanggan[0].email);
    await expect(barisPelangganEdit).toContainText(pelangganDiedit);
    await expect(barisPelangganEdit).toContainText('Nonaktif');

    await pilihFilter(page, 'Filter Status Akun', 'Akun Nonaktif', '/admin/pelanggan/tabel');
    await expect(barisPelanggan(page, pelanggan[0].email)).toBeVisible();
    await expect(barisPelanggan(page, pelanggan[1].email)).toHaveCount(0);

    await pilihFilter(page, 'Filter Status Akun', 'Semua Akun', '/admin/pelanggan/tabel');
    await expect(barisPelanggan(page, pelanggan[1].email)).toBeVisible();

    await cariData(page, 'Cari pelanggan', '/admin/pelanggan/tabel', pelanggan[0].email);
    await hapusPelanggan(page, { ...pelanggan[0], nama: pelangganDiedit });

    await cariData(page, 'Cari pelanggan', '/admin/pelanggan/tabel', pelanggan[1].email);
    await hapusPelanggan(page, pelanggan[1]);
    perluBersihkanPelanggan = false;

    await bukaMenuAdmin(page, /^Data Peralatan$/i, '/admin/peralatan');
    await expect(page.getByRole('heading', { name: 'Data Peralatan' })).toBeVisible();

    perluBersihkanPeralatan = true;
    await tambahPeralatan(page, namaPeralatan[0]);
    await tambahPeralatan(page, namaPeralatan[1]);

    await cariData(page, 'Cari peralatan', '/admin/peralatan/tabel', awalanPeralatan);
    await expect(barisPeralatan(page, namaPeralatan[0])).toBeVisible();
    await expect(barisPeralatan(page, namaPeralatan[1])).toBeVisible();

    await pilihFilter(page, 'Filter Kondisi & Kategori', 'Siap Sewa', '/admin/peralatan/tabel');
    await expect(barisPeralatan(page, namaPeralatan[0])).toBeVisible();
    await expect(barisPeralatan(page, namaPeralatan[1])).toBeVisible();
    await pilihFilter(page, 'Filter Kondisi & Kategori', 'Stok Habis', '/admin/peralatan/tabel');
    await expect(barisPeralatan(page, namaPeralatan[0])).toHaveCount(0);
    await expect(barisPeralatan(page, namaPeralatan[1])).toHaveCount(0);
    await pilihFilter(page, 'Filter Kondisi & Kategori', 'Semua Kondisi', '/admin/peralatan/tabel');
    await expect(barisPeralatan(page, namaPeralatan[0])).toBeVisible();
    await expect(barisPeralatan(page, namaPeralatan[1])).toBeVisible();

    const barisPeralatanEdit = barisPeralatan(page, namaPeralatan[0]);
    await barisPeralatanEdit.getByRole('button', { name: 'Edit' }).click();
    await expect(page.getByRole('heading', { name: 'Edit Data Alat' })).toBeVisible();
    await page.locator('#nama').fill(peralatanDiedit);
    await page.locator('#tarif_per_hari').fill('15000');
    await page.getByRole('button', { name: 'Simpan Perubahan' }).click();
    await expect(barisPeralatan(page, peralatanDiedit)).toBeVisible();

    await hapusPeralatan(page, peralatanDiedit);
    await hapusPeralatan(page, namaPeralatan[1]);
    perluBersihkanPeralatan = false;

    await bukaMenuAdmin(page, /^Data Booking$/i, '/admin/pemesanan');
    await expect(page.getByRole('heading', { name: /Data Pemesanan/i })).toBeVisible();
    await scrollHalaman(page);

    await bukaMenuAdmin(page, /^Pembayaran(?:\s+\d+)?$/i, '/admin/pembayaran');
    await expect(page.getByRole('heading', { name: /Pembayaran/i })).toBeVisible();
    await scrollHalaman(page);

    await bukaMenuAdmin(page, /^Daftar Denda/i, '/admin/denda');
    await expect(page.getByRole('heading', { name: 'Kelola Denda & Kerusakan' })).toBeVisible();
    await scrollHalaman(page);

    await bukaMenuAdmin(page, /^Laporan$/i, '/admin/laporan');
    await expect(page.getByRole('heading', { name: /Laporan/i })).toBeVisible();
    await scrollHalaman(page);

    const [unduhanExcel] = await Promise.all([
      page.waitForEvent('download'),
      page.getByRole('link', { name: /Export Excel/i }).click(),
    ]);
    expect(unduhanExcel.suggestedFilename()).toMatch(/\.csv$/i);
    expect(await unduhanExcel.failure()).toBeNull();
    const isiExcel = await readFile(await unduhanExcel.path(), 'utf8');
    expect(isiExcel.charCodeAt(0)).toBe(0xfeff);
    expect(isiExcel.length).toBeGreaterThan(20);

    const [unduhanPdf] = await Promise.all([
      page.waitForEvent('download'),
      page.getByRole('link', { name: /Cetak PDF/i }).click(),
    ]);
    expect(unduhanPdf.suggestedFilename()).toMatch(/\.pdf$/i);
    expect(await unduhanPdf.failure()).toBeNull();
    const isiPdf = await readFile(await unduhanPdf.path());
    expect(isiPdf.subarray(0, 5).toString()).toBe('%PDF-');
    expect(isiPdf.length).toBeGreaterThan(100);

    await Promise.all([
      page.waitForURL((url) => url.pathname === '/login'),
      page.locator('button[title="Keluar"]').click(),
    ]);
    await expect(page.locator('input[type="email"]')).toBeVisible();
  } finally {
    if (!page.isClosed()) {
      if (perluBersihkanPelanggan) {
        for (const dataPelanggan of pelanggan) {
          await hapusPelangganJikaAda(page, dataPelanggan);
        }
      }

      if (perluBersihkanPeralatan) {
        await hapusPeralatanJikaAda(page, awalanPeralatan, [
          ...namaPeralatan,
          peralatanDiedit,
        ]);
      }
    }
  }
});
