<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\AturanDenda;
use App\Models\Denda;
use App\Models\Kategori;
use App\Models\Pemesanan;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Rafael Admin',
        'email' => 'admin-denda@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $this->customer = User::create([
        'name' => 'Sahda Pelanggan',
        'email' => 'customer-denda@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $kategori = Kategori::create(['nama' => 'Tenda']);
    $alat = Alat::create([
        'kategori_id' => $kategori->id,
        'nama' => 'Tenda Dome 4P',
        'tarif_per_hari' => 50000,
        'nilai_pengganti' => 750000,
        'stok_total' => 10,
        'stok_tersedia' => 10,
        'stok_disewa' => 0,
        'stok_rusak' => 0,
    ]);

    $aturanTerlambat = AturanDenda::create([
        'user_id' => $this->admin->id,
        'jenis_denda' => 'keterlambatan',
        'perhitungan_denda' => 'per_hari',
        'nilai_denda' => 25000,
    ]);

    $aturanRusakRingan = AturanDenda::create([
        'user_id' => $this->admin->id,
        'jenis_denda' => 'kerusakan_ringan',
        'perhitungan_denda' => 'persentase',
        'nilai_denda' => 25,
    ]);

    $pemesanan = Pemesanan::create([
        'kode_pemesanan' => 'ORD-20261208-DND1',
        'user_id' => $this->customer->id,
        'tanggal_mulai' => now()->subDays(3)->toDateString(),
        'tanggal_selesai' => now()->subDay()->toDateString(),
        'total_biaya' => 100000,
        'jumlah_dp' => 50000,
        'status' => 'selesai',
    ]);

    $pengembalian = Pengembalian::create([
        'pemesanan_id' => $pemesanan->id,
        'user_id' => $this->customer->id,
        'tanggal_kembali' => now()->toDateString(),
        'hari_terlambat' => 1,
        'total_denda' => 25000,
    ]);

    $this->dendaBelumBayar = Denda::create([
        'aturan_denda_id' => $aturanTerlambat->id,
        'pemesanan_id' => $pemesanan->id,
        'pengembalian_id' => $pengembalian->id,
        'jenis_denda' => 'keterlambatan',
        'nilai_dasar' => 25000,
        'nilai_tarif_terkait' => 25000,
        'jumlah_denda' => 25000,
        'status' => 'belum_dibayar',
    ]);

    $this->dendaLunas = Denda::create([
        'aturan_denda_id' => $aturanRusakRingan->id,
        'pemesanan_id' => $pemesanan->id,
        'pengembalian_id' => $pengembalian->id,
        'jenis_denda' => 'kerusakan_ringan',
        'nilai_dasar' => 750000,
        'nilai_tarif_terkait' => 25,
        'jumlah_denda' => 187500,
        'status' => 'lunas',
    ]);
});

it('redirects guest and forbids non-admin from accessing denda page', function () {
    $this->get('/admin/denda')->assertRedirect('/login');

    $this->actingAs($this->customer)
        ->get('/admin/denda')
        ->assertForbidden();
});

it('displays denda page with status filter and search', function () {
    $this->actingAs($this->admin)
        ->get('/admin/denda?status=belum_dibayar&search=keterlambatan')
        ->assertOk()
        ->assertSee('keterlambatan')
        ->assertDontSee('kerusakan_ringan');
});

it('returns json table payload with summary when refresh flag is sent', function () {
    $this->actingAs($this->admin)
        ->getJson('/admin/denda/tabel?segarkan=1')
        ->assertOk()
        ->assertJsonStructure(['html', 'url', 'ringkasan']);
});