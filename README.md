# OutGear Station

**Sistem Informasi Manajemen Penyewaan dan Inventaris Peralatan Outdoor untuk Pendakian**

OutGear Station merupakan aplikasi berbasis web yang dikembangkan untuk membantu proses pengelolaan penyewaan dan inventaris peralatan outdoor. Aplikasi ini menyediakan fasilitas bagi pelanggan untuk melihat katalog peralatan, melakukan pemesanan, dan melakukan pembayaran. Selain itu, sistem menyediakan fitur pengelolaan operasional bagi Admin, Owner, dan Petugas Gudang.

## Fitur Utama

- **Katalog Peralatan:** Menampilkan daftar peralatan outdoor beserta informasi dan kategorinya.
- **Pemesanan:** Mendukung proses pemesanan peralatan oleh pelanggan.
- **Keranjang dan Checkout:** Mengelola barang yang akan disewa sebelum pemesanan dilakukan.
- **Pembayaran:** Integrasi Midtrans Snap Sandbox untuk simulasi pembayaran.
- **Manajemen Pengguna:** Pengelolaan data pelanggan dan pengguna berdasarkan hak akses.
- **Manajemen Inventaris:** Pengelolaan data peralatan, kategori, dan ketersediaan barang.
- **Manajemen Penyewaan:** Pengelolaan transaksi dan status pemesanan.
- **Laporan:** Menyediakan informasi transaksi dan aktivitas penyewaan.
- **Chatbot WhatsApp:** Integrasi OutGearBot untuk membantu memberikan informasi kepada pengguna.

## Hak Akses Pengguna

| Pengguna | Fungsi |
|---|---|
| Customer | Melihat katalog, melakukan pemesanan, dan mengelola pembayaran. |
| Admin | Mengelola data pengguna, peralatan, kategori, pemesanan, dan pembayaran. |
| Owner | Mengakses informasi pengelolaan dan laporan penyewaan. |
| Petugas Gudang | Mengelola proses operasional inventaris dan penyewaan peralatan. |

## Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| Laravel | Framework pengembangan aplikasi backend. |
| PHP | Bahasa pemrograman sisi server. |
| Blade | Template tampilan aplikasi. |
| Tailwind CSS | Pengaturan tampilan antarmuka. |
| Alpine.js | Interaksi pada antarmuka aplikasi. |
| PostgreSQL | Sistem manajemen basis data. |
| Supabase | Layanan basis data dan penyimpanan. |
| Midtrans | Integrasi pembayaran melalui Snap Sandbox. |
| Fonnte | Integrasi layanan WhatsApp untuk chatbot. |
| Apache | Web server untuk menjalankan aplikasi. |
| Cloudflare Tunnel | Menghubungkan server lokal dengan domain publik. |

## Persyaratan Sistem

Sebelum menjalankan aplikasi secara lokal, pastikan perangkat telah memiliki:

- PHP beserta ekstensi yang dibutuhkan Laravel.
- Composer.
- Node.js dan NPM.
- PostgreSQL atau akses ke database Supabase.
- Git.

## Cara Menjalankan Aplikasi

1. Clone repository:

   ```bash
   git clone https://github.com/fael83/Pbl-Smt5_Outgear-Station.git
   ```

2. Masuk ke direktori proyek:

   ```bash
   cd Pbl-Smt5_Outgear-Station
   ```

3. Instal dependensi PHP:

   ```bash
   composer install
   ```

4. Salin file konfigurasi lingkungan:

   ```bash
   cp .env.example .env
   ```

   Pada Windows, file `.env.example` dapat disalin secara manual menjadi `.env`.

5. Buat application key:

   ```bash
   php artisan key:generate
   ```

6. Atur konfigurasi `.env`, terutama koneksi database, layanan pembayaran, dan layanan pendukung lainnya.

7. Instal dependensi frontend:

   ```bash
   npm install
   ```

8. Build aset frontend:

   ```bash
   npm run build
   ```

9. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

   Aplikasi dapat diakses melalui alamat lokal yang ditampilkan oleh Laravel.

**Catatan:** Pastikan konfigurasi `.env` telah diisi sesuai lingkungan masing-masing.

## Konfigurasi Layanan Eksternal

Aplikasi menggunakan beberapa layanan eksternal yang memerlukan konfigurasi tersendiri:

- **Supabase:** Untuk koneksi PostgreSQL dan penyimpanan file.
- **Midtrans:** Menggunakan lingkungan Sandbox untuk simulasi transaksi pembayaran.
- **Fonnte:** Untuk integrasi chatbot WhatsApp.

Konfigurasi kredensial layanan tersebut dilakukan melalui file `.env` dan tidak disertakan dalam repository.

## Deployment

Aplikasi dikembangkan menggunakan Laravel dan dipublikasikan melalui komputer kampus berbasis Windows dengan Apache dan PHP CGI/FastCGI. Cloudflare Tunnel digunakan untuk menghubungkan server lokal dengan domain publik.

## Status Proyek

Proyek ini dikembangkan sebagai bagian dari kegiatan perkuliahan dan telah mencapai tahap Milestone 3. Pengembangan mencakup implementasi fitur, integrasi layanan, deployment, serta pengujian dan perbaikan sistem.

## Tim Pengembang

**Kelompok 2 – Sistem Informasi Bisnis**

- Ahmad Rafi Hamdi
- Ailsa Sahda Garizah
- Meriam Oktavia Martadinata
- Moh. Rafael Abrari