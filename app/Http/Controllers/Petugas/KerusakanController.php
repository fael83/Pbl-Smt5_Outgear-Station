<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Pemesanan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

class KerusakanController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:berlangsung,selesai'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'in:10,25,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $statusAktif = $validated['status'] ?? 'berlangsung';
        $kataKunci = trim($validated['search'] ?? '');
        $perPage = (int) ($validated['per_page'] ?? 10);

        $daftarBooking = Pemesanan::query()
            ->where('status', $statusAktif)
            ->with([
                'pelanggan:id,name,email,no_telepon',
                'detailPemesanan.alat:id,nama',
                'serahTerima' => static function (HasMany $query): void {
                    $query->select('id', 'pemesanan_id', 'nama_ktp', 'nomor_ktp', 'waktu_serah_terima')
                        ->latest('waktu_serah_terima');
                },
            ])
            ->when($kataKunci !== '', static function (Builder $query) use ($kataKunci): void {
                $query->where(static function (Builder $searchQuery) use ($kataKunci): void {
                    $pola = "%{$kataKunci}%";

                    $searchQuery->whereLike('kode_pemesanan', $pola)
                        ->orWhereHas('pelanggan', static function (Builder $pelangganQuery) use ($pola): void {
                            $pelangganQuery->whereLike('name', $pola)
                                ->orWhereLike('no_telepon', $pola);
                        })
                        ->orWhereHas('detailPemesanan.alat', static function (Builder $alatQuery) use ($pola): void {
                            $alatQuery->whereLike('nama', $pola);
                        });
                });
            })
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();

        $ringkasan = [
            'berlangsung' => Pemesanan::where('status', 'berlangsung')->count(),
            'selesai' => Pemesanan::where('status', 'selesai')->count(),
        ];

        $filters = [
            'status' => $statusAktif,
            'search' => $kataKunci,
            'per_page' => $perPage,
        ];

        return view('petugas.kerusakan', compact('daftarBooking', 'filters', 'ringkasan'));
    }
}
