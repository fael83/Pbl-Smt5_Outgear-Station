<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Pemesanan;
use App\Models\Pembayaran;
use App\Models\Denda;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LaporanController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LAPORAN PENYEWAAN
    |--------------------------------------------------------------------------
    */

    /**
     * Query utama laporan penyewaan.
     * Filter tanggal diseragamkan menggunakan tanggal_mulai sewa pada tabel pemesanan.
     */
    private function queryLaporan(Request $request): Builder
    {
        $query = Pemesanan::with(['pelanggan', 'pembayaran']);

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('tanggal_mulai', '>=', $request->tanggal_mulai);
        }

        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('tanggal_mulai', '<=', $request->tanggal_selesai);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $query;
    }

    /**
     * Menghitung ringkasan laporan penyewaan.
     */
    private function ringkasanLaporan(Builder $query): array
    {
        $queryPendapatan = Pembayaran::where('status_transaksi', 'berhasil')
            ->whereIn('pemesanan_id', (clone $query)->select('id'));

        return [
            'total_pemesanan' => (clone $query)->count(),
            'pemesanan_selesai' => (clone $query)->where('status', 'selesai')->count(),
            'menunggu_pembayaran' => (clone $query)->where('status', 'menunggu_pembayaran')->count(),
            'total_pendapatan' => $queryPendapatan->sum('jumlah'),
        ];
    }

    /**
     * Menyusun data grafik tren (Harian / Bulanan / Tahunan) dengan perbandingan periode sebelumnya.
     * Tanggal/bulan yang belum lewat dan belum memiliki data diberi nilai null agar garis berhenti rapi.
     */
    private function buildGrafikTren(Request $request, string $periode): array
    {
        $now = now();
        $refDate = $request->filled('tanggal_mulai')
            ? Carbon::parse($request->tanggal_mulai)
            : $now->copy();

        $baseQuery = Pemesanan::query();
        if ($request->filled('status')) {
            $baseQuery->where('status', $request->status);
        }

        if ($periode === 'harian') {
            $bulanIniStart = $refDate->copy()->startOfMonth();
            $bulanIniEnd = $refDate->copy()->endOfMonth();

            $bulanLaluStart = $refDate->copy()->subMonthNoOverflow()->startOfMonth();
            $bulanLaluEnd = $refDate->copy()->subMonthNoOverflow()->endOfMonth();

            $dataBulanIni = (clone $baseQuery)
                ->whereBetween('tanggal_mulai', [$bulanIniStart, $bulanIniEnd])
                ->get()
                ->groupBy(fn($item) => (int) $item->tanggal_mulai->format('j'));

            $dataBulanLalu = (clone $baseQuery)
                ->whereBetween('tanggal_mulai', [$bulanLaluStart, $bulanLaluEnd])
                ->get()
                ->groupBy(fn($item) => (int) $item->tanggal_mulai->format('j'));

            $jumlahHari = max($bulanIniStart->daysInMonth, $bulanLaluStart->daysInMonth);
            $labels = [];
            $seriesIni = [];
            $seriesLalu = [];

            for ($hari = 1; $hari <= $jumlahHari; $hari++) {
                $labels[] = (string) $hari;

                $countIni = isset($dataBulanIni[$hari]) ? $dataBulanIni[$hari]->count() : 0;
                if ($hari <= $bulanIniStart->daysInMonth) {
                    $tglIni = $bulanIniStart->copy()->day($hari)->startOfDay();
                    $seriesIni[] = ($tglIni->gt($now->copy()->endOfDay()) && $countIni === 0) ? null : $countIni;
                } else {
                    $seriesIni[] = null;
                }

                $countLalu = isset($dataBulanLalu[$hari]) ? $dataBulanLalu[$hari]->count() : 0;
                $seriesLalu[] = ($hari <= $bulanLaluStart->daysInMonth) ? $countLalu : null;
            }

            return [
                'labels' => $labels,
                'datasets' => [
                    [
                        'label' => $bulanIniStart->translatedFormat('M Y'),
                        'data' => $seriesIni,
                        'primary' => true,
                    ],
                    [
                        'label' => $bulanLaluStart->translatedFormat('M Y'),
                        'data' => $seriesLalu,
                        'primary' => false,
                    ],
                ],
            ];
        }

        if ($periode === 'tahunan') {
            $semua = (clone $baseQuery)
                ->whereNotNull('tanggal_mulai')
                ->get()
                ->groupBy(fn($item) => (int) $item->tanggal_mulai->format('Y'));

            $tahunSekarang = $refDate->year;
            $tahunList = $semua->keys()
                ->merge([$tahunSekarang - 2, $tahunSekarang - 1, $tahunSekarang])
                ->unique()
                ->sort()
                ->values();

            $labels = $tahunList->map(fn($y) => (string) $y)->all();
            $series = $tahunList->map(fn($y) => isset($semua[$y]) ? $semua[$y]->count() : 0)->all();

            return [
                'labels' => $labels,
                'datasets' => [
                    [
                        'label' => 'Jumlah Pemesanan',
                        'data' => $series,
                        'primary' => true,
                    ],
                ],
            ];
        }

        // Default: Mode Bulanan (Jan - Des, Tahun ini vs Tahun lalu).
        $tahunIni = $refDate->year;
        $tahunLalu = $tahunIni - 1;

        $dataTahunIni = (clone $baseQuery)
            ->whereYear('tanggal_mulai', $tahunIni)
            ->get()
            ->groupBy(fn($item) => (int) $item->tanggal_mulai->format('n'));

        $dataTahunLalu = (clone $baseQuery)
            ->whereYear('tanggal_mulai', $tahunLalu)
            ->get()
            ->groupBy(fn($item) => (int) $item->tanggal_mulai->format('n'));

        $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $seriesIni = [];
        $seriesLalu = [];

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $countIni = isset($dataTahunIni[$bulan]) ? $dataTahunIni[$bulan]->count() : 0;
            $isFutureMonth = ($tahunIni > $now->year) || ($tahunIni === $now->year && $bulan > $now->month);
            $seriesIni[] = ($isFutureMonth && $countIni === 0) ? null : $countIni;

            $seriesLalu[] = isset($dataTahunLalu[$bulan]) ? $dataTahunLalu[$bulan]->count() : 0;
        }

        return [
            'labels' => $namaBulan,
            'datasets' => [
                [
                    'label' => 'Tahun ' . $tahunIni,
                    'data' => $seriesIni,
                    'primary' => true,
                ],
                [
                    'label' => 'Tahun ' . $tahunLalu,
                    'data' => $seriesLalu,
                    'primary' => false,
                ],
            ],
        ];
    }

    /**
     * Halaman utama laporan penyewaan.
     */
    public function index(Request $request)
    {
        $periode = $request->input('periode', 'bulanan');
        if (!in_array($periode, ['harian', 'bulanan', 'tahunan'], true)) {
            $periode = 'bulanan';
        }

        $query = $this->queryLaporan($request);

        $ringkasan = $this->ringkasanLaporan($query);

        // Data tabel dengan pagination.
        $pemesanan = (clone $query)
            ->orderByDesc('tanggal_mulai')
            ->paginate(10)
            ->withQueryString();

        // Data grafik tren (dengan perbandingan).
        $grafikTren = $this->buildGrafikTren($request, $periode);

        // Data grafik status.
        $dataGrafik = (clone $query)->get();

        $namaStatus = [
            'menunggu_pembayaran' => 'Menunggu Pembayaran',
            'dikonfirmasi' => 'Dikonfirmasi',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];

        $grafikStatus = [
            'labels' => array_values($namaStatus),
            'data' => collect(array_keys($namaStatus))
                ->map(fn($status) => $dataGrafik->where('status', $status)->count())
                ->values(),
        ];

        // Respons AJAX untuk memperbarui ringkasan, tabel, dan grafik.
        if ($request->ajax()) {
            return response()->json([
                'ringkasan_html' => view('owner.partials.laporan-ringkasan', compact('ringkasan'))->render(),
                'tabel_html' => view('owner.partials.laporan-tabel', compact('pemesanan'))->render(),
                'grafikTren' => $grafikTren,
                'grafikStatus' => $grafikStatus,
                'periode' => $periode,
            ]);
        }

        return view('owner.laporan', compact(
            'pemesanan',
            'ringkasan',
            'grafikTren',
            'grafikStatus',
            'periode'
        ));
    }

    /**
     * Ekspor laporan penyewaan ke CSV.
     */
    public function exportCsv(Request $request)
    {
        $data = $this->queryLaporan($request)
            ->orderByDesc('tanggal_mulai')
            ->get();

        $namaFile = 'laporan-penyewaan-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $file = fopen('php://output', 'w');

            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Kode Pemesanan',
                'Pelanggan',
                'Tanggal Mulai',
                'Tanggal Selesai',
                'Total Biaya',
                'Status Pemesanan',
                'Status Pembayaran',
            ]);

            foreach ($data as $item) {
                $pembayaranBerhasil = $item->pembayaran
                    ->contains('status_transaksi', 'berhasil');

                fputcsv($file, [
                    $item->kode_pemesanan,
                    $item->pelanggan?->name ?? '-',
                    $item->tanggal_mulai?->format('Y-m-d') ?? '-',
                    $item->tanggal_selesai?->format('Y-m-d') ?? '-',
                    $item->total_biaya ?? 0,
                    $item->status ?? '-',
                    $pembayaranBerhasil ? 'Berhasil' : 'Belum Berhasil',
                ]);
            }

            fclose($file);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Ekspor laporan penyewaan ke PDF.
     */
    public function exportPdf(Request $request)
    {
        $query = $this->queryLaporan($request);

        $ringkasan = $this->ringkasanLaporan($query);

        $pemesanan = (clone $query)
            ->orderByDesc('tanggal_mulai')
            ->get();

        $pdf = Pdf::loadView('owner.laporan-pdf', compact(
            'ringkasan',
            'pemesanan'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('laporan-penyewaan-' . now()->format('Ymd-His') . '.pdf');
    }

    /*
    |--------------------------------------------------------------------------
    | LAPORAN TREN PENDAPATAN BULANAN
    |--------------------------------------------------------------------------
    */

    private function queryPendapatan(Request $request)
    {
        $query = Pembayaran::with('pemesanan')
            ->where('status_transaksi', 'berhasil')
            ->whereNotNull('waktu_bayar');

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('waktu_bayar', '>=', $request->tanggal_mulai);
        }

        if ($request->filled('tanggal_selesai')) {
            $query->whereDate('waktu_bayar', '<=', $request->tanggal_selesai);
        }

        return $query;
    }

    public function trenPendapatan(Request $request)
    {
        $dataPembayaran = $this->queryPendapatan($request)
            ->orderBy('waktu_bayar')
            ->get();

        $kelompokBulan = $dataPembayaran->groupBy(
            fn($item) => $item->waktu_bayar?->format('Y-m')
        )->filter(
            fn($items, $bulan) => $bulan !== null
        );

        $grafikPendapatan = [
            'labels' => $kelompokBulan->keys()
                ->map(fn($bulan) => Carbon::createFromFormat('Y-m', $bulan)->format('M Y'))
                ->values(),

            'data' => $kelompokBulan
                ->map(fn($items) => (float) $items->sum('jumlah'))
                ->values(),
        ];

        $ringkasan = [
            'total_pendapatan' => $dataPembayaran->sum('jumlah'),
            'total_transaksi' => $dataPembayaran->count(),
            'rata_rata_transaksi' => $dataPembayaran->count() > 0 ? $dataPembayaran->avg('jumlah') : 0,
        ];

        $pendapatanBulanan = $kelompokBulan->map(function ($items, $bulan) {
            return [
                'bulan' => Carbon::createFromFormat('Y-m', $bulan)->translatedFormat('F Y'),
                'jumlah_transaksi' => $items->count(),
                'total_pendapatan' => $items->sum('jumlah'),
            ];
        })->values();

        return view('owner.laporan-pendapatan', compact(
            'ringkasan',
            'grafikPendapatan',
            'pendapatanBulanan'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | LAPORAN REKAP DENDA
    |--------------------------------------------------------------------------
    */

    public function rekapDenda(Request $request)
    {
        $query = Denda::with(['pemesanan.pelanggan']);

        if ($request->filled('tanggal_mulai')) {
            $query->whereHas('pemesanan', function ($q) use ($request) {
                $q->whereDate('tanggal_mulai', '>=', $request->tanggal_mulai);
            });
        }

        if ($request->filled('tanggal_selesai')) {
            $query->whereHas('pemesanan', function ($q) use ($request) {
                $q->whereDate('tanggal_mulai', '<=', $request->tanggal_selesai);
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('jenis_denda')) {
            $query->where('jenis_denda', $request->jenis_denda);
        }

        $dataDenda = (clone $query)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $semuaDenda = (clone $query)->get();

        $ringkasan = [
            'total_denda' => $semuaDenda->sum('jumlah_denda'),
            'jumlah_data' => $semuaDenda->count(),
            'belum_dibayar' => $semuaDenda->where('status', 'belum_dibayar')->sum('jumlah_denda'),
            'sudah_dibayar' => $semuaDenda->whereIn('status', ['lunas', 'dibayar'])->sum('jumlah_denda'),
        ];

        $jenisDenda = \Illuminate\Support\Facades\DB::table('aturan_denda')
            ->orderBy('id')
            ->pluck('jenis_denda');

        $grafikJenis = [
            'labels' => $jenisDenda
                ->map(fn($jenis) => ucfirst(str_replace('_', ' ', $jenis)))
                ->values(),

            'data' => $jenisDenda
                ->map(fn($jenis) => (float) $semuaDenda->where('jenis_denda', $jenis)->sum('jumlah_denda'))
                ->values(),
        ];

        return view('owner.laporan-denda', compact(
            'dataDenda',
            'ringkasan',
            'grafikJenis',
            'jenisDenda'
        ));
    }
}