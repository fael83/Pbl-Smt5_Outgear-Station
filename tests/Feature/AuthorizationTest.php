
<?php

use App\Enums\Role;
use App\Models\User;

// Customer tidak boleh mengakses dashboard Admin
it('denies customer access to admin dashboard', function () {
    $customer = User::create([
        'name' => 'Customer Testing',
        'email' => 'customer-auth@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $this->actingAs($customer)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

// Petugas tidak boleh mengakses dashboard Owner
it('denies petugas access to owner dashboard', function () {
    $petugas = User::create([
        'name' => 'Petugas Testing',
        'email' => 'petugas-auth@example.test',
        'password' => 'password',
        'role' => Role::Petugas,
        'status_akun' => 'aktif',
    ]);

    $this->actingAs($petugas)
        ->get(route('owner.dashboard'))
        ->assertForbidden();
});

// Admin boleh mengakses dashboard Admin
it('allows admin to access admin dashboard', function () {
    $admin = User::create([
        'name' => 'Admin Testing',
        'email' => 'admin-auth@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();
});
