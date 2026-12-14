<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\DetailPemesanan;
use App\Models\Kategori;
use App\Models\Pemesanan;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guest and displays only authenticated customer bookings', function () {
    $this->get('/booking-saya')->assertRedirect('/login');

    $customerA = User::create([
        'name' => 'Customer A',
        'email' => 'customer-a@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $customerB = User::create([
        'name' => 'Customer B',
        'email' => 'customer-b@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $kategori = Kategori::create(['nama' => 'Kompor']);
    $alat = Alat::create([
        'kategori_id' => $kategori->id,
        'nama' => 'Kompor Portable',
        'tarif_per_hari' => 25000,
        'nilai_pengganti' => 300000,
        'stok_total' => 5,
        'stok_tersedia' => 4,
        'stok_disewa' => 1,
        'stok_rusak' => 0,
    ]);

    $bookingA = Pemesanan::create([
        'kode_pemesanan' => 'ORD-20261208-CUS-A',
        'user_id' => $customerA->id,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDay()->toDateString(),
        'total_biaya' => 50000,
        'jumlah_dp' => 25000,
        'status' => 'menunggu_pembayaran',
    ]);

    DetailPemesanan::create([
        'pemesanan_id' => $bookingA->id,
        'alat_id' => $alat->id,
        'jumlah' => 1,
        'tarif_per_hari' => 25000,
        'subtotal' => 50000,
    ]);

    Pemesanan::create([
        'kode_pemesanan' => 'ORD-20261208-CUS-B',
        'user_id' => $customerB->id,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDay()->toDateString(),
        'total_biaya' => 50000,
        'jumlah_dp' => 25000,
        'status' => 'menunggu_pembayaran',
    ]);

    $this->mock(PembayaranService::class, function ($mock) use ($customerA) {
        $mock->shouldReceive('batalkanKedaluwarsa')->once()->with($customerA->id);
    });

    $this->mock(MidtransService::class, function ($mock) {
        $mock->shouldReceive('urlSnapJs')->atLeast()->once()->andReturn('https://app.sandbox.midtrans.com/snap/snap.js');
        $mock->shouldReceive('clientKey')->atLeast()->once()->andReturn('SB-Mid-client-test');
    });

    $this->actingAs($customerA)
        ->get('/booking-saya')
        ->assertOk()
        ->assertViewIs('customer.booking')
        ->assertSee('ORD-20261208-CUS-A')
        ->assertDontSee('ORD-20261208-CUS-B');
});