<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::create([
        'name' => 'Ailsa Customer',
        'email' => 'ailsa.customer@example.test',
        'password' => 'SecretPass123!',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);
});

it('displays profile form and updates profile data while resetting email verification on change', function () {
    $this->user->forceFill(['email_verified_at' => now()])->save();

    $this->actingAs($this->user)
        ->get('/profile')
        ->assertOk()
        ->assertViewIs('customer.profile');

    $this->actingAs($this->user)
        ->patch('/profile', [
            'name' => 'Ailsa Updated',
            'email' => 'ailsa.baru@example.test',
        ])
        ->assertRedirect('/profile');

    $this->user->refresh();
    expect($this->user->name)->toBe('Ailsa Updated')
        ->and($this->user->email)->toBe('ailsa.baru@example.test')
        ->and($this->user->email_verified_at)->toBeNull();
});

it('deactivates account instead of deleting when password matches and logs user out', function () {
    $this->actingAs($this->user)
        ->delete('/profile', [
            'password' => 'SecretPass123!',
        ])
        ->assertRedirect('/');

    $this->assertGuest();
    expect($this->user->fresh()->status_akun)->toBe('nonaktif')
        ->and(Hash::check('SecretPass123!', $this->user->fresh()->password))->toBeTrue();
});