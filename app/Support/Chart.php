<?php

namespace App\Support;

/** Penyusun data untuk partial `partials.donut` (grafik lingkaran di halaman fitur). */
class Chart
{
    /**
     * Ambil $n pasangan [label, nilai] terbesar, sisanya digabung menjadi "Lainnya".
     *
     * @param array<int, array{0:string,1:float|int}> $pairs
     */
    public static function top(array $pairs, int $n, string $tipe): array
    {
        usort($pairs, fn ($a, $b) => $b[1] <=> $a[1]);

        $segmen = array_map(fn ($p) => [$p[0], $p[1], $tipe], array_slice($pairs, 0, $n));
        $sisa = array_sum(array_map(fn ($p) => $p[1], array_slice($pairs, $n)));

        if ($sisa > 0) {
            $segmen[] = ['Lainnya', (float) $sisa, $tipe, '#B9BDB3'];
        }

        return $segmen;
    }

    /** @param array{aman:int,menipis:int,habis:int} $k */
    public static function kondisiStok(array $k): array
    {
        return [
            'judul' => 'Kondisi stok barang',
            'pusat' => 'Barang',
            'segmen' => [
                ['Aman', $k['aman'], 'num', '#1F6B4F'],
                ['Menipis', $k['menipis'], 'num', '#E2A31B'],
                ['Habis', $k['habis'], 'num', '#C4352B'],
            ],
        ];
    }

    /** @param array<string, float|int|string> $totalPerMetode contoh: ['tunai' => 150000, 'qris' => 30000] */
    public static function metodePembayaran(array $totalPerMetode, string $judul): array
    {
        $segmen = [];
        foreach ($totalPerMetode as $metode => $total) {
            $segmen[] = [ucfirst((string) $metode), (float) $total, 'rp'];
        }

        return ['judul' => $judul, 'pusat' => 'Total', 'segmen' => $segmen];
    }
}
