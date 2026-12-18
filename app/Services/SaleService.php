<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private StockService $stock)
    {
    }

    /**
     * FR-030..033, FR-021, NFR-020: simpan penjualan secara atomik.
     * Harga selalu diambil dari database, bukan dari kiriman klien.
     *
     * @param array{items: array<int, array{product_id:int, qty:float|int|string}>, diskon?: mixed, bayar: mixed, metode: string} $data
     */
    public function create(array $data, User $kasir): Sale
    {
        return DB::transaction(function () use ($data, $kasir) {
            // gabungkan baris dengan barang yang sama
            $lines = [];
            foreach ($data['items'] as $row) {
                $id = (int) $row['product_id'];
                $lines[$id] = round(($lines[$id] ?? 0) + (float) $row['qty'], 3);
            }
            ksort($lines); // urutan tetap agar tidak saling mengunci (deadlock)

            $products = Product::whereIn('id', array_keys($lines))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $subtotal = 0.0;
            $rows = [];
            foreach ($lines as $id => $qty) {
                $p = $products->get($id);

                if (! $p || ! $p->is_active) {
                    throw ValidationException::withMessages(['items' => 'Ada barang yang sudah tidak aktif. Hapus dari struk lalu coba lagi.']);
                }
                if ($p->isWhole() && floor($qty) != $qty) {
                    throw ValidationException::withMessages(['items' => "Jumlah {$p->name} harus bilangan bulat ({$p->unit})."]);
                }
                if ($p->stock < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$p->name} tersisa ".jumlah($p->stock)." {$p->unit}. Kurangi jumlah atau tambah stok.",
                    ]);
                }

                $line = round($qty * (float) $p->sell_price, 2);
                $subtotal += $line;
                $rows[] = [$p, $qty, $line];
            }
            $subtotal = round($subtotal, 2);

            $diskon = round(min(max((float) ($data['diskon'] ?? 0), 0), $subtotal), 2);
            $total = round($subtotal - $diskon, 2);
            $metode = $data['metode'];
            $bayar = $metode === 'tunai' ? round((float) $data['bayar'], 2) : $total;

            if ($bayar < $total) {
                throw ValidationException::withMessages(['bayar' => 'Pembayaran kurang '.rupiah($total - $bayar).'.']);
            }

            $sale = Sale::create([
                'invoice_no' => $this->nextInvoiceNo(),
                'user_id' => $kasir->id,
                'sold_at' => now(),
                'subtotal' => $subtotal,
                'discount' => $diskon,
                'total' => $total,
                'paid' => $bayar,
                'change' => round($bayar - $total, 2),
                'payment_method' => $metode,
                'status' => 'selesai',
            ]);

            foreach ($rows as [$p, $qty, $line]) {
                $sale->items()->create([
                    'product_id' => $p->id,
                    'qty' => $qty,
                    'price' => $p->sell_price,
                    'cost' => $p->buy_price,
                    'subtotal' => $line,
                ]);
                $this->stock->move($p, 'keluar', -$qty, $sale->invoice_no, null, $kasir->id);
            }

            return $sale;
        });
    }

    /** FR-036, BR-03, BR-04: hanya admin; stok dikembalikan; tercatat di log. */
    public function cancel(Sale $sale, User $admin, string $reason): void
    {
        DB::transaction(function () use ($sale, $admin, $reason) {
            $s = Sale::lockForUpdate()->findOrFail($sale->id);

            if ($s->isCancelled()) {
                throw ValidationException::withMessages(['reason' => 'Transaksi ini sudah dibatalkan sebelumnya.']);
            }

            $items = $s->items()->orderBy('product_id')->get();
            foreach ($items as $item) {
                $p = Product::lockForUpdate()->findOrFail($item->product_id);
                $this->stock->move($p, 'pembatalan', (float) $item->qty, $s->invoice_no, $reason, $admin->id);
            }

            $s->update([
                'status' => 'dibatalkan',
                'cancelled_by' => $admin->id,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            ActivityLogger::record('batal', "Batal {$s->invoice_no} ({$items->count()} barang dikembalikan). Alasan: {$reason}", $admin->id);
        });
    }

    private function nextInvoiceNo(): string
    {
        $prefix = 'INV-'.now()->format('Ymd').'-';
        $last = Sale::where('invoice_no', 'like', $prefix.'%')->lockForUpdate()->max('invoice_no');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.sprintf('%04d', $seq);
    }
}
