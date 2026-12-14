{{-- Agenda pengembalian: booking berlangsung yang jatuh tempo hari ini / terlambat. --}}
<div class="bg-white rounded-2xl border border-zinc-200/70 shadow-sm overflow-hidden"
     x-data="agendaPengembalian({ agenda: {{ Js::from($agenda) }} })">

    <div class="p-5 border-b border-zinc-100 space-y-3">
        <div>
            <h3 class="font-bold text-zinc-900 text-base">Agenda Pengembalian Barang</h3>
            <p class="text-xs text-zinc-500 mt-0.5">Booking yang sedang disewa dan jatuh tempo. Klik tombol di kanan saat barang diterima kembali.</p>
        </div>
        <ol class="flex flex-wrap gap-x-5 gap-y-1 text-[11px] text-zinc-500 font-medium">
            <li><span class="font-bold text-zinc-700">1.</span> Terima barang dari customer</li>
            <li><span class="font-bold text-zinc-700">2.</span> Klik "Checklist Akhir"</li>
            <li><span class="font-bold text-zinc-700">3.</span> Bandingkan kondisi awal dan sekarang</li>
            <li><span class="font-bold text-zinc-700">4.</span> Simpan: stok &amp; denda dihitung otomatis</li>
            <li><span class="font-bold text-zinc-700">5.</span> Pelunasan muncul di Pembayaran admin</li>
        </ol>
    </div>

    <div class="px-5 py-3 border-b border-zinc-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="inline-flex bg-zinc-100 rounded-xl p-1 text-xs font-bold">
            <button @click="tab = 'hari_ini'" :class="tabAktif === 'hari_ini' ? 'bg-white text-zinc-900 shadow-sm' : 'text-zinc-500'" class="px-3 py-1.5 rounded-lg transition">
                Jatuh Tempo Hari Ini <span class="ml-1 text-emerald-600" x-text="hariIni.length"></span>
            </button>
            <button @click="tab = 'terlewat'" :class="tabAktif === 'terlewat' ? 'bg-white text-zinc-900 shadow-sm' : 'text-zinc-500'" class="px-3 py-1.5 rounded-lg transition">
                Terlambat <span class="ml-1 text-rose-600" x-text="terlewat.length"></span>
            </button>
        </div>
        <input type="text" x-model="cari" placeholder="Cari kode / nama pelanggan..."
               class="bg-zinc-50 border border-zinc-200 rounded-xl px-3 py-2 text-xs w-full sm:w-64 focus:outline-none focus:ring-2 focus:ring-portal-orange">
    </div>

    <div class="overflow-x-auto max-h-96 overflow-y-auto">
        <table class="w-full text-left text-xs">
            <thead class="sticky top-0">
                <tr class="bg-zinc-50 text-zinc-400 text-[10px] uppercase tracking-wider font-bold border-b border-zinc-200">
                    <th class="py-3 px-5">Booking</th>
                    <th class="py-3 px-5">Pelanggan</th>
                    <th class="py-3 px-5">Batas Kembali</th>
                    <th class="py-3 px-5">Alat</th>
                    <th class="py-3 px-5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 text-zinc-700 font-medium">
                <template x-for="item in tampil" :key="item.id">
                    <tr class="hover:bg-zinc-50/60 align-top">
                        <td class="py-3 px-5 font-mono font-bold text-portal-orange whitespace-nowrap" x-text="item.kode"></td>
                        <td class="py-3 px-5">
                            <div class="font-bold text-zinc-900" x-text="item.pelanggan"></div>
                            <div class="text-[11px] text-zinc-400" x-text="item.telepon"></div>
                        </td>
                        <td class="py-3 px-5 whitespace-nowrap">
                            <div x-text="item.tanggal_selesai"></div>
                            <div class="mt-1 text-[10px] font-bold" :class="item.hari_terlambat > 0 ? 'text-rose-600' : 'text-emerald-600'" x-text="item.hari_terlambat > 0 ? 'Terlambat ' + item.hari_terlambat + ' hari' : 'Jatuh tempo hari ini'"></div>
                        </td>
                        <td class="py-3 px-5">
                            <template x-for="i in item.items" :key="i.detail_id">
                                <div class="text-zinc-600" x-text="i.jumlah + '× ' + i.alat"></div>
                            </template>
                        </td>
                        <td class="py-3 px-5 text-center">
                            <button @click="buka(item)" class="bg-portal-orange hover:opacity-90 text-white font-bold px-3 py-1.5 rounded-lg text-xs shadow-sm transition whitespace-nowrap">Checklist Akhir</button>
                        </td>
                    </tr>
                </template>
                <template x-if="tampil.length === 0">
                    <tr><td colspan="5" class="py-10 text-center text-sm text-zinc-400" x-text="cari ? 'Tidak ada yang cocok dengan pencarian.' : 'Tidak ada booking pada tab ini.'"></td></tr>
                </template>
            </tbody>
        </table>
    </div>

    <!-- Modal checklist akhir -->
    <div x-cloak x-show="terpilih" x-transition.opacity style="display:none"
         class="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.away="tutup()" class="bg-white rounded-2xl shadow-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto border border-zinc-200">
            <div class="bg-zinc-900 text-white p-5 flex items-center justify-between sticky top-0">
                <div>
                    <span class="text-[10px] font-bold text-portal-orange tracking-widest uppercase">Checklist Akhir</span>
                    <h3 class="font-bold text-base mt-0.5" x-text="terpilih ? terpilih.kode + ' · ' + terpilih.pelanggan : ''"></h3>
                </div>
                <button @click="tutup()" class="text-zinc-400 hover:text-white">✕</button>
            </div>

            <div class="p-6 space-y-4 text-xs">
                <p x-show="terpilih && terpilih.hari_terlambat > 0"
                   class="bg-rose-50 border border-rose-200 text-rose-700 font-semibold rounded-xl px-4 py-2.5"
                   x-text="'Terlambat ' + (terpilih ? terpilih.hari_terlambat : 0) + ' hari: denda keterlambatan akan ditagihkan otomatis.'"></p>

                <template x-for="i in items" :key="i.detail_pemesanan_id">
                    <div class="border border-zinc-200 rounded-xl p-4 space-y-3">
                        <div class="flex items-center justify-between gap-3 flex-wrap">
                            <span class="font-bold text-zinc-900 text-sm" x-text="i.alat + ' (' + i.diserahkan + ' unit)'"></span>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full border"
                                  :class="i.kondisi_awal === 'baik' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200'"
                                  x-text="'Kondisi awal: ' + (i.kondisi_awal === 'baik' ? 'Baik' : 'Kurang baik')"></span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            <label class="text-emerald-700 font-semibold">Baik
                                <input type="number" min="0" x-model.number="i.baik" class="mt-1 w-full border border-zinc-300 rounded-lg px-2 py-1.5 text-zinc-900">
                            </label>
                            <label class="text-amber-700 font-semibold">Rusak ringan
                                <input type="number" min="0" x-model.number="i.rusak_ringan" class="mt-1 w-full border border-zinc-300 rounded-lg px-2 py-1.5 text-zinc-900">
                            </label>
                            <label class="text-orange-700 font-semibold">Rusak berat
                                <input type="number" min="0" x-model.number="i.rusak_berat" class="mt-1 w-full border border-zinc-300 rounded-lg px-2 py-1.5 text-zinc-900">
                            </label>
                            <label class="text-rose-700 font-semibold">Hilang
                                <input type="number" min="0" x-model.number="i.hilang" class="mt-1 w-full border border-zinc-300 rounded-lg px-2 py-1.5 text-zinc-900">
                            </label>
                        </div>

                        <input x-show="i.hilang > 0" type="text" x-model="i.alasan_hilang" placeholder="Alasan / keterangan barang hilang"
                               class="w-full border border-zinc-300 rounded-lg px-3 py-1.5 text-zinc-900">

                        <p class="text-[11px] font-semibold"
                           :class="jumlahTerisi(i) === i.diserahkan ? 'text-emerald-600' : 'text-rose-600'"
                           x-text="'Terisi ' + jumlahTerisi(i) + ' dari ' + i.diserahkan + ' unit'"></p>
                    </div>
                </template>

                <p x-show="pesan" x-text="pesan" class="text-xs font-semibold rounded-lg px-3 py-2"
                   :class="pesanGagal ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'"></p>

                <div class="flex gap-2">
                    <button @click="tutup()" class="w-1/3 bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-bold py-2.5 rounded-xl transition">Batal</button>
                    <button @click="simpan()" :disabled="kirimSedang || !sesuai"
                            class="w-2/3 bg-portal-orange hover:opacity-90 disabled:opacity-50 text-white font-bold py-2.5 rounded-xl shadow transition"
                            x-text="kirimSedang ? 'Menyimpan…' : 'Simpan Checklist Akhir'"></button>
                </div>
            </div>
        </div>
    </div>
</div>
