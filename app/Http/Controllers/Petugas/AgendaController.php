<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\DetailPengembalian;
use App\Models\DetailSerahTerima;
use App\Models\Pemesanan;
use App\Models\Pengembalian;
use App\Models\SerahTerima;
use App\Services\AgendaGudang;
use App\Services\DendaService;
use App\Support\BadgeAdmin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Alur gudang: serah terima (checklist awal + KTP) lalu pengembalian
 * (checklist akhir, stok, denda).
 */
class AgendaController extends Controller
{
    /**
     * Checklist awal + data KTP -> barang diserahkan, booking jadi "berlangsung".
     */
    public function serahkan(Request $request, Pemesanan $pemesanan): JsonResponse
    {
        $data = $request->validate([
            'nama_ktp' => 'required|string|max:255',
            'nomor_ktp' => 'required|digits:16',
            'items' => 'required|array|min:1',
            'items.*.detail_pemesanan_id' => 'required|integer',
            'items.*.jumlah_disiapkan' => 'required|integer|min:0',
            'items.*.kondisi_awal' => 'required|in:baik,kurang_baik',
        ], [
            'nomor_ktp.digits' => 'Nomor KTP harus 16 digit angka.',
            'nama_ktp.required' => 'Nama sesuai KTP wajib diisi.',
        ]);

        if ($pemesanan->status !== 'dikonfirmasi' || $pemesanan->serahTerima()->exists()) {
            return response()->json(['message' => 'Booking ini tidak bisa diserahkan (belum dikonfirmasi atau sudah diserahkan).'], 422);
        }

        $detail = $pemesanan->detailPemesanan()->get()->keyBy('id');
        $baris = collect($data['items'])->keyBy('detail_pemesanan_id');

        if ($detail->keys()->sort()->values()->all() !== $baris->keys()->map(fn ($k) => (int) $k)->sort()->values()->all()) {
            return response()->json(['message' => 'Daftar alat tidak sesuai dengan booking.'], 422);
        }

        foreach ($baris as $id => $b) {
            if ((int) $b['jumlah_disiapkan'] > $detail[(int) $id]->jumlah) {
                return response()->json(['message' => 'Jumlah disiapkan tidak boleh melebihi jumlah yang dipesan.'], 422);
            }
        }

        DB::transaction(function () use ($pemesanan, $data, $detail, $baris): void {
            $serah = SerahTerima::create([
                'pemesanan_id' => $pemesanan->id,
                'user_id' => auth()->id(),
                'waktu_serah_terima' => now(),
                'nama_ktp' => $data['nama_ktp'],
                'nomor_ktp' => $data['nomor_ktp'],
                'status_serah_terima' => 'diambil',
            ]);

            foreach ($baris as $id => $b) {
                DetailSerahTerima::create([
                    'serah_terima_id' => $serah->id,
                    'detail_pemesanan_id' => (int) $id,
                    'jumlah_disiapkan' => (int) $b['jumlah_disiapkan'],
                    'kondisi_awal' => $b['kondisi_awal'],
                ]);

                // Yang dipesan tapi tidak jadi diserahkan dilepas dari stok yang dipesan.
                $selisih = $detail[(int) $id]->jumlah - (int) $b['jumlah_disiapkan'];

                if ($selisih > 0 && $alat = Alat::query()->lockForUpdate()->find($detail[(int) $id]->alat_id)) {
                    $alat->update([
                        'stok_tersedia' => $alat->stok_tersedia + $selisih,
                        'stok_disewa' => max(0, $alat->stok_disewa - $selisih),
                    ]);
                }
            }

            $pemesanan->update(['status' => 'berlangsung']);
        });

        Cache::forget('pemesanan.statistik');

        return response()->json(['message' => 'Serah terima berhasil disimpan. Barang diserahkan ke customer.']);
    }

