import { test, expect } from '@playwright/test';

test.describe.configure({ mode: 'serial', timeout: 60000 });

let page;

async function safeGoto(url) {
    try {
        await page.goto(url, { waitUntil: 'domcontentloaded' });
    } catch {
        // Jika sempat ter-abort oleh reload Alpine.js sebelumnya, ulangi sekali lagi
        await page.waitForTimeout(1000);
        await page.goto(url, { waitUntil: 'domcontentloaded' });
    }
}

test.beforeAll(async ({ browser }) => {
    test.setTimeout(60000);
    const context = await browser.newContext();
    page = await context.newPage();

    await safeGoto('http://127.0.0.1:8000/login');
    await page.getByRole('textbox', { name: 'Email' }).fill('petugas@outgear.test');
    await page.getByRole('textbox', { name: 'Kata Sandi' }).fill('petugas123');
    await page.getByRole('button', { name: 'Masuk ke Akun' }).click();
    await expect(page).toHaveURL(/\/petugas\/dashboard/, { timeout: 15000 });
});

test.afterAll(async () => {
    await page.close();
});

test('E2E-PTG-01: Akses Dashboard Operasional Gudang & Verifikasi Ringkasan', async () => {
    await expect(page.getByRole('heading', { name: 'Dashboard Operasional Gudang' })).toBeVisible();
    await expect(page.getByText('Jadwal Ambil Hari Ini')).toBeVisible();
    await expect(page.getByText('Jadwal Kembali Hari Ini')).toBeVisible();
    await expect(page.getByText('Total Unit Rusak')).toBeVisible();
});

test('E2E-PTG-02: Persiapan & Serah Terima Barang (Checklist Awal)', async () => {
    await safeGoto('http://127.0.0.1:8000/petugas/persiapan');
    await expect(page.getByRole('heading', { name: 'Persiapan & Serah Terima' })).toBeVisible();

    let btnSerahkan = page.getByRole('button', { name: /Checklist Awal & Serahkan/i }).first();

    if (!(await btnSerahkan.isVisible({ timeout: 2000 }).catch(() => false))) {
        await page.getByRole('button', { name: /Jadwal Terlewat/i }).click();
    }

    if (await btnSerahkan.isVisible({ timeout: 2000 }).catch(() => false)) {
        await btnSerahkan.click();
        await page.getByLabel(/Nama sesuai KTP/i).fill('Budi Pelanggan');
        await page.getByLabel(/Nomor KTP/i).fill('3573010101010001');

        const btnSimpan = page.getByRole('button', { name: 'Simpan & Serahkan Barang' });
        await btnSimpan.click();

        // Tunggu modal tertutup + jeda agar setTimeout reload dari Alpine.js selesai
        await expect(btnSimpan).toBeHidden({ timeout: 10000 });
        await page.waitForTimeout(1500);
    }
});

test('E2E-PTG-03: Pengembalian Barang & Checklist Akhir', async () => {
    await safeGoto('http://127.0.0.1:8000/petugas/pengembalian');
    await expect(page.getByRole('heading', { name: 'Pengembalian Barang', exact: true })).toBeVisible();

    let btnChecklist = page.getByRole('button', { name: 'Checklist Akhir' }).first();

    if (!(await btnChecklist.isVisible({ timeout: 2000 }).catch(() => false))) {
        await page.getByRole('button', { name: /Terlambat/i }).click();
    }

    if (await btnChecklist.isVisible({ timeout: 2000 }).catch(() => false)) {
        await btnChecklist.click();

        const itemCards = page.locator('div.border.border-zinc-200.rounded-xl.p-4');
        const count = await itemCards.count();
        for (let idx = 0; idx < count; idx++) {
            const card = itemCards.nth(idx);
            const headerText = await card.locator('span.font-bold.text-zinc-900').innerText();
            const match = headerText.match(/\((\d+)\s*unit\)/i);
            const totalUnit = match ? match[1] : '1';
            await card.getByLabel('Baik').fill(totalUnit);
        }

        const btnSimpanAkhir = page.getByRole('button', { name: 'Simpan Checklist Akhir' });
        await btnSimpanAkhir.click();

        // Tunggu modal tertutup + jeda agar setTimeout reload dari Alpine.js selesai
        await expect(btnSimpanAkhir).toBeHidden({ timeout: 10000 });
        await page.waitForTimeout(1500);
    }
});

