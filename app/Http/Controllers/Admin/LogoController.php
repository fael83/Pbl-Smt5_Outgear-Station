<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Branding;
use App\Support\FotoAlat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LogoController extends Controller
{
    public function index()
    {
        return view('admin.pengaturan.logo', [
            'logoUrl' => Branding::logo(),
            'memakaiBawaan' => Branding::pathAktif() === null,
            'supabaseSiap' => FotoAlat::terkonfigurasi(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'logo.required' => 'Pilih berkas logo terlebih dahulu.',
            'logo.image' => 'Berkas harus berupa gambar.',
            'logo.mimes' => 'Format logo harus PNG, JPG, atau WEBP.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ]);

        $berkas = $request->file('logo');
        $ekstensi = strtolower($berkas->guessExtension() ?: 'png');
        // Nama unik supaya browser tidak menampilkan logo lama dari cache.
        $path = 'branding/logo-'.Str::uuid().'.'.$ekstensi;

        try {
            FotoAlat::unggah($path, (string) file_get_contents($berkas->getRealPath()), $berkas->getMimeType() ?: 'image/png');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Logo gagal diunggah ke Supabase Storage. Periksa SUPABASE_* di .env dan pastikan bucket sudah dibuat.');
        }

        $lama = Branding::pathAktif();
        Branding::simpanPath($path);
        FotoAlat::hapus($lama);

        return back()->with('success', 'Logo berhasil diperbarui.');
    }

    public function reset(): RedirectResponse
    {
        $lama = Branding::pathAktif();
        Branding::simpanPath(null);
        FotoAlat::hapus($lama);

        return back()->with('success', 'Logo dikembalikan ke bawaan aplikasi.');
    }
}