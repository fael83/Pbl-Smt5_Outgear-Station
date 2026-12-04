{{--
    Isi dashboard operasional admin: kartu statistik, aktivitas booking terbaru,
    verifikasi pembayaran cepat, dan status inventaris alat.

    Dipakai dua tempat:
    - dirender penuh oleh resources/views/admin/dashboard.blade.php;
    - dikirim ulang lewat AJAX oleh DashboardController::data() sehingga tombol
      "Muat ulang data" memperbarui isi halaman tanpa reload.

    Variabel yang dibutuhkan: $statistik, $bookingTerbaru, $antreanPembayaran,
    dan $inventaris (lihat DashboardController::kumpulkanData()).
--}}

@php
    // Kelas badge status pemesanan (ditulis lengkap supaya terbaca oleh Tailwind).
    $kelasBadge = [
        'menunggu_pembayaran' => 'bg-amber-50 text-amber-700',
        'dikonfirmasi' => 'bg-indigo-50 text-indigo-700',
        'berlangsung' => 'bg-blue-50 text-blue-700',
        'selesai' => 'bg-emerald-50 text-emerald-700',
        'dibatalkan' => 'bg-red-50 text-red-700',
    ];

    // Warna avatar pelanggan (dipilih berdasarkan id supaya konsisten).
    $warnaAvatar = ['bg-amber-100 text-amber-800', 'bg-blue-100 text-blue-800', 'bg-emerald-100 text-emerald-800', 'bg-zinc-200 text-zinc-700', 'bg-indigo-100 text-indigo-800'];

    // Warna titik di rincian kategori.
    $warnaKategori = ['bg-portal-orange', 'bg-zinc-900', 'bg-amber-500', 'bg-blue-600', 'bg-emerald-600', 'bg-zinc-400'];

    // Label status untuk dropdown filter (kuncinya sama dengan $kelasBadge).
    $labelStatus = [
        'menunggu_pembayaran' => 'Menunggu Bayar',
        'dikonfirmasi' => 'Dikonfirmasi',
        'berlangsung' => 'Berlangsung',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    // Warna teks tiap opsi status di dropdown filter.
    $warnaLabelStatus = [
        'menunggu_pembayaran' => 'text-amber-700',
        'dikonfirmasi' => 'text-indigo-700',
        'berlangsung' => 'text-blue-700',
        'selesai' => 'text-emerald-700',
        'dibatalkan' => 'text-red-700',
    ];
@endphp

                <!-- 4 KARTU STATISTIK (Semua Kartu Putih Bersih, Proporsional, Tanpa Highlight Hitam) -->
                <!-- 4 KARTU STATISTIK (data dari database) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

                    <!-- Kartu 1: Booking Aktif -->
                    <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Booking Aktif</span>
                        <div class="my-2">
                            <div class="text-3xl font-black font-heading text-blue-700 tracking-tight">{{ number_format($statistik['booking_aktif'], 0, ',', '.') }}</div>
                        </div>
                        <div class="flex min-h-8 items-center text-[11px] text-zinc-400 font-medium pt-2 border-t border-zinc-100">
                            @if ($statistik['ambil_hari_ini'] > 0)
                                {{ $statistik['ambil_hari_ini'] }} jadwal ambil hari ini
                            @else
                                Tidak ada jadwal ambil hari ini
                            @endif
                        </div>
                    </div>

                    <!-- Kartu 2: Verifikasi Pembayaran -->
                    <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Perlu Verifikasi</span>
                        <div class="my-2">
                            <div class="text-3xl font-black text-amber-600 tracking-tight"><span class="font-heading">{{ number_format($statistik['perlu_verifikasi'], 0, ',', '.') }}</span> <span class="text-xs font-semibold font-sans text-zinc-400">pembayaran</span></div>
                        </div>
                        <div class="flex min-h-8 items-center text-[11px] text-zinc-400 font-medium pt-2 border-t border-zinc-100">
                            @if ($statistik['perlu_verifikasi'] > 0)
                                Menunggu validasi
                            @else
                                Tidak ada antrean
                            @endif
                        </div>
                    </div>

                    <!-- Kartu 3: Pendapatan Bulan Ini -->
                    <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Pendapatan Bulan Ini</span>
                        <div class="my-2">
                            <div class="text-2xl font-black text-emerald-600 tracking-tight">Rp <span class="font-heading">{{ number_format($statistik['pendapatan_bulan_ini'], 0, ',', '.') }}</span></div>
                        </div>
                        <div class="flex min-h-8 items-center text-[11px] text-zinc-400 font-medium pt-2 border-t border-zinc-100">
                            {{ $statistik['transaksi_bulan_ini'] }} transaksi berhasil
                        </div>
                    </div>

                    <!-- Kartu 4: Stok Alat Kritis -->
                    <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Stok Alat Kritis</span>
                        <div class="my-2">
                            <div class="text-3xl font-black text-rose-600 tracking-tight"><span class="font-heading">{{ number_format($statistik['stok_kritis'], 0, ',', '.') }}</span> <span class="text-xs font-semibold font-sans text-zinc-400">item</span></div>
                        </div>
                        <div class="flex min-h-8 items-center text-[11px] text-zinc-400 font-medium pt-2 border-t border-zinc-100" title="Stok tersedia kurang dari atau sama dengan {{ $statistik['batas_kritis_persen'] }}% dari stok total">
                            @if ($statistik['stok_kritis'] > 0)
                                Menipis atau habis
                            @else
                                Semua stok aman
                            @endif
                        </div>
                    </div>

                </div>

                <!-- GRID KONTEN UTAMA (8 Kiri, 4 Kanan) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                    
                    <!-- KOLOM KIRI (Lebar 8): TABEL BOOKING & VERIFIKASI PEMBAYARAN -->
                    <div class="lg:col-span-8 space-y-6 flex flex-col justify-between">
                        
                        <!-- TABEL AKTIVITAS BOOKING TERBARU -->
                        <div class="bg-white rounded-2xl border border-zinc-200/70 shadow-sm overflow-hidden"
                             x-data="{
                                search: '',
                                showSearchInput: false,
                                showFilterDropdown: false,
                                selectedFilter: 'semua',
                                // Data booking terbaru dari database (bukan data statis).
                                bookings: {{ Js::from($bookingTerbaru) }},
                                labelStatus: {{ Js::from($labelStatus) }},
                                kelasBadge: {{ Js::from($kelasBadge) }},
                                warnaAvatar: {{ Js::from($warnaAvatar) }},
                                // Label filter yang sedang aktif (ditampilkan di samping judul).
                                get labelFilter() {
                                    return this.selectedFilter === 'semua'
                                        ? 'Semua'
                                        : (this.labelStatus[this.selectedFilter] ?? this.selectedFilter);
                                },

                                // Baris tabel setelah pencarian & filter status diterapkan.
                                get filteredRows() {
                                    const normalisasi = (nilai) => String(nilai ?? '').toLowerCase().replace(/[_-]+/g, ' ').trim();
                                    const q = normalisasi(this.search);
                                    const angkaCari = q.replace(/\D+/g, '');

                                    return this.bookings.filter(item => {
                                        const matchStatus = this.selectedFilter === 'semua' || item.status === this.selectedFilter;
                                        const status = normalisasi(item.status);
                                        const matchSearch = q === '' || [
                                            item.pelanggan,
                                            item.kode,
                                            item.jadwal,
                                            item.total,
                                            item.label_status,
                                            status,
                                        ].some(nilai => normalisasi(nilai).includes(q)
                                            || (angkaCari !== '' && String(nilai ?? '').replace(/\D+/g, '').includes(angkaCari)))
                                            || (q === 'pending' && status === 'menunggu pembayaran');

                                        return matchStatus && matchSearch;
                                    });
                                },

                                formatRupiah(nilai) {
                                    return 'Rp ' + Number(nilai).toLocaleString('id-ID');
                                },

                                avatarUntuk(item) {
                                    return this.warnaAvatar[item.user_id % this.warnaAvatar.length];
                                },

                                badgeUntuk(item) {
                                    return this.kelasBadge[item.status] ?? 'bg-zinc-100 text-zinc-600';
                                }
                             }">
                            <div class="p-5 border-b border-zinc-100 flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    <h3 class="font-bold text-zinc-900 text-base">Aktivitas Booking Terbaru</h3>
                                    <span class="text-xs font-medium text-zinc-500 bg-zinc-100 px-2.5 py-1 rounded-lg">
                                        Filter: <span class="inline-block w-24 shrink-0 truncate align-bottom font-bold text-zinc-800" x-text="labelFilter"></span>
                                    </span>
                                    <template x-if="search !== '' || selectedFilter !== 'semua'">
                                        <button @click="search = ''; selectedFilter = 'semua'"
                                                class="text-[11px] font-semibold text-portal-orange hover:underline"
                                                title="Reset pencarian & filter">
                                            Reset
                                        </button>
                                    </template>
                                </div>

                                <div class="flex items-center gap-2 relative">
                                    <!-- Input Search Interaktif -->
                                    <div x-show="showSearchInput" x-transition class="relative">
                                        <input id="dashboardBookingSearch" 
                                               type="text" 
                                               x-model="search"
                                               placeholder="Cari pelanggan, jadwal, status, total..."
                                               class="bg-zinc-100 border border-zinc-300 text-xs rounded-lg pl-8 pr-3 py-1.5 focus:outline-none focus:ring-1 focus:ring-portal-orange w-44 sm:w-56">
                                        <svg class="w-3.5 h-3.5 text-zinc-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    </div>

                                    <!-- Tombol Kaca Pembesar -->
                                    <button @click="showSearchInput = !showSearchInput; if(showSearchInput) { $nextTick(() => document.getElementById('dashboardBookingSearch')?.focus()) }" 
                                            class="p-2 hover:bg-zinc-100 rounded-lg text-zinc-500 transition" 
                                            title="Cari booking">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    </button>
                                    
                                    <!-- Tombol Filter Interaktif -->
                                    <div class="relative">
                                        <button @click="showFilterDropdown = !showFilterDropdown" 
                                                class="p-2 hover:bg-zinc-100 rounded-lg text-zinc-500 transition" 
                                                title="Filter Status Booking">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                                        </button>

                                        <!-- Dropdown Menu Filter -->
                                        <div x-show="showFilterDropdown" 
                                             @click.away="showFilterDropdown = false" 
                                             x-transition 
                                             class="absolute right-0 mt-2 w-48 bg-white border border-zinc-200 rounded-xl shadow-lg py-1.5 z-50 text-xs font-medium">
                                            <div class="px-3 py-1.5 font-bold text-zinc-400 uppercase text-[10px] tracking-wider border-b border-zinc-100">Status Booking</div>
                                            <button @click="selectedFilter = 'semua'; showFilterDropdown = false" class="w-full text-left px-4 py-2 hover:bg-zinc-50 text-zinc-700 flex items-center justify-between">
                                                <span>Semua Status</span>
                                                <span x-show="selectedFilter === 'semua'" class="text-portal-orange font-bold">✓</span>
                                            </button>
                                            @foreach ($labelStatus as $nilaiStatus => $namaStatus)
                                                <button @click="selectedFilter = '{{ $nilaiStatus }}'; showFilterDropdown = false" class="w-full text-left px-4 py-2 hover:bg-zinc-50 {{ $warnaLabelStatus[$nilaiStatus] ?? 'text-zinc-700' }} flex items-center justify-between">
                                                    <span>{{ $namaStatus }}</span>
                                                    <span x-show="selectedFilter === '{{ $nilaiStatus }}'" class="text-portal-orange font-bold">✓</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>

                                    <a href="/admin/pemesanan" class="text-xs font-semibold text-portal-orange hover:underline ml-1">
                                        Semua →
                                    </a>
                                </div>
                            </div>

                            <div class="min-h-[22rem] overflow-x-auto">
                                <table class="w-full text-left text-xs text-gray-600">
                                    <thead>
                                        <tr class="bg-[#F4EFEA]/60 text-[#1A2024] font-semibold border-b border-zinc-100 text-center">
                                            <th class="py-3 px-5">Pelanggan</th>
                                            <th class="py-3 px-4">Jadwal Sewa</th>
                                            <th class="py-3 px-4">Status</th>
                                            <th class="py-3 px-4">Total</th>
                                            <th class="py-3 px-5">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-zinc-100">
                                        <template x-for="item in filteredRows" :key="item.kode">
                                            <tr class="hover:bg-[#F4EFEA]/40 transition">
                                                <td class="py-3.5 px-5">
                                                    <div class="flex items-center gap-3">
                                                        <div class="w-8 h-8 rounded-full font-bold flex items-center justify-center text-[11px] flex-shrink-0"
                                                             :class="avatarUntuk(item)"
                                                             x-text="item.inisial"></div>
                                                        <div>
                                                            <div class="font-semibold text-zinc-900" x-text="item.pelanggan"></div>
                                                            <div class="text-[11px] text-zinc-400 font-mono" x-text="'#' + item.kode"></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3.5 px-4 font-medium text-zinc-800" x-text="item.jadwal"></td>
                                                <td class="py-3.5 px-4">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium"
                                                          :class="badgeUntuk(item)"
                                                          x-text="item.label_status"></span>
                                                </td>
                                                <td class="py-3.5 px-4 font-semibold text-zinc-900" x-text="formatRupiah(item.total)"></td>
                                                <td class="py-3.5 px-5 text-right">
                                                    <a href="/admin/pemesanan" class="text-xs font-semibold text-zinc-500 hover:text-portal-orange transition">
                                                        Detail
                                                    </a>
                                                </td>
                                            </tr>
                                        </template>

                                        <template x-if="filteredRows.length === 0">
                                            <tr>
                                                <td colspan="5" class="py-10 px-5 text-center text-zinc-400"
                                                    x-text="bookings.length === 0 ? 'Belum ada pemesanan.' : 'Tidak ada pemesanan yang cocok dengan filter.'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        

                        <!-- VERIFIKASI PEMBAYARAN CEPAT -->
                        <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm space-y-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <h3 class="font-bold text-zinc-900 text-sm">Pembayaran</h3>
                                    @if ($statistik['perlu_verifikasi'] > 0)
                                        <span class="bg-amber-100 text-amber-800 text-[11px] font-bold px-2 py-0.5 rounded-full">{{ $statistik['perlu_verifikasi'] }} Menunggu</span>
                                    @endif
                                </div>
                                <a href="{{ route('admin.pembayaran.index') }}" class="text-xs font-semibold text-portal-orange hover:underline">
                                    Kelola Semua →
                                </a>
                            </div>

                            @if (count($antreanPembayaran) > 0)
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                                    @foreach ($antreanPembayaran as $antrean)
                                        <div class="p-3.5 rounded-xl bg-zinc-50/80 border border-zinc-200/60 flex items-center justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="font-semibold text-zinc-900 text-xs truncate">{{ $antrean['pelanggan'] }}</div>
                                                <div class="text-[11px] text-zinc-400 mt-0.5">{{ $antrean['jenis'] }} • {{ $antrean['metode'] }} • <span class="font-bold text-zinc-900">Rp {{ number_format($antrean['jumlah'], 0, ',', '.') }}</span></div>
                                            </div>
                                            <a href="{{ route('admin.pembayaran.index') }}" class="flex-shrink-0 bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold py-1.5 px-3 rounded-lg shadow-sm transition">
                                                Tinjau
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="py-6 text-center text-xs text-zinc-400">Tidak ada pembayaran yang menunggu verifikasi.</div>
                            @endif
                        </div>

                    </div>

                    <!-- KOLOM KANAN (Lebar 4): STATUS INVENTARIS ALAT DIBUAT PAS DI TENGAH BERSIH -->
                    <!-- KOLOM KANAN (Lebar 4): STATUS INVENTARIS ALAT -->
                    <div class="lg:col-span-4 flex flex-col h-full">
                        <div class="bg-white p-6 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between h-full">

                            <!-- Header Widget -->
                            <div class="flex items-center justify-between pb-3 border-b border-zinc-100">
                                <div>
                                    <h3 class="font-bold text-zinc-900 text-sm">Status Inventaris Alat</h3>
                                    <p class="text-[11px] text-zinc-400">Unit terdistribusi saat ini</p>
                                </div>
                                <a href="/admin/peralatan" class="text-xs font-semibold text-portal-orange hover:underline">Detail →</a>
                            </div>

                            <!-- Donut (SVG, dihitung dari stok di database) -->
                            <div class="my-auto py-6 flex flex-col items-center justify-center">
                                @if ($inventaris['total'] > 0)
                                    <div class="relative flex items-center justify-center"
                                         x-data="{ segmenAktif: null }"
                                         @mouseleave="segmenAktif = null">
                                        <div x-cloak x-show="segmenAktif"
                                             role="status"
                                             aria-live="polite"
                                             class="absolute left-1/2 top-0 z-10 flex -translate-x-1/2 -translate-y-full items-center gap-2 whitespace-nowrap rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-[11px] font-semibold text-zinc-800 shadow-md pointer-events-none">
                                            <span class="h-2 w-2 rounded-full"
                                                  :style="segmenAktif ? `background-color: ${segmenAktif.warna}` : ''"></span>
                                            <span x-text="segmenAktif ? `${segmenAktif.label}: ${Number(segmenAktif.nilai).toLocaleString('id-ID')} unit` : ''"></span>
                                        </div>
                                        <svg class="w-44 h-44 -rotate-90" viewBox="0 0 40 40" role="img" aria-label="Komposisi stok alat">
                                            <circle cx="20" cy="20" r="15.9155" fill="none" stroke="#F4F4F5" stroke-width="4.2"></circle>
                                            @foreach ($inventaris['segmen'] as $segmen)
                                                <circle cx="20" cy="20" r="15.9155" fill="none"
                                                        stroke="{{ $segmen['warna'] }}" stroke-width="4.2"
                                                        stroke-dasharray="{{ $segmen['persen'] }} {{ round(100 - $segmen['persen'], 2) }}"
                                                        stroke-dashoffset="-{{ $segmen['geser'] }}"
                                                        pointer-events="stroke"
                                                        data-label="{{ $segmen['label'] }}"
                                                        data-nilai="{{ $segmen['nilai'] }}"
                                                        data-warna="{{ $segmen['warna'] }}"
                                                        aria-label="{{ $segmen['label'] }}: {{ $segmen['nilai'] }} unit"
                                                        tabindex="0"
                                                        @pointerover="segmenAktif = { label: $el.dataset.label, nilai: $el.dataset.nilai, warna: $el.dataset.warna }"
                                                        @focus="segmenAktif = { label: $el.dataset.label, nilai: $el.dataset.nilai, warna: $el.dataset.warna }"
                                                        @blur="segmenAktif = null">
                                                </circle>
                                            @endforeach
                                        </svg>
                                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none">
                                            <span class="text-3xl font-black font-heading text-blue-700 leading-none">{{ number_format($inventaris['disewa'], 0, ',', '.') }}</span>
                                            <span class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider mt-1">UNIT DISEWA</span>
                                            <span class="text-[9px] text-zinc-400 font-medium mt-0.5">(dari {{ number_format($inventaris['total'], 0, ',', '.') }} total)</span>
                                        </div>
                                    </div>
                                    <div class="mt-4 flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-[10px] text-zinc-500">
                                        @foreach ($inventaris['segmen'] as $segmen)
                                            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full" style="background-color: {{ $segmen['warna'] }}"></span>{{ $segmen['label'] }} ({{ $segmen['nilai'] }})</span>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-xs text-zinc-400 text-center">Belum ada data alat.</div>
                                @endif
                            </div>

                            <!-- Breakdown Per Kategori Alat (disewa / total unit) -->
                            @if (count($inventaris['kategori']) > 0)
                                <div class="space-y-2.5 pt-3 border-t border-zinc-100 text-xs">
                                    @foreach ($inventaris['kategori'] as $indeks => $kategori)
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-2.5 h-2.5 rounded-full flex-shrink-0 {{ $warnaKategori[$indeks] ?? 'bg-zinc-300' }}"></span>
                                                <span class="font-medium text-zinc-700 truncate">{{ $kategori['nama'] }}</span>
                                            </div>
                                            <span class="font-bold text-zinc-900 flex-shrink-0">{{ $kategori['disewa'] }} / {{ $kategori['total'] }} Unit</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
