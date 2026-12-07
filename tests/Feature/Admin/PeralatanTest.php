<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();

    $this->admin = User::create([
        'name' => 'Rafael',
        'email' => 'admin-peralatan@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $this->kategori = Kategori::create([
        'nama' => 'Tenda',
    ]);
});

it('displays equipment management page with summary cards and equipment list for admin', function () {
    Alat::create([
        'kategori_id' => $this->kategori->id,
        'nama' => 'Tenda Dome Uji',
        'tarif_per_hari' => 45000,
        'nilai_pengganti' => 600000,
        'stok_total' => 8,
        'stok_tersedia' => 8,
        'stok_disewa' => 0,
        'stok_rusak' => 0,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.peralatan.index'))
        ->assertOk()
        ->assertSee('Data Peralatan')
        ->assertSee('Tambah Peralatan')
        ->assertSee('name="stok_rusak"', false)
        ->assertSee('Stok siap sewa setelah disimpan')
        ->assertSee('Tenda Dome Uji');
});

it('allows admin to create new equipment with valid data', function () {
    $this->actingAs($this->admin)
        ->post('/admin/peralatan', [
            'kategori_id' => $this->kategori->id,
            'nama' => 'Carrier 60L Uji',
            'tarif_per_hari' => 50000,
            'nilai_pengganti' => 900000,
            'stok_total' => 5,
            'stok_rusak' => 0,
            'deskripsi' => 'Sewa Carrier 60L kondisi terawat.',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('alat', [
        'nama' => 'Carrier 60L Uji',
        'tarif_per_hari' => 50000,
        'nilai_pengganti' => 900000,
        'stok_total' => 5,
        'stok_tersedia' => 5,
        'stok_disewa' => 0,
        'stok_rusak' => 0,
    ]);
});

it('rejects creating equipment when required fields or numeric values are invalid', function () {
    $this->actingAs($this->admin)
        ->post('/admin/peralatan', [
            'kategori_id' => '',
            'nama' => '',
            'tarif_per_hari' => -10000,
            'nilai_pengganti' => -50000,
            'stok_total' => 0,
        ])
        ->assertSessionHasErrors([
            'nama',
            'kategori_id',
            'tarif_per_hari',
            'nilai_pengganti',
        ]);
});

it('allows admin to update existing equipment data', function () {
    $alat = Alat::create([
        'kategori_id' => $this->kategori->id,
        'nama' => 'Flysheet Lama',
        'tarif_per_hari' => 30000,
        'nilai_pengganti' => 400000,
        'stok_total' => 6,
        'stok_tersedia' => 6,
        'stok_disewa' => 0,
        'stok_rusak' => 0,
    ]);

    $this->actingAs($this->admin)
        ->put("/admin/peralatan/{$alat->id}", [
            'kategori_id' => $this->kategori->id,
            'nama' => 'Flysheet 3x4 Uji',
            'tarif_per_hari' => 35000,
            'nilai_pengganti' => 450000,
            'stok_total' => 10,
            'stok_rusak' => 0,
            'deskripsi' => 'Sewa Flysheet 3x4 dengan kondisi terawat dan siap pakai.',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('alat', [
        'id' => $alat->id,
        'nama' => 'Flysheet 3x4 Uji',
        'tarif_per_hari' => 35000,
        'nilai_pengganti' => 450000,
        'stok_total' => 10,
        'stok_tersedia' => 10,
    ]);
});

it('moves recovered damaged units into available stock when editing equipment', function () {
    $alat = Alat::create([
        'kategori_id' => $this->kategori->id,
        'nama' => 'Tenda Perlu Perbaikan',
        'tarif_per_hari' => 45000,
        'nilai_pengganti' => 600000,
        'stok_total' => 10,
        'stok_tersedia' => 5,
        'stok_disewa' => 2,
        'stok_rusak' => 3,
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.peralatan.update', $alat), [
            'kategori_id' => $this->kategori->id,
            'nama' => 'Tenda Perlu Perbaikan',
            'tarif_per_hari' => 45000,
            'nilai_pengganti' => 600000,
            'stok_total' => 10,
            'stok_rusak' => 1,
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('alat', [
        'id' => $alat->getKey(),
        'stok_total' => 10,
        'stok_disewa' => 2,
        'stok_rusak' => 1,
        'stok_tersedia' => 7,
    ]);
});

it('allows admin to delete existing equipment data', function () {
    $alat = Alat::create([
        'kategori_id' => $this->kategori->id,
        'nama' => 'Kompor Uji Hapus',
        'tarif_per_hari' => 20000,
        'nilai_pengganti' => 250000,
        'stok_total' => 4,
        'stok_tersedia' => 4,
        'stok_disewa' => 0,
        'stok_rusak' => 0,
    ]);

    $this->actingAs($this->admin)
        ->delete("/admin/peralatan/{$alat->id}")
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('alat', [
        'id' => $alat->id,
    ]);
});
