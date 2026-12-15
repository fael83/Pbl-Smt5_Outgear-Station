<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Pemesanan;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use App\Models\Pengembalian;
use App\Models\SerahTerima;
use App\Services\AgendaGudang;

class DashboardController extends Controller
{
    public function index(): View
    {
        $hariIni = now()->toDateString();

        // Definisi SAMA dengan halaman Serah Terima & Pengembalian (AgendaGudang), jadi angkanya selalu cocok.
        $ambilHariIni = AgendaGudang::queryAmbil()->with('pelanggan')->orderBy('tanggal_mulai')->get();
        $kembaliHariIni = AgendaGudang::queryKembali()->with('pelanggan')->orderBy('tanggal_selesai')->get();

        $alatRusak = Alat::where('stok_rusak', '>', 0)
            ->orderByDesc('stok_rusak')
            ->get();

        $ringkasan = [
            'total_ambil' => $ambilHariIni->count(),
            'total_kembali' => $kembaliHariIni->count(),
            // Yang sudah diproses petugas hari ini: menjelaskan kenapa angka "perlu" lebih kecil dari jadwal.
            'sudah_ambil' => SerahTerima::whereDate('created_at', $hariIni)->count(),
            'sudah_kembali' => Pengembalian::whereDate('created_at', $hariIni)->count(),
            'total_rusak' => Alat::sum('stok_rusak'),
        ];

        return view('petugas.dashboard', compact(
            'ambilHariIni',
            'kembaliHariIni',
            'alatRusak',
            'ringkasan'
        ));
    }
    
    public function profile(): View
    {
        return view('petugas.profile');
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . auth()->id(),
            'no_telepon' => 'nullable|string|max:20',
        ]);

        $user = auth()->user();
        $user->name = $request->name;
        $user->email = $request->email;
        $user->no_telepon = $request->no_telepon;
        
        if ($request->filled('password')) {
            $request->validate([
                'password' => 'min:8|confirmed',
            ]);
            $user->password = bcrypt($request->password);
        }

        $user->save();

        return back()->with('success', 'Profil berhasil diperbarui!');
    }
}