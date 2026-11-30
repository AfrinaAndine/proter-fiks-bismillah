<?php

namespace App\Models;

use App\Models\Concerns\HasImmutablePrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Product extends Model
{
    use HasImmutablePrimaryKey;

    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'code', 'name', 'category', 'unit', 'stock_quantity', 'unit_price',
        'opening_stock_quantity', 'opening_stock_date', 'opening_unit_cost',
        'is_taxable', 'tax_rate', 'tax_id',
    ];

    protected function casts(): array
    {
        return [
            'is_taxable' => 'boolean',
            'tax_rate' => 'decimal:2',
            'stock_quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'opening_stock_quantity' => 'decimal:2',
            'opening_stock_date' => 'date',
            'opening_unit_cost' => 'decimal:6',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if ($product->tax_id) {
                $product->load('tax');
                $product->tax_rate = $product->tax?->rate ?? 0;
                $product->is_taxable = (float) $product->tax_rate > 0;
            }
        });

        static::updating(function (Product $product): void {
            $immutableFields = [
                'stock_quantity',
                'opening_stock_quantity',
                'opening_stock_date',
                'opening_unit_cost',
            ];

            if ($product->isDirty($immutableFields)) {
                throw ValidationException::withMessages([
                    'stock_quantity' => 'Saldo stok dan saldo awal tidak dapat diubah melalui Master Data Barang. Perubahan stok hanya berasal dari transaksi yang disetujui.',
                ]);
            }
        });
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }

    public function purchaseDetails(): HasMany
    {
        return $this->hasMany(PurchaseDetail::class, 'product_code');
    }

    public function saleDetails(): HasMany
    {
        return $this->hasMany(SaleDetail::class, 'product_code');
    }
}
