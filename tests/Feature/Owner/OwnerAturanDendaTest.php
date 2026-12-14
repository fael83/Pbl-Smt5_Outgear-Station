<?php

use App\Enums\Role;
use App\Models\AturanDenda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function seedOwnerAndAturanDenda(): array
{
    $owner = User::create([
        'name' => 'Owner Denda',
        'email' => 'owner-denda@example.test',
        'no_telepon' => '081234567892',
        'password' => 'OutgearTest123!',
        'role' => Role::Owner,
        'status_akun' => 'aktif',
    ]);

    $aturan = AturanDenda::create([
        'jenis_denda' => 'keterlambatan',
        'perhitungan_denda' => 'per_hari',
        'nilai_denda' => 15000,
        'user_id' => $owner->id,
    ]);

    return [$owner, $aturan];
}

// TC-OWN-05 - Update Aturan Denda dengan data valid
it('updates fine rule successfully with valid data', function () {
    [$owner, $aturan] = seedOwnerAndAturanDenda();

    $response = $this->actingAs($owner)->put('/owner/aturan-denda/' . $aturan->id, [
        'jenis_denda' => 'keterlambatan',
        'perhitungan_denda' => 'per_hari',
        'nilai_denda' => 25000,
    ]);

    $response->assertRedirect('/owner/aturan-denda');
    $response->assertSessionHas('success');

    $aturan->refresh();
    expect((float) $aturan->nilai_denda)->toBe(25000.0);
});

// TC-OWN-06 - Tolak update Aturan Denda dengan nilai tidak valid
it('rejects fine rule update with invalid or negative values', function () {
    [$owner, $aturan] = seedOwnerAndAturanDenda();

    $response = $this->actingAs($owner)->put('/owner/aturan-denda/' . $aturan->id, [
        'jenis_denda' => '',
        'perhitungan_denda' => '',
        'nilai_denda' => -100,
    ]);

    $response->assertSessionHasErrors(['jenis_denda', 'perhitungan_denda', 'nilai_denda']);
});