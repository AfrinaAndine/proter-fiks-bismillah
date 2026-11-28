<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleReturnDetail extends Model
{
    protected $fillable = ['sale_return_number', 'product_code', 'quantity', 'unit_price', 'subtotal', 'unit_cost', 'cost_subtotal'];
    protected function casts(): array { return ['quantity' => 'decimal:2', 'unit_price' => 'decimal:2', 'subtotal' => 'decimal:2', 'unit_cost' => 'decimal:6', 'cost_subtotal' => 'decimal:2']; }
    public function saleReturn(): BelongsTo { return $this->belongsTo(SaleReturn::class, 'sale_return_number'); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class, 'product_code'); }
}
