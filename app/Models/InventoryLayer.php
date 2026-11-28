<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryLayer extends Model
{
    protected $fillable = ['product_code', 'source_type', 'purchase_invoice_number', 'received_date', 'initial_quantity', 'remaining_quantity', 'unit_cost'];

    protected function casts(): array
    {
        return [
            'received_date' => 'date',
            'initial_quantity' => 'decimal:2',
            'remaining_quantity' => 'decimal:2',
            'unit_cost' => 'decimal:6',
        ];
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class, 'product_code', 'code'); }
    public function purchase(): BelongsTo { return $this->belongsTo(Purchase::class, 'purchase_invoice_number', 'invoice_number'); }
    public function consumptions(): HasMany { return $this->hasMany(InventoryLayerConsumption::class); }
}
