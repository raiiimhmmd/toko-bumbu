<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\ActivityLogger;
use App\Services\PurchaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(): View
    {
        return view('pembelian.index', ['purchases' => Purchase::with(['supplier', 'user'])->latest('purchased_at')->latest('id')->paginate(20)]);
    }

    public function create(): View
    {
        $products = Product::active()->orderBy('name')->get(['id', 'code', 'name', 'unit', 'buy_price'])
            ->map(fn ($p) => ['id' => $p->id, 'code' => $p->code, 'name' => $p->name, 'unit' => $p->unit, 'buy_price' => (float) $p->buy_price])->values();

        return view('pembelian.create', ['products' => $products, 'suppliers' => Supplier::orderBy('name')->get()]);
    }

    public function store(Request $request, PurchaseService $service): JsonResponse
    {
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchased_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:200'],
            'update_price' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.buy_price' => ['required', 'numeric', 'min:0'],
        ]);

        $purchase = $service->create($data, $request->user());
        ActivityLogger::record('pembelian', "Pembelian {$purchase->purchase_no} total ".rupiah($purchase->total));

        return response()->json(['redirect' => route('pembelian.show', $purchase)], 201);
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['items.product', 'supplier', 'user']);

        return view('pembelian.show', ['purchase' => $purchase]);
    }
}
