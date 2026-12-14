<?php

use App\Enums\Role;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->owner = User::create([
        'name' => 'Owner A',
        'email' => 'owner-byr@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $this->other = User::create([
        'name' => 'Other User',
        'email' => 'other-byr@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $this->pemesanan = Pemesanan::create([
        'kode_pemesanan' => 'ORD-20261208-BYR1',
        'user_id' => $this->owner->id,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDay()->toDateString(),
        'total_biaya' => 100000,
        'jumlah_dp' => 50000,
        'status' => 'menunggu_pembayaran',
    ]);

    $this->pembayaran = Pembayaran::create([
        'pemesanan_id' => $this->pemesanan->id,
        'transaction_id' => 'ORD-20261208-BYR1-DP',
        'jenis_pembayaran' => 'dp',
        'metode_pembayaran' => null,
        'jumlah' => 50000,
        'status_transaksi' => 'pending',
    ]);
});

it('forbids accessing payment actions of another user and returns snap token on bayar', function () {
    $this->actingAs($this->other)
        ->postJson("/pembayaran/{$this->pembayaran->id}/bayar")
        ->assertForbidden();

    $this->mock(PembayaranService::class, function ($mock) {
        $mock->shouldReceive('sinkronkan')->once()->andReturn($this->pembayaran);
    });

    $this->mock(MidtransService::class, function ($mock) {
        $mock->shouldReceive('buatSnapToken')->once()->andReturn('snap-token-bayar');
    });

    $this->actingAs($this->owner)
        ->postJson("/pembayaran/{$this->pembayaran->id}/bayar")
        ->assertOk()
        ->assertJson([
            'success' => true,
            'snap_token' => 'snap-token-bayar',
        ]);
});

it('syncs payment status and cancels unpaid booking', function () {
    $this->mock(PembayaranService::class, function ($mock) {
        $mock->shouldReceive('sinkronkan')->once()->andReturn($this->pembayaran);
        $mock->shouldReceive('batalkanOlehPelanggan')->once()->withArgs(fn ($p) => $p->id === $this->pemesanan->id)->andReturn(null);
    });

    $this->actingAs($this->owner)
        ->postJson("/pembayaran/{$this->pembayaran->id}/sinkron")
        ->assertOk()
        ->assertJson([
            'success' => true,
            'status_transaksi' => 'pending',
            'status_pemesanan' => 'menunggu_pembayaran',
        ]);

    $this->actingAs($this->owner)
        ->postJson("/booking-saya/{$this->pemesanan->id}/batalkan")
        ->assertOk()
        ->assertJson(['success' => true]);
});