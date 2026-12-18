<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * FR-050..056. Semua laporan hanya untuk admin (route dilindungi role:admin).
 * Setiap laporan dibangun sebagai: title, columns [label, tipe, rata], rows, summary.
 */
class ReportController extends Controller
{
    public const JENIS = [
        'penjualan' => 'Penjualan',
        'pembelian' => 'Pembelian',
        'stok' => 'Stok',
        'keuangan' => 'Keuangan',
        'terlaris' => 'Barang terlaris',
    ];

    public function show(Request $request, string $jenis): View|StreamedResponse
    {
        abort_unless(isset(self::JENIS[$jenis]), 404);

        [$dari, $sampai] = $this->range($request);
        $report = $this->{'build'.ucfirst($jenis)}($dari, $sampai, $request);

        if ($request->query('export') === 'csv') {
            return $this->csv($jenis, $report);
        }

        return view('laporan.show', [
            'jenis' => $jenis, 'report' => $report, 'dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString(),
            'pakaiTanggal' => $jenis !== 'stok', 'menipis' => $request->boolean('menipis'),
        ]);
    }

    private function range(Request $request): array
    {
        $request->validate(['dari' => ['nullable', 'date'], 'sampai' => ['nullable', 'date']]);

        $dari = $request->query('dari') ? Carbon::parse($request->query('dari'))->startOfDay() : now()->startOfMonth();
        $sampai = $request->query('sampai') ? Carbon::parse($request->query('sampai'))->endOfDay() : now()->endOfDay();

        return $sampai < $dari ? [$sampai->copy()->startOfDay(), $dari->copy()->endOfDay()] : [$dari, $sampai];
    }

    private function buildPenjualan(Carbon $dari, Carbon $sampai, Request $r): array
    {
        $sales = Sale::with('user')->whereBetween('sold_at', [$dari, $sampai])->orderBy('sold_at')->get();
        $selesai = $sales->where('status', 'selesai');

        return [
            'title' => 'Laporan penjualan',
            'columns' => [['No. transaksi', 'text'], ['Waktu', 'datetime'], ['Kasir', 'text'], ['Metode', 'text'], ['Status', 'text'], ['Subtotal', 'rp'], ['Diskon', 'rp'], ['Total', 'rp']],
            'rows' => $sales->map(fn ($s) => [$s->invoice_no, $s->sold_at, $s->user->name, ucfirst($s->payment_method), ucfirst($s->status), $s->subtotal, $s->discount, $s->total])->all(),
            'summary' => [
                ['Transaksi selesai', $selesai->count(), 'num'],
                ['Transaksi dibatalkan', $sales->count() - $selesai->count(), 'num'],
                ['Total penjualan', $selesai->sum('total'), 'rp'],
            ],
        ];
    }

    private function buildPembelian(Carbon $dari, Carbon $sampai, Request $r): array
    {
        $rows = Purchase::with(['supplier', 'user'])->whereBetween('purchased_at', [$dari->toDateString(), $sampai->toDateString()])->orderBy('purchased_at')->get();

        return [
            'title' => 'Laporan pembelian',
            'columns' => [['No. pembelian', 'text'], ['Tanggal', 'date'], ['Pemasok', 'text'], ['Dicatat oleh', 'text'], ['Total', 'rp']],
            'rows' => $rows->map(fn ($p) => [$p->purchase_no, $p->purchased_at, $p->supplier->name, $p->user->name, $p->total])->all(),
            'summary' => [['Jumlah pembelian', $rows->count(), 'num'], ['Total pembelian', $rows->sum('total'), 'rp']],
        ];
    }

