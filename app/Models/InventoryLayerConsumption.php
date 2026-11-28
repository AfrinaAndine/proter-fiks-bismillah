<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryLayerConsumption extends Model
{
    protected $fillable = ['sale_detail_id', 'inventory_layer_id', 'quantity', 'returned_quantity', 'unit_cost'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2', 'returned_quantity' => 'decimal:2', 'unit_cost' => 'decimal:6'];
    }

    public function saleDetail(): BelongsTo { return $this->belongsTo(SaleDetail::class); }
    public function layer(): BelongsTo { return $this->belongsTo(InventoryLayer::class, 'inventory_layer_id'); }
}
