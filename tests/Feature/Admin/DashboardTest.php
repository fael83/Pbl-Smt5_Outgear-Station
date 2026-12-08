<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();

    $this->admin = User::create([
        'name' => 'Rafael Admin',
        'email' => 'admin-dsb@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $this->customer = User::create([
        'name' => 'Sahda Customer',
        'email' => 'customer-dsb@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $kategori = Kategori::create(['nama' => 'Tenda']);
    Alat::create([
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

it('displays operational dashboard for admin and refreshes cache or ajax data', function () {
    $pemesanan = Pemesanan::create([
        'kode_pemesanan' => 'ORD-20261208-DSB1',
        'user_id' => $this->customer->id,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDays(2)->toDateString(),
        'total_biaya' => 150000,
        'jumlah_dp' => 75000,
        'status' => 'menunggu_pembayaran',
    ]);

    Pembayaran::create([
        'pemesanan_id' => $pemesanan->id,
        'transaction_id' => 'ORD-20261208-DSB1-DP',
        'jenis_pembayaran' => 'dp',
        'metode_pembayaran' => 'qris',
        'jumlah' => 75000,
        'status_transaksi' => 'pending',
    ]);

    $this->actingAs($this->admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Dashboard Operasional')
        ->assertSee('ORD-20261208-DSB1');

    Cache::put('admin:dashboard:data', ['cached' => true], now()->addSeconds(30));
    $this->actingAs($this->admin)
        ->get('/admin?segarkan=1')
        ->assertRedirect(route('admin.dashboard'));
    expect(Cache::has('admin:dashboard:data'))->toBeFalse();

    $dataUrl = Route::has('admin.dashboard.data') ? route('admin.dashboard.data') : '/admin/data';
    $this->actingAs($this->admin)
        ->getJson($dataUrl)
        ->assertOk()
        ->assertJsonStructure(['html', 'perlu_verifikasi']);
});

it('redirects guest to login and forbids non-admin from admin dashboard', function () {
    $this->get('/admin')->assertRedirect('/login');

    $this->actingAs($this->customer)
        ->get('/admin')
        ->assertForbidden();
});