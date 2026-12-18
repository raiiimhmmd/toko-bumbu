<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');

        // Semua waktu transaksi, struk, dan laporan memakai zona waktu toko (WIB).
        $zona = config('toko.timezone', 'Asia/Jakarta');
        config(['app.timezone' => $zona]);
        date_default_timezone_set($zona);
    }

    public function boot(): void
    {
        //
    }
}
