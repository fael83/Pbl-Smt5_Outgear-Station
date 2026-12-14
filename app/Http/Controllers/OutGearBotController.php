<?php

namespace App\Http\Controllers;

use App\Models\Pemesanan;
use App\Models\Peralatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OutGearBotController extends Controller
{
    public function handleWebhook(Request $request)
    {
        // Log payload masuk dari Fonnte untuk memudahkan pengecekan
        Log::info('OutGearBot Webhook Masuk:', $request->all());

        // Fonnte mengirim key 'pengirim' (atau 'sender' / 'from' pada tes manual)
        $sender = $request->input('pengirim')
            ?? $request->input('sender')
            ?? $request->input('from');

        $message = strtolower(trim(
            (string) ($request->input('message') ?? $request->input('text') ?? '')
        ));

        // Abaikan jika kosong atau jika pesan berasal dari nomor bot sendiri
        $botNumber = (string) $request->input('device', '6283871983300');
        if (!$sender || $message === '' || $sender === $botNumber) {
            return response()->json(['status' => 'ignored'], 200);
        }

        // Gunakan OUTGEAR_WEB_URL dari .env atau fallback ke domain aktif
        $baseUrl = rtrim((string) env('OUTGEAR_WEB_URL', 'https://www.rebannhhjj.my.id'), '/');

        $reply = $this->generateReply($message, $baseUrl);

        $this->sendWhatsApp((string) $sender, $reply);

        return response()->json(['status' => 'ok'], 200);
    }

    private function generateReply(string $message, string $baseUrl): string
    {
        $urlKatalog = "{$baseUrl}/katalog";
        $urlPanduan = "{$baseUrl}/panduan-sewa";
        $urlBooking = "{$baseUrl}/booking-saya";

        // 1. MENU UTAMA / SAPAAN
        if (in_array($message, ['menu', 'halo', 'hi', 'hai', 'p', 'start', 'mulai', 'info', '0'])) {
            return "🏔️ *HALO! SELAMAT DATANG DI OUTGEAR STATION* ⛺\n"
                 . "Asisten otomatis 24/7 siap membantu persiapan petualanganmu!\n\n"
                 . "Ketik *angka* atau *kata kunci* berikut:\n"
                 . "1️⃣ *KATALOG* — Lihat daftar alat & cek stok real-time\n"
                 . "2️⃣ *PANDUAN* — Syarat, ketentuan & cara sewa\n"
                 . "3️⃣ *STOK* — Ringkasan stok alat tersedia saat ini\n"
                 . "4️⃣ *STATUS [KODE]* — Cek status pesananmu\n"
                 . "5️⃣ *LOKASI* — Alamat Basecamp & jam operasional\n\n"
                 . "🌐 *Website Resmi:* {$baseUrl}";
        }

        // 2. KATALOG PERALATAN
        if (in_array($message, ['1', 'katalog', 'alat', 'sewa', 'harga', 'daftar alat'])) {
            return "🎒 *KATALOG PERALATAN OUTGEAR STATION*\n\n"
                 . "Cek daftar lengkap tenda, carrier, sepatu hiking, cooking set, dan perlengkapan camping beserta *stok real-time* sesuai tanggal trip-mu langsung di web:\n\n"
                 . "🔗 *Buka Katalog:*\n{$urlKatalog}\n\n"
                 . "💡 _Tips: Pilih alat yang diinginkan, klik Sewa, lalu atur tanggal mulai & selesai di Keranjang Belanja._\n\n"
                 . "Ketik *MENU* untuk kembali ke daftar utama.";
        }

        // 3. PANDUAN & CARA SEWA
        if (in_array($message, ['2', 'panduan', 'cara sewa', 'aturan', 'syarat', 'ketentuan'])) {
            return "📖 *PANDUAN & SYARAT SEWA OUTGEAR STATION*\n\n"
                 . "*Alur Penyewaan Singkat:*\n"
                 . "1. Buka katalog & pilih alat di {$urlKatalog}\n"
                 . "2. Tentukan tanggal sewa & jumlah unit di Keranjang\n"
                 . "3. Lakukan Checkout & selesaikan pembayaran via Midtrans\n"
                 . "4. Ambil peralatan di Basecamp sesuai jadwal\n\n"
                 . "🔗 *Baca Panduan Lengkap & Ketentuan:*\n{$urlPanduan}\n\n"
                 . "Ketik *MENU* untuk kembali ke daftar utama.";
        }

        // 4. CEK STOK RINGKAS DARI DATABASE
        if (in_array($message, ['3', 'stok', 'cek stok', 'ready'])) {
            $peralatan = Peralatan::where('stok_tersedia', '>', 0)
                ->orderBy('nama')
                ->take(8)
                ->get();

            if ($peralatan->isEmpty()) {
                return "⚠️ Saat ini semua unit sedang disewa atau dalam pengecekan.\n\n"
                     . "Cek jadwal ketersediaan tanggal lain di:\n{$urlKatalog}";
            }

            $listAlat = "";
            foreach ($peralatan as $item) {
                $tarif = number_format((float) $item->tarif_per_hari, 0, ',', '.');
                $listAlat .= "• *{$item->nama}* — Rp {$tarif}/hari _(Sisa: {$item->stok_tersedia} unit)_\n";
            }

            return "✅ *RINGKASAN ALAT READY SAAT INI*\n\n"
                 . $listAlat . "\n"
                 . "🔗 *Lihat Selengkapnya & Booking:*\n{$urlKatalog}\n\n"
                 . "Ketik *MENU* untuk kembali ke daftar utama.";
        }

        // 5. CEK STATUS PESANAN (Contoh: "status OGS-001" atau "4")
        if ($message === '4' || str_starts_with($message, 'status')) {
            $parts = explode(' ', $message, 2);
            $kode  = isset($parts[1]) ? strtoupper(trim($parts[1])) : '';

            if ($kode === '') {
                return "🔎 *CEK STATUS PEMESANAN*\n\n"
                     . "Ketik format: *STATUS [KODE_BOOKING]*\n"
                     . "Contoh: _STATUS OGS-20261201_\n\n"
                     . "Atau pantau langsung riwayat pesananmu di:\n{$urlBooking}";
            }

            $pesanan = Pemesanan::where('kode_booking', $kode)
                ->orWhere('id', $kode)
                ->first();

            if (!$pesanan) {
                return "❌ Kode pesanan *{$kode}* tidak ditemukan.\n"
                     . "Pastikan kode sudah benar atau cek di halaman:\n{$urlBooking}";
            }

            return "📋 *DETAIL STATUS PESANAN*\n\n"
                 . "• *Kode:* {$kode}\n"
                 . "• *Tanggal Sewa:* {$pesanan->tanggal_mulai} s/d {$pesanan->tanggal_selesai}\n"
                 . "• *Status:* *" . strtoupper($pesanan->status ?? 'Diproses') . "*\n\n"
                 . "🔗 *Lihat Detail Lengkap:*\n{$urlBooking}";
        }

        // 6. LOKASI & JAM OPERASIONAL
        if (in_array($message, ['5', 'lokasi', 'alamat', 'basecamp', 'jam buka'])) {
            return "📍 *BASECAMP OUTGEAR STATION*\n\n"
                 . "• *Lokasi:* Basecamp Malang, Jawa Timur\n"
                 . "• *Jam Operasional:* Setiap Hari, 08.00 – 21.00 WIB\n"
                 . "• *Website:* {$baseUrl}\n\n"
                 . "Ketik *KATALOG* untuk mulai memilih alat.";
        }

        // 7. FALLBACK JIKA KEYWORD TIDAK DIKENALI
        return "Maaf, OutGearBot belum mengenali pesan tersebut 🙏\n\n"
             . "Silakan ketik *MENU* untuk melihat daftar bantuan, atau langsung akses:\n"
             . "🎒 *Katalog Alat:* {$urlKatalog}\n"
             . "📖 *Panduan Sewa:* {$urlPanduan}";
    }

    private function sendWhatsApp(string $target, string $message): void
    {
        try {
            $token = config('services.fonnte.token', env('FONNTE_TOKEN'));
            $url   = config('services.fonnte.url', env('WA_GATEWAY_URL', 'https://api.fonnte.com/send'));

            if (!$token) {
                Log::warning('OutGearBot: FONNTE_TOKEN belum diatur di .env');
                return;
            }

            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->post($url, [
                'target'  => $target,
                'message' => $message,
            ]);

            Log::info('OutGearBot Fonnte Response:', [
                'target' => $target,
                'status' => $response->status(),
                'body'   => $response->json(),
            ]);
        } catch (\Throwable $e) {
            Log::error('OutGearBot Gagal Mengirim Pesan: ' . $e->getMessage());
        }
    }
}