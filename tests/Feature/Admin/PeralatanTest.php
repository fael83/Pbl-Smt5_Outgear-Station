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
        'email' => 'admin-prl@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $this->customer = User::create([
        'name' => 'Sahda Customer',
        'email' => 'customer-prl@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $this->kategori = Kategori::create(['nama' => 'Carrier & Tas']);

    $this->alat = Alat::create([
        'kategori_id' => $this->kategori->id,
        'nama' => 'Carrier 60L',
        'deskripsi' => 'Sewa Carrier 60L kondisi terawat',
        'tarif_per_hari' => 50000,
        'nilai_pengganti' => 900000,
        'stok_total' => 5,
        'stok_tersedia' => 2,
        'stok_disewa' => 3,
        'stok_rusak' => 0,
    ]);
});

it('displays peralatan page with category and condition filters', function () {
    $this->get('/admin/peralatan')->assertRedirect('/login');
    $this->actingAs($this->customer)->get('/admin/peralatan')->assertForbidden();

    Alat::create([
        'kategori_id' => $this->kategori->id,
        'nama' => 'Kompor Kosong',
        'deskripsi' => 'Stok kosong',
        'tarif_per_hari' => 20000,
        'nilai_pengganti' => 250000,
        'stok_total' => 2,
        'stok_tersedia' => 0,
        'stok_disewa' => 0,
        'stok_rusak' => 0,
    ]);

    $this->actingAs($this->admin)
        ->get("/admin/peralatan?kategori={$this->kategori->id}&kondisi=habis&search=Kompor")
        ->assertOk()
        ->assertSee('Data Peralatan')
        ->assertSee('Kompor Kosong')
        ->assertDontSee('Carrier 60L');
});

it('creates and updates equipment with automatic available stock calculation', function () {
    $this->actingAs($this->admin)
        ->post('/admin/peralatan', [
            'kategori_id' => $this->kategori->id,
            'nama' => 'Kompor Portable',
            'deskripsi' => 'Kompor portable ringan',
            'tarif_per_hari' => 20000,
            'nilai_pengganti' => 250000,
            'stok_total' => 10,
            'stok_rusak' => 2,
        ])
        ->assertRedirect(route('admin.peralatan.index'));

    $this->assertDatabaseHas('alat', [
        'nama' => 'Kompor Portable',
        'stok_total' => 10,
        'stok_rusak' => 2,
        'stok_tersedia' => 8,
    ]);

    $this->actingAs($this->admin)
        ->put("/admin/peralatan/{$this->alat->id}", [
            'kategori_id' => $this->kategori->id,
            'nama' => 'Carrier 60L Pro',
            'deskripsi' => 'Update deskripsi carrier',
            'tarif_per_hari' => 55000,
            'nilai_pengganti' => 950000,
            'stok_total' => 8,
            'stok_rusak' => 1,
        ])
        ->assertRedirect(route('admin.peralatan.index'));

    $this->alat->refresh();
    expect($this->alat->stok_disewa)->toBe(3)
        ->and($this->alat->stok_tersedia)->toBe(4);
});

it('prevents deleting equipment used in bookings and deletes unused equipment', function () {
    $pemesanan = Pemesanan::create([
        'kode_pemesanan' => 'ORD-20261208-PRL1',
        'user_id' => $this->customer->id,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDay()->toDateString(),
        'total_biaya' => 100000,
        'jumlah_dp' => 50000,
        'status' => 'selesai',
    ]);

    DetailPemesanan::create([
        'pemesanan_id' => $pemesanan->id,
        'alat_id' => $this->alat->id,
        'jumlah' => 1,
        'tarif_per_hari' => 50000,
        'subtotal' => 100000,
    ]);

    $this->actingAs($this->admin)
        ->delete("/admin/peralatan/{$this->alat->id}")
        ->assertSessionHas('error');

    $this->assertDatabaseHas('alat', ['id' => $this->alat->id]);

    $alatBaru = Alat::create([
        'kategori_id' => $this->kategori->id,
        'nama' => 'Alat Tanpa Booking',
        'tarif_per_hari' => 15000,
        'nilai_pengganti' => 150000,
        'stok_total' => 3,
        'stok_tersedia' => 3,
        'stok_disewa' => 0,
        'stok_rusak' => 0,
    ]);

    $this->actingAs($this->admin)
        ->delete("/admin/peralatan/{$alatBaru->id}")
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('alat', ['id' => $alatBaru->id]);
});