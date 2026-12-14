<?php

use App\Enums\Role;
use App\Models\User;

it('redirects petugas to the petugas dashboard after login', function () {
    $petugas = User::create([
        'name' => 'Petugas Gudang',
        'email' => 'petugas-login@example.test',
        'password' => 'password',
        'role' => Role::Petugas,
        'status_akun' => 'aktif',
    ]);

    $this->post(route('login'), [
        'email' => $petugas->email,
        'password' => 'password',
    ])->assertRedirect(route('petugas.dashboard'));
});


it('redirects admin to the admin dashboard after login', function () {
    $admin = User::create([
        'name' => 'Admin Testing',
        'email' => 'admin-login@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $this->post(route('login'), [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard'));
});

it('redirects owner to the owner dashboard after login', function () {
    $owner = User::create([
        'name' => 'Owner Testing',
        'email' => 'owner-login@example.test',
        'password' => 'password',
        'role' => Role::Owner,
        'status_akun' => 'aktif',
    ]);

    $this->post(route('login'), [
        'email' => $owner->email,
        'password' => 'password',
    ])->assertRedirect(route('owner.dashboard'));
});

it('redirects customer to katalog after login', function () {
    $customer = User::create([
        'name' => 'Customer Testing',
        'email' => 'customer-login@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $this->post(route('login'), [
        'email' => $customer->email,
        'password' => 'password',
    ])->assertRedirect('/katalog');
});

it('rejects login with an incorrect password', function () {
    $user = User::create([
        'name' => 'Petugas Testing',
        'email' => 'wrong-password@example.test',
        'password' => 'password',
        'role' => Role::Petugas,
        'status_akun' => 'aktif',
    ]);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors();

    $this->assertGuest();
});