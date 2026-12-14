{{-- Agenda serah terima: booking dikonfirmasi yang jadwal ambilnya hari ini / lewat. --}}
<div class="bg-white rounded-2xl border border-zinc-200/70 shadow-sm overflow-hidden"
    x-data="agendaSerahTerima({ agenda: {{ Js::from($agenda) }} })">

    <div class="p-5 border-b border-zinc-100 space-y-3">
        <div>
            <h3 class="font-bold text-zinc-900 text-base">Agenda Pengambilan (Serah Terima)</h3>
            <p class="text-xs text-zinc-500 mt-0.5">Booking yang DP-nya sudah lunas dan siap diambil customer. Klik tombol di kanan untuk menyiapkan dan menyerahkan barang.</p>
        </div>
        <ol class="flex flex-wrap gap-x-5 gap-y-1 text-[11px] text-zinc-500 font-medium">
            <li><span class="font-bold text-zinc-700">1.</span> Siapkan alat sesuai daftar</li>
            <li><span class="font-bold text-zinc-700">2.</span> Klik "Checklist Awal & Serahkan"</li>
            <li><span class="font-bold text-zinc-700">3.</span> Catat kondisi tiap alat</li>
            <li><span class="font-bold text-zinc-700">4.</span> Isi nama &amp; nomor KTP customer</li>
            <li><span class="font-bold text-zinc-700">5.</span> Simpan: barang resmi disewa</li>
        </ol>
    </div>

    <div class="px-5 py-3 border-b border-zinc-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="inline-flex bg-zinc-100 rounded-xl p-1 text-xs font-bold">
            <button @click="tab = 'hari_ini'" :class="tabAktif === 'hari_ini' ? 'bg-white text-zinc-900 shadow-sm' : 'text-zinc-500'" class="px-3 py-1.5 rounded-lg transition">
                Ambil Hari Ini <span class="ml-1 text-emerald-600" x-text="hariIni.length"></span>
            </button>
            <button @click="tab = 'terlewat'" :class="tabAktif === 'terlewat' ? 'bg-white text-zinc-900 shadow-sm' : 'text-zinc-500'" class="px-3 py-1.5 rounded-lg transition">
                Jadwal Terlewat <span class="ml-1 text-rose-600" x-text="terlewat.length"></span>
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
                    <th class="py-3 px-5">Jadwal Sewa</th>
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
                            <div x-text="item.tanggal_mulai + ' – ' + item.tanggal_selesai"></div>
                            <div class="mt-1 text-[10px] font-bold" :class="item.hari_ini ? 'text-emerald-600' : 'text-rose-600'" x-text="item.hari_ini ? 'Ambil hari ini' : 'Belum diambil, jadwal sudah lewat'"></div>
                        </td>
                        <td class="py-3 px-5">
                            <template x-for="i in item.items" :key="i.detail_id">
                                <div class="text-zinc-600" x-text="i.jumlah + '× ' + i.alat"></div>
                            </template>
                        </td>
                        <td class="py-3 px-5 text-center">
                            <button @click="buka(item)" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-3 py-1.5 rounded-lg text-xs shadow-sm transition whitespace-nowrap">Checklist Awal &amp; Serahkan</button>
                        </td>
                    </tr>
                </template>
                <template x-if="tampil.length === 0">
                    <tr>
                        <td colspan="5" class="py-10 text-center text-sm text-zinc-400" x-text="cari ? 'Tidak ada yang cocok dengan pencarian.' : 'Tidak ada booking pada tab ini.'"></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <!-- Modal checklist awal -->
    <div x-cloak x-show="terpilih" x-transition.opacity style="display:none"
        class="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4">
        <div @click.away="tutup()" class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto border border-zinc-200">
            <div class="bg-zinc-900 text-white p-5 flex items-center justify-between sticky top-0">
                <div>
                    <span class="text-[10px] font-bold text-portal-orange tracking-widest uppercase">Checklist Awal</span>
                    <h3 class="font-bold text-base mt-0.5" x-text="terpilih ? terpilih.kode + ' · ' + terpilih.pelanggan : ''"></h3>
                </div>
                <button @click="tutup()" class="text-zinc-400 hover:text-white">✕</button>
            </div>

            <div class="p-6 space-y-5 text-xs">
                <div>
                    <p class="font-bold text-zinc-700 mb-2">Alat yang diserahkan</p>
                    <div class="space-y-2">
                        <template x-for="i in form.items" :key="i.detail_pemesanan_id">
                            <div class="grid grid-cols-12 gap-2 items-center bg-zinc-50 border border-zinc-200 rounded-xl p-3">
                                <div class="col-span-12 sm:col-span-5 font-bold text-zinc-900" x-text="i.alat"></div>
                                <div class="col-span-6 sm:col-span-3 text-zinc-500">
                                    Jumlah Dipesan
                                    <div class="mt-1 w-full bg-zinc-100 border border-zinc-200 rounded-lg px-2 py-1.5 text-xs font-bold text-zinc-800">
                                        <span x-text="i.dipesan"></span> unit
                                    </div>
                                </div>
                                <label class="col-span-6 sm:col-span-4 text-zinc-500">Kondisi awal
                                    <select x-model="i.kondisi_awal" class="mt-1 w-full border border-zinc-300 rounded-lg px-2 py-1.5 text-xs">
                                        <option value="baik">Baik</option>
                                        <option value="kurang_baik">Kurang baik</option>
                                    </select>
                                </label>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="text-zinc-500 font-semibold">Nama sesuai KTP
                        <input type="text" x-model="form.nama_ktp" class="mt-1 w-full border border-zinc-300 rounded-lg px-3 py-2 text-xs text-zinc-900">
                    </label>
                    <label class="text-zinc-500 font-semibold">Nomor KTP (16 digit)
                        <input type="text" inputmode="numeric" maxlength="16" x-model="form.nomor_ktp" placeholder="3573xxxxxxxxxxxx"
                            class="mt-1 w-full border border-zinc-300 rounded-lg px-3 py-2 text-xs font-mono text-zinc-900">
                    </label>
                </div>

                <p x-show="pesan" x-text="pesan" class="text-xs font-semibold rounded-lg px-3 py-2"
                    :class="pesanGagal ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'"></p>

                <div class="flex gap-2">
                    <button @click="tutup()" class="w-1/3 bg-zinc-100 hover:bg-zinc-200 text-zinc-700 font-bold py-2.5 rounded-xl transition">Batal</button>
                    <button @click="simpan()" :disabled="kirimSedang" class="w-2/3 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white font-bold py-2.5 rounded-xl shadow transition"
                        x-text="kirimSedang ? 'Menyimpan…' : 'Simpan & Serahkan Barang'"></button>
                </div>
            </div>
        </div>
    </div>
</div>