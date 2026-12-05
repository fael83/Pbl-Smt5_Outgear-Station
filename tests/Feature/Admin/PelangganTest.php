<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Rafael',
        'email' => 'admin-pelanggan@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);
});

it('displays customer management page with summary cards and customer list for admin', function () {
    $customer = User::create([
        'name' => 'Pelanggan Uji',
        'email' => 'pelanggan-uji@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'no_telepon' => '085632145889',
        'status_akun' => 'aktif',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.pelanggan'))
        ->assertOk()
        ->assertSee('Data Pelanggan')
        ->assertSee('Tambah Pelanggan')
        ->assertSee('Total Pelanggan')
        ->assertSee('Akun Aktif')
        ->assertSee('Akun Nonaktif')
        ->assertSee('Pelanggan Baru')
        ->assertSee('Pelanggan Uji')
        ->assertSee('pelanggan-uji@example.test');
});

it('allows admin to create a new customer account with valid data', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.pelanggan.store'), [
            'name' => 'Pelanggan Baru',
            'email' => 'pelanggan-baru@example.test',
            'no_telepon' => '081234567890',
            'password' => 'OutgearTest123!',
            'password_confirmation' => 'OutgearTest123!',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', [
        'name' => 'Pelanggan Baru',
        'email' => 'pelanggan-baru@example.test',
        'role' => Role::Customer->value,
    ]);

    $created = User::where('email', 'pelanggan-baru@example.test')->first();
    expect(Hash::check('OutgearTest123!', $created->password))->toBeTrue();
});

it('rejects creating a customer when required fields or password confirmation are invalid', function () {
    $this->actingAs($this->admin)
        ->post(route('admin.pelanggan.store'), [
            'name' => '',
            'email' => 'bukan-email',
            'password' => 'OutgearTest123!',
            'password_confirmation' => 'BedaPassword123!',
        ])
        ->assertSessionHasErrors(['name', 'email', 'password']);
});

it('allows admin to update customer data', function () {
    $customer = User::create([
        'name' => 'Nama Lama',
        'email' => 'edit-pelanggan@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'no_telepon' => '081111111111',
        'status_akun' => 'aktif',
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.pelanggan.update', $customer->id), [
            'name' => 'Nama Diperbarui',
            'email' => 'edit-pelanggan@example.test',
            'no_telepon' => '082222222222',
            'status_akun' => 'aktif',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', [
        'id' => $customer->id,
        'name' => 'Nama Diperbarui',
        'no_telepon' => '082222222222',
    ]);
});

it('allows admin to delete a customer account', function () {
    $customer = User::create([
        'name' => 'Hapus Pelanggan',
        'email' => 'hapus-pelanggan@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $this->actingAs($this->admin)
        ->delete(route('admin.pelanggan.destroy', $customer->id))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('users', [
        'id' => $customer->id,
    ]);
});