<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private StockService $stock)
    {
    }

    /**
     * FR-040..042: catat pembelian, tambah stok, dan (opsional) perbarui harga beli.
     *
     * @param array{supplier_id:int, purchased_at:string, note?:?string, update_price?:bool, items: array<int, array{product_id:int, qty:mixed, buy_price:mixed}>} $data
     */
    public function create(array $data, User $admin): Purchase
    {
        return DB::transaction(function () use ($data, $admin) {
            $items = collect($data['items'])->sortBy('product_id')->values();
            $products = Product::whereIn('id', $items->pluck('product_id')->unique())->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $total = 0.0;
            $rows = [];
            foreach ($items as $row) {
                $p = $products->get((int) $row['product_id']);
                if (! $p) {
                    throw ValidationException::withMessages(['items' => 'Ada barang yang tidak ditemukan.']);
                }
                $qty = round((float) $row['qty'], 3);
                $harga = round((float) $row['buy_price'], 2);
                if ($p->isWhole() && floor($qty) != $qty) {
                    throw ValidationException::withMessages(['items' => "Jumlah {$p->name} harus bilangan bulat ({$p->unit})."]);
                }
                $line = round($qty * $harga, 2);
                $total += $line;
                $rows[] = [$p, $qty, $harga, $line];
            }

            $purchase = Purchase::create([
                'purchase_no' => $this->nextNo(),
                'supplier_id' => $data['supplier_id'],
                'user_id' => $admin->id,
                'purchased_at' => $data['purchased_at'],
                'total' => round($total, 2),
                'note' => $data['note'] ?? null,
            ]);

            foreach ($rows as [$p, $qty, $harga, $line]) {
                $purchase->items()->create([
                    'product_id' => $p->id, 'qty' => $qty, 'buy_price' => $harga, 'subtotal' => $line,
                ]);
                $this->stock->move($p, 'masuk', $qty, $purchase->purchase_no, null, $admin->id);

                if (! empty($data['update_price']) && (float) $p->buy_price !== $harga) {
                    ActivityLogger::record('harga', "Harga beli {$p->code} {$p->name}: ".rupiah($p->buy_price).' menjadi '.rupiah($harga).' (pembelian '.$purchase->purchase_no.')', $admin->id);
                    $p->buy_price = $harga;
                    $p->save();
                }
            }

            return $purchase;
        });
    }

    private function nextNo(): string
    {
        $prefix = 'PB-'.now()->format('Ymd').'-';
        $last = Purchase::where('purchase_no', 'like', $prefix.'%')->lockForUpdate()->max('purchase_no');

        return $prefix.sprintf('%04d', $last ? ((int) substr($last, -4)) + 1 : 1);
    }
}
