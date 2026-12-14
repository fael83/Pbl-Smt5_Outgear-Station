@extends('layouts.panel', ['title' => 'Pengembalian Barang'])

@section('content')
    <div class="space-y-6">

        <!-- Judul & Aksi -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-[#1A2024] tracking-tight">Pengembalian Barang</h1>
                <p class="text-xs text-gray-500 mt-1 max-w-2xl">
                    Manajemen pencatatan pengembalian alat outdoor, pemeriksaan keterlambatan, dan checklist kondisi akhir barang sewa.
                </p>
            </div>
            <div>
            </div>
        </div>

        <!-- Kartu Statistik -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Perlu Dikembalikan</span>
                <div class="my-2">
                    <p class="text-3xl font-black font-heading text-amber-600">{{ $agenda->count() }}</p>
                </div>
                <div class="text-[11px] text-amber-700 font-bold pt-2 border-t border-zinc-100">
                    Jatuh tempo hari ini / terlambat
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Total Pengembalian</span>
                <div class="my-2">
                    <p class="text-3xl font-black font-heading text-zinc-900">{{ $ringkasan['total_pengembalian'] }}</p>
                </div>
                <div class="text-[11px] text-zinc-500 font-medium pt-2 border-t border-zinc-100">
                    Seluruh riwayat tercatat
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Tepat Waktu</span>
                <div class="my-2">
                    <p class="text-3xl font-black font-heading text-emerald-600">{{ $ringkasan['tepat_waktu'] }}</p>
                </div>
                <div class="text-[11px] text-emerald-700 font-bold pt-2 border-t border-zinc-100">
                    Pengembalian sesuai jadwal
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-zinc-200/70 shadow-sm flex flex-col justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Terlambat</span>
                <div class="my-2">
                    <p class="text-3xl font-black font-heading text-rose-600">{{ $ringkasan['terlambat'] }}</p>
                </div>
                <div class="text-[11px] text-rose-700 font-bold pt-2 border-t border-zinc-100">
                    Melebihi batas sewa
                </div>
            </div>
        </div>

        @include('petugas._agenda-pengembalian')

    </div>
@endsection
