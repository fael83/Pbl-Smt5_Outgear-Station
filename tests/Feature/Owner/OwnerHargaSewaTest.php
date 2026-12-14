<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function seedOwnerAndAlat(): array
{
    $owner = User::create([
        'name' => 'Owner Harga',
        'email' => 'owner-harga@example.test',
        'no_telepon' => '081234567891',
        'password' => 'OutgearTest123!',
        'role' => Role::Owner,
        'status_akun' => 'aktif',
    ]);

    $kategori = Kategori::create([
        'nama' => 'Tenda Camping',
        'deskripsi' => 'Kategori tenda outdoor',
    ]);

    $alat = Alat::create([
        'kategori_id' => $kategori->id,
        'nama' => 'Tenda Dome 4 Orang',
        'tarif_per_hari' => 50000,
        'nilai_pengganti' => 400000,
        'stok_total' => 5,
        'stok_tersedia' => 5,
    ]);

    return [$owner, $kategori, $alat];
}

// TC-OWN-02 - Akses halaman Harga Sewa dan filter kategori
it('displays rental price list and filters by category for owner', function () {
    [$owner, $kategori, $alat] = seedOwnerAndAlat();

    $response = $this->actingAs($owner)->get('/owner/harga-sewa?kategori_id=' . $kategori->id);

    $response->assertStatus(200);
    $response->assertViewIs('owner.harga-sewa');
    $response->assertSee('Tenda Dome 4 Orang');
});

// TC-OWN-03 - Update Harga Sewa dengan data valid
it('updates rental tariff and replacement value with valid data', function () {
    [$owner, $kategori, $alat] = seedOwnerAndAlat();

    $response = $this->actingAs($owner)->put('/owner/harga-sewa/' . $alat->id, [
        'tarif_sewa' => 75000,
        'nilai_pengganti' => 500000,
    ]);

    $response->assertRedirect('/owner/harga-sewa');
    $response->assertSessionHas('success');

    $alat->refresh();
    expect((float) $alat->tarif_per_hari)->toBe(75000.0);
    expect((float) $alat->nilai_pengganti)->toBe(500000.0);
});

// TC-OWN-04 - Tolak update Harga Sewa dengan nilai negatif atau kosong
it('rejects rental price update when values are negative or empty', function () {
    [$owner, $kategori, $alat] = seedOwnerAndAlat();

    $response = $this->actingAs($owner)->put('/owner/harga-sewa/' . $alat->id, [
        'tarif_sewa' => -5000,
        'nilai_pengganti' => '',
    ]);

    $response->assertSessionHasErrors(['tarif_sewa', 'nilai_pengganti']);
});