    /**
     * Checklist akhir: simpan kondisi per barang, perbarui stok, hitung denda.
     */
    public function kembalikan(Request $request, Pemesanan $pemesanan, DendaService $denda): JsonResponse
    {
        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.detail_pemesanan_id' => 'required|integer',
            'items.*.baik' => 'required|integer|min:0',
            'items.*.rusak_ringan' => 'required|integer|min:0',
            'items.*.rusak_berat' => 'required|integer|min:0',
            'items.*.hilang' => 'required|integer|min:0',
            'items.*.alasan_hilang' => 'nullable|string|max:500',
        ]);

        if ($pemesanan->status !== 'berlangsung' || $pemesanan->pengembalian()->exists()) {
            return response()->json(['message' => 'Booking ini tidak sedang disewa atau pengembaliannya sudah dicatat.'], 422);
        }

        $serah = $pemesanan->serahTerima()->with('detailSerahTerima')->latest('id')->first();
        $diserahkan = $serah?->detailSerahTerima->keyBy('detail_pemesanan_id') ?? collect();
        $detail = $pemesanan->detailPemesanan()->get()->keyBy('id');
        $baris = collect($data['items'])->keyBy(fn ($b) => (int) $b['detail_pemesanan_id']);

        if ($detail->keys()->sort()->values()->all() !== $baris->keys()->sort()->values()->all()) {
            return response()->json(['message' => 'Daftar alat tidak sesuai dengan booking.'], 422);
        }

        foreach ($baris as $id => $b) {
            $target = (int) ($diserahkan->get($id)?->jumlah_disiapkan ?? $detail[$id]->jumlah);
            $total = $b['baik'] + $b['rusak_ringan'] + $b['rusak_berat'] + $b['hilang'];

            if ($total !== $target) {
                $nama = $detail[$id]->alat?->nama ?? 'Alat';

                return response()->json(['message' => "{$nama}: jumlah baik + rusak + hilang harus sama dengan {$target} unit yang diserahkan (sekarang {$total})."], 422);
            }
        }

        $hariTerlambat = AgendaGudang::hariTerlambat($pemesanan);

        $pengembalian = DB::transaction(function () use ($pemesanan, $baris, $detail, $diserahkan, $serah, $hariTerlambat): Pengembalian {
            $pengembalian = Pengembalian::create([
                'pemesanan_id' => $pemesanan->id,
                'user_id' => auth()->id(),
                'waktu_pengambilan' => now(),
                'waktu_submit' => now(),
                'hari_terlambat' => $hariTerlambat,
            ]);

            foreach ($baris as $id => $b) {
                DetailPengembalian::create([
                    'pengembalian_id' => $pengembalian->id,
                    'detail_pemesanan_id' => $id,
                    'jumlah_baik' => $b['baik'],
                    'jumlah_rusak' => $b['rusak_ringan'],
                    'jumlah_rusak_berat' => $b['rusak_berat'],
                    'jumlah_hilang' => $b['hilang'],
                    'alasan_hilang' => $b['hilang'] > 0 ? ($b['alasan_hilang'] ?? null) : null,
                ]);

                // Stok: baik kembali tersedia, rusak masuk stok rusak, hilang keluar dari total.
                $alat = Alat::query()->lockForUpdate()->find($detail[$id]->alat_id);

                if ($alat) {
                    $dipinjam = (int) ($diserahkan->get($id)?->jumlah_disiapkan ?? $detail[$id]->jumlah);

                    $alat->update([
                        'stok_disewa' => max(0, $alat->stok_disewa - $dipinjam),
                        'stok_tersedia' => $alat->stok_tersedia + $b['baik'],
                        'stok_rusak' => $alat->stok_rusak + $b['rusak_ringan'] + $b['rusak_berat'],
                        'stok_total' => max(0, $alat->stok_total - $b['hilang']),
                    ]);
                }
            }

            $serah?->update(['status_serah_terima' => 'dikembalikan']);
            $pemesanan->update(['status' => 'selesai']);

            return $pengembalian;
        });

        $denda->sinkronkan($pengembalian);

        Cache::forget('pemesanan.statistik');
        BadgeAdmin::lupakan();

        $totalDenda = (float) $pemesanan->denda()->where('status', 'belum_dibayar')->sum('jumlah_denda');

        return response()->json([
            'message' => 'Checklist akhir tersimpan. Stok peralatan diperbarui'
                .($totalDenda > 0 ? '. Denda Rp '.number_format($totalDenda, 0, ',', '.').' ditagihkan di halaman Pembayaran admin.' : '.').' Pelunasan muncul di halaman Pembayaran admin.',
        ]);
    }
}
