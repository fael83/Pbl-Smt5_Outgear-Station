@extends('layouts.panel', ['title' => 'Data Pelanggan'])

@php
    $filterAwal = [
        'search' => $filters['search'],
        'status' => $filters['status'],
        'per_page' => (string) $filters['per_page'],
    ];

    // Tab status di atas tabel. `url` menjadi fallback saat JavaScript mati,
    // sedangkan klik normal ditangani Alpine lewat pilihStatus().
    $tabStatus = collect([
        ['kunci' => 'semua', 'label' => 'Semua', 'kunci_ringkasan' => 'total_pelanggan'],
        ['kunci' => 'aktif', 'label' => 'Aktif', 'kunci_ringkasan' => 'pelanggan_aktif'],
        ['kunci' => 'nonaktif', 'label' => 'Nonaktif', 'kunci_ringkasan' => 'pelanggan_nonaktif'],
    ])->map(function (array $tab) use ($filters): array {
        $tab['url'] = route('admin.pelanggan', array_filter([
            'search' => $filters['search'],
            'status' => $tab['kunci'] === 'semua' ? null : $tab['kunci'],
            'per_page' => $filters['per_page'],
        ], static fn ($nilai): bool => $nilai !== null && $nilai !== ''));

        return $tab;
    })->all();

    // Tautan ekspor mengikuti filter yang sedang aktif (fallback tanpa JS).
    $tautanEkspor = route('admin.pelanggan.ekspor', array_filter([
        'search' => $filters['search'],
        'status' => $filters['status'] !== 'semua' ? $filters['status'] : null,
    ], static fn ($nilai): bool => filled($nilai)));
@endphp

