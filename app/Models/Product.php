<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    public const UNITS = ['gram', 'kg', 'pcs', 'sachet'];

    /** Satuan yang hanya boleh bilangan bulat. */
    public const WHOLE_UNITS = ['pcs', 'sachet'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'buy_price' => 'float',
            'sell_price' => 'float',
            'stock' => 'float',
            'min_stock' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeLow(Builder $q): Builder
    {
        return $q->whereColumn('stock', '<=', 'min_stock');
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        if (! $term) {
            return $q;
        }

        return $q->where(function (Builder $w) use ($term) {
            $w->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%");
        });
    }

    public function isWhole(): bool
    {
        return in_array($this->unit, self::WHOLE_UNITS, true);
    }

    public function getStatusStokAttribute(): string
    {
        if ($this->stock <= 0) {
            return 'Habis';
        }

        return $this->stock <= $this->min_stock ? 'Menipis' : 'Aman';
    }

    /** Persentase isi "toples" untuk indikator stok. */
    public function getLevelPersenAttribute(): int
    {
        $penuh = max($this->min_stock * 3, 1);

        return (int) max(0, min(100, round($this->stock / $penuh * 100)));
    }

    /** Jumlah barang aktif menurut kondisi stok (konsisten dengan status_stok). */
    public static function ringkasanKondisi(): array
    {
        $total = static::active()->count();
        $habis = static::active()->where('stock', '<=', 0)->count();
        $menipis = static::active()->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock')->count();

        return ['aman' => $total - $habis - $menipis, 'menipis' => $menipis, 'habis' => $habis];
    }

    /** BR-05: barang yang sudah punya riwayat tidak boleh dihapus permanen. */
    public function hasHistory(): bool
    {
        return SaleItem::where('product_id', $this->id)->exists()
            || PurchaseItem::where('product_id', $this->id)->exists()
            || StockMovement::where('product_id', $this->id)->exists();
    }
}
