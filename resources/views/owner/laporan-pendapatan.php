<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Tren Pendapatan Bulanan - OutGear Station</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#F4EFEA] text-[#1A2024] min-h-screen">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#1A2024]">Laporan Tren Pendapatan Bulanan</h1>
                <p class="text-sm text-gray-600">Ringkasan akumulasi pendapatan penyewaan berdasarkan pembayaran berhasil.</p>
            </div>
            <a href="{{ route('owner.laporan.index') }}"
               class="inline-flex items-center px-4 py-2 bg-[#1A2024] text-white text-sm font-medium rounded-lg hover:opacity-90">
                &larr; Kembali ke Laporan Penyewaan
            </a>
        </div>

        {{-- Ringkasan Pendapatan --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                <p class="text-xs font-semibold text-gray-500 uppercase">Total Pendapatan</p>
                <p class="mt-2 text-2xl font-bold text-[#1A2024]">
                    Rp {{ number_format($ringkasan['total_pendapatan'] ?? 0, 0, ',', '.') }}
                </p>
            </div>
            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                <p class="text-xs font-semibold text-gray-500 uppercase">Total Transaksi Berhasil</p>
                <p class="mt-2 text-2xl font-bold text-[#1A2024]">
                    {{ number_format($ringkasan['total_transaksi'] ?? 0, 0, ',', '.') }}
                </p>
            </div>
            <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
                <p class="text-xs font-semibold text-gray-500 uppercase">Rata-Rata Nilai Transaksi</p>
                <p class="mt-2 text-2xl font-bold text-[#1A2024]">
                    Rp {{ number_format($ringkasan['rata_rata_transaksi'] ?? 0, 0, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Tabel Pendapatan Bulanan --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-base font-semibold text-[#1A2024]">Rincian Pendapatan per Bulan</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold text-gray-600">Bulan</th>
                            <th class="px-6 py-3 text-right font-semibold text-gray-600">Jumlah Transaksi</th>
                            <th class="px-6 py-3 text-right font-semibold text-gray-600">Total Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($pendapatanBulanan as $item)
                            <tr>
                                <td class="px-6 py-3 font-medium text-gray-800">{{ $item['bulan'] }}</td>
                                <td class="px-6 py-3 text-right text-gray-700">{{ $item['jumlah_transaksi'] }}</td>
                                <td class="px-6 py-3 text-right font-semibold text-gray-900">
                                    Rp {{ number_format($item['total_pendapatan'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-6 text-center text-gray-500">
                                    Belum ada data pendapatan pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>