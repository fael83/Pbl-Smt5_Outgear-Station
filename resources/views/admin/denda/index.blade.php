<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>OutGear Station - Kelola Denda</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-theme antialiased font-sans"
      x-data="halamanDenda({
          tabelUrl: {{ Js::from(route('admin.denda.tabel')) }},
          filters: {{ Js::from(['search' => $filters['search'], 'status' => $filters['status'] === 'semua' ? '' : $filters['status'], 'per_page' => (string) $filters['per_page']]) }},
          ringkasan: {{ Js::from($ringkasan) }}
      })">

    <div class="flex min-h-screen relative">

        @include('partials.sidebar-admin')

        <!-- KONTEN UTAMA (Kanan) -->
        <main class="flex-grow flex flex-col min-w-0">
            
            <!-- Header Atas (Bersih, Sesuai Referensi) -->
            <header class="sticky top-0 bg-portal-bg/90 backdrop-blur-md px-10 py-4 z-30 border-b border-zinc-200/60 flex items-center justify-between">
                <div></div> <!-- Spacer kosong agar sisi kanan tetap rapi -->

                <div class="flex items-center gap-3">
                    @include('partials.profil-topbar')
                </div>
            </header>

            <!-- Isi Halaman Kelola Denda (Lega & Tidak Mepet) -->
            <div class="p-10 space-y-8 max-w-[100rem] mx-auto w-full">
                
                <!-- Judul Utama & Badge Informasi di Kanan -->
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-black text-[#1A2024] tracking-tight">Kelola Denda & Kerusakan</h1>
                        <p class="text-xs text-zinc-500 mt-1">Catat dan pantau denda keterlambatan serta biaya penggantian peralatan yang rusak atau hilang.</p>
                    </div>
                    <div class="bg-amber-100 text-amber-800 text-xs font-extrabold px-5 py-2.5 rounded-2xl shadow-sm border border-amber-200/60 self-start md:self-auto flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-600"></span>
                        <span x-text="ringkasanData.belum_dibayar">{{ $ringkasan['belum_dibayar'] }}</span> Tagihan Denda Belum Lunas
                    </div>
                </div>

                <!-- 3 KARTU STATISTIK DENDA -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Denda Keterlambatan</span>
                        <div class="my-2">
                            <div class="text-3xl font-black text-amber-600">Rp <span class="font-heading" x-text="ringkasanData.keterlambatan">{{ $ringkasan['keterlambatan'] }}</span></div>
                        </div>
                        <div class="flex min-h-8 items-center text-[11px] text-zinc-400 font-medium pt-2 border-t border-zinc-100">
                            <span x-text="ringkasanData.belum_dibayar">{{ $ringkasan['belum_dibayar'] }}</span>&nbsp;tagihan belum lunas
                        </div>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Klaim Kerusakan</span>
                        <div class="my-2">
                            <div class="text-3xl font-black text-rose-600">Rp <span class="font-heading" x-text="ringkasanData.kerusakan">{{ $ringkasan['kerusakan'] }}</span></div>
                        </div>
                        <div class="flex min-h-8 items-center text-[11px] text-zinc-400 font-medium pt-2 border-t border-zinc-100">
                            Kerusakan dan kehilangan belum lunas
                        </div>
                    </div>

                    <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Total Terlunasi</span>
                        <div class="my-2">
                            <div class="text-3xl font-black text-emerald-600">Rp <span class="font-heading" x-text="ringkasanData.lunas">{{ $ringkasan['lunas'] }}</span></div>
                        </div>
                        <div class="flex min-h-8 items-center text-[11px] text-zinc-400 font-medium pt-2 border-t border-zinc-100">
                            Total tagihan lunas
                        </div>
                    </div>
                </div>

                <!-- Kartu tabel (diperbarui lewat AJAX, tanpa memuat ulang halaman) -->
                <div x-ref="tabel" @click="tangkapKlik($event)" :class="memuat ? 'opacity-60' : ''" class="transition-opacity">
                    @include('admin.denda._tabel')
                </div>

            </div>
        </main>
    </div>

    @include('partials.status-muat')

</body>
</html>