<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseReturnDetail extends Model
{
    protected $fillable = ['purchase_return_number', 'product_code', 'quantity', 'unit_price', 'subtotal', 'is_taxable', 'tax_rate', 'tax_id', 'tax_amount', 'unit_cost', 'cost_subtotal'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2', 'unit_price' => 'decimal:2', 'subtotal' => 'decimal:2', 'is_taxable' => 'boolean', 'tax_rate' => 'decimal:2', 'tax_amount' => 'decimal:2', 'unit_cost' => 'decimal:6', 'cost_subtotal' => 'decimal:2'];
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class);
    }

    public function purchaseReturn(): BelongsTo
    {
        return $this->belongsTo(PurchaseReturn::class, 'purchase_return_number');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_code');
    }
}
