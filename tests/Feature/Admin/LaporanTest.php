<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Rafael Admin',
        'email' => 'admin-laporan@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $this->customer = User::create([
        'name' => 'Sahda Pelanggan',
        'email' => 'customer-laporan@example.test',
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

    $this->pemesanan = Pemesanan::create([
        'kode_pemesanan' => 'ORD-20261208-LPR1',
        'user_id' => $this->customer->id,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDay()->toDateString(),
        'total_biaya' => 100000,
        'jumlah_dp' => 100000,
        'status' => 'selesai',
    ]);

    Pembayaran::create([
        'pemesanan_id' => $this->pemesanan->id,
        'transaction_id' => 'TRX-LPR-001',
        'jenis_pembayaran' => 'dp',
        'metode_pembayaran' => 'qris',
        'jumlah' => 100000,
        'status_transaksi' => 'berhasil',
        'waktu_bayar' => now(),
    ]);
});

it('redirects guest and forbids non-admin from accessing laporan page', function () {
    $this->get('/admin/laporan')->assertRedirect('/login');

    $this->actingAs($this->customer)
        ->get('/admin/laporan')
        ->assertForbidden();
});

it('displays laporan page across tabs and returns json table payload', function () {
    $this->actingAs($this->admin)
        ->get('/admin/laporan?tipe=pendapatan')
        ->assertOk();

    $this->actingAs($this->admin)
        ->get('/admin/laporan?tipe=penyewaan&search=LPR1')
        ->assertOk()
        ->assertSee('ORD-20261208-LPR1');

    $this->actingAs($this->admin)
        ->getJson('/admin/laporan/tabel?tipe=pendapatan&ringkasan=1')
        ->assertOk()
        ->assertJsonStructure(['html', 'url', 'ringkasan']);
});

it('exports laporan as csv file', function () {
    $this->actingAs($this->admin)
        ->get('/admin/laporan/export-excel?tipe=penyewaan')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});