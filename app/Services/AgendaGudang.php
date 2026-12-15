<?php

namespace App\Services;

use App\Models\Pemesanan;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder;

/**
 * Data agenda harian petugas gudang: booking yang harus disiapkan/diserahkan
 * dan booking yang harus dikembalikan (hari ini atau sudah lewat).
 */
class AgendaGudang
{
    public static function queryAmbil(): Builder
    {
        return Pemesanan::query()
            ->where('status', 'dikonfirmasi')
            ->whereDate('tanggal_mulai', '<=', today())
            ->whereDoesntHave('serahTerima');
    }

    /** Booking yang perlu DIKEMBALIKAN: sudah diserahkan (ada checklist awal), jatuh tempo hari ini/lewat, belum dikembalikan. */
    public static function queryKembali(): Builder
    {
        return Pemesanan::query()
            ->where('status', 'berlangsung')
            ->whereHas('serahTerima')
            ->whereDate('tanggal_selesai', '<=', today())
            ->whereDoesntHave('pengembalian');
    }

    public function serahTerima(): Collection
    {
        return self::queryAmbil()
            ->with(['pelanggan:id,name,no_telepon', 'detailPemesanan.alat:id,nama,stok_tersedia'])
            ->orderBy('tanggal_mulai')
            ->get()
            ->map(fn (Pemesanan $p): array => [
                'id' => $p->id,
                'kode' => $p->kode_pemesanan,
                'pelanggan' => $p->pelanggan?->name ?? '-',
                'telepon' => $p->pelanggan?->no_telepon ?? '-',
                'tanggal_mulai' => $p->tanggal_mulai->translatedFormat('d M Y'),
                'tanggal_selesai' => $p->tanggal_selesai->translatedFormat('d M Y'),
                'hari_ini' => $p->tanggal_mulai->isToday(),
                'items' => $p->detailPemesanan->map(fn ($d): array => [
                    'detail_id' => $d->id,
                    'alat' => $d->alat?->nama ?? 'Alat dihapus',
                    'jumlah' => (int) $d->jumlah,
                ])->values(),
                'url' => route('petugas.persiapan.serahkan', $p),
            ])
            ->values();
    }

    /**
     * Booking yang sedang disewa dan jatuh tempo hari ini atau sudah lewat.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function pengembalian(): Collection
    {
        return self::queryKembali()
            ->with([
                'pelanggan:id,name,no_telepon',
                'serahTerima.detailSerahTerima',
                'detailPemesanan.alat:id,nama',
            ])
            ->orderBy('tanggal_selesai')
            ->get()
            ->map(function (Pemesanan $p): array {
                $kondisiAwal = $p->serahTerima->flatMap->detailSerahTerima->keyBy('detail_pemesanan_id');

                return [
                    'id' => $p->id,
                    'kode' => $p->kode_pemesanan,
                    'pelanggan' => $p->pelanggan?->name ?? '-',
                    'telepon' => $p->pelanggan?->no_telepon ?? '-',
                    'tanggal_selesai' => $p->tanggal_selesai->translatedFormat('d M Y'),
                    'hari_terlambat' => self::hariTerlambat($p),
                    'items' => $p->detailPemesanan->map(function ($d) use ($kondisiAwal): array {
                        $awal = $kondisiAwal->get($d->id);

                        return [
                            'detail_id' => $d->id,
                            'alat' => $d->alat?->nama ?? 'Alat dihapus',
                            'jumlah' => (int) ($awal?->jumlah_disiapkan ?? $d->jumlah),
                            'kondisi_awal' => $awal?->kondisi_awal ?? 'baik',
                        ];
                    })->values(),
                    'url' => route('petugas.pengembalian.kembalikan', $p),
                ];
            })
            ->values();
    }

    public static function hariTerlambat(Pemesanan $pemesanan): int
    {
        $batas = $pemesanan->tanggal_selesai->copy()->startOfDay();

        return max(0, (int) $batas->diffInDays(today(), false));
    }
}
