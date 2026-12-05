<?php

use App\Enums\Role;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::forget('admin:dashboard:data');

    $this->admin = User::create([
        'name' => 'Rafael',
        'email' => 'admin-dash@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $this->customer = User::create([
        'name' => 'Sahda Uji',
        'email' => 'customer-dash@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);
});

afterEach(function () {
    Cache::forget('admin:dashboard:data');
});

it('displays operational dashboard header and sidebar navigation menus', function () {
    $this->travelTo(now()->setDate(2026, 12, 5)->setTime(10, 0));

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Operasional')
        ->assertSee('OutGear Station')
        ->assertSee('Data Pelanggan')
        ->assertSee('Data Peralatan')
        ->assertSee('Data Booking')
        ->assertSee('Pembayaran')
        ->assertSee('Daftar Denda')
        ->assertSee('Laporan');
});

it('displays the four summary metric cards on admin dashboard', function () {
    $this->travelTo(now()->setDate(2026, 12, 5)->setTime(10, 0));

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Booking Aktif')
        ->assertSee('Perlu Verifikasi')
        ->assertSee('Pendapatan Bulan Ini')
        ->assertSee('Stok Alat Kritis');
});

it('displays recent booking activity data and navigation links', function () {
    $this->travelTo(now()->setDate(2026, 12, 5)->setTime(10, 0));

    Pemesanan::create([
        'kode_pemesanan' => 'ORD-20261205-TEST01',
        'user_id' => $this->customer->id,
        'tanggal_mulai' => '2026-12-05',
        'tanggal_selesai' => '2026-12-06',
        'total_biaya' => 150000,
        'jumlah_dp' => 75000,
        'status' => 'berlangsung',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Aktivitas Booking Terbaru')
        ->assertSee('Sahda Uji')
        ->assertSee('ORD-20261205-TEST01')
        ->assertSee('/admin/pemesanan')
        ->assertSee('Semua');
});

it('calculates current month revenue and excludes other months or pending payments', function () {
    $this->travelTo(now()->setDate(2026, 12, 5)->setTime(10, 0));

    $pemesanan = Pemesanan::create([
        'kode_pemesanan' => 'ORD-REV-001',
        'user_id' => $this->customer->id,
        'tanggal_mulai' => '2026-12-05',
        'tanggal_selesai' => '2026-12-07',
        'total_biaya' => 500000,
        'jumlah_dp' => 250000,
        'status' => 'dikonfirmasi',
    ]);

    Pembayaran::create([
        'pemesanan_id' => $pemesanan->id,
        'jenis_pembayaran' => 'dp',
        'metode_pembayaran' => 'qris',
        'jumlah' => 250000,
        'status_transaksi' => 'berhasil',
        'waktu_bayar' => '2026-12-03 14:00:00',
    ]);

    Pembayaran::create([
        'pemesanan_id' => $pemesanan->id,
        'jenis_pembayaran' => 'dp',
        'metode_pembayaran' => 'qris',
        'jumlah' => 90000,
        'status_transaksi' => 'berhasil',
        'waktu_bayar' => '2026-11-28 18:00:00',
    ]);

    Pembayaran::create([
        'pemesanan_id' => $pemesanan->id,
        'jenis_pembayaran' => 'pelunasan',
        'metode_pembayaran' => 'qris',
        'jumlah' => 120000,
        'status_transaksi' => 'pending',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Pendapatan Bulan Ini')
        ->assertSee('250.000')
        ->assertSee('1 transaksi berhasil');
});

it('displays payment verification panel and equipment inventory status panel', function () {
    $this->travelTo(now()->setDate(2026, 12, 5)->setTime(10, 0));

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Kelola Semua')
        ->assertSee('Status Inventaris Alat')
        ->assertSee('/admin/peralatan');
});