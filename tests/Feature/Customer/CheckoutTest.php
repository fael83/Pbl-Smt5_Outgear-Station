<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\Pemesanan;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();

    $this->customer = User::create([
        'name' => 'Ailsa Pelanggan',
        'email' => 'customer-checkout@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $this->admin = User::create([
        'name' => 'Admin OutGear',
        'email' => 'admin-checkout@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $kategori = Kategori::create(['nama' => 'Tenda']);

    $this->alat = Alat::create([
        'kategori_id' => $kategori->id,
        'nama' => 'Tenda Dome Uji',
        'tarif_per_hari' => 40000,
        'nilai_pengganti' => 600000,
        'stok_total' => 5,
        'stok_tersedia' => 5,
        'stok_disewa' => 0,
        'stok_rusak' => 0,
    ]);
});

it('rejects guest when attempting checkout', function () {
    $this->postJson('/checkout', [
        'items' => [['id' => $this->alat->id, 'qty' => 1]],
        'tanggal_mulai' => now()->addDay()->toDateString(),
        'tanggal_selesai' => now()->addDays(2)->toDateString(),
    ])->assertStatus(401);
});

it('rejects non-customer user when attempting checkout', function () {
    $this->actingAs($this->admin)
        ->postJson('/checkout', [
            'items' => [['id' => $this->alat->id, 'qty' => 1]],
            'tanggal_mulai' => now()->addDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(),
        ])->assertForbidden();
});

it('rejects checkout when items are empty or dates are invalid', function () {
    $this->actingAs($this->customer)
        ->postJson('/checkout', [
            'items' => [],
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->subDays(2)->toDateString(),
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['items', 'tanggal_mulai', 'tanggal_selesai']);
});

it('rejects checkout when requested quantity exceeds available stock', function () {
    $this->actingAs($this->customer)
        ->postJson('/checkout', [
            'items' => [['id' => $this->alat->id, 'qty' => 10]],
            'tanggal_mulai' => now()->addDay()->toDateString(),
            'tanggal_selesai' => now()->addDays(2)->toDateString(),
        ])
        ->assertStatus(422)
        ->assertJson([
            'success' => false,
            'message' => 'Stok Tenda Dome Uji tinggal 5 unit.',
        ]);

    expect(Pemesanan::count())->toBe(0);
    $this->alat->refresh();
    expect($this->alat->stok_tersedia)->toBe(5)
        ->and($this->alat->stok_disewa)->toBe(0);
});

it('creates booking and dp payment and updates equipment stock on valid checkout', function () {
    $this->mock(MidtransService::class, function ($mock) {
        $mock->shouldReceive('terkonfigurasi')->once()->andReturn(true);
        $mock->shouldReceive('buatSnapToken')->once()->andReturn('snap-token-uji-123');
    });

    $tanggalMulai = now()->addDay()->toDateString();
    $tanggalSelesai = now()->addDays(2)->toDateString(); // 2 hari: +1 dan +2

    $response = $this->actingAs($this->customer)
        ->postJson('/checkout', [
            'items' => [['id' => $this->alat->id, 'qty' => 2]],
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
        ]);

    // 2 unit * Rp 40.000 * 2 hari = Rp 160.000; DP 50% = Rp 80.000
    $response->assertOk()
        ->assertJson([
            'success' => true,
            'total_biaya' => 160000,
            'jumlah_dp' => 80000,
            'lama_sewa' => 2,
            'snap_token' => 'snap-token-uji-123',
        ]);

    $pemesanan = Pemesanan::first();
    expect($pemesanan)->not->toBeNull()
        ->and($pemesanan->user_id)->toBe($this->customer->id)
        ->and((float) $pemesanan->total_biaya)->toBe(160000.0)
        ->and((float) $pemesanan->jumlah_dp)->toBe(80000.0)
        ->and($pemesanan->status)->toBe('menunggu_pembayaran');

    $this->assertDatabaseHas('pembayaran', [
        'pemesanan_id' => $pemesanan->id,
        'jenis_pembayaran' => 'dp',
        'jumlah' => 80000,
        'status_transaksi' => 'pending',
        'midtrans' => 'snap-token-uji-123',
    ]);

    $this->alat->refresh();
    expect($this->alat->stok_tersedia)->toBe(3)
        ->and($this->alat->stok_disewa)->toBe(2);
});