    private function buildStok(Carbon $dari, Carbon $sampai, Request $r): array
    {
        $rows = Product::with('category')->active()->when($r->boolean('menipis'), fn ($q) => $q->low())->orderBy('name')->get();

        return [
            'title' => $r->boolean('menipis') ? 'Laporan stok: barang hampir habis' : 'Laporan stok saat ini',
            'columns' => [['Kode', 'text'], ['Nama', 'text'], ['Kategori', 'text'], ['Satuan', 'text'], ['Stok', 'qty'], ['Stok min.', 'qty'], ['Status', 'text']],
            'rows' => $rows->map(fn ($p) => [$p->code, $p->name, $p->category?->name ?? '-', $p->unit, $p->stock, $p->min_stock, $p->status_stok])->all(),
            'summary' => [['Jumlah barang', $rows->count(), 'num'], ['Nilai stok (harga beli)', $rows->sum(fn ($p) => $p->stock * $p->buy_price), 'rp']],
        ];
    }

    /** FR-053: pendapatan, pengeluaran pembelian, estimasi laba. */
    private function buildKeuangan(Carbon $dari, Carbon $sampai, Request $r): array
    {
        $jual = Sale::where('status', 'selesai')->whereBetween('sold_at', [$dari, $sampai])
            ->selectRaw('DATE(sold_at) as d, SUM(total) as t')->groupBy('d')->pluck('t', 'd');
        $beli = Purchase::whereBetween('purchased_at', [$dari->toDateString(), $sampai->toDateString()])
            ->selectRaw('DATE(purchased_at) as d, SUM(total) as t')->groupBy('d')->pluck('t', 'd');
        $hpp = (float) SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'selesai')->whereBetween('sales.sold_at', [$dari, $sampai])
            ->sum(DB::raw('sale_items.qty * sale_items.cost'));

        $pendapatan = (float) $jual->sum();
        $pengeluaran = (float) $beli->sum();

        $rows = [];
        foreach (collect($jual->keys())->merge($beli->keys())->unique()->sort() as $tgl) {
            $rows[] = [Carbon::parse($tgl), (float) ($jual[$tgl] ?? 0), (float) ($beli[$tgl] ?? 0)];
        }

        return [
            'title' => 'Laporan keuangan sederhana',
            'columns' => [['Tanggal', 'date'], ['Pendapatan penjualan', 'rp'], ['Pengeluaran pembelian', 'rp']],
            'rows' => $rows,
            'summary' => [
                ['Pendapatan penjualan', $pendapatan, 'rp'],
                ['Harga pokok barang terjual', $hpp, 'rp'],
                ['Estimasi laba kotor', $pendapatan - $hpp, 'rp'],
                ['Pengeluaran pembelian', $pengeluaran, 'rp'],
                ['Selisih kas (pendapatan - pembelian)', $pendapatan - $pengeluaran, 'rp'],
            ],
        ];
    }

    /** FR-054 */
    private function buildTerlaris(Carbon $dari, Carbon $sampai, Request $r): array
    {
        $rows = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.status', 'selesai')->whereBetween('sales.sold_at', [$dari, $sampai])
            ->groupBy('products.id', 'products.code', 'products.name', 'products.unit')
            ->selectRaw('products.code, products.name, products.unit, SUM(sale_items.qty) as qty, SUM(sale_items.subtotal) as omzet')
            ->orderByDesc('qty')->limit(20)->get();

        return [
            'title' => 'Barang terlaris (20 teratas)',
            'columns' => [['Kode', 'text'], ['Nama', 'text'], ['Satuan', 'text'], ['Jumlah terjual', 'qty'], ['Omzet', 'rp']],
            'rows' => $rows->map(fn ($x) => [$x->code, $x->name, $x->unit, (float) $x->qty, (float) $x->omzet])->all(),
            'summary' => [['Total omzet 20 barang ini', $rows->sum('omzet'), 'rp']],
        ];
    }

    /** FR-055: ekspor CSV (dibuka langsung di Excel). Untuk PDF gunakan tombol Cetak lalu "Simpan sebagai PDF". */
    private function csv(string $jenis, array $report): StreamedResponse
    {
        $nama = "laporan-{$jenis}-".now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, array_column($report['columns'], 0), ';');
            foreach ($report['rows'] as $row) {
                fputcsv($out, array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i') : $v, $row), ';');
            }
            fputcsv($out, [], ';');
            foreach ($report['summary'] as [$label, $nilai]) {
                fputcsv($out, [$label, $nilai], ';');
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
