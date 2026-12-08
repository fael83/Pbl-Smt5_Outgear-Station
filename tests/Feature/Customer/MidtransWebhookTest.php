<?php

use App\Enums\Role;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use App\Services\MidtransService;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('rejects invalid signature with 403 and applies valid notification to matching payment', function () {
    $this->mock(MidtransService::class, function ($mock) {
        $mock->shouldReceive('signatureValid')->once()->with(['order_id' => 'INVALID'])->andReturn(false);
    });

    $this->postJson('/midtrans/notifikasi', ['order_id' => 'INVALID'])
        ->assertForbidden();

    $customer = User::create([
        'name' => 'Customer Webhook',
        'email' => 'webhook@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $pemesanan = Pemesanan::create([
        'kode_pemesanan' => 'ORD-20261208-WBK1',
        'user_id' => $customer->id,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->addDay()->toDateString(),
        'total_biaya' => 100000,
        'jumlah_dp' => 50000,
        'status' => 'menunggu_pembayaran',
    ]);

    $pembayaran = Pembayaran::create([
        'pemesanan_id' => $pemesanan->id,
        'transaction_id' => 'ORD-20261208-WBK1-DP',
        'jenis_pembayaran' => 'dp',
        'metode_pembayaran' => 'qris',
        'jumlah' => 50000,
        'status_transaksi' => 'pending',
    ]);

    $payload = [
        'order_id' => 'ORD-20261208-WBK1-DP',
        'transaction_status' => 'settlement',
    ];

    $this->mock(MidtransService::class, function ($mock) use ($payload) {
        $mock->shouldReceive('signatureValid')->once()->with($payload)->andReturn(true);
    });

    $this->mock(PembayaranService::class, function ($mock) use ($pembayaran, $payload) {
        $mock->shouldReceive('terapkanDariMidtrans')
            ->once()
            ->withArgs(fn ($p, $d) => $p->id === $pembayaran->id && $d === $payload);
    });

    $this->postJson('/midtrans/notifikasi', $payload)
        ->assertOk()
        ->assertJson(['message' => 'OK']);
});