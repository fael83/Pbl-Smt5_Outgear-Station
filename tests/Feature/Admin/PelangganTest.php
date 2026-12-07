<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function createPelangganAdmin(): User
{
    return User::create([
        'name' => 'Rafael',
        'email' => 'admin-pelanggan@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);
}

it('displays customer management page with summary cards and customer list for admin', function () {
    $admin = createPelangganAdmin();

    User::create([
        'name' => 'Pelanggan Uji',
        'email' => 'pelanggan-uji@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'no_telepon' => '085632145889',
        'status_akun' => 'aktif',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.pelanggan'))
        ->assertOk()
        ->assertSee('Data Pelanggan')
        ->assertSee('Tambah Pelanggan')
        ->assertSee('Total Pelanggan')
        ->assertSee('Akun Aktif')
        ->assertSee('Akun Nonaktif')
        ->assertSee('Pelanggan Baru')
        ->assertSee('Pelanggan Uji')
        ->assertSee('Edit')
        ->assertSee('name="status_akun"', false)
        ->assertDontSee('Hapus')
        ->assertSee('pelanggan-uji@example.test');
});

it('allows admin to create a new customer account with valid data', function () {
    $this->actingAs(createPelangganAdmin())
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
    $this->actingAs(createPelangganAdmin())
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

    $pesanBerhasil = 'Data pelanggan "Nama Diperbarui" berhasil diperbarui.';

    $response = $this->actingAs(createPelangganAdmin())
        ->followingRedirects()
        ->put(route('admin.pelanggan.update', $customer->getKey()), [
            'name' => 'Nama Diperbarui',
            'email' => 'edit-pelanggan@example.test',
            'no_telepon' => '082222222222',
            'status_akun' => 'nonaktif',
        ]);

    $response->assertOk()
        ->assertSee($pesanBerhasil)
        ->assertDontSee('✅', false);
    $teksHalaman = html_entity_decode(strip_tags($response->getContent()));
    expect(substr_count($teksHalaman, $pesanBerhasil))->toBe(1);

    $this->assertDatabaseHas('users', [
        'id' => $customer->getKey(),
        'name' => 'Nama Diperbarui',
        'no_telepon' => '082222222222',
        'status_akun' => 'nonaktif',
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

    $this->actingAs(createPelangganAdmin())
        ->delete(route('admin.pelanggan.destroy', $customer->getKey()))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('users', [
        'id' => $customer->getKey(),
    ]);
});
