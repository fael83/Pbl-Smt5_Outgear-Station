<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function createOwnerStaffTester(): User
{
    return User::create([
        'name' => 'Owner Staff',
        'email' => 'owner-staff@example.test',
        'no_telepon' => '081234567893',
        'password' => 'OutgearTest123!',
        'role' => Role::Owner,
        'status_akun' => 'aktif',
    ]);
}

// TC-OWN-07 - Tambah akun Staff baru oleh Owner (Valid)
it('allows owner to create a new staff account with valid data', function () {
    $owner = createOwnerStaffTester();

    $response = $this->actingAs($owner)->post('/owner/kelola-staff', [
        'name' => 'Staff Baru',
        'email' => 'staffbaru@example.test',
        'no_telepon' => '081234567894',
        'role' => 'petugas',
        'password' => 'Password123!',
    ]);

    $response->assertRedirect('/owner/kelola-staff');
    $response->assertSessionHas('success');

    $staff = User::where('email', 'staffbaru@example.test')->first();
    expect($staff)->not->toBeNull();
    expect($staff->role)->toBe(Role::Petugas);
    expect(Hash::check('Password123!', $staff->password))->toBeTrue();
});

// TC-OWN-08 - Tolak penambahan Staff jika email duplikat atau password pendek
it('rejects staff creation with duplicate email or short password', function () {
    $owner = createOwnerStaffTester();

    $response = $this->actingAs($owner)->post('/owner/kelola-staff', [
        'name' => 'Staff Duplikat',
        'email' => 'owner-staff@example.test',
        'no_telepon' => '081234567895',
        'role' => 'admin',
        'password' => '12345',
    ]);

    $response->assertSessionHasErrors(['email', 'password']);
});

// TC-OWN-09 - Edit dan Hapus akun Staff oleh Owner
it('allows owner to update and delete a staff account', function () {
    $owner = createOwnerStaffTester();

    $staff = User::create([
        'name' => 'Staff Lama',
        'email' => 'stafflama@example.test',
        'no_telepon' => '081234567896',
        'password' => 'Password123!',
        'role' => Role::Petugas,
        'status_akun' => 'aktif',
    ]);

    $updateResponse = $this->actingAs($owner)->put('/owner/kelola-staff/' . $staff->id, [
        'name' => 'Staff Updated',
        'email' => 'stafflama@example.test',
        'no_telepon' => '081234567897',
        'role' => 'admin',
    ]);

    $updateResponse->assertRedirect('/owner/kelola-staff');
    expect($staff->fresh()->name)->toBe('Staff Updated');
    expect($staff->fresh()->role)->toBe(Role::Admin);

    $deleteResponse = $this->actingAs($owner)->delete('/owner/kelola-staff/' . $staff->id);
    $deleteResponse->assertRedirect('/owner/kelola-staff');
    expect(User::find($staff->id))->toBeNull();
});

// TC-OWN-12 - Update Profil Owner melalui rute /owner/profil
it('allows owner to update profile via owner profile route', function () {
    $owner = createOwnerStaffTester();

    $response = $this->actingAs($owner)->put('/owner/profil', [
        'name' => 'Owner Baru',
        'no_telepon' => '081234567899',
    ]);

    $response->assertSessionHasNoErrors();
    expect($owner->fresh()->name)->toBe('Owner Baru');
});

// TC-OWN-13 - Ubah Kata Sandi Owner melalui rute /owner/profil/password
it('allows owner to update password via owner profile password route', function () {
    $owner = createOwnerStaffTester();

    $response = $this->actingAs($owner)->put('/owner/profil/password', [
        'current_password' => 'OutgearTest123!',
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ]);

    $response->assertSessionHasNoErrors();
    expect(Hash::check('NewPassword123!', $owner->fresh()->password))->toBeTrue();
});