@section('content')
    <div class="space-y-6"
         x-data="halamanPelanggan({
            tabelUrl: {{ Js::from(route('admin.pelanggan.tabel')) }},
            eksporUrl: {{ Js::from(route('admin.pelanggan.ekspor')) }},
            createUrl: {{ Js::from(route('admin.pelanggan.store')) }},
            updateUrlTemplate: {{ Js::from(route('admin.pelanggan.update', ['pelanggan' => '__ID__'])) }},
            items: {{ Js::from($dataPelanggan) }},
            filters: {{ Js::from($filterAwal) }},
            ringkasan: {{ Js::from($ringkasan) }},
            modalTerbuka: {{ $errors->hasAny(['name', 'email', 'no_telepon', 'password', 'status_akun']) ? 'true' : 'false' }},
            formMode: {{ Js::from(old('form_mode', 'create')) }},
            oldValues: {{ Js::from([
                'id' => old('pelanggan_id'),
                'name' => old('name', ''),
                'email' => old('email', ''),
                'no_telepon' => old('no_telepon', ''),
                'status_akun' => old('status_akun', 'aktif'),
            ]) }}
         })">

        <!-- Judul & Aksi -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-[#1A2024] tracking-tight">Data Pelanggan</h1>
                <p class="text-xs text-gray-500 mt-1 max-w-2xl">
                    Kelola data pelanggan, status akun, dan riwayat penyewaan.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="bukaTambah()"
                        class="px-4 py-2.5 bg-[#D86B43] text-white text-xs font-bold rounded-xl hover:bg-[#D86B43]/90 transition shadow-sm">
                    + Tambah Pelanggan
                </button>
            </div>
        </div>

        <!-- Kartu Statistik (dihitung dari tabel users) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Total Pelanggan</span>
                <div class="my-2">
                    <p class="text-3xl font-black font-heading text-[#1A2024]"
                       x-text="ringkasanData.total_pelanggan">{{ $ringkasan['total_pelanggan'] }}</p>
                </div>
                <div class="flex min-h-8 items-center text-[11px] text-zinc-400 font-medium pt-2 border-t border-zinc-100">
                    +<span x-text="ringkasanData.pelanggan_baru">{{ $ringkasan['pelanggan_baru'] }}</span> pelanggan bulan ini
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Akun Aktif</span>
                <div class="my-2">
                    <p class="text-3xl font-black font-heading text-emerald-600"
                       x-text="ringkasanData.pelanggan_aktif">{{ $ringkasan['pelanggan_aktif'] }}</p>
                </div>
                <div class="flex min-h-8 items-center text-[11px] text-zinc-400 font-medium pt-2 border-t border-zinc-100"
                     x-text="rasio(ringkasanData.pelanggan_aktif, ringkasanData.total_pelanggan) + '% aktif'">
                    {{ $ringkasan['total_pelanggan'] > 0 ? round($ringkasan['pelanggan_aktif'] / $ringkasan['total_pelanggan'] * 100, 1) : 0 }}% aktif
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Akun Nonaktif</span>
                <div class="my-2">
                    <p class="text-3xl font-black font-heading text-[#D86B43]"
                       x-text="ringkasanData.pelanggan_nonaktif">{{ $ringkasan['pelanggan_nonaktif'] }}</p>
                </div>
                <div class="flex min-h-8 items-center text-[11px] text-zinc-400 font-medium pt-2 border-t border-zinc-100"
                     x-text="rasio(ringkasanData.pelanggan_nonaktif, ringkasanData.total_pelanggan) + '% dari total'">
                    {{ $ringkasan['total_pelanggan'] > 0 ? round($ringkasan['pelanggan_nonaktif'] / $ringkasan['total_pelanggan'] * 100, 1) : 0 }}% dari total
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Pelanggan Baru</span>
                <div class="my-2">
                    <p class="text-3xl font-black font-heading text-[#15AEEA]"
                       x-text="ringkasanData.pelanggan_baru">{{ $ringkasan['pelanggan_baru'] }}</p>
                </div>
                <div class="flex min-h-8 items-center text-[11px] text-zinc-400 font-medium pt-2 border-t border-zinc-100">Bulan berjalan</div>
            </div>
        </div>


        <!-- Tabel Data Pelanggan (diperbarui lewat AJAX, tanpa reload halaman) -->
        <div class="relative">
            <div x-ref="tabel" @click="tangkapKlik($event)" :class="memuat ? 'opacity-60' : ''" class="transition-opacity">
                @include('admin.pelanggan._tabel')
            </div>
        </div>

        <!-- Form pelanggan baru -->
        <template x-teleport="body">
            <div x-cloak x-show="modalTerbuka" x-transition.opacity
                 class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-[#1A2024]/50 p-4 backdrop-blur-[2px] sm:p-6"
                 @keydown.escape.window="modalTerbuka = false">
                <div class="flex max-h-[calc(100vh-2rem)] w-full max-w-xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl sm:max-h-[calc(100vh-3rem)]"
                     @click.outside="modalTerbuka = false">
                    <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 p-5 sm:p-6">
                        <div>
                            <h2 class="text-lg font-bold text-[#1A2024]"
                                x-text="formMode === 'edit' ? 'Edit Pelanggan' : 'Tambah Pelanggan'">Tambah Pelanggan</h2>
                            <p class="mt-0.5 text-xs text-gray-500"
                               x-text="formMode === 'edit' ? 'Perbarui data akun pelanggan.' : 'Buat akun pelanggan baru.'">
                                Buat akun pelanggan baru.
                            </p>
                        </div>
                        <button type="button" @click="modalTerbuka = false"
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-500 transition hover:bg-gray-200"
                                aria-label="Tutup form">✕</button>
                    </div>

                    <form method="POST" action="{{ route('admin.pelanggan.store') }}" x-bind:action="formAction" class="min-h-0 space-y-4 overflow-y-auto p-5 sm:p-6">
                    @csrf
                    <input type="hidden" name="_method" value="PUT" x-bind:disabled="formMode !== 'edit'">
                    <input type="hidden" name="form_mode" x-bind:value="formMode">
                    <input type="hidden" name="pelanggan_id" x-bind:value="nilaiForm.id">
                    <input type="hidden" name="search" value="{{ $filters['search'] }}">
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                    <input type="hidden" name="per_page" value="{{ $filters['per_page'] }}">

                    @if ($errors->hasAny(['name', 'email', 'no_telepon', 'password']))
                        <div class="space-y-1 rounded-xl border border-red-100 bg-red-50 px-4 py-3 text-xs text-red-700">
                            <p class="font-semibold">Periksa kembali data pada kolom yang ditandai.</p>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="name" class="mb-1 block text-xs font-semibold text-[#1A2024]">Nama pelanggan</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" x-model="nilaiForm.name" required maxlength="255" autocomplete="name"
                                   class="w-full rounded-xl border border-gray-200 bg-[#F4EFEA]/60 px-4 py-2.5 text-xs text-[#1A2024] focus:ring-2 focus:ring-[#15AEEA]">
                            @error('name')
                                <p class="mt-1 text-[10px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="mb-1 block text-xs font-semibold text-[#1A2024]">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" x-model="nilaiForm.email" required maxlength="255" autocomplete="email"
                                   class="w-full rounded-xl border border-gray-200 bg-[#F4EFEA]/60 px-4 py-2.5 text-xs text-[#1A2024] focus:ring-2 focus:ring-[#15AEEA]">
                            @error('email')
                                <p class="mt-1 text-[10px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="no_telepon" class="mb-1 block text-xs font-semibold text-[#1A2024]">Nomor telepon <span class="font-normal text-gray-400">(opsional)</span></label>
                            <input id="no_telepon" name="no_telepon" type="tel" value="{{ old('no_telepon') }}" x-model="nilaiForm.no_telepon" maxlength="30" autocomplete="tel"
                                   class="w-full rounded-xl border border-gray-200 bg-[#F4EFEA]/60 px-4 py-2.5 text-xs text-[#1A2024] focus:ring-2 focus:ring-[#15AEEA]">
                            @error('no_telepon')
                                <p class="mt-1 text-[10px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="formMode === 'edit'" class="md:col-span-2">
                            <label for="status_akun" class="mb-1 block text-xs font-semibold text-[#1A2024]">Status akun</label>
                            <select id="status_akun" name="status_akun" x-model="nilaiForm.status_akun"
                                    x-bind:disabled="formMode !== 'edit'" required
                                    class="w-full rounded-xl border border-gray-200 bg-[#F4EFEA]/60 px-4 py-2.5 text-xs text-[#1A2024] focus:ring-2 focus:ring-[#15AEEA]">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                            @error('status_akun')
                                <p class="mt-1 text-[10px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="formMode === 'create'">
                            <label for="password" class="mb-1 block text-xs font-semibold text-[#1A2024]">Kata sandi</label>
                            <input id="password" name="password" type="password" required minlength="8" x-bind:disabled="formMode === 'edit'" autocomplete="new-password"
                                   class="w-full rounded-xl border border-gray-200 bg-[#F4EFEA]/60 px-4 py-2.5 text-xs text-[#1A2024] focus:ring-2 focus:ring-[#15AEEA]">
                            @error('password')
                                <p class="mt-1 text-[10px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-show="formMode === 'create'">
                            <label for="password_confirmation" class="mb-1 block text-xs font-semibold text-[#1A2024]">Konfirmasi kata sandi</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" x-bind:disabled="formMode === 'edit'" autocomplete="new-password"
                                   class="w-full rounded-xl border border-gray-200 bg-[#F4EFEA]/60 px-4 py-2.5 text-xs text-[#1A2024] focus:ring-2 focus:ring-[#15AEEA]">
                        </div>
                    </div>

                        <div class="sticky bottom-0 flex justify-end gap-2 border-t border-gray-100 bg-white pt-4">
                        <button type="button" @click="modalTerbuka = false"
                                class="rounded-xl bg-gray-100 px-4 py-2.5 text-xs font-semibold text-[#1A2024] transition hover:bg-gray-200">Batal</button>
                        <button type="submit"
                                class="rounded-xl bg-[#D86B43] px-4 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#D86B43]/90"
                                x-text="formMode === 'edit' ? 'Simpan Perubahan' : 'Simpan Pelanggan'">Simpan Pelanggan</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>

        @include('partials.status-muat')
    </div>
@endsection
