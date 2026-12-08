<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Rafael Admin',
        'email' => 'admin-profil@example.test',
        'no_telepon' => '081234567890',
        'password' => 'OldPass123!',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $this->petugas = User::create([
        'name' => 'Budi Petugas',
        'email' => 'petugas-profil@example.test',
        'password' => 'password',
        'role' => Role::Petugas,
        'status_akun' => 'aktif',
    ]);
});

it('displays admin profile page and forbids petugas from accessing admin profile route', function () {
    $this->actingAs($this->admin)
        ->get('/admin/profile')
        ->assertOk()
        ->assertSee('Rafael Admin');

    $this->actingAs($this->petugas)
        ->get('/admin/profile')
        ->assertForbidden();
});

it('updates admin profile data and resets email verification when email changes', function () {
    $this->admin->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($this->admin)
        ->put('/admin/profile', [
            'name' => 'Rafael Baru',
            'email' => 'rafael.baru@example.test',
            'no_telepon' => '085699998888',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->admin->refresh();
    expect($this->admin->name)->toBe('Rafael Baru')
        ->and($this->admin->email)->toBe('rafael.baru@example.test')
        ->and($this->admin->email_verified_at)->toBeNull();
});

it('updates password when current password matches and rejects wrong current password', function () {
    $this->actingAs($this->admin)
        ->put('/admin/profile/sandi', [
            'sandi_saat_ini' => 'SalahSandi!',
            'sandi_baru' => 'NewPass123!',
            'sandi_baru_confirmation' => 'NewPass123!',
        ])
        ->assertSessionHasErrors('sandi_saat_ini', null, 'sandi');

    $this->actingAs($this->admin)
        ->put('/admin/profile/sandi', [
            'sandi_saat_ini' => 'OldPass123!',
            'sandi_baru' => 'NewPass123!',
            'sandi_baru_confirmation' => 'NewPass123!',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(Hash::check('NewPass123!', $this->admin->fresh()->password))->toBeTrue();
});