<?php

use App\Enums\Role;
use App\Models\AturanDenda;
use App\Models\Denda;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\Pengembalian;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

it('separates fine amounts included in successful rental payments', function () {
    $admin = User::create([
        'name' => 'Admin',
        'email' => 'admin-income-report@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $customer = User::create([
        'name' => 'Pelanggan',
        'email' => 'customer-income-report@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $pemesanan = Pemesanan::create([
        'kode_pemesanan' => 'ORD-INCOME-REPORT',
        'user_id' => $customer->id,
        'tanggal_mulai' => now()->toDateString(),
        'tanggal_selesai' => now()->toDateString(),
        'total_biaya' => 1000,
        'jumlah_dp' => 500,
        'status' => 'selesai',
    ]);

    $pengembalian = Pengembalian::create([
        'pemesanan_id' => $pemesanan->id,
        'user_id' => $admin->id,
    ]);

    $aturanDenda = AturanDenda::create([
        'jenis_denda' => 'keterlambatan',
        'perhitungan_denda' => 'per_hari',
        'nilai_denda' => 200,
        'user_id' => $admin->id,
    ]);

    Denda::create([
        'pengembalian_id' => $pengembalian->id,
        'aturan_denda_id' => $aturanDenda->id,
        'pemesanan_id' => $pemesanan->id,
        'nilai_dasar' => 200,
        'jumlah_denda' => 200,
        'status' => 'lunas',
        'jenis_denda' => 'keterlambatan',
        'created_at' => now()->subDays(3),
        'updated_at' => now(),
    ]);

    Pembayaran::create([
        'pemesanan_id' => $pemesanan->id,
        'jenis_pembayaran' => 'pelunasan',
        'metode_pembayaran' => 'qris',
        'jumlah' => 700,
        'status_transaksi' => 'berhasil',
        'waktu_bayar' => now(),
    ]);

    $tanggalHariIni = now()->toDateString();
    $response = $this->actingAs($admin)
        ->getJson(route('admin.laporan.tabel', [
            'tipe' => 'pendapatan',
            'dari' => $tanggalHariIni,
            'sampai' => $tanggalHariIni,
            'ringkasan' => '1',
        ]));

    $response->assertOk();
    $response->assertJsonPath('ringkasan.denda', '200');
    expect($response->json('html'))
        ->toContain('Rp 500')
        ->toContain('Rp 200')
        ->toContain('Rp 700');

    $this->getJson(route('admin.laporan.tabel', [
        'tipe' => 'pendapatan',
        'dari' => now()->subDay()->toDateString(),
        'sampai' => now()->subDay()->toDateString(),
        'ringkasan' => '1',
    ]))
        ->assertOk()
        ->assertJsonPath('ringkasan.denda', '0');

    $export = $this->get(route('admin.laporan.excel', [
        'tipe' => 'pendapatan',
        'dari' => $tanggalHariIni,
        'sampai' => $tanggalHariIni,
    ]));

    $export->assertOk();
    $exportContent = $export->streamedContent();
    expect(str_contains($exportContent, 'Rp 500'))->toBeTrue()
        ->and(str_contains($exportContent, 'Rp 200'))->toBeTrue()
        ->and(str_contains($exportContent, 'Rp 700'))->toBeTrue();

    Cache::forget('admin:dashboard:data');

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Pendapatan Bulan Ini')
        ->assertSee('700');
});

it('keeps both report dates visible in day-month-year format with calendar inputs', function () {
    $admin = User::create([
        'name' => 'Admin',
        'email' => 'admin-report-date-format@example.test',
        'password' => 'password',
        'role' => Role::Admin,
        'status_akun' => 'aktif',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.laporan.index', [
            'dari' => '2026-12-01',
            'sampai' => '2026-12-07',
        ]))
        ->assertOk()
        ->assertSee('value="01-12-2026"', false)
        ->assertSee('value="07-12-2026"', false)
        ->assertSee('type="date"', false);
});
