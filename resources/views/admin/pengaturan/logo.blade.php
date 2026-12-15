@extends('layouts.panel', ['title' => 'Pengaturan Logo'])

@section('content')
<div class="max-w-xl space-y-5">
    <div>
        <h1 class="text-2xl font-black text-[#1A2024] tracking-tight">Pengaturan Logo</h1>
        <p class="text-xs text-zinc-500 mt-1"></p>
    </div>

    @unless ($supabaseSiap)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
            Supabase Storage belum dikonfigurasi (SUPABASE_URL dan SUPABASE_SERVICE_KEY di .env), jadi unggahan belum bisa dipakai.
        </div>
    @endunless

    <div class="bg-white rounded-2xl border border-zinc-200/70 shadow-sm p-6 space-y-5">
        <div class="flex items-center justify-center rounded-xl bg-zinc-900 p-6">
            <img src="{{ $logoUrl }}" alt="Logo saat ini" class="max-h-32 w-auto object-contain">
        </div>

        <form method="POST" action="{{ route('admin.pengaturan.logo.update') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <label class="block text-xs font-semibold text-zinc-700 uppercase tracking-wider">Logo baru</label>
            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" required
                   class="block w-full text-xs text-zinc-600 file:mr-3 file:rounded-lg file:border-0 file:bg-orange-600 file:px-4 file:py-2 file:text-xs file:font-bold file:text-white">
            @error('logo')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror
            <p class="text-[11px] text-zinc-400">PNG/WEBP berlatar transparan paling bagus. Maksimal 2 MB.</p>
            <button type="submit" class="rounded-xl bg-orange-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-orange-700">Simpan Logo</button>
        </form>

        @unless ($memakaiBawaan)
            <form method="POST" action="{{ route('admin.pengaturan.logo.reset') }}"
                  onsubmit="return confirm('Kembalikan ke logo bawaan?')">
                @csrf @method('DELETE')
                <button type="submit" class="text-xs font-semibold text-zinc-500 underline hover:text-red-600">Kembalikan ke logo bawaan</button>
            </form>
        @endunless
    </div>
</div>
@endsection