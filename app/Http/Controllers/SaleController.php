<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Support\Chart;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function create(): View
    {
        $products = Product::active()->orderBy('name')->get(['id', 'code', 'name', 'unit', 'sell_price', 'stock'])
            ->map(fn (Product $p) => [
                'id' => $p->id, 'code' => $p->code, 'name' => $p->name, 'unit' => $p->unit,
                'price' => (float) $p->sell_price, 'stock' => (float) $p->stock, 'whole' => $p->isWhole(),
            ])->values();

        return view('penjualan.create', ['products' => $products]);
    }

    public function store(Request $request, SaleService $service): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'diskon' => ['nullable', 'numeric', 'min:0'],
            'bayar' => ['required', 'numeric', 'min:0'],
            'metode' => ['required', 'in:tunai,transfer,qris'],
        ]);

        $sale = $service->create($data, $request->user());

        return response()->json(['redirect' => route('riwayat.show', $sale)], 201);
    }

    /** FR-061: riwayat dapat dicari berdasarkan nomor, tanggal, atau kasir. */
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = Sale::query()
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->when($user->isAdmin() && $request->query('kasir'), fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->query('q'), fn ($q, $t) => $q->where('invoice_no', 'like', "%{$t}%"))
            ->when($request->query('dari'), fn ($q, $d) => $q->where('sold_at', '>=', $d.' 00:00:00'))
            ->when($request->query('sampai'), fn ($q, $d) => $q->where('sold_at', '<=', $d.' 23:59:59'))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s));

        $sales = (clone $query)->with('user')->latest('sold_at')->paginate(20)->withQueryString();

        $perMetode = (clone $query)->where('status', 'selesai')
            ->selectRaw('payment_method, SUM(total) as t')->groupBy('payment_method')->pluck('t', 'payment_method')->all();

        return view('riwayat.index', [
            'sales' => $sales,
            'grafik' => Chart::metodePembayaran($perMetode, 'Metode pembayaran (transaksi selesai sesuai filter)'),
            'kasirs' => $user->isAdmin() ? User::orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    public function show(Request $request, Sale $sale): View
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $sale->user_id === $user->id, 403, 'Anda hanya bisa melihat transaksi milik sendiri.');

        $sale->load(['items.product', 'user', 'canceller']);

        return view('riwayat.show', ['sale' => $sale, 'lebar' => $request->query('lebar') === '58' ? 58 : 80]);
    }

    public function cancel(Request $request, Sale $sale, SaleService $service): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);
        $service->cancel($sale, $request->user(), $data['reason']);

        return redirect()->route('riwayat.show', $sale)->with('ok', "Transaksi {$sale->invoice_no} dibatalkan dan stok dikembalikan.");
    }
}
