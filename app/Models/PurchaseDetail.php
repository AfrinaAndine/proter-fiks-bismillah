<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseDetail extends Model
{
    protected $fillable = ['purchase_invoice_number', 'product_code', 'quantity', 'unit_price', 'subtotal', 'unit_cost'];
    protected function casts(): array { return ['quantity' => 'decimal:2', 'unit_price' => 'decimal:2', 'subtotal' => 'decimal:2', 'unit_cost' => 'decimal:6']; }
    public function purchase(): BelongsTo { return $this->belongsTo(Purchase::class, 'purchase_invoice_number'); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class, 'product_code'); }
}