test('E2E-PTG-04: Monitoring Booking Berjalan & Selesai', async () => {
    await safeGoto('http://127.0.0.1:8000/petugas/kerusakan');
    await expect(page.getByRole('heading', { name: 'Booking Berjalan & Selesai' })).toBeVisible();

    await page.getByRole('link', { name: /^Selesai/i }).first().click();
    await expect(page).toHaveURL(/status=selesai/);

    const btnDetail = page.getByRole('button', { name: 'Detail' }).first();
    if (await btnDetail.isVisible({ timeout: 2000 }).catch(() => false)) {
        await btnDetail.click();
        await expect(page.getByRole('dialog')).toBeVisible();
        await page.getByRole('button', { name: 'Tutup detail booking' }).click();
    }

    await page.getByRole('link', { name: /^Sedang Berlangsung/i }).first().click();
    await expect(page).toHaveURL(/status=berlangsung/);
});

test('E2E-PTG-05: Validasi Konfirmasi Sandi & Update Profil Petugas', async () => {
    await safeGoto('http://127.0.0.1:8000/petugas/profile');
    await expect(page.getByRole('heading', { name: 'Profil Petugas Gudang' })).toBeVisible();

    // 1. Uji Negatif: Konfirmasi password tidak cocok
    await page.locator('input[name="password"]').fill('NewPass123!');
    await page.locator('input[name="password_confirmation"]').fill('SalahPass123!');
    await page.getByRole('button', { name: 'Perbarui Profil Akun' }).click();
    await expect(page).toHaveURL(/\/petugas\/profile/);
    await expect(page.locator('text=/konfirmasi|confirmation|tidak cocok/i').first()).toBeVisible();

    // 2. Uji Positif: Update nomor telepon & kata sandi valid
    await page.locator('input[name="no_telepon"]').fill('081100000002');
    await page.locator('input[name="password"]').fill('password123');
    await page.locator('input[name="password_confirmation"]').fill('password123');
    await page.getByRole('button', { name: 'Perbarui Profil Akun' }).click();
    await expect(page.getByText(/berhasil|diperbarui/i).first()).toBeVisible();

    // 3. Kembalikan password ke 'petugas123'
    await page.locator('input[name="password"]').fill('petugas123');
    await page.locator('input[name="password_confirmation"]').fill('petugas123');
    await page.getByRole('button', { name: 'Perbarui Profil Akun' }).click();
    await expect(page.getByText(/berhasil|diperbarui/i).first()).toBeVisible();
});

test('E2E-PTG-06: Logout dari Panel Petugas', async () => {
    const btnKeluar = page.getByRole('button', { name: /Keluar/i }).first();
    if (await btnKeluar.isVisible({ timeout: 2000 }).catch(() => false)) {
        await btnKeluar.click();
        const btnKonfirmasi = page.locator('#logoutModal button[type="submit"]');
        if (await btnKonfirmasi.isVisible({ timeout: 2000 }).catch(() => false)) {
            await btnKonfirmasi.click();
        }
    } else {
        await page.evaluate(() => {
            const form = document.querySelector('form[action*="logout"]');
            if (form) form.submit();
        });
    }

    await expect(page).toHaveURL(/\/(login)?$/);
});

test('E2E-PTG-07: Validasi Login Petugas Gagal (Password Salah)', async () => {
    await safeGoto('http://127.0.0.1:8000/login');
    await page.getByRole('textbox', { name: 'Email' }).fill('petugas@outgear.test');
    await page.getByRole('textbox', { name: 'Kata Sandi' }).fill('passwordsalah123');
    await page.getByRole('button', { name: 'Masuk ke Akun' }).click();

    await expect(page).toHaveURL(/\/login/);
});