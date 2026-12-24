# Toko Bumbu

Aplikasi internal untuk mengelola **penjualan, pembelian, stok barang, dan laporan** pada toko bumbu. Dibangun dengan Laravel 13, Blade, Tailwind CSS, Alpine.js dan MySql,
untuk **folder 'Diagram'** terdapat **diagram sistem**, **file presentasi**, **test white&blackbox** dan **figma**(link) : https://www.figma.com/proto/bjKn6KqKjvlkWuOEcDcIIB/Untitled?node-id=0-1&t=quaKwW10xgqHJrIn-1

# Kelompok 6
- **Farid Hasa 202243501809**
- **Arifin fakih 202343500489**
- **muhamad ilham 202343500475**
- **Muhammad Raihan 202343500553**

## Fitur

- **Login dua peran:** Admin dan Kasir, dengan menu dan hak akses berbeda
- **Penjualan (kasir):** keranjang, hitung total dan kembalian, cetak struk, riwayat transaksi
- **Barang dan kategori:** CRUD barang, satuan (gram, kg, pcs, sachet), stok desimal untuk barang curah
- **Stok:** stok terkini, peringatan stok menipis, stock opname, riwayat pergerakan stok
- **Pembelian dan pemasok:** catat barang masuk, stok bertambah otomatis
- **Laporan:** penjualan, pembelian, stok, keuangan sederhana, ekspor CSV
- **Dashboard:** ringkasan penjualan hari ini dan grafik
- **Backup dan restore** data dari dalam aplikasi
- **Manajemen pengguna** (khusus Admin)

## Kebutuhan Sistem

| Perangkat lunak | Versi |
|---|---|
| PHP | 8.3 atau lebih baru |
| Composer | 2.x |
| Node.js dan npm | Node 20.19+ atau 22.12+ |
| MySQL / MariaDB | 8.0+ / 10.6+ (atau SQLite untuk mencoba cepat) |

Ekstensi PHP yang dibutuhkan: `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `bcmath`.

> Pengguna Windows: paling mudah memakai [Laragon](https://laragon.org/) karena sudah menyertakan PHP, MySQL, Composer, dan Node.js.

## Instalasi

### 1. Clone repository

```bash
git clone https://github.com/USERNAME/toko-bumbu.git
cd toko-bumbu
```

### 2. Pasang dependensi

```bash
composer install
npm install
```

### 3. Siapkan file `.env`

```bash
# Linux / macOS / Git Bash
cp .env.example .env

# Windows (Command Prompt)
copy .env.example .env
```

Buka `.env`, lalu sesuaikan bagian database:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=toko_bumbu
DB_USERNAME=root
DB_PASSWORD=
```

Buat database kosong bernama `toko_bumbu` (lewat phpMyAdmin, HeidiSQL, atau terminal: `mysql -u root -p -e "CREATE DATABASE toko_bumbu"`).

<details>
<summary>Tanpa MySQL? Pakai SQLite</summary>

```bash
touch database/database.sqlite      # Windows: type nul > database\database.sqlite
```

Di `.env`, ubah `DB_CONNECTION=sqlite` dan hapus (atau beri tanda `#` pada) baris `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
</details>

### 4. Buat application key

```bash
php artisan key:generate
```

### 5. Jalankan migrasi dan seeder

```bash
php artisan migrate --seed
```

Perintah ini membuat tabel, dua akun awal, dan (selama `APP_ENV` bukan `production`) data contoh: 15 barang, 4 kategori, dan 2 pemasok.

### 6. Build aset frontend

```bash
npm run build
```

Untuk pengembangan dengan hot reload, gunakan `npm run dev` di terminal terpisah.

### 7. Jalankan aplikasi

```bash
php artisan serve
```

Buka **http://127.0.0.1:8000** di browser.

## Akun Awal

| Peran | Username | Password |
|---|---|---|
| Admin | `admin` | `password` |
| Kasir | `kasir` | `password` |

> ⚠️ **Wajib ganti password** kedua akun ini setelah login pertama, terutama jika aplikasi dipasang di server yang bisa diakses publik.

## Zona Waktu

Zona waktu aplikasi diatur di `config/app.php`. Agar waktu transaksi sesuai WIB, ubah baris berikut:

```php
'timezone' => 'Asia/Jakarta',
```

## Hak Akses

| Fitur | Admin | Kasir |
|---|:---:|:---:|
| Penjualan dan cetak struk | ✅ | ✅ |
| Riwayat transaksi | ✅ (semua) | ✅ (miliknya sendiri) |
| Lihat stok | ✅ | ✅ |
| Barang, kategori, stock opname | ✅ | ❌ |
| Pembelian dan pemasok | ✅ | ❌ |
| Batalkan transaksi | ✅ | ❌ |
| Laporan dan dashboard | ✅ | ❌ |
| Pengguna, backup, restore | ✅ | ❌ |

## Pemasangan di Hosting (Produksi)

Ubah `.env` di server menjadi:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

Lalu jalankan:

```bash
composer install --no-dev --optimize-autoloader
npm run build
php artisan migrate --force
```

Hal yang perlu diperhatikan:

- Dengan `APP_ENV=production`, data contoh tidak dibuat, tetapi akun `admin` dan `kasir` tetap dibuat. Segera ganti passwordnya.
- Arahkan *document root* web server ke folder `public/`.
- Pastikan folder `storage/` dan `bootstrap/cache/` bisa ditulis oleh web server.
- Pastikan `.env` tidak bisa dibuka dari browser (coba akses `https://domain-anda.com/.env`, hasilnya harus 403 atau 404).
- Hosting tanpa SSH (misalnya InfinityFree): jalankan perintah di atas di komputer lokal, ekspor database ke SQL, lalu unggah file dan impor SQL lewat panel hosting.

## Troubleshooting

| Masalah | Solusi |
|---|---|
| `Your PHP version does not satisfy requirement >= 8.3` | Naikkan versi PHP ke 8.3 atau lebih baru, lalu ulangi `composer install`. |
| `No application encryption key has been generated` | Jalankan `php artisan key:generate`. |
| Halaman login tampil tanpa CSS | Jalankan `npm run build` (atau `npm run dev`), lalu periksa `APP_URL` di `.env`. |
| `SQLSTATE[HY000] [1049] Unknown database` | Buat dulu database sesuai `DB_DATABASE` di `.env`. |
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL belum berjalan, atau `DB_HOST` / `DB_PORT` salah. |
| Error 500 tanpa pesan jelas | Lihat `storage/logs/laravel.log`, dan pastikan `storage/` bisa ditulis. |
| Perubahan `.env` tidak terbaca | Jalankan `php artisan config:clear`. |
| Ingin mengulang database dari awal | `php artisan migrate:fresh --seed` (**menghapus semua data**). |

## Struktur Singkat

```
app/            Controller, model, dan service
database/       Migrasi, factory, seeder
resources/      View Blade, CSS, dan JavaScript
routes/web.php  Seluruh rute aplikasi
lang/id/        Terjemahan bahasa Indonesia
```

## Lisensi

Dibuat untuk keperluan akademik/internal. Laravel dilisensikan di bawah [MIT License](https://opensource.org/licenses/MIT).
