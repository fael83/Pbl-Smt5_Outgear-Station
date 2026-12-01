@extends('layouts.panel', ['title' => 'Persiapan & Serah Terima'])

@php
    $nilaiAwal = [
        'pemesanan_id' => old('pemesanan_id', ''),
        'nama_ktp' => old('nama_ktp', ''),
        'nomor_ktp' => old('nomor_ktp', ''),
        'waktu_serah_terima' => old('waktu_serah_terima', now()->format('Y-m-d\TH:i')),
        'status_serah_terima' => old('status_serah_terima', 'siap'),
    ];

    $modeAwal = (string) old('form_mode', 'create');
    $serahTerimaIdAwal = (int) old('serah_terima_id', 0);
    $updateUrlAwal = $serahTerimaIdAwal > 0 ? route('petugas.persiapan.update', $serahTerimaIdAwal) : null;

    $filterAwal = [
        'search' => $filters['search'] ?? '',
        'status' => $filters['status'] ?? '',
        'per_page' => $filters['per_page'] ?? 10,
    ];
@endphp

@section('content')
    <div class="space-y-6"
         x-data="halamanSerahTerima({
            createUrl: {{ Js::from(route('petugas.persiapan.store')) }},
            tabelUrl: {{ Js::from(route('petugas.persiapan.tabel')) }},
            items: {{ Js::from($daftarPersiapan) }},
            filters: {{ Js::from($filterAwal) }},
            ringkasan: {{ Js::from($ringkasan) }},
            nilaiAwal: {{ Js::from($nilaiAwal) }},
            modeAwal: {{ Js::from($modeAwal) }},
            serahTerimaIdAwal: {{ $serahTerimaIdAwal }},
            updateUrlAwal: {{ Js::from($updateUrlAwal) }},
            punyaError: {{ $errors->any() ? 'true' : 'false' }}
         })">

        <!-- Judul & Aksi -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-[#1A2024] tracking-tight">Persiapan & Serah Terima</h1>
                <p class="text-xs text-gray-500 mt-1 max-w-2xl">
                    Manajemen verifikasi KTP, jadwal serah terima peralatan outdoor, dan pemantauan status peminjaman harian petugas gudang.
                </p>
            </div>
            <div class="flex items-center gap-2">
            </div>
        </div>

        <!-- Kartu Statistik (Ringkasan Data Serah Terima) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Perlu Diserahkan</span>
                <div class="my-2">
                    <p class="text-3xl font-black font-heading text-zinc-900">{{ $agenda->count() }}</p>
                </div>
                <div class="text-[11px] text-zinc-500 font-medium pt-2 border-t border-zinc-100">
                    Booking menunggu serah terima
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Diambil / Proses</span>
                <div class="my-2">
                    <p class="text-3xl font-black font-heading text-amber-600" x-text="ringkasanData.siap_diserahkan">0</p>
                </div>
                <div class="text-[11px] text-amber-700 font-bold pt-2 border-t border-zinc-100">
                    Barang sedang/siap diambil
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Selesai / Dikembalikan</span>
                <div class="my-2">
                    <p class="text-3xl font-black font-heading text-emerald-600" x-text="ringkasanData.sudah_dikembalikan">{{ $ringkasan['sudah_dikembalikan'] }}</p>
                </div>
                <div class="text-[11px] text-emerald-700 font-bold pt-2 border-t border-zinc-100">
                    Barang sudah kembali ke gudang
                </div>
            </div>
        </div>

        @include('petugas._agenda-serah-terima')

        <!-- Notifikasi Ringan -->
        <div x-cloak x-show="pesan" x-transition.opacity
             class="fixed bottom-6 right-6 z-[60] max-w-sm px-4 py-3 rounded-xl shadow-lg text-xs font-semibold"
             :class="pesanGagal ? 'bg-red-50 text-red-700 border border-red-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-100'">
            <span x-text="pesan"></span>
        </div>

    </div>

    <!-- Skrip Alpine.js untuk Halaman Persiapan / Serah Terima -->
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('halamanSerahTerima', (config) => ({
                createUrl: config.createUrl,
                tabelUrl: config.tabelUrl,
                items: config.items,
                ringkasanData: config.ringkasan,
                cari: config.filters.search,
                statusFilter: config.filters.status,
                perPage: config.filters.per_page,
                
                modalTerbuka: config.punyaError,
                modalDetailTerbuka: false,
                itemAktif: null,

                mode: config.modeAwal,
                formUrl: config.modeAwal === 'edit' ? config.updateUrlAwal : config.createUrl,
                form: config.nilaiAwal,
                
                memuat: false,
                menyimpan: false,
                pesan: '',
                pesanGagal: false,
                timerPesan: null,

                init() {
                    if (config.punyaError && config.serahTerimaIdAwal > 0) {
                        this.form.id = config.serahTerimaIdAwal;
                    }
                },

                bukaTambah() {
                    this.mode = 'create';
                    this.formUrl = this.createUrl;
                    this.form = {
                        pemesanan_id: '',
                        nama_ktp: '',
                        nomor_ktp: '',
                        waktu_serah_terima: new Date().toISOString().slice(0, 16),
                        status_serah_terima: 'siap'
                    };
                    this.modalTerbuka = true;
                },

                bukaEdit(item) {
                    this.mode = 'edit';
                    this.formUrl = `/petugas/persiapan/${item.id}`;
                    this.form = {
                        id: item.id,
                        pemesanan_id: item.pemesanan_id,
                        nama_ktp: item.nama_ktp,
                        nomor_ktp: item.nomor_ktp,
                        waktu_serah_terima: item.waktu_serah_terima ? item.waktu_serah_terima.replace(' ', 'T').slice(0, 16) : '',
                        status_serah_terima: item.status_serah_terima
                    };
                    this.modalTerbuka = true;
                },

                bukaDetail(item) {
                    this.itemAktif = item;
                    this.modalDetailTerbuka = true;
                },

                tutupModal() {
                    this.modalTerbuka = false;
                },

                tutupModalDetail() {
                    this.modalDetailTerbuka = false;
                    this.itemAktif = null;
                },

                tampilkanPesan(teks, gagal = false) {
                    this.pesan = teks;
                    this.pesanGagal = gagal;
                    clearTimeout(this.timerPesan);
                    this.timerPesan = setTimeout(() => {
                        this.pesan = '';
                    }, 4000);
                },

                muatTabel() {
                    this.memuat = true;
                    const params = new URLSearchParams({
                        search: this.cari,
                        status: this.statusFilter,
                        per_page: this.perPage
                    });

                    fetch(`${this.tabelUrl}?${params.toString()}`, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(res => res.text())
                    .then(html => {
                        this.$refs.tabel.innerHTML = html;
                        this.memuat = false;
                    })
                    .catch(() => {
                        this.memuat = false;
                        this.tampilkanPesan('Gagal memuat data tabel.', true);
                    });
                },

                simpan(elForm) {
                    this.menyimpan = true;
                    const formData = new FormData(elForm);

                    fetch(this.formUrl, {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(async res => {
                        const data = await res.json();
                        if (!res.ok) throw data;
                        return data;
                    })
                    .then(data => {
                        this.menyimpan = false;
                        this.tutupModal();
                        this.muatTabel();
                        if (data.ringkasan) this.ringkasanData = data.ringkasan;
                        this.tampilkanPesan(data.pesan || 'Data berhasil disimpan.');
                    })
                    .catch(err => {
                        this.menyimpan = false;
                        if (err.errors) {
                            let pesanPertama = Object.values(err.errors)[0][0];
                            this.tampilkanPesan(pesanPertama, true);
                        } else {
                            this.tampilkanPesan(err.message || 'Terjadi kesalahan.', true);
                        }
                    });
                },

                hapus(id) {
                    if (!confirm('Yakin ingin menghapus data serah terima ini?')) return;

                    fetch(`/petugas/persiapan/${id}`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ _method: 'DELETE' })
                    })
                    .then(async res => {
                        const data = await res.json();
                        if (!res.ok) throw data;
                        return data;
                    })
                    .then(data => {
                        this.muatTabel();
                        if (data.ringkasan) this.ringkasanData = data.ringkasan;
                        this.tampilkanPesan(data.pesan || 'Data berhasil dihapus.');
                    })
                    .catch(err => {
                        this.tampilkanPesan(err.message || 'Gagal menghapus data.', true);
                    });
                },

                pilihStatus(status) {
                    this.statusFilter = status;
                    this.muatTabel();
                },

                tangkapKlik(e) {
                    const tombolDetail = e.target.closest('[data-aksi="detail"]');
                    if (tombolDetail) {
                        e.preventDefault();
                        const rawItem = tombolDetail.getAttribute('data-item');
                        try {
                            const item = JSON.parse(rawItem);
                            this.bukaDetail(item);
                        } catch(err) { console.error(err); }
                        return;
                    }

                    const paginasiLink = e.target.closest('.pagination a, nav[role="navigation"] a');
                    if (paginasiLink) {
                        e.preventDefault();
                        const url = new URL(paginasiLink.href);
                        const page = url.searchParams.get('page');
                        
                        const params = new URLSearchParams({
                            search: this.cari,
                            status: this.statusFilter,
                            per_page: this.perPage,
                            page: page
                        });

                        this.memuat = true;
                        fetch(`${this.tabelUrl}?${params.toString()}`, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' }
                        })
                        .then(res => res.text())
                        .then(html => {
                            this.$refs.tabel.innerHTML = html;
                            this.memuat = false;
                        });
                    }
                }
            }));
        });
    </script>
@endsection