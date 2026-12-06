<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();

    $this->customer = User::create([
        'name' => 'Ailsa Pelanggan',
        'email' => 'customer-booking-saya@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);
});

it('redirects unauthenticated guest to login when accessing booking saya', function () {
    $this->get('/booking-saya')
        ->assertRedirect('/login');
});

it('displays booking saya page with status tabs and main action button for customer', function () {
    $this->actingAs($this->customer)
        ->get('/booking-saya')
        ->assertOk()
        ->assertSee('Booking Saya - OutGear Station')
        ->assertSee('Batalkan pesanan?')
        ->assertSee('Ya, Batalkan')
        ->assertSee('DP 50%')
        ->assertSee('Lihat Booking Saya');
});

it('displays customer navigation links on booking saya page', function () {
    $this->actingAs($this->customer)
        ->get('/booking-saya')
        ->assertOk()
        ->assertSee('OutGear Station')
        ->assertSee('Katalog')
        ->assertSee('Booking Saya')
        ->assertSee('Panduan Sewa')
        ->assertSee('Keranjang')
        ->assertSee('Logout');
});

it('filters booking saya view when status query parameter is provided', function () {
    $this->actingAs($this->customer)
        ->get('/booking-saya?status=aktif')
        ->assertOk()
        ->assertSee('Booking Saya - OutGear Station');
});



