<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ActivityLogger;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::with('category')
            ->search($request->query('q'))
            ->when($request->query('kategori'), fn ($q, $k) => $q->where('category_id', $k))
            ->when($request->query('status') === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->when($request->query('status') === 'aktif', fn ($q) => $q->where('is_active', true))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('barang.index', ['products' => $products, 'categories' => Category::orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('barang.form', ['product' => new Product(['unit' => 'kg', 'is_active' => true]), 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(Request $request, StockService $stock): RedirectResponse
    {
        $data = $this->validated($request);
        $data['is_active'] = true;

        $product = DB::transaction(function () use ($data, $stock, $request) {
            $awal = (float) ($data['stock'] ?? 0);
            $product = Product::create(array_merge($data, ['stock' => 0]));
            if ($awal > 0) {
                $stock->move($product, 'masuk', $awal, null, 'Stok awal', $request->user()->id);
            }

            return $product;
        });

        ActivityLogger::record('barang', "Tambah barang {$product->code} {$product->name}");

        return redirect()->route('barang.index')->with('ok', "Barang {$product->name} tersimpan.")
            ->with('warning', $this->hargaWarning($product));
    }

    public function edit(Product $product): View
    {
        return view('barang.form', ['product' => $product, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);

        $perubahan = [];
        if ((float) $data['sell_price'] !== (float) $product->sell_price) {
            $perubahan[] = 'harga jual '.rupiah($product->sell_price).' menjadi '.rupiah($data['sell_price']);
        }
        if ((float) $data['buy_price'] !== (float) $product->buy_price) {
            $perubahan[] = 'harga beli '.rupiah($product->buy_price).' menjadi '.rupiah($data['buy_price']);
        }

        $product->update($data);

        if ($perubahan) {
            ActivityLogger::record('harga', "Ubah harga {$product->code} {$product->name}: ".implode(', ', $perubahan));
        }

        return redirect()->route('barang.index')->with('ok', "Barang {$product->name} tersimpan.")
            ->with('warning', $this->hargaWarning($product));
    }

    public function toggle(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);
        ActivityLogger::record('barang', ($product->is_active ? 'Aktifkan' : 'Nonaktifkan')." barang {$product->code}");

        return back()->with('ok', $product->is_active ? 'Barang diaktifkan.' : 'Barang dinonaktifkan.');
    }

    /** BR-05: barang yang sudah punya riwayat hanya dinonaktifkan. */
    public function destroy(Product $product): RedirectResponse
    {
        if ($product->hasHistory()) {
            $product->update(['is_active' => false]);
            ActivityLogger::record('barang', "Nonaktifkan barang {$product->code} (punya riwayat transaksi)");

            return back()->with('ok', "{$product->name} punya riwayat transaksi, jadi dinonaktifkan, bukan dihapus.");
        }

        $product->delete();
        ActivityLogger::record('barang', "Hapus barang {$product->code} {$product->name}");

        return redirect()->route('barang.index')->with('ok', 'Barang dihapus.');
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('products', 'code')->ignore($product?->id)],
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'unit' => ['required', Rule::in(Product::UNITS)],
            'buy_price' => ['required', 'numeric', 'min:0'],
            'sell_price' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'stock' => [$product ? 'prohibited' : 'nullable', 'numeric', 'min:0'],
        ]);
    }

    /** BR-02: peringatan, bukan penolakan. */
    private function hargaWarning(Product $p): ?string
    {
        return $p->sell_price < $p->buy_price
            ? "Perhatian: harga jual {$p->name} (".rupiah($p->sell_price).') lebih rendah dari harga beli ('.rupiah($p->buy_price).').'
            : null;
    }
}
