<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\AturanDenda;
use App\Models\Denda;
use App\Models\DetailPemesanan;
use App\Models\DetailSerahTerima;
use App\Models\Kategori;
use App\Models\Pemesanan;
use App\Models\SerahTerima;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function seedTransaksiBerlangsung(): array
{
    $petugas = User::create([
        'name' => 'Petugas Pengembalian',
        'email' => 'petugas-ret@example.test',
        'no_telepon' => '081234567820',
        'password' => 'OutgearTest123!',
        'role' => Role::Petugas,
        'status_akun' => 'aktif',
    ]);

    $customer = User::create([
        'name' => 'Pelanggan Sewa',
        'email' => 'customer-ret@example.test',
        'no_telepon' => '081234567821',
        'password' => 'OutgearTest123!',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    // Aturan denda untuk sinkronisasi denda otomatis
    AturanDenda::create([
        'jenis_denda' => 'keterlambatan',
        'perhitungan_denda' => 'per_hari',
        'nilai_denda' => 20000,
        'user_id' => $petugas->id,
    ]);
    AturanDenda::create([
        'jenis_denda' => 'kerusakan_ringan',
        'perhitungan_denda' => 'persentase',
        'nilai_denda' => 25,
        'user_id' => $petugas->id,
    ]);
    AturanDenda::create([
        'jenis_denda' => 'kerusakan_berat',
        'perhitungan_denda' => 'persentase',
        'nilai_denda' => 75,
        'user_id' => $petugas->id,
    ]);
    AturanDenda::create([
        'jenis_denda' => 'kehilangan',
        'perhitungan_denda' => 'persentase',
        'nilai_denda' => 100,
        'user_id' => $petugas->id,
    ]);

    $kategori = Kategori::create(['nama' => 'Tenda']);

    $alat = Alat::create([
        'kategori_id' => $kategori->id,
        'nama' => 'Tenda Gunung 2P',
        'tarif_per_hari' => 50000,
        'nilai_pengganti' => 400000,
        'stok_total' => 10,
        'stok_tersedia' => 6,
        'stok_disewa' => 4,
        'stok_rusak' => 0,
    ]);

    $pemesanan = Pemesanan::create([
        'kode_pemesanan' => 'OGS-PTG-002',
        'user_id' => $customer->id,
        'tanggal_mulai' => now()->subDays(2)->toDateString(),
        'tanggal_selesai' => now()->toDateString(),
        'total_biaya' => 400000,
        'jumlah_dp' => 200000,
        'status' => 'berlangsung',
    ]);

    $detail = DetailPemesanan::create([
        'pemesanan_id' => $pemesanan->id,
        'alat_id' => $alat->id,
        'jumlah' => 4,
        'tarif_per_hari' => 50000,
        'subtotal' => 400000,
    ]);

    $serah = SerahTerima::create([
        'pemesanan_id' => $pemesanan->id,
        'user_id' => $petugas->id,
        'waktu_serah_terima' => now()->subDays(2),
        'nama_ktp' => 'Pelanggan Sewa',
        'nomor_ktp' => '3573015555666677',
        'status_serah_terima' => 'diambil',
    ]);

    DetailSerahTerima::create([
        'serah_terima_id' => $serah->id,
        'detail_pemesanan_id' => $detail->id,
        'jumlah_disiapkan' => 4,
        'kondisi_awal' => 'baik',
    ]);

    return [$petugas, $customer, $alat, $pemesanan, $detail];
}

// TC-PTG-10 - Akses halaman Pengembalian & Daftar Kerusakan
it('allows petugas to access pengembalian and kerusakan pages', function () {
    [$petugas] = seedTransaksiBerlangsung();

    $retResponse = $this->actingAs($petugas)->get('/petugas/pengembalian');
    $retResponse->assertStatus(200);
    $retResponse->assertViewIs('petugas.pengembalian');

    $dmgResponse = $this->actingAs($petugas)->get('/petugas/kerusakan');
    $dmgResponse->assertStatus(200);
    $dmgResponse->assertViewIs('petugas.kerusakan');
});

// TC-PTG-11 - Proses Pengembalian dengan Kondisi Rusak & Hilang (Update Stok & Hitung Denda Otomatis)
it('processes return checklist, updates inventory stocks, and calculates fines automatically', function () {
    [$petugas, $customer, $alat, $pemesanan, $detail] = seedTransaksiBerlangsung();

    // Dari 4 unit: 2 baik, 1 rusak_ringan, 0 rusak_berat, 1 hilang
    $response = $this->actingAs($petugas)->postJson("/petugas/pengembalian/agenda/{$pemesanan->id}/kembalikan", [
        'items' => [
            [
                'detail_pemesanan_id' => $detail->id,
                'baik' => 2,
                'rusak_ringan' => 1,
                'rusak_berat' => 0,
                'hilang' => 1,
                'alasan_hilang' => 'Tertinggal di pos pendakian',
            ],
        ],
    ]);

    $response->assertStatus(200);
    expect($pemesanan->fresh()->status)->toBe('selesai');

    // Verifikasi pembaruan stok alat
    $alat->refresh();
    expect($alat->stok_disewa)->toBe(0);
    expect($alat->stok_tersedia)->toBe(8); // 6 + 2 baik
    expect($alat->stok_rusak)->toBe(1);    // 0 + 1 rusak ringan
    expect($alat->stok_total)->toBe(9);    // 10 - 1 hilang

    // Verifikasi denda: 25% * 400.000 (100.000) + 100% * 400.000 (400.000) = 500.000
    $totalDenda = (float) Denda::where('pemesanan_id', $pemesanan->id)->sum('jumlah_denda');
    expect($totalDenda)->toBe(500000.0);
});

// TC-PTG-12 - Tolak Pengembalian jika total kuantitas kondisi tidak sama dengan jumlah diserahkan
it('rejects return checklist when total returned quantities do not match handed over quantity', function () {
    [$petugas, $customer, $alat, $pemesanan, $detail] = seedTransaksiBerlangsung();

    // Diserahkan 4 unit, tetapi total di checklist hanya 3 unit
    $response = $this->actingAs($petugas)->postJson("/petugas/pengembalian/agenda/{$pemesanan->id}/kembalikan", [
        'items' => [
            [
                'detail_pemesanan_id' => $detail->id,
                'baik' => 2,
                'rusak_ringan' => 1,
                'rusak_berat' => 0,
                'hilang' => 0,
            ],
        ],
    ]);

    $response->assertStatus(422);
});

// TC-PTG-13 - Tampilkan data alat rusak/hilang pada halaman Kerusakan setelah pengembalian
it('displays damaged and lost items on kerusakan page after return', function () {
    [$petugas, $customer, $alat, $pemesanan, $detail] = seedTransaksiBerlangsung();

    $this->actingAs($petugas)->postJson("/petugas/pengembalian/agenda/{$pemesanan->id}/kembalikan", [
        'items' => [
            [
                'detail_pemesanan_id' => $detail->id,
                'baik' => 3,
                'rusak_ringan' => 1,
                'rusak_berat' => 0,
                'hilang' => 0,
            ],
        ],
    ])->assertStatus(200);

    $response = $this->actingAs($petugas)->get('/petugas/kerusakan?status=selesai');
    $response->assertStatus(200);
    $response->assertSee('Tenda Gunung 2P');
});

// TC-PTG-14 - Pembatasan hak akses: Customer dilarang mengakses modul Petugas (403 Forbidden)
it('forbids customer role from accessing petugas routes', function () {
    [$petugas, $customer] = seedTransaksiBerlangsung();

    $response = $this->actingAs($customer)->get('/petugas/dashboard');
    $response->assertStatus(403);
});