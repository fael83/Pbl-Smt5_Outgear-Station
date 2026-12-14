<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guest to login and redirects users according to their role', function () {
    $this->get('/dashboard')->assertRedirect('/login');

    $admin = User::create([
        'name' => 'Admin User',
        'email' => 'role-admin@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $customer = User::create([
        'name' => 'Customer User',
        'email' => 'role-customer@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertRedirect(route('admin.dashboard'));

    $this->actingAs($customer)
        ->get('/dashboard')
        ->assertRedirect(route('katalog'));
});