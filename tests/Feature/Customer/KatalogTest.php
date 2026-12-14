<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('displays catalog page with equipment list for guest and authenticated user', function () {
    $kategori = Kategori::create(['nama' => 'Tenda']);
    Alat::create([
        'kategori_id' => $kategori->id,
        'nama' => 'Tenda Dome 4P',
        'tarif_per_hari' => 50000,
        'nilai_pengganti' => 750000,
        'stok_total' => 5,
        'stok_tersedia' => 5,
        'stok_disewa' => 0,
        'stok_rusak' => 0,
    ]);

    $this->get('/katalog')
        ->assertOk()
        ->assertViewIs('customer.katalog')
        ->assertSee('Tenda Dome 4P');

    $user = User::create([
        'name' => 'Sahda Customer',
        'email' => 'customer-katalog@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $this->actingAs($user)
        ->get('/katalog')
        ->assertOk()
        ->assertViewIs('customer.katalog');
});

it('passes midtrans client configuration to catalog view', function () {
    $this->mock(MidtransService::class, function ($mock) {
        $mock->shouldReceive('urlSnapJs')->atLeast()->once()->andReturn('https://app.sandbox.midtrans.com/snap/snap.js');
        $mock->shouldReceive('clientKey')->atLeast()->once()->andReturn('SB-Mid-client-test');
    });

    $this->get('/katalog')
        ->assertOk()
        ->assertViewHas('clientKey', 'SB-Mid-client-test');
});