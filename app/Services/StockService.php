<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Ubah stok dan catat riwayatnya. Harus dipanggil di dalam DB::transaction
     * dengan $product yang sudah di-lock (lockForUpdate).
     * $qty bertanda: positif menambah, negatif mengurangi (BR-01: hasil tidak boleh negatif).
     */
    public function move(Product $product, string $type, float $qty, ?string $reference, ?string $reason, ?int $userId): StockMovement
    {
        $before = (float) $product->stock;
        $after = round($before + $qty, 3);

        if ($after < 0) {
            throw ValidationException::withMessages([
                'items' => "Stok {$product->name} tersisa ".jumlah($before)." {$product->unit}. Kurangi jumlah atau tambah stok.",
            ]);
        }

        $product->stock = $after;
        $product->save();

        return StockMovement::create([
            'product_id' => $product->id,
            'type' => $type,
            'qty' => $qty,
            'stock_before' => $before,
            'stock_after' => $after,
            'reference' => $reference,
            'reason' => $reason,
            'user_id' => $userId,
        ]);
    }

    /** FR-024: penyesuaian stok (stock opname) beserta alasan. */
    public function opname(Product $product, float $physical, string $reason, int $userId): void
    {
        DB::transaction(function () use ($product, $physical, $reason, $userId) {
            $p = Product::lockForUpdate()->findOrFail($product->id);
            $diff = round($physical - (float) $p->stock, 3);

            if ($diff == 0.0) {
                throw ValidationException::withMessages([
                    'physical' => 'Stok fisik sama dengan stok di sistem. Tidak ada yang perlu disesuaikan.',
                ]);
            }

            $before = jumlah($p->stock);
            $this->move($p, 'penyesuaian', $diff, null, $reason, $userId);

            ActivityLogger::record(
                'opname',
                "Opname {$p->code} {$p->name}: {$before} menjadi ".jumlah($physical)." {$p->unit}. Alasan: {$reason}",
                $userId
            );
        });
    }
}
