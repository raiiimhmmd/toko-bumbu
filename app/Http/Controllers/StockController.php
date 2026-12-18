<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Support\Chart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::with('category')->active()
            ->search($request->query('q'))
            ->when($request->boolean('menipis'), fn ($q) => $q->low())
            ->orderBy('name')->paginate(30)->withQueryString();

        return view('stok.index', ['products' => $products, 'grafik' => Chart::kondisiStok(Product::ringkasanKondisi())]);
    }

    public function movements(Request $request): View
    {
        $rows = StockMovement::with(['product', 'user'])
            ->when($request->query('barang'), fn ($q, $id) => $q->where('product_id', $id))
            ->latest('id')->paginate(30)->withQueryString();

        return view('stok.riwayat', ['rows' => $rows, 'products' => Product::orderBy('name')->get(['id', 'code', 'name'])]);
    }

    public function opnameForm(Product $product): View
    {
        return view('stok.opname', ['product' => $product]);
    }

    public function opname(Request $request, Product $product, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'physical' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:200'],
        ]);

        $stock->opname($product, (float) $data['physical'], $data['reason'], $request->user()->id);

        return redirect()->route('stok.index')->with('ok', "Stok {$product->name} disesuaikan.");
    }
}
