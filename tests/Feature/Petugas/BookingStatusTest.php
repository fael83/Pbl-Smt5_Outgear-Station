<?php

use App\Enums\Role;
use App\Models\DetailPemesanan;
use App\Models\Pemesanan;
use App\Models\SerahTerima;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('shows ongoing and completed bookings with recorded identity details in their tabs', function () {
    $petugas = User::create([
        'name' => 'Petugas Booking',
        'email' => 'petugas-booking@example.test',
        'password' => 'password',
        'role' => Role::Petugas,
        'status_akun' => 'aktif',
    ]);

    $pelanggan = User::create([
        'name' => 'Pelanggan Booking',
        'email' => 'pelanggan-booking@example.test',
        'password' => 'password',
        'role' => Role::Customer,
        'status_akun' => 'aktif',
    ]);

    $berlangsung = Pemesanan::create([
        'kode_pemesanan' => 'BK-BERLANGSUNG',
        'user_id' => $pelanggan->getKey(),
        'tanggal_mulai' => '2026-12-01',
        'tanggal_selesai' => '2026-12-03',
        'total_biaya' => 300000,
        'jumlah_dp' => 100000,
        'status' => 'berlangsung',
    ]);

    $selesai = Pemesanan::create([
        'kode_pemesanan' => 'BK-SELESAI',
        'user_id' => $pelanggan->getKey(),
        'tanggal_mulai' => '2026-11-01',
        'tanggal_selesai' => '2026-11-03',
        'total_biaya' => 450000,
        'jumlah_dp' => 150000,
        'status' => 'selesai',
    ]);

    Pemesanan::create([
        'kode_pemesanan' => 'BK-DIKONFIRMASI',
        'user_id' => $pelanggan->getKey(),
        'tanggal_mulai' => '2026-12-10',
        'tanggal_selesai' => '2026-12-12',
        'total_biaya' => 200000,
        'jumlah_dp' => 100000,
        'status' => 'dikonfirmasi',
    ]);

    SerahTerima::create([
        'pemesanan_id' => $berlangsung->getKey(),
        'user_id' => $petugas->getKey(),
        'waktu_serah_terima' => '2026-12-01 09:00:00',
        'nama_ktp' => 'Nama KTP Berlangsung',
        'nomor_ktp' => '3573123412341234',
        'status_serah_terima' => 'diambil',
    ]);

    SerahTerima::create([
        'pemesanan_id' => $selesai->getKey(),
        'user_id' => $petugas->getKey(),
        'waktu_serah_terima' => '2026-11-01 09:00:00',
        'nama_ktp' => 'Nama KTP Selesai',
        'nomor_ktp' => '3573987654321098',
        'status_serah_terima' => 'dikembalikan',
    ]);

    $kategoriId = DB::table('kategori')->insertGetId([
        'nama' => 'Peralatan Uji',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $alatId = DB::table('alat')->insertGetId([
        'kategori_id' => $kategoriId,
        'nama' => 'Tenda Uji',
        'tarif_per_hari' => 100000,
        'nilai_pengganti' => 500000,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DetailPemesanan::create([
        'pemesanan_id' => $berlangsung->getKey(),
        'alat_id' => $alatId,
        'jumlah' => 2,
        'tarif_per_hari' => 100000,
        'subtotal' => 300000,
    ]);

    $this->actingAs($petugas)
        ->get(route('petugas.kerusakan'))
        ->assertOk()
        ->assertSee('Booking Berjalan & Selesai')
        ->assertSee('BK-BERLANGSUNG')
        ->assertSee('Tenda Uji')
        ->assertSee('Nama KTP Berlangsung')
        ->assertSee('3573123412341234')
        ->assertSee('md:flex-row md:items-center md:justify-between', false)
        ->assertSee('@keydown.enter.prevent="$el.form.requestSubmit()"', false)
        ->assertSee('w-full sm:w-64 focus:outline-none focus:ring-2 focus:ring-portal-orange', false)
        ->assertDontSee('booking-per-page')
        ->assertDontSee('>Cari</button>', false)
        ->assertDontSee('ring-1 ring-portal-orange/20', false)
        ->assertDontSee('BK-SELESAI')
        ->assertDontSee('BK-DIKONFIRMASI');

    $this->actingAs($petugas)
        ->get(route('petugas.kerusakan', ['search' => 'Tenda Uji']))
        ->assertOk()
        ->assertSee('BK-BERLANGSUNG')
        ->assertDontSee('BK-DIKONFIRMASI');

    $this->actingAs($petugas)
        ->get(route('petugas.kerusakan', ['status' => 'selesai']))
        ->assertOk()
        ->assertSee('BK-SELESAI')
        ->assertSee('Nama KTP Selesai')
        ->assertSee('3573987654321098')
        ->assertDontSee('BK-BERLANGSUNG')
        ->assertDontSee('BK-DIKONFIRMASI');
});
