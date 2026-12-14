<?php

use App\Enums\Role;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();

    $this->admin = User::create([
        'name' => 'Rafael Admin',
        'email' => 'admin-plg@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $this->customer = User::create([
        'name' => 'Sahda Pelanggan',
        'email' => 'sahda-plg@example.test',
        'no_telepon' => '085632145889',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $this->pelangganLain = User::create([
        'name' => 'Pelanggan Nonaktif',
        'email' => 'nonaktif-plg@example.test',
        'no_telepon' => '081234567890',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'nonaktif',
    ]);
});

it('displays pelanggan page with search and status filter', function () {
    $this->get('/admin/pelanggan')->assertRedirect('/login');
    $this->actingAs($this->customer)->get('/admin/pelanggan')->assertForbidden();

    $this->actingAs($this->admin)
        ->get('/admin/pelanggan?status=aktif&search=Sahda')
        ->assertOk()
        ->assertSee('Data Pelanggan')
        ->assertSee('Sahda Pelanggan')
        ->assertDontSee('Pelanggan Nonaktif');
});

it('creates and updates customer profile and account status', function () {
    $this->actingAs($this->admin)
        ->post('/admin/pelanggan', [
            'name' => 'Budi Santoso',
            'email' => 'budi.plg@example.test',
            'no_telepon' => '081298765432',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ])
        ->assertRedirect(route('admin.pelanggan'));

    $this->assertDatabaseHas('users', [
        'email' => 'budi.plg@example.test',
        'role' => Role::Customer->value,
        'status_akun' => 'aktif',
    ]);

    $this->actingAs($this->admin)
        ->put("/admin/pelanggan/{$this->customer->id}", [
            'name' => 'Sahda Update',
            'email' => 'sahda-plg@example.test',
            'no_telepon' => '085600001111',
            'status_akun' => 'nonaktif',
        ])
        ->assertRedirect(route('admin.pelanggan'));

    expect($this->customer->fresh()->status_akun)->toBe('nonaktif');
});

it('prevents deleting customer with bookings and deletes customer without history', function () {
    Pemesanan::create([
        'kode_pemesanan' => 'ORD-20261208-PL01',
        'user_id' => $this->customer->id,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDay()->toDateString(),
        'total_biaya' => 100000,
        'jumlah_dp' => 50000,
        'status' => 'selesai',
    ]);

    $this->actingAs($this->admin)
        ->delete("/admin/pelanggan/{$this->customer->id}")
        ->assertSessionHas('error');

    $this->assertDatabaseHas('users', ['id' => $this->customer->id]);

    $this->actingAs($this->admin)
        ->delete("/admin/pelanggan/{$this->pelangganLain->id}")
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('users', ['id' => $this->pelangganLain->id]);
});