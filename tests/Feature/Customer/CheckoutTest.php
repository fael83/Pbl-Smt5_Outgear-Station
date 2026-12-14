<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->customer = User::create([
        'name' => 'Sahda Customer',
        'email' => 'customer-checkout@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $kategori = Kategori::create(['nama' => 'Carrier']);
    $this->alat = Alat::create([
        'kategori_id' => $kategori->id,
        'nama' => 'Carrier 60L',
        'tarif_per_hari' => 40000,
        'nilai_pengganti' => 650000,
        'stok_total' => 6,
        'stok_tersedia' => 6,
        'stok_disewa' => 0,
        'stok_rusak' => 0,
    ]);
});

it('rejects guest checkout and validates insufficient stock', function () {
    $this->postJson('/checkout', [
        'items' => [['id' => $this->alat->id, 'qty' => 2]],
        'tanggal_mulai' => now()->addDay()->toDateString(),
        'tanggal_selesai' => now()->addDays(2)->toDateString(),
    ])->assertUnauthorized();

    $this->actingAs($this->customer)
        ->postJson('/checkout', [
            'items' => [['id' => $this->alat->id, 'qty' => 99]],
            'tanggal_mulai' => now()->addDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(),
        ])
        ->assertStatus(422)
        ->assertJson(['success' => false]);
});

it('creates booking, updates stock, generates dp payment and snap token on valid checkout', function () {
    $this->mock(MidtransService::class, function ($mock) {
        $mock->shouldReceive('terkonfigurasi')->once()->andReturn(true);
        $mock->shouldReceive('buatSnapToken')->once()->andReturn('snap-token-123');
    });

    $response = $this->actingAs($this->customer)
        ->postJson('/checkout', [
            'items' => [['id' => $this->alat->id, 'qty' => 2]],
            'tanggal_mulai' => now()->addDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(), // 2 hari -> total 160000, DP 80000
        ])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'total_biaya' => 160000,
            'jumlah_dp' => 80000,
            'lama_sewa' => 2,
            'snap_token' => 'snap-token-123',
        ]);

    $kode = $response->json('kode_pemesanan');
    $pemesanan = Pemesanan::where('kode_pemesanan', $kode)->first();
    $pembayaran = Pembayaran::where('pemesanan_id', $pemesanan?->id)->first();

    expect($pemesanan)->not->toBeNull()
        ->and($pemesanan->status)->toBe('menunggu_pembayaran')
        ->and((float) $pemesanan->jumlah_dp)->toBe(80000.0)
        ->and($pembayaran)->not->toBeNull()
        ->and($pembayaran->jenis_pembayaran)->toBe('dp')
        ->and($pembayaran->midtrans)->toBe('snap-token-123')
        ->and($this->alat->fresh()->stok_tersedia)->toBe(4)
        ->and($this->alat->fresh()->stok_disewa)->toBe(2);
});