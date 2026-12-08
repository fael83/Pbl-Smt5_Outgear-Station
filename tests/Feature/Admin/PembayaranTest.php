<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Rafael Admin',
        'email' => 'admin-bayar@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $this->customer = User::create([
        'name' => 'Sahda Pelanggan',
        'email' => 'customer-bayar@example.test',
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

    $this->pemesanan = Pemesanan::create([
        'kode_pemesanan' => 'ORD-20261208-BYR1',
        'user_id' => $this->customer->id,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDay()->toDateString(),
        'total_biaya' => 100000,
        'jumlah_dp' => 50000,
        'status' => 'menunggu_pembayaran',
    ]);

    $this->pembayaranDp = Pembayaran::create([
        'pemesanan_id' => $this->pemesanan->id,
        'transaction_id' => 'ORD-20261208-BYR1-DP',
        'jenis_pembayaran' => 'dp',
        'metode_pembayaran' => 'qris',
        'jumlah' => 50000,
        'status_transaksi' => 'pending',
    ]);
});

it('displays pembayaran page and verifies or rejects dp payment', function () {
    $this->actingAs($this->admin)
        ->get('/admin/pembayaran')
        ->assertOk();

    $this->actingAs($this->admin)
    ->patchJson("/admin/pembayaran/{$this->pembayaranDp->id}/verifikasi", [
        'cara' => 'tunai',
    ])
    ->assertOk()
    ->assertJsonStructure(['message', 'dp', 'pelunasan']);

expect($this->pembayaranDp->fresh()->status_transaksi)->toBe('berhasil');

$pembayaranTolak = Pembayaran::create([
    'pemesanan_id' => $this->pemesanan->id,
    'transaction_id' => 'ORD-20261208-BYR1-TOLAK',
    'jenis_pembayaran' => 'dp',
    'metode_pembayaran' => 'qris',
    'jumlah' => 50000,
    'status_transaksi' => 'pending',
]);

$this->actingAs($this->admin)
    ->patchJson("/admin/pembayaran/{$pembayaranTolak->id}/tolak")
    ->assertOk();

expect($pembayaranTolak->fresh()->status_transaksi)->toBe('gagal');
});

it('rejects settlement payment before return and processes cash settlement after return', function () {
    $this->actingAs($this->admin)
        ->postJson("/admin/pembayaran/pelunasan/{$this->pemesanan->id}", [
            'cara' => 'tunai',
        ])
        ->assertStatus(422);

    $this->pemesanan->update(['status' => 'berlangsung']);
    Pengembalian::create([
        'pemesanan_id' => $this->pemesanan->id,
        'user_id' => $this->customer->id,
        'tanggal_kembali' => now()->toDateString(),
        'hari_terlambat' => 0,
        'total_denda' => 0,
    ]);

    $this->actingAs($this->admin)
        ->postJson("/admin/pembayaran/pelunasan/{$this->pemesanan->id}", [
            'cara' => 'tunai',
        ])
        ->assertOk()
        ->assertJsonStructure(['message', 'dp', 'pelunasan']);
});