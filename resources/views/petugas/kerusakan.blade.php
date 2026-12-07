@extends('layouts.panel', ['title' => 'Booking Berjalan & Selesai'])

@php
    $tabParameterBase = array_filter([
        'search' => $filters['search'],
        'per_page' => $filters['per_page'],
    ], static fn ($value) => $value !== null && $value !== '');

    $tabStatus = [
        ['value' => 'berlangsung', 'label' => 'Sedang Berlangsung', 'count' => $ringkasan['berlangsung']],
        ['value' => 'selesai', 'label' => 'Selesai', 'count' => $ringkasan['selesai']],
    ];

    $kelasStatus = [
        'berlangsung' => 'bg-blue-50 text-blue-700 border-blue-200',
        'selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    ];
@endphp

@section('content')
    <div class="space-y-6"
         x-data="{
            bookingDetail: null,
            bukaDetail(detail) { this.bookingDetail = detail; },
            tutupDetail() { this.bookingDetail = null; }
         }">
        <div>
            <h1 class="text-2xl font-black text-[#1A2024] tracking-tight">Booking Berjalan & Selesai</h1>
            <p class="text-xs text-gray-500 mt-1 max-w-2xl">
                Pantau penyewaan yang sedang berlangsung dan riwayat booking yang sudah selesai, termasuk data KTP saat serah terima.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach ($tabStatus as $tab)
                <a href="{{ route('petugas.kerusakan', array_merge($tabParameterBase, ['status' => $tab['value']])) }}"
                   class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm transition hover:border-zinc-300">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">{{ $tab['label'] }}</span>
                    <div class="my-2 text-3xl font-black font-heading {{ $tab['value'] === 'berlangsung' ? 'text-blue-700' : 'text-emerald-700' }}">
                        {{ number_format($tab['count'], 0, ',', '.') }}
                    </div>
                    <div class="border-t border-zinc-100 pt-2 text-[11px] text-zinc-500 font-medium">
                        Lihat daftar booking
                    </div>
                </a>
            @endforeach
        </div>

        <section class="bg-white rounded-2xl border border-zinc-200/70 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-zinc-100 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="flex flex-wrap gap-2 shrink-0">
                    @foreach ($tabStatus as $tab)
                        <a href="{{ route('petugas.kerusakan', array_merge($tabParameterBase, ['status' => $tab['value']])) }}"
                           @if ($filters['status'] === $tab['value']) aria-current="page" @endif
                           class="px-3 py-2 rounded-xl text-xs font-bold transition {{ $filters['status'] === $tab['value'] ? 'bg-zinc-900 text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200' }}">
                            {{ $tab['label'] }}
                            <span class="ml-1 {{ $filters['status'] === $tab['value'] ? 'text-portal-orange' : 'text-zinc-400' }}">{{ number_format($tab['count'], 0, ',', '.') }}</span>
                        </a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('petugas.kerusakan') }}" class="w-full md:w-auto md:flex-none">
                    <input type="hidden" name="status" value="{{ $filters['status'] }}">
                    <label class="sr-only" for="booking-search">Cari booking</label>
                    <input id="booking-search" type="search" name="search" value="{{ $filters['search'] }}" @keydown.enter.prevent="$el.form.requestSubmit()"
                           placeholder="Cari kode booking, pelanggan, atau alat..."
                           class="bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs w-full sm:w-64 focus:outline-none focus:ring-2 focus:ring-portal-orange">
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-zinc-50 text-zinc-400 text-[10px] uppercase tracking-wider font-bold border-b border-zinc-200/60">
                            <th class="py-3.5 px-5">ID Booking</th>
                            <th class="py-3.5 px-5">Pelanggan</th>
                            <th class="py-3.5 px-5">Item Sewa</th>
                            <th class="py-3.5 px-5">Jadwal Sewa</th>
                            <th class="py-3.5 px-5 text-right">Total</th>
                            <th class="py-3.5 px-5">Status</th>
                            <th class="py-3.5 px-5">KTP</th>
                            <th class="py-3.5 px-5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 text-xs text-zinc-700 font-medium">
                        @forelse ($daftarBooking as $booking)
                            @php
                                $namaPelanggan = $booking->pelanggan?->name ?? 'Pelanggan tidak ditemukan';
                                $serahTerima = $booking->serahTerima->first();
                                $itemsDetail = $booking->detailPemesanan->map(fn ($detail) => [
                                    'id' => $detail->id,
                                    'nama' => $detail->alat?->nama ?? 'Alat tidak ditemukan',
                                    'jumlah' => (int) $detail->jumlah,
                                    'subtotal' => 'Rp ' . number_format((float) $detail->subtotal, 0, ',', '.'),
                                ])->values()->all();
                                $ringkasItem = $booking->detailPemesanan
                                    ->map(fn ($detail) => ($detail->alat?->nama ?? 'Alat tidak ditemukan') . ($detail->jumlah > 1 ? ' ×' . $detail->jumlah : ''))
                                    ->take(2)
                                    ->implode(', ');
                                $jumlahItemLain = max(0, $booking->detailPemesanan->count() - 2);
                                $teksMulai = $booking->tanggal_mulai->copy()->locale('id')->translatedFormat('d M Y');
                                $teksSelesai = $booking->tanggal_selesai->copy()->locale('id')->translatedFormat('d M Y');

                                $detailBooking = [
                                    'kode' => $booking->kode_pemesanan,
                                    'status' => $filters['status'] === 'berlangsung' ? 'Sedang Berlangsung' : 'Selesai',
                                    'pelanggan' => $namaPelanggan,
                                    'telepon' => $booking->pelanggan?->no_telepon ?: '-',
                                    'email' => $booking->pelanggan?->email ?: '-',
                                    'jadwal' => $teksMulai . ' - ' . $teksSelesai,
                                    'total' => 'Rp ' . number_format((float) $booking->total_biaya, 0, ',', '.'),
                                    'dp' => 'Rp ' . number_format((float) $booking->jumlah_dp, 0, ',', '.'),
                                    'namaKtp' => $serahTerima?->nama_ktp ?: 'Belum ada data',
                                    'nomorKtp' => $serahTerima?->nomor_ktp ?: 'Belum ada data',
                                    'items' => $itemsDetail,
                                ];
                            @endphp
                            <tr class="hover:bg-zinc-50/60 align-top">
                                <td class="py-4 px-5 font-mono font-bold text-portal-orange whitespace-nowrap">#{{ $booking->kode_pemesanan }}</td>
                                <td class="py-4 px-5">
                                    <div class="font-bold text-zinc-900">{{ $namaPelanggan }}</div>
                                    <div class="text-[11px] text-zinc-400">{{ $booking->pelanggan?->no_telepon ?: '-' }}</div>
                                </td>
                                <td class="py-4 px-5 min-w-44">
                                    <div class="font-semibold text-zinc-800">{{ $booking->detailPemesanan->sum('jumlah') }} unit</div>
                                    <div class="text-[11px] text-zinc-400">
                                        {{ $ringkasItem !== '' ? $ringkasItem : '-' }}{{ $jumlahItemLain > 0 ? ' +' . $jumlahItemLain . ' lainnya' : '' }}
                                    </div>
                                </td>
                                <td class="py-4 px-5 whitespace-nowrap text-zinc-600">{{ $teksMulai }} - {{ $teksSelesai }}</td>
                                <td class="py-4 px-5 text-right font-bold text-zinc-900 whitespace-nowrap">
                                    Rp {{ number_format((float) $booking->total_biaya, 0, ',', '.') }}
                                </td>
                                <td class="py-4 px-5">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $kelasStatus[$filters['status']] }}">
                                        {{ $detailBooking['status'] }}
                                    </span>
                                </td>
                                <td class="py-4 px-5">
                                    <span class="text-[11px] font-semibold {{ $serahTerima ? 'text-emerald-700' : 'text-zinc-400' }}">
                                        {{ $serahTerima ? 'Tercatat' : 'Belum tercatat' }}
                                    </span>
                                </td>
                                <td class="py-4 px-5 text-center">
                                    <button type="button" @click="bukaDetail({{ Js::from($detailBooking) }})"
                                            class="px-3 py-1.5 rounded-lg bg-zinc-100 text-zinc-700 hover:bg-blue-50 hover:text-blue-700 transition text-[11px] font-bold">
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-12 px-5 text-center text-zinc-400">
                                    @if ($filters['search'] !== '')
                                        Tidak ada booking yang cocok dengan pencarian.
                                    @elseif ($filters['status'] === 'berlangsung')
                                        Tidak ada booking yang sedang berlangsung.
                                    @else
                                        Belum ada booking yang selesai.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-zinc-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-zinc-500">
                <span>
                    Menampilkan {{ $daftarBooking->firstItem() ?? 0 }} - {{ $daftarBooking->lastItem() ?? 0 }}
                    dari {{ number_format($daftarBooking->total(), 0, ',', '.') }} booking
                </span>
                @if ($daftarBooking->hasPages())
                    {{ $daftarBooking->links() }}
                @endif
            </div>
        </section>

        <div x-cloak x-show="bookingDetail" x-transition.opacity
             @keydown.escape.window="tutupDetail()"
             @click.self="tutupDetail()"
             class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-zinc-900/50">
            <section role="dialog" aria-modal="true" aria-labelledby="booking-detail-title"
                     class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                <template x-if="bookingDetail">
                    <div>
                        <div class="flex items-start justify-between gap-4 p-5 border-b border-zinc-100">
                            <div>
                                <p class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Detail Booking</p>
                                <h2 id="booking-detail-title" class="text-lg font-black text-zinc-900 font-mono" x-text="'#' + bookingDetail.kode"></h2>
                                <span class="inline-block mt-1 px-2.5 py-1 rounded-full text-[10px] font-bold border bg-zinc-100 text-zinc-700 border-zinc-200" x-text="bookingDetail.status"></span>
                            </div>
                            <button type="button" @click="tutupDetail()" aria-label="Tutup detail booking"
                                    class="p-2 rounded-lg text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700">✕</button>
                        </div>

                        <div class="p-5 space-y-4 text-xs">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="bg-zinc-50 rounded-xl p-4 space-y-1">
                                    <p class="text-[10px] font-bold text-zinc-400 uppercase">Pelanggan</p>
                                    <p class="font-bold text-zinc-900" x-text="bookingDetail.pelanggan"></p>
                                    <p class="text-zinc-500" x-text="bookingDetail.telepon"></p>
                                    <p class="text-zinc-500" x-text="bookingDetail.email"></p>
                                </div>
                                <div class="bg-zinc-50 rounded-xl p-4 space-y-1">
                                    <p class="text-[10px] font-bold text-zinc-400 uppercase">Jadwal Sewa</p>
                                    <p class="font-semibold text-zinc-900" x-text="bookingDetail.jadwal"></p>
                                    <p class="text-zinc-500">Total: <span class="font-bold text-zinc-800" x-text="bookingDetail.total"></span></p>
                                    <p class="text-zinc-500">DP: <span class="font-bold text-zinc-800" x-text="bookingDetail.dp"></span></p>
                                </div>
                            </div>

                            <div class="rounded-xl border border-zinc-200 overflow-hidden">
                                <div class="px-4 py-3 bg-zinc-50 border-b border-zinc-200 font-bold text-zinc-800">Item Sewa</div>
                                <template x-for="item in bookingDetail.items" :key="item.id">
                                    <div class="px-4 py-3 flex items-center justify-between gap-3 border-b border-zinc-100 last:border-b-0">
                                        <span class="font-semibold text-zinc-800" x-text="item.nama + ' × ' + item.jumlah"></span>
                                        <span class="text-zinc-600 whitespace-nowrap" x-text="item.subtotal"></span>
                                    </div>
                                </template>
                                <p x-show="bookingDetail.items.length === 0" class="px-4 py-4 text-zinc-400">Tidak ada rincian item booking.</p>
                            </div>

                            <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4">
                                <p class="text-[10px] font-bold text-amber-800 uppercase tracking-wider">Data KTP saat Serah Terima</p>
                                <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <p class="text-[10px] text-amber-700">Nama sesuai KTP</p>
                                        <p class="mt-1 font-bold text-zinc-900" x-text="bookingDetail.namaKtp"></p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] text-amber-700">Nomor KTP</p>
                                        <p class="mt-1 font-mono font-bold text-zinc-900" x-text="bookingDetail.nomorKtp"></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </section>
        </div>
    </div>
@endsection
