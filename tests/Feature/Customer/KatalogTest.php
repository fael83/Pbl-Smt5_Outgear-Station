<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();

    $this->kategoriTenda = Kategori::create(['nama' => 'Tenda']);
    $this->kategoriCarrier = Kategori::create(['nama' => 'Carrier & Tas']);
});

it('displays catalog home page with hero banner, navigation, categories, and equipment cards', function () {
    Alat::create([
        'kategori_id' => $this->kategoriTenda->id,
        'nama' => 'Tenda Dome 4P Uji',
        'tarif_per_hari' => 45000,
        'nilai_pengganti' => 650000,
        'stok_total' => 5,
        'stok_tersedia' => 5,
        'stok_disewa' => 0,
        'stok_rusak' => 0,
    ]);

    $this->get('/katalog')
        ->assertOk()
        ->assertSee('OUTGEAR STATION')
        ->assertSee('Mulai Sewa Sekarang')
        ->assertSee('Daftar Peralatan Outdoor')
        ->assertSee('Katalog')
        ->assertSee('Booking Saya')
        ->assertSee('Panduan Sewa')
        ->assertSee('Keranjang')
        ->assertSee('Tenda')
        ->assertSee('Tenda Dome 4P Uji')
        ->assertSee('Tersedia: 5')
        ->assertSee('Rp 45.000');
});

it('renders available and out-of-stock equipment states and catalog payload properly', function () {
    Alat::create([
        'kategori_id' => $this->kategoriTenda->id,
        'nama' => 'Alat Ready Uji',
        'tarif_per_hari' => 30000,
        'nilai_pengganti' => 400000,
        'stok_total' => 3,
        'stok_tersedia' => 3,
        'stok_disewa' => 0,
        'stok_rusak' => 0,
    ]);

    Alat::create([
        'kategori_id' => $this->kategoriCarrier->id,
        'nama' => 'Alat Kosong Uji',
        'tarif_per_hari' => 25000,
        'nilai_pengganti' => 350000,
        'stok_total' => 2,
        'stok_tersedia' => 0,
        'stok_disewa' => 2,
        'stok_rusak' => 0,
    ]);

    $this->get('/katalog')
        ->assertOk()
        ->assertSee('Alat Ready Uji')
        ->assertSee('Tersedia: 3')
        ->assertSee('Alat Kosong Uji')
        ->assertSee('Stok Habis')
        ->assertSee('window.DATA_ALAT');
});

it('displays login link for guest and hides guest login link for authenticated customer', function () {
    $this->get('/katalog')
        ->assertOk()
        ->assertSee('Login');

    $customer = User::create([
        'name' => 'Pelanggan Katalog',
        'email' => 'pelanggan-katalog@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $this->actingAs($customer)
        ->get('/katalog')
        ->assertOk()
        ->assertSee('Booking Saya')
        ->assertDontSee('http://localhost:8000/login');
});

it('allows accessing rental guide page linked from catalog navigation', function () {
    $this->get('/panduan-sewa')
        ->assertOk();
});