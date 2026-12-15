<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Alat;
use App\Models\AturanDenda;
use App\Models\User;
use App\Support\BadgeAdmin;
use App\Support\BadgeBooking;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menghapus SEMUA data transaksi (booking, serah terima, pengembalian, denda,
 * pembayaran) lalu mengisinya dengan data contoh yang rapi.
 *
 * Tidak disentuh: user, kategori, alat (nama, tarif, foto, stok_total,
 * stok_rusak), aturan denda, dan pengaturan.
 */
class TransaksiUlang extends Command
{
    protected $signature = 'transaksi:ulang
                            {--jumlah=35 : Jumlah booking contoh}
                            {--hanya-hapus : Hapus saja, tanpa membuat data contoh}
                            {--seed=20261215 : Angka acak tetap, supaya hasilnya selalu sama}
                            {--force : Lewati pertanyaan konfirmasi}';

    protected $description = 'Hapus semua data transaksi lalu isi ulang dengan data contoh (user, alat, dan aturan denda tidak diubah)';

    /** Tabel transaksi, urut dari anak ke induk. */
    private const TABEL = [
        'denda', 'detail_pengembalian', 'pengembalian', 'detail_serah_terima',
        'serah_terima', 'pembayaran', 'detail_pemesanan', 'pemesanan',
    ];

    private const NAMA_PELANGGAN = [
        'Rizky Pratama', 'Dewi Lestari', 'Andi Saputra', 'Siti Nurhaliza',
        'Fajar Ramadhan', 'Putri Anggraini', 'Bagas Wicaksono', 'Nabila Azzahra',
        'Dimas Prakoso', 'Rina Marlina', 'Yoga Permana', 'Anisa Fitri',
    ];

    public function handle(): int
    {
        $jumlah = max(10, (int) $this->option('jumlah'));

        $this->warn('Perintah ini MENGHAPUS semua data transaksi:');
        foreach (self::TABEL as $tabel) {
            $this->line(sprintf('  - %-20s %d baris', $tabel, DB::table($tabel)->count()));
        }
        $this->line('User, alat, kategori, dan aturan denda TIDAK dihapus.');

        if (! $this->option('force')) {
            if (app()->environment('production')) {
                if ($this->ask('Ini lingkungan PRODUKSI. Ketik HAPUS untuk melanjutkan') !== 'HAPUS') {
                    $this->info('Dibatalkan.');

                    return self::FAILURE;
                }
            } elseif (! $this->confirm('Lanjutkan?', false)) {
                $this->info('Dibatalkan.');

                return self::FAILURE;
            }
        }

        if (! $this->option('hanya-hapus')) {
            // Cek syarat dulu sebelum ada yang dihapus.
            $kesalahan = $this->periksaSyarat();
            if ($kesalahan !== null) {
                $this->error($kesalahan);

                return self::FAILURE;
            }
        }

        $this->hapusTransaksi();
        $this->info('Data transaksi lama sudah dihapus.');

        if ($this->option('hanya-hapus')) {
            $this->lupakanCache([]);

            return self::SUCCESS;
        }

        $ringkasan = DB::transaction(fn () => $this->buatData($jumlah));

        $this->newLine();
        $this->info("Selesai. {$ringkasan['total']} booking contoh dibuat:");
        foreach ($ringkasan['status'] as $status => $n) {
            $this->line(sprintf('  - %-14s %d', $status, $n));
        }
        $this->line('  - denda             '.$ringkasan['denda'].' ('.$ringkasan['denda_belum'].' belum lunas)');
        $this->line('  - pembayaran masuk  Rp '.number_format($ringkasan['pendapatan'], 0, ',', '.'));

        return self::SUCCESS;
    }

    private function periksaSyarat(): ?string
    {
        if (User::where('role', Role::Petugas->value)->doesntExist()) {
            return 'Belum ada user petugas.';
        }

        if (Alat::count() < 4) {
            return 'Data alat minimal 4 jenis.';
        }

        $ada = AturanDenda::pluck('jenis_denda')->all();
        foreach (['keterlambatan', 'kerusakan_ringan', 'kerusakan_berat', 'kehilangan'] as $jenis) {
            if (! in_array($jenis, $ada, true)) {
                return "Aturan denda '{$jenis}' belum ada. Jalankan AturanDendaSeeder dulu.";
            }
        }

        return null;
    }

