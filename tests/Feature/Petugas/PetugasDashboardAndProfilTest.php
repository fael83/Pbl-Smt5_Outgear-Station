<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function createPetugasUser(string $email = 'petugas@example.test'): User
{
    return User::create([
        'name' => 'Petugas Gudang',
        'email' => $email,
        'no_telepon' => '081234567801',
        'password' => 'OutgearTest123!',
        'role' => Role::Petugas,
        'status_akun' => 'aktif',
    ]);
}

// TC-PTG-01 - Akses halaman Dashboard Petugas
it('allows petugas to access petugas dashboard', function () {
    $petugas = createPetugasUser();

    $response = $this->actingAs($petugas)->get('/petugas/dashboard');

    $response->assertStatus(200);
    $response->assertViewIs('petugas.dashboard');
    $response->assertViewHas(['ambilHariIni', 'kembaliHariIni', 'alatRusak', 'ringkasan']);
});

// TC-PTG-02 - Akses halaman Profil Petugas
it('allows petugas to access profile page', function () {
    $petugas = createPetugasUser();

    $response = $this->actingAs($petugas)->get('/petugas/profile');

    $response->assertStatus(200);
    $response->assertViewIs('petugas.profile');
});

// TC-PTG-03 - Update Profil dan Kata Sandi Petugas (Valid)
it('allows petugas to update profile and password with valid data', function () {
    $petugas = createPetugasUser();

    $response = $this->actingAs($petugas)->put('/petugas/profile', [
        'name' => 'Petugas Updated',
        'email' => 'petugas@example.test',
        'no_telepon' => '081299998888',
        'password' => 'NewPass123!',
        'password_confirmation' => 'NewPass123!',
    ]);

    $response->assertSessionHasNoErrors();
    $response->assertSessionHas('success');

    $petugas->refresh();
    expect($petugas->name)->toBe('Petugas Updated');
    expect($petugas->no_telepon)->toBe('081299998888');
    expect(Hash::check('NewPass123!', $petugas->password))->toBeTrue();
});

// TC-PTG-04 - Tolak Update Profil Petugas jika konfirmasi password tidak cocok
it('rejects petugas profile update when password confirmation does not match', function () {
    $petugas = createPetugasUser();

    $response = $this->actingAs($petugas)->put('/petugas/profile', [
        'name' => 'Petugas Gagal',
        'email' => 'petugas@example.test',
        'password' => 'NewPass123!',
        'password_confirmation' => 'SalahPass123!',
    ]);

    $response->assertSessionHasErrors(['password']);
});