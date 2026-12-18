<?php

if (! function_exists('rupiah')) {
    /** Format angka menjadi "Rp 12.500". */
    function rupiah(float|int|string|null $n): string
    {
        $n = (float) $n;
        $s = number_format(abs(round($n)), 0, ',', '.');

        return ($n < 0 ? '-Rp ' : 'Rp ').$s;
    }
}

if (! function_exists('jumlah')) {
    /** Format jumlah barang: 0,25 | 2 | 1.250,5 (tanpa nol di belakang koma). */
    function jumlah(float|int|string|null $n): string
    {
        $s = number_format((float) $n, 3, ',', '.');

        return rtrim(rtrim($s, '0'), ',');
    }
}

if (! function_exists('nama_toko')) {
    function nama_toko(): string
    {
        return (string) config('toko.nama', 'Toko Bumbu');
    }
}

if (! function_exists('logo_url')) {
    /** URL logo toko, atau null bila file logo belum ada (tampilan beralih ke teks). */
    function logo_url(): ?string
    {
        $diatur = config('toko.logo');
        $calon = $diatur
            ? [ltrim($diatur, '/')]
            : array_map(fn ($e) => "images/logo.{$e}", ['svg', 'png', 'webp', 'jpg', 'jpeg']);

        foreach ($calon as $path) {
            if (is_file(public_path($path))) {
                return asset($path).'?v='.filemtime(public_path($path)); // ?v= agar logo baru langsung tampil
            }
        }

        return null;
    }
}

if (! function_exists('rupiah_ringkas')) {
    /** Rp 1,5 jt | Rp 110 rb | Rp 2,5 M | Rp 500 (untuk ruang sempit seperti di tengah grafik). */
    function rupiah_ringkas(float|int|string|null $n): string
    {
        $n = (float) $n;
        $abs = abs($n);
        $tanda = $n < 0 ? '-' : '';
        $fmt = fn (float $x) => rtrim(rtrim(number_format($x, 1, ',', '.'), '0'), ',');

        return match (true) {
            $abs >= 1_000_000_000 => $tanda.'Rp '.$fmt($abs / 1_000_000_000).' M',
            $abs >= 1_000_000 => $tanda.'Rp '.$fmt($abs / 1_000_000).' jt',
            $abs >= 1_000 => $tanda.'Rp '.$fmt($abs / 1_000).' rb',
            default => $tanda.'Rp '.number_format($abs, 0, ',', '.'),
        };
    }
}
