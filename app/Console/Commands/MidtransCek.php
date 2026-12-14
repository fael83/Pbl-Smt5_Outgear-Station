<?php

namespace App\Console\Commands;

use App\Models\Pembayaran;
use App\Services\MidtransService;
use App\Services\PembayaranService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Pemeriksaan satu perintah untuk masalah "bayar sukses di Midtrans tapi status di aplikasi tetap pending".
 *
 *   php artisan midtrans:cek                       -> cek konfigurasi, koneksi ke Midtrans, dan kolom database
 *   php artisan midtrans:cek ORD-20261214-XXXXX-DP -> + bandingkan status di Midtrans dengan database
 *   php artisan midtrans:cek ORD-...-DP --terapkan -> + terapkan status Midtrans ke database SEKARANG
 *                                                     (error aslinya ditampilkan, tidak disembunyikan)
 */
class MidtransCek extends Command
{
    protected $signature = 'midtrans:cek {order? : transaction_id pembayaran, mis. ORD-20261214-GSO5O-DP} {--terapkan : terapkan status dari Midtrans ke database}';

    protected $description = 'Diagnosa integrasi Midtrans (konfigurasi, koneksi, kolom database, status satu order)';

    public function handle(MidtransService $midtrans, PembayaranService $layanan): int
    {
        $this->line('<options=bold>1. Konfigurasi</>');
        $serverKey = (string) config('services.midtrans.server_key');
        $clientKey = (string) config('services.midtrans.client_key');
        $produksi = (bool) config('services.midtrans.is_production');

        $this->line('   APP_ENV                : '.config('app.env'));
        $this->line('   APP_URL                : '.config('app.url'));
        $this->line('   MIDTRANS_IS_PRODUCTION : '.($produksi ? 'true (PRODUCTION)' : 'false (SANDBOX)'));
        $this->line('   Server Key             : '.($serverKey === '' ? 'KOSONG' : $this->tipeKunci($serverKey)));
        $this->line('   Client Key             : '.($clientKey === '' ? 'KOSONG' : $this->tipeKunci($clientKey)));

        if ($serverKey !== '' && $this->cocokMode($serverKey, $produksi) === false) {
            $this->error('   !! Server Key tidak cocok dengan MIDTRANS_IS_PRODUCTION. Ini penyebab umum cek status ditolak (401) dan signature webhook tidak valid.');
        }

        $this->line('   URL notifikasi yang harus diisi di dashboard Midtrans (Settings > Configuration > Payment Notification URL):');
        $this->line('   '.rtrim((string) config('app.url'), '/').'/midtrans/notifikasi');

        $this->newLine();
        $this->line('<options=bold>2. Koneksi ke API Midtrans</>');

        try {
            $hasil = $midtrans->cekStatus('CEK-KONEKSI-'.time());
            $this->info($hasil === null
                ? '   OK: Midtrans bisa dihubungi dan Server Key diterima (order uji memang tidak ada).'
                : '   Terhubung, balasan tak terduga: '.json_encode($hasil));
        } catch (\Throwable $e) {
            $this->error('   GAGAL: '.class_basename($e).' - '.$e->getMessage());
            $this->line('   (cURL error 60 = PHP belum punya sertifikat CA: set curl.cainfo di php.ini.)');
        }

        $this->newLine();
        $this->line('<options=bold>3. Kolom database pembayaran.metode_pembayaran</>');

        if (DB::getDriverName() === 'pgsql') {
            $kolom = DB::selectOne("select data_type, character_maximum_length, is_nullable from information_schema.columns where table_name = 'pembayaran' and column_name = 'metode_pembayaran'");
            $this->line('   tipe: '.($kolom->data_type ?? '?').'('.($kolom->character_maximum_length ?? '-').'), nullable: '.($kolom->is_nullable ?? '?'));

            $check = collect(DB::select("select conname, pg_get_constraintdef(oid) as def from pg_constraint where conrelid = 'pembayaran'::regclass and contype = 'c'"))
                ->filter(fn ($c) => str_contains((string) $c->def, 'metode_pembayaran'));

            if ($check->isNotEmpty()) {
                $this->error('   !! Masih ada CHECK constraint yang membatasi metode (qris/card), jadi metode lain dari Midtrans (gopay, bank_transfer, dst.) akan DITOLAK database:');
                $check->each(fn ($c) => $this->line('      '.$c->conname.': '.$c->def));
                $this->line('   Perbaiki: php artisan migrate --force   (migrasi 2026_11_06_000001 membuang constraint ini).');
            } else {
                $this->info('   OK: tidak ada constraint yang membatasi metode pembayaran.');
            }
        } else {
            $this->line('   (dilewati: bukan PostgreSQL)');
        }

        $order = $this->argument('order');

        if (! $order) {
            $this->newLine();
            $this->line('Tambahkan kode order untuk memeriksa satu pembayaran: php artisan midtrans:cek ORD-...-DP');

            return self::SUCCESS;
        }

        $this->newLine();
        $this->line('<options=bold>4. Order '.$order.'</>');

        $pembayaran = Pembayaran::query()->where('transaction_id', $order)->first();
        $this->line('   Database : '.($pembayaran
            ? "pembayaran #{$pembayaran->id}, status {$pembayaran->status_transaksi}, jumlah {$pembayaran->jumlah}, metode ".($pembayaran->metode_pembayaran ?? '-')
            : 'TIDAK ADA di tabel pembayaran (cek penulisan order, atau order diganti saat "ganti metode")'));

        try {
            $data = $midtrans->cekStatus($order);
        } catch (\Throwable $e) {
            $this->error('   Midtrans : GAGAL - '.$e->getMessage());

            return self::FAILURE;
        }

        if ($data === null) {
            $this->warn('   Midtrans : order tidak dikenal (pelanggan belum membuka pop-up, atau order ini sudah diganti).');

            return self::SUCCESS;
        }

        $this->line('   Midtrans : transaction_status='.($data['transaction_status'] ?? '?')
            .', payment_type='.($data['payment_type'] ?? '?')
            .', gross_amount='.($data['gross_amount'] ?? '?')
            .', fraud_status='.($data['fraud_status'] ?? '-'));

        if ($pembayaran && isset($data['gross_amount'])
            && (int) round((float) $data['gross_amount']) !== (int) round((float) $pembayaran->jumlah)) {
            $this->error('   !! Nominal Midtrans ('.$data['gross_amount'].') berbeda dengan database ('.$pembayaran->jumlah.'); aplikasi sengaja menolak menerapkannya.');
        }

        if ($this->option('terapkan') && $pembayaran) {
            $this->newLine();
            $this->line('   Menerapkan status Midtrans ke database ...');

            try {
                $baru = $layanan->terapkanDariMidtrans($pembayaran, $data);
                $this->info('   Selesai. Status pembayaran sekarang: '.$baru->fresh()->status_transaksi.', status booking: '.$baru->pemesanan->fresh()->status);
            } catch (\Throwable $e) {
                $this->error('   GAGAL MENYIMPAN: '.get_class($e));
                $this->line('   '.$e->getMessage());
                $this->line('   Inilah penyebab sebenarnya status tidak berubah.');

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }

    private function tipeKunci(string $kunci): string
    {
        $awal = substr($kunci, 0, 14);

        if (str_starts_with($kunci, 'SB-Mid-')) {
            return "SANDBOX ({$awal}...)";
        }

        return str_starts_with($kunci, 'Mid-') ? "PRODUCTION ({$awal}...)" : "format tidak dikenal ({$awal}...)";
    }

    private function cocokMode(string $kunci, bool $produksi): ?bool
    {
        if (str_starts_with($kunci, 'SB-Mid-')) {
            return ! $produksi;
        }

        return str_starts_with($kunci, 'Mid-') ? $produksi : null;
    }
}
