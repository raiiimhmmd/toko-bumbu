<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Support\Chart;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->startOfDay();

        $hariIni = Sale::where('status', 'selesai')->where('sold_at', '>=', $today);
        $totalHariIni = (float) (clone $hariIni)->sum('total');
        $jumlahHariIni = (clone $hariIni)->count();

        // penjualan 7 hari terakhir (FR-060)
        $mulai = now()->subDays(6)->startOfDay();
        $perHari = Sale::where('status', 'selesai')->where('sold_at', '>=', $mulai)
            ->selectRaw('DATE(sold_at) as d, SUM(total) as t')->groupBy('d')->pluck('t', 'd');

        $grafik = [];
        for ($i = 6; $i >= 0; $i--) {
            $tgl = now()->subDays($i);
            $grafik[] = ['label' => $tgl->format('d/m'), 'hari' => $tgl->translatedFormat('D'), 'nilai' => (float) ($perHari[$tgl->toDateString()] ?? 0)];
        }

        $terlaris = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'selesai')->where('sales.sold_at', '>=', now()->startOfMonth())
            ->groupBy('products.id', 'products.name')
            ->selectRaw('products.name, SUM(sale_items.subtotal) as omzet')->get()
            ->map(fn ($x) => [$x->name, (float) $x->omzet])->all();

        return view('dashboard', [
            'grafikStok' => Chart::kondisiStok(Product::ringkasanKondisi()),
            'grafikTerlaris' => ['judul' => 'Barang terlaris bulan ini (porsi omzet)', 'pusat' => 'Omzet', 'segmen' => Chart::top($terlaris, 5, 'rp')],
            'totalHariIni' => $totalHariIni,
            'jumlahHariIni' => $jumlahHariIni,
            'menipis' => Product::active()->low()->with('category')->orderByRaw('stock / CASE WHEN min_stock = 0 THEN 1 ELSE min_stock END')->limit(8)->get(),
            'jumlahMenipis' => Product::active()->low()->count(),
            'grafik' => $grafik,
            'maks' => max(array_column($grafik, 'nilai')) ?: 1,
            'terbaru' => Sale::with('user')->latest('sold_at')->limit(5)->get(),
        ]);
    }
}
