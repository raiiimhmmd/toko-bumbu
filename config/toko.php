<?php

return [
    /*
     | Zona waktu aplikasi. Laravel baru mengunci config('app.timezone') ke UTC,
     | jadi zona waktu toko diatur di sini (bisa diubah lewat APP_TIMEZONE di .env).
     */
    'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),

    // Nama toko yang tampil di login, menu, struk, dan judul halaman.
    'nama' => env('TOKO_NAMA', 'Toko Bumbu'),

    /*
     | Logo toko. Letakkan file di public/images/ dengan nama logo.svg, logo.png,
     | logo.webp, atau logo.jpg: akan terdeteksi otomatis. Untuk nama/lokasi lain,
     | isi TOKO_LOGO di .env (relatif terhadap folder public), contoh: images/logo-saya.png
     */
    'logo' => env('TOKO_LOGO'),

    // Isi true jika gambar logo sudah memuat tulisan nama toko (agar nama tidak tampil dua kali).
    'logo_sudah_ada_nama' => (bool) env('LOGO_SUDAH_ADA_NAMA', false),

    // Tampilkan logo di struk (hitam-putih saat dicetak).
    'logo_di_struk' => (bool) env('LOGO_DI_STRUK', true),
];
