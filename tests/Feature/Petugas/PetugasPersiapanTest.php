<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\DetailPemesanan;
use App\Models\Kategori;
use App\Models\Pemesanan;
use App\Models\SerahTerima;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function seedTransaksiSiapSerah(): array
{
    $petugas = User::create([
        'name' => 'Petugas Persiapan',
        'email' => 'petugas-prep@example.test',
        'no_telepon' => '081234567810',
        'password' => 'OutgearTest123!',
        'role' => Role::Petugas,
        'status_akun' => 'aktif',
    ]);

    $customer = User::create([
        'name' => 'Pelanggan Uji',
        'email' => 'customer-prep@example.test',
        'no_telepon' => '081234567811',
        'password' => 'OutgearTest123!',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $kategori = Kategori::create([
        'nama' => 'Peralatan Masak',
    ]);

    $alat = Alat::create([
        'kategori_id' => $kategori->id,
        'nama' => 'Kompor Portable',
        'tarif_per_hari' => 25000,
        'nilai_pengganti' => 200000,
        'stok_total' => 10,
        'stok_tersedia' => 7,
        'stok_disewa' => 3,
        'stok_rusak' => 0,
    ]);

    $pemesanan = Pemesanan::create([
        'kode_pemesanan' => 'OGS-PTG-001',
        'user_id' => $customer->id,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDays(2)->toDateString(),
        'total_biaya' => 150000,
        'jumlah_dp' => 75000,
        'status' => 'dikonfirmasi',
    ]);

    $detail = DetailPemesanan::create([
        'pemesanan_id' => $pemesanan->id,
        'alat_id' => $alat->id,
        'jumlah' => 3,
        'tarif_per_hari' => 25000,
        'subtotal' => 150000,
    ]);

    return [$petugas, $customer, $alat, $pemesanan, $detail];
}

// TC-PTG-05 - Akses halaman Persiapan & Serah Terima
it('allows petugas to view persiapan page', function () {
    [$petugas] = seedTransaksiSiapSerah();

    $response = $this->actingAs($petugas)->get('/petugas/persiapan');

    $response->assertStatus(200);
    $response->assertViewIs('petugas.persiapan');
    $response->assertViewHas(['daftarPersiapan', 'ringkasan', 'agenda']);
});

// TC-PTG-06 - Filter pencarian pada halaman Persiapan
it('filters persiapan list by search keyword', function () {
    [$petugas, $customer, $alat, $pemesanan] = seedTransaksiSiapSerah();

    SerahTerima::create([
        'pemesanan_id' => $pemesanan->id,
        'user_id' => $petugas->id,
        'waktu_serah_terima' => now(),
        'nama_ktp' => 'Budi Santoso',
        'nomor_ktp' => '3573011234567890',
        'status_serah_terima' => 'diambil',
    ]);

    $response = $this->actingAs($petugas)->get('/petugas/persiapan?search=Budi');

    $response->assertStatus(200);
    $response->assertSee('Budi Santoso');
});

// TC-PTG-07 - Proses Serah Terima Barang (AgendaController::serahkan - Valid)
it('processes handover checklist and updates booking status to berlangsung', function () {
    [$petugas, $customer, $alat, $pemesanan, $detail] = seedTransaksiSiapSerah();

    // Disiapkan 2 dari 3 unit (selisih 1 unit dilepas kembali ke stok_tersedia)
    $response = $this->actingAs($petugas)->postJson("/petugas/persiapan/agenda/{$pemesanan->id}/serahkan", [
        'nama_ktp' => 'Pelanggan Uji',
        'nomor_ktp' => '3573019876543210',
        'items' => [
            [
                'detail_pemesanan_id' => $detail->id,
                'jumlah_disiapkan' => 2,
                'kondisi_awal' => 'baik',
            ],
        ],
    ]);

    $response->assertStatus(200);
    $response->assertJsonFragment(['message' => 'Serah terima berhasil disimpan. Barang diserahkan ke customer.']);

    expect($pemesanan->fresh()->status)->toBe('berlangsung');
    expect($alat->fresh()->stok_tersedia)->toBe(8);
    expect($alat->fresh()->stok_disewa)->toBe(2);
});

// TC-PTG-08 - Tolak Serah Terima jika nomor KTP tidak 16 digit atau status belum dikonfirmasi
it('rejects handover when ktp digits invalid or booking status not dikonfirmasi', function () {
    [$petugas, $customer, $alat, $pemesanan, $detail] = seedTransaksiSiapSerah();

    $invalidKtpResponse = $this->actingAs($petugas)->postJson("/petugas/persiapan/agenda/{$pemesanan->id}/serahkan", [
        'nama_ktp' => 'Pelanggan Uji',
        'nomor_ktp' => '12345', // bukan 16 digit
        'items' => [
            [
                'detail_pemesanan_id' => $detail->id,
                'jumlah_disiapkan' => 3,
                'kondisi_awal' => 'baik',
            ],
        ],
    ]);

    $invalidKtpResponse->assertStatus(422);
    $invalidKtpResponse->assertJsonValidationErrors(['nomor_ktp']);

    // Ubah status ke menunggu_pembayaran lalu coba serahkan
    $pemesanan->update(['status' => 'menunggu_pembayaran']);

    $invalidStatusResponse = $this->actingAs($petugas)->postJson("/petugas/persiapan/agenda/{$pemesanan->id}/serahkan", [
        'nama_ktp' => 'Pelanggan Uji',
        'nomor_ktp' => '3573019876543210',
        'items' => [
            [
                'detail_pemesanan_id' => $detail->id,
                'jumlah_disiapkan' => 3,
                'kondisi_awal' => 'baik',
            ],
        ],
    ]);

    $invalidStatusResponse->assertStatus(422);
});

// TC-PTG-09 - CRUD manual data Serah Terima pada PersiapanController
it('allows petugas to create, update, and delete serah terima record', function () {
    [$petugas, $customer, $alat, $pemesanan] = seedTransaksiSiapSerah();

    $createResponse = $this->actingAs($petugas)->postJson('/petugas/persiapan', [
        'pemesanan_id' => $pemesanan->id,
        'nama_ktp' => 'Andi Wijaya',
        'nomor_ktp' => '3573011122334455',
        'waktu_serah_terima' => now()->format('Y-m-d H:i:s'),
        'status_serah_terima' => 'diambil',
    ]);

    $createResponse->assertStatus(200);
    $serah = SerahTerima::where('nama_ktp', 'Andi Wijaya')->first();
    expect($serah)->not->toBeNull();

    $updateResponse = $this->actingAs($petugas)->putJson("/petugas/persiapan/{$serah->id}", [
        'pemesanan_id' => $pemesanan->id,
        'nama_ktp' => 'Andi Wijaya Updated',
        'nomor_ktp' => '3573011122334455',
        'waktu_serah_terima' => now()->format('Y-m-d H:i:s'),
        'status_serah_terima' => 'dikembalikan',
    ]);

    $updateResponse->assertStatus(200);
    expect($serah->fresh()->status_serah_terima)->toBe('dikembalikan');

    $deleteResponse = $this->actingAs($petugas)->deleteJson("/petugas/persiapan/{$serah->id}");
    $deleteResponse->assertStatus(200);
    expect(SerahTerima::find($serah->id))->toBeNull();
});