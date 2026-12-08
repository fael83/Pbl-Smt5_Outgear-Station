<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\DetailPemesanan;
use App\Models\Kategori;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();

    $this->admin = User::create([
        'name' => 'Rafael Admin',
        'email' => 'admin-booking@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $this->customer = User::create([
        'name' => 'Sahda Pelanggan',
        'email' => 'customer-booking@example.test',
        'no_telepon' => '085632145889',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $kategori = Kategori::create(['nama' => 'Tenda']);
    $this->alat = Alat::create([
        'kategori_id' => $kategori->id,
        'nama' => 'Tenda Dome 4P',
        'tarif_per_hari' => 50000,
        'nilai_pengganti' => 750000,
        'stok_total' => 10,
        'stok_tersedia' => 8,
        'stok_disewa' => 2,
        'stok_rusak' => 0,
    ]);
});

it('redirects guest and forbids non-admin from accessing booking page', function () {
    $this->get('/admin/pemesanan')->assertRedirect('/login');

    $this->actingAs($this->customer)
        ->get('/admin/pemesanan')
        ->assertForbidden();
});

it('displays booking list with status filter, search, and statistics', function () {
    $bookingMenunggu = Pemesanan::create([
        'kode_pemesanan' => 'ORD-20261208-BKG1',
        'user_id' => $this->customer->id,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDays(2)->toDateString(),
        'total_biaya' => 150000,
        'jumlah_dp' => 75000,
        'status' => 'menunggu_pembayaran',
    ]);

    DetailPemesanan::create([
        'pemesanan_id' => $bookingMenunggu->id,
        'alat_id' => $this->alat->id,
        'jumlah' => 1,
        'tarif_per_hari' => 50000,
        'subtotal' => 150000,
    ]);

    Pemesanan::create([
        'kode_pemesanan' => 'ORD-20261208-BKG2',
        'user_id' => $this->customer->id,
        'tanggal_mulai' => now()->subDays(5)->toDateString(),
        'tanggal_selesai' => now()->subDays(3)->toDateString(),
        'total_biaya' => 100000,
        'jumlah_dp' => 100000,
        'status' => 'selesai',
    ]);

    $this->actingAs($this->admin)
        ->get('/admin/pemesanan?status=menunggu_pembayaran&search=BKG1')
        ->assertOk()
        ->assertSee('ORD-20261208-BKG1')
        ->assertDontSee('ORD-20261208-BKG2');
});

it('returns partial html and target url from booking table json endpoint', function () {
    $this->actingAs($this->admin)
        ->getJson('/admin/pemesanan/tabel?status=menunggu_pembayaran')
        ->assertOk()
        ->assertJsonStructure(['html', 'url']);
});