    private function hapusTransaksi(): void
    {
        DB::transaction(function (): void {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('TRUNCATE TABLE '.implode(', ', self::TABEL).' RESTART IDENTITY');
            } else {
                foreach (self::TABEL as $tabel) {
                    DB::table($tabel)->delete();
                }
            }

            // Booking yang sedang disewa sudah hilang, jadi unitnya kembali tersedia.
            DB::update('UPDATE alat SET stok_tersedia = stok_tersedia + stok_disewa, stok_disewa = 0, updated_at = ?', [now()]);
        });
    }

    /**
     * @return array{total:int,status:array<string,int>,denda:int,denda_belum:int,pendapatan:float}
     */
    private function buatData(int $jumlah): array
    {
        mt_srand((int) $this->option('seed'));

        $petugas = User::where('role', Role::Petugas->value)->orderBy('id')->firstOrFail();
        $pelanggan = $this->siapkanPelanggan();
        $alat = Alat::query()->orderBy('id')->get()->keyBy('id');
        $aturan = AturanDenda::all()->keyBy('jenis_denda');

        $stok = [];
        foreach ($alat as $id => $a) {
            $stok[$id] = [
                'tersedia' => (int) $a->stok_tersedia,
                'disewa' => (int) $a->stok_disewa,
                'rusak' => (int) $a->stok_rusak,
                'total' => (int) $a->stok_total,
            ];
        }

        // ---- Rencana booking -------------------------------------------------
        $hariIni = today();
        $rencana = [];

        // Jumlah per status: sekitar 63% selesai, 20% berlangsung, 17% akan diambil.
        $nBerlangsung = max(3, (int) round($jumlah * 0.2));
        $nAkanDiambil = max(3, (int) round($jumlah * 0.17));
        $nSelesai = $jumlah - $nBerlangsung - $nAkanDiambil;

        // Booking aktif dibuat lebih dulu agar stoknya benar-benar tersedia.
        $polaBerlangsung = [[-3, 1], [-2, 2], [-4, 0], [-1, 2], [-2, 1], [-3, -1], [-4, -2]];
        for ($i = 0; $i < $nBerlangsung; $i++) {
            [$m, $s] = $polaBerlangsung[$i % count($polaBerlangsung)];
            $rencana[] = ['status' => 'berlangsung', 'mulai' => $hariIni->copy()->addDays($m), 'selesai' => $hariIni->copy()->addDays($s), 'tipe' => 'aktif'];
        }

        $polaAkanDiambil = [[0, 2], [0, 3], [-1, 1], [1, 3], [2, 4], [4, 6]];
        for ($i = 0; $i < $nAkanDiambil; $i++) {
            [$m, $s] = $polaAkanDiambil[$i % count($polaAkanDiambil)];
            $rencana[] = ['status' => 'dikonfirmasi', 'mulai' => $hariIni->copy()->addDays($m), 'selesai' => $hariIni->copy()->addDays($s), 'tipe' => 'aktif'];
        }

        $komposisi = [
            ['normal', max(1, $nSelesai - 10)],
            ['normal_belum', 2],
            ['terlambat', 3],
            ['rusak_ringan', 2],
            ['rusak_berat', 1],
            ['hilang', 1],
            ['terlambat_rusak', 1],
        ];
        $tipeSelesai = [];
        foreach ($komposisi as [$tipe, $n]) {
            for ($i = 0; $i < $n; $i++) {
                $tipeSelesai[] = $tipe;
            }
        }
        $tipeSelesai = array_slice($tipeSelesai, 0, $nSelesai);
        shuffle($tipeSelesai);

        $langkah = max(2, (int) floor(70 / max(1, $nSelesai)));
        foreach ($tipeSelesai as $i => $tipe) {
            $lama = [1, 2, 2, 3, 3, 4, 5][mt_rand(0, 6)];
            $telat = str_starts_with($tipe, 'terlambat') ? mt_rand(1, 3) : 0;
            $selisih = $lama + $telat + 1 + ($nSelesai - 1 - $i) * $langkah + mt_rand(0, 1);
            $mulai = $hariIni->copy()->subDays($selisih);
            $rencana[] = [
                'status' => 'selesai',
                'mulai' => $mulai,
                'selesai' => $mulai->copy()->addDays($lama - 1),
                'tipe' => $tipe,
                'telat' => $telat,
            ];
        }

        // ---- Susun baris per tabel -------------------------------------------
        $kodeDipakai = [];
        $pemesananRows = [];
        $detailRows = [];   // [indeks][alat_id => ['jumlah','tarif','subtotal']]
        $info = [];

        $terakhirDenda = [];
        foreach ($rencana as $i => $r) {
            if ($r['status'] === 'selesai' && in_array($r['tipe'], ['terlambat', 'rusak_ringan', 'rusak_berat', 'hilang', 'terlambat_rusak'], true)) {
                $terakhirDenda[] = $i;
            }
        }
        // Denda paling baru dibiarkan belum lunas supaya halaman Denda ada isinya.
        $dendaBelum = array_slice($terakhirDenda, -3);

        foreach ($rencana as $i => $r) {
            $aktif = $r['status'] !== 'selesai';
            $items = $this->pilihItem($alat, $stok, $aktif);

            if ($items === []) {
                continue;
            }

            $lama = (int) $r['mulai']->diffInDays($r['selesai']) + 1;
            $total = 0.0;
            foreach ($items as $alatId => $qty) {
                $tarif = (float) $alat[$alatId]->tarif_per_hari;
                $detailRows[$i][$alatId] = ['jumlah' => $qty, 'tarif' => $tarif, 'subtotal' => $qty * $tarif * $lama];
                $total += $qty * $tarif * $lama;
            }

            $dibuat = $r['status'] === 'selesai' || $r['mulai']->lte($hariIni)
                ? $r['mulai']->copy()->subDays(mt_rand(1, 3))->setTime(mt_rand(8, 20), mt_rand(0, 59))
                : now()->subHours(mt_rand(2, 48));

            do {
                $kode = 'ORD-'.$dibuat->format('Ymd').'-'.strtoupper(Str::random(5));
            } while (isset($kodeDipakai[$kode]));
            $kodeDipakai[$kode] = true;

            $info[$i] = [
                'kode' => $kode,
                'dibuat' => $dibuat,
                'total' => $total,
                'dp' => round($total * 0.5),
                'pelanggan' => $pelanggan[mt_rand(0, count($pelanggan) - 1)],
                'lama' => $lama,
                'denda_lunas' => ! in_array($i, $dendaBelum, true),
            ];

            $pemesananRows[$i] = [
                'kode_pemesanan' => $kode,
                'user_id' => $info[$i]['pelanggan']->id,
                'tanggal_mulai' => $r['mulai']->toDateString(),
                'tanggal_selesai' => $r['selesai']->toDateString(),
                'total_biaya' => $total,
                'jumlah_dp' => $info[$i]['dp'],
                'status' => $r['status'],
                'waktu_pembatalan' => null,
                'created_at' => $dibuat,
                'updated_at' => $dibuat,
            ];
        }

        // 1) pemesanan
        DB::table('pemesanan')->insert(array_values($pemesananRows));
        $idPemesanan = DB::table('pemesanan')->whereIn('kode_pemesanan', array_column($pemesananRows, 'kode_pemesanan'))
            ->pluck('id', 'kode_pemesanan');

        // 2) detail pemesanan
        $rowsDetail = [];
        foreach ($detailRows as $i => $perAlat) {
            foreach ($perAlat as $alatId => $d) {
                $rowsDetail[] = [
                    'pemesanan_id' => $idPemesanan[$info[$i]['kode']],
                    'alat_id' => $alatId,
                    'jumlah' => $d['jumlah'],
                    'tarif_per_hari' => $d['tarif'],
                    'subtotal' => $d['subtotal'],
                    'created_at' => $info[$i]['dibuat'],
                    'updated_at' => $info[$i]['dibuat'],
                ];
            }
        }
        DB::table('detail_pemesanan')->insert($rowsDetail);
        $idDetail = [];
        foreach (DB::table('detail_pemesanan')->get(['id', 'pemesanan_id', 'alat_id']) as $d) {
            $idDetail[$d->pemesanan_id][$d->alat_id] = $d->id;
        }

        // 3) pembayaran, serah terima, pengembalian (data induk)
        $metodeDp = ['qris', 'qris', 'qris', 'gopay', 'gopay', 'bank_transfer', 'shopeepay', 'credit_card', 'tunai'];
        $rowsBayar = [];
        $rowsSerah = [];
        $rowsKembali = [];
        $dendaPlan = [];   // [indeks => list denda]
        $stokAkhir = $stok;

        foreach ($pemesananRows as $i => $_) {
            $r = $rencana[$i];
            $f = $info[$i];
            $pid = $idPemesanan[$f['kode']];

            $rowsBayar[] = [
                'pemesanan_id' => $pid,
                'transaction_id' => $f['kode'].'-DP',
                'midtrans' => null,
                'jenis_pembayaran' => 'dp',
                'metode_pembayaran' => $metodeDp[mt_rand(0, count($metodeDp) - 1)],
                'jumlah' => $f['dp'],
                'status_transaksi' => 'berhasil',
                'waktu_bayar' => $f['dibuat']->copy()->addMinutes(mt_rand(3, 25)),
                'created_at' => $f['dibuat'],
                'updated_at' => $f['dibuat'],
            ];

            if ($r['status'] === 'dikonfirmasi') {
                continue;
            }

            $ambil = $r['mulai']->copy()->setTime(mt_rand(8, 11), mt_rand(0, 59));
            $rowsSerah[$i] = [
                'pemesanan_id' => $pid,
                'user_id' => $petugas->id,
                'waktu_serah_terima' => $ambil,
                'nama_ktp' => $f['pelanggan']->name,
                'nomor_ktp' => '3201'.str_pad((string) mt_rand(0, 999999999999), 12, '0', STR_PAD_LEFT),
                'foto_ktp' => null,
                'status_serah_terima' => $r['status'] === 'selesai' ? 'dikembalikan' : 'diambil',
                'created_at' => $ambil,
                'updated_at' => $ambil,
            ];

            if ($r['status'] !== 'selesai') {
                continue;
            }

            // Hasil pengembalian sesuai skenario.
            $telat = (int) ($r['telat'] ?? 0);
            $kembali = $r['selesai']->copy()->addDays($telat)->setTime(mt_rand(14, 19), mt_rand(0, 59));
            $rowsKembali[$i] = [
                'pemesanan_id' => $pid,
                'user_id' => $petugas->id,
                'waktu_pengambilan' => $kembali,
                'waktu_submit' => $kembali,
                'hari_terlambat' => $telat,
                'created_at' => $kembali,
                'updated_at' => $kembali,
            ];

            $kondisi = [];   // alat_id => [baik, rusak, rusak_berat, hilang]
            foreach ($detailRows[$i] as $alatId => $d) {
                $kondisi[$alatId] = ['baik' => $d['jumlah'], 'rusak' => 0, 'rusak_berat' => 0, 'hilang' => 0];
            }

            $jenisKerusakan = match ($r['tipe']) {
                'rusak_ringan', 'terlambat_rusak' => 'rusak',
                'rusak_berat' => 'rusak_berat',
                'hilang' => 'hilang',
                default => null,
            };

            if ($jenisKerusakan !== null) {
                foreach (array_keys($kondisi) as $alatId) {
                    if ($stokAkhir[$alatId]['tersedia'] >= 1) {
                        $kondisi[$alatId]['baik']--;
                        $kondisi[$alatId][$jenisKerusakan]++;
                        $stokAkhir[$alatId]['tersedia']--;
                        if ($jenisKerusakan === 'hilang') {
                            $stokAkhir[$alatId]['total']--;
                        } else {
                            $stokAkhir[$alatId]['rusak']++;
                        }
                        break;
                    }
                }
            }

            $info[$i]['kondisi'] = $kondisi;
            $info[$i]['kembali'] = $kembali;
            $info[$i]['telat'] = $telat;

            // Denda (aturan sama dengan DendaService).
            $daftar = [];
            if ($telat > 0) {
                $a = $aturan['keterlambatan'];
                $daftar[] = ['jenis' => 'keterlambatan', 'aturan' => $a->id, 'alat' => null,
                    'dasar' => (float) $a->nilai_denda, 'jumlah' => round((float) $a->nilai_denda * $telat), 'tarif' => null];
            }
            foreach ($kondisi as $alatId => $k) {
                foreach (['rusak' => 'kerusakan_ringan', 'rusak_berat' => 'kerusakan_berat', 'hilang' => 'kehilangan'] as $kolom => $jenis) {
                    if ($k[$kolom] > 0) {
                        $a = $aturan[$jenis];
                        $dasar = (float) $alat[$alatId]->nilai_pengganti * $k[$kolom];
                        $daftar[] = ['jenis' => $jenis, 'aturan' => $a->id, 'alat' => $alatId,
                            'dasar' => $dasar, 'jumlah' => round($dasar * (float) $a->nilai_denda / 100), 'tarif' => (float) $alat[$alatId]->tarif_per_hari];
                    }
                }
            }
            $dendaPlan[$i] = $daftar;

            // Pelunasan: sisa sewa + semua denda.
            $lunas = $r['tipe'] !== 'normal_belum' && ($daftar === [] || $f['denda_lunas']);
            if ($lunas) {
                $totalDenda = array_sum(array_column($daftar, 'jumlah'));
                $rowsBayar[] = [
                    'pemesanan_id' => $pid,
                    'transaction_id' => $f['kode'].'-PL-'.strtoupper(Str::random(5)),
                    'midtrans' => null,
                    'jenis_pembayaran' => 'pelunasan',
                    'metode_pembayaran' => ['tunai', 'tunai', 'qris', 'gopay'][mt_rand(0, 3)],
                    'jumlah' => ($f['total'] - $f['dp']) + $totalDenda,
                    'status_transaksi' => 'berhasil',
                    'waktu_bayar' => $kembali->copy()->addMinutes(mt_rand(10, 40)),
                    'created_at' => $kembali,
                    'updated_at' => $kembali,
                ];
                $info[$i]['lunas'] = true;
            } else {
                $info[$i]['lunas'] = false;
            }
        }

        DB::table('pembayaran')->insert($rowsBayar);

        DB::table('serah_terima')->insert(array_values($rowsSerah));
        $idSerah = DB::table('serah_terima')->pluck('id', 'pemesanan_id');

        $rowsDetailSerah = [];
        foreach ($rowsSerah as $i => $s) {
            foreach ($detailRows[$i] as $alatId => $d) {
                $rowsDetailSerah[] = [
                    'serah_terima_id' => $idSerah[$s['pemesanan_id']],
                    'detail_pemesanan_id' => $idDetail[$s['pemesanan_id']][$alatId],
                    'jumlah_disiapkan' => $d['jumlah'],
                    'kondisi_awal' => mt_rand(1, 10) === 1 ? 'kurang_baik' : 'baik',
                    'created_at' => $s['created_at'],
                    'updated_at' => $s['created_at'],
                ];
            }
        }
        DB::table('detail_serah_terima')->insert($rowsDetailSerah);

        DB::table('pengembalian')->insert(array_values($rowsKembali));
        $idKembali = DB::table('pengembalian')->pluck('id', 'pemesanan_id');

        $rowsDetailKembali = [];
        foreach ($rowsKembali as $i => $k) {
            foreach ($info[$i]['kondisi'] as $alatId => $kondisi) {
                $rowsDetailKembali[] = [
                    'pengembalian_id' => $idKembali[$k['pemesanan_id']],
                    'detail_pemesanan_id' => $idDetail[$k['pemesanan_id']][$alatId],
                    'jumlah_baik' => $kondisi['baik'],
                    'jumlah_rusak' => $kondisi['rusak'],
                    'jumlah_rusak_berat' => $kondisi['rusak_berat'],
                    'jumlah_hilang' => $kondisi['hilang'],
                    'alasan_hilang' => $kondisi['hilang'] > 0 ? 'Tertinggal di lokasi camping' : null,
                    'created_at' => $k['created_at'],
                    'updated_at' => $k['created_at'],
                ];
            }
        }
        DB::table('detail_pengembalian')->insert($rowsDetailKembali);

        $idDetailKembali = [];
        foreach (DB::table('detail_pengembalian')->get(['id', 'pengembalian_id', 'detail_pemesanan_id']) as $d) {
            $idDetailKembali[$d->pengembalian_id][$d->detail_pemesanan_id] = $d->id;
        }

        // 4) denda
        $rowsDenda = [];
        foreach ($dendaPlan as $i => $daftar) {
            $pid = $idPemesanan[$info[$i]['kode']];
            $kid = $idKembali[$pid];

            foreach ($daftar as $d) {
                $rowsDenda[] = [
                    'pengembalian_id' => $kid,
                    'aturan_denda_id' => $d['aturan'],
                    'pemesanan_id' => $pid,
                    'detail_pengembalian_id' => $d['alat'] === null ? null : $idDetailKembali[$kid][$idDetail[$pid][$d['alat']]],
                    'nilai_dasar' => $d['dasar'],
                    'jumlah_denda' => $d['jumlah'],
                    'status' => $info[$i]['lunas'] ? 'lunas' : 'belum_dibayar',
                    'jenis_denda' => $d['jenis'],
                    'nilai_tarif_terkait' => $d['tarif'],
                    'created_at' => $info[$i]['kembali'],
                    'updated_at' => $info[$i]['kembali'],
                ];
            }
        }
        if ($rowsDenda !== []) {
            DB::table('denda')->insert($rowsDenda);
        }

        // 5) stok: booking aktif menahan stok, unit rusak/hilang dari pengembalian
        foreach ($stokAkhir as $id => $s) {
            DB::table('alat')->where('id', $id)->update([
                'stok_tersedia' => max(0, $s['tersedia']),
                'stok_disewa' => $s['disewa'],
                'stok_rusak' => $s['rusak'],
                'stok_total' => $s['total'],
                'updated_at' => now(),
            ]);
        }

        $this->lupakanCache(collect($info)->pluck('pelanggan.id')->unique()->all());

        return [
            'total' => count($pemesananRows),
            'status' => collect($pemesananRows)->countBy('status')->all(),
            'denda' => count($rowsDenda),
            'denda_belum' => collect($rowsDenda)->where('status', 'belum_dibayar')->count(),
            'pendapatan' => (float) collect($rowsBayar)->sum('jumlah'),
        ];
    }

    /**
     * Pilih 2-4 jenis alat. Untuk booking aktif, stok ikut ditahan dan
     * minimal 1 unit per alat selalu disisakan di katalog.
     *
     * @param  \Illuminate\Support\Collection<int, Alat>  $alat
     * @param  array<int, array{tersedia:int,disewa:int,rusak:int,total:int}>  $stok
     * @return array<int, int> alat_id => jumlah
     */
    private function pilihItem($alat, array &$stok, bool $tahanStok): array
    {
        $ids = $alat->keys()->all();
        shuffle($ids);
        $jenis = [2, 2, 3, 3, 4][mt_rand(0, 4)];
        $hasil = [];

        foreach ($ids as $id) {
            if (count($hasil) >= $jenis) {
                break;
            }

            $maks = $tahanStok ? $stok[$id]['tersedia'] - 1 : 3;

            if ($maks < 1) {
                continue;
            }

            $qty = min([1, 1, 1, 2, 2, 3][mt_rand(0, 5)], $maks);
            $hasil[$id] = $qty;

            if ($tahanStok) {
                $stok[$id]['tersedia'] -= $qty;
                $stok[$id]['disewa'] += $qty;
            }
        }

        return $hasil;
    }

    /**
     * Minimal 8 pelanggan aktif. Bila kurang, ditambah akun contoh yang tidak
     * bisa dipakai login (kata sandi acak).
     *
     * @return array<int, User>
     */
    private function siapkanPelanggan(): array
    {
        $daftar = User::where('role', Role::Customer->value)->where('status_akun', 'aktif')->orderBy('id')->get()->all();

        foreach (self::NAMA_PELANGGAN as $nama) {
            if (count($daftar) >= 8) {
                break;
            }

            $email = Str::slug($nama, '.').'@dummy.outgear.test';

            $user = User::firstOrCreate(['email' => $email], [
                'name' => $nama,
                'password' => Str::random(40),
                'role' => Role::Customer,
                'no_telepon' => '0812'.str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
                'status_akun' => 'aktif',
            ]);

            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            $daftar[] = $user;
        }

        return $daftar;
    }

    /**
     * @param  array<int, int>  $idPelanggan
     */
    private function lupakanCache(array $idPelanggan): void
    {
        BadgeAdmin::lupakan();

        foreach ($idPelanggan as $id) {
            BadgeBooking::lupakan((int) $id);
        }
    }
}
