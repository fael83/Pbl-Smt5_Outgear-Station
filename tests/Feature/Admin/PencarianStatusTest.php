<?php

use App\Enums\Role;
use App\Models\Alat;
use App\Models\Kategori;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;

it('menemukan pelanggan berdasarkan status akun dan tetap menghormati filter status', function () {
    $admin = User::create([
        'name' => 'Admin',
        'email' => 'admin-search@example.test',
        'password' => 'password',
        'role' => Role::Admin,
    ]);

    User::create([
        'name' => 'Pelanggan Aktif',
        'email' => 'aktif-search@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    User::create([
        'name' => 'Pelanggan Nonaktif',
        'email' => 'nonaktif-search@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'nonaktif',
    ]);

    $pelangganNonaktif = User::where('email', 'nonaktif-search@example.test')->firstOrFail();
    Pemesanan::create([
        'kode_pemesanan' => 'ORD-COUNT-SEARCH',
        'user_id' => $pelangganNonaktif->id,
        'tanggal_mulai' => '2026-12-04',
        'tanggal_selesai' => '2026-12-04',
        'total_biaya' => 100000,
        'jumlah_dp' => 50000,
        'status' => 'menunggu_pembayaran',
    ]);

    $response = $this->actingAs($admin)
        ->getJson(route('admin.pelanggan.tabel', ['search' => 'non aktif']));

    $response->assertOk();
    expect(collect($response->json('items'))->pluck('nama')->all())
        ->toBe(['Pelanggan Nonaktif']);

    $jumlahBooking = $this->getJson(route('admin.pelanggan.tabel', ['search' => '1 booking']));
    $jumlahBooking->assertOk();
    expect(collect($jumlahBooking->json('items'))->pluck('nama')->all())
        ->toBe(['Pelanggan Nonaktif']);
});

it('menemukan booking berdasarkan status pending tanpa melewati filter status aktif', function () {
    $admin = User::create([
        'name' => 'Admin',
        'email' => 'admin-booking-search@example.test',
        'password' => 'password',
        'role' => Role::Admin,
    ]);

    $customer = User::create([
        'name' => 'Pelanggan Booking',
        'email' => 'customer-booking-search@example.test',
        'password' => 'password',
        'role' => Role::Customer,
    ]);

    Pemesanan::create([
        'kode_pemesanan' => 'ORD-PENDING-STATUS',
        'user_id' => $customer->id,
        'tanggal_mulai' => '2026-11-20',
        'tanggal_selesai' => '2026-11-21',
        'total_biaya' => 300000,
        'jumlah_dp' => 150000,
        'status' => 'menunggu_pembayaran',
    ]);

    Pemesanan::create([
        'kode_pemesanan' => 'ORD-COMPLETED-STATUS',
        'user_id' => $customer->id,
        'tanggal_mulai' => '2026-11-20',
        'tanggal_selesai' => '2026-11-21',
        'total_biaya' => 456789,
        'jumlah_dp' => 150000,
        'status' => 'selesai',
    ]);

    $response = $this->actingAs($admin)
        ->getJson(route('admin.pemesanan.tabel', ['search' => 'pending']));

    $response->assertOk();
    expect($response->json('html'))
        ->toContain('ORD-PENDING-STATUS')
        ->not->toContain('ORD-COMPLETED-STATUS');

    $filteredResponse = $this->actingAs($admin)
        ->getJson(route('admin.pemesanan.tabel', [
            'search' => 'pending',
            'status' => 'selesai',
        ]));

    $filteredResponse->assertOk();
    expect($filteredResponse->json('html'))
        ->not->toContain('ORD-PENDING-STATUS')
        ->not->toContain('ORD-COMPLETED-STATUS');

    $nominalResponse = $this->getJson(route('admin.pemesanan.tabel', ['search' => '456.789']));
    $nominalResponse->assertOk();
    expect($nominalResponse->json('html'))
        ->toContain('ORD-COMPLETED-STATUS')
        ->not->toContain('ORD-PENDING-STATUS');
});

it('menemukan peralatan berdasarkan kategori dan nominal yang ditampilkan', function () {
    $admin = User::create([
        'name' => 'Admin',
        'email' => 'admin-equipment-search@example.test',
        'password' => 'password',
        'role' => Role::Admin,
    ]);

    $kategori = Kategori::create([
        'nama' => 'Outdoor Gear',
        'deskripsi' => 'Peralatan untuk kegiatan luar ruangan.',
    ]);

    Alat::create([
        'kategori_id' => $kategori->id,
        'nama' => 'Sleeping Bag',
        'deskripsi' => 'Kantong tidur untuk berkemah.',
        'tarif_per_hari' => 75000,
        'nilai_pengganti' => 250000,
        'stok_total' => 4,
        'stok_tersedia' => 3,
        'stok_disewa' => 1,
        'stok_rusak' => 0,
    ]);

    $byCategory = $this->actingAs($admin)
        ->getJson(route('admin.peralatan.tabel', ['search' => 'Outdoor Gear']));
    $byCategory->assertOk();
    expect($byCategory->json('html'))->toContain('Sleeping Bag');

    $byRate = $this->getJson(route('admin.peralatan.tabel', ['search' => '75.000']));
    $byRate->assertOk();
    expect($byRate->json('html'))->toContain('Sleeping Bag');
});

it('menemukan pendapatan berdasarkan periode dan total yang terlihat', function () {
    $this->travelTo(now()->setDate(2026, 12, 4)->setTime(12, 0));

    $admin = User::create([
        'name' => 'Admin',
        'email' => 'admin-income-search@example.test',
        'password' => 'password',
        'role' => Role::Admin,
    ]);

    $customer = User::create([
        'name' => 'Pelanggan Laporan',
        'email' => 'customer-income-search@example.test',
        'password' => 'password',
        'role' => Role::Customer,
    ]);

    $pemesanan = Pemesanan::create([
        'kode_pemesanan' => 'ORD-INCOME-SEARCH',
        'user_id' => $customer->id,
        'tanggal_mulai' => '2026-12-04',
        'tanggal_selesai' => '2026-12-04',
        'total_biaya' => 300000,
        'jumlah_dp' => 150000,
        'status' => 'dikonfirmasi',
    ]);

    Pembayaran::create([
        'pemesanan_id' => $pemesanan->id,
        'jenis_pembayaran' => 'dp',
        'metode_pembayaran' => 'qris',
        'jumlah' => 150000,
        'status_transaksi' => 'berhasil',
        'waktu_bayar' => now(),
    ]);

    $parameter = [
        'dari' => '2026-12-01',
        'sampai' => '2026-12-04',
        'tipe' => 'pendapatan',
    ];

    $byMonth = $this->actingAs($admin)
        ->getJson(route('admin.laporan.tabel', $parameter + ['search' => 'Desember 2026']));
    $byMonth->assertOk();
    expect($byMonth->json('html'))->toContain('4 Desember 2026');

    $byCode = $this->getJson(route('admin.laporan.tabel', $parameter + ['search' => 'ORD-INCOME-SEARCH']));
    $byCode->assertOk();
    expect($byCode->json('html'))->toContain('4 Desember 2026');

    $byTotal = $this->getJson(route('admin.laporan.tabel', $parameter + ['search' => '150.000']));
    $byTotal->assertOk();
    expect($byTotal->json('html'))->toContain('150.000');
});
