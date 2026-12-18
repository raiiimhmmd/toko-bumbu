<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun awal. WAJIB ganti sandi setelah login pertama, terutama di hosting.
        User::firstOrCreate(['username' => 'admin'], [
            'name' => 'Pemilik Toko', 'password' => 'password', 'role' => 'admin', 'is_active' => true,
        ]);
        User::firstOrCreate(['username' => 'kasir'], [
            'name' => 'Kasir 1', 'password' => 'password', 'role' => 'kasir', 'is_active' => true,
        ]);

        // Data contoh hanya untuk lokal/demo. Lewati di produksi: APP_ENV=production.
        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
