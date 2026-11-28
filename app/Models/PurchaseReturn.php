<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseReturn extends Model
{
    protected $primaryKey = 'return_number';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['return_number', 'purchase_invoice_number', 'transaction_date', 'reason', 'total', 'tax_mode', 'taxable_amount', 'tax_rate', 'tax_amount', 'return_invoice_path', 'return_invoice_original_name', 'status', 'created_by', 'reviewed_by', 'reviewed_at', 'rejection_reason'];
    protected function casts(): array { return ['transaction_date' => 'date', 'total' => 'decimal:2', 'taxable_amount' => 'decimal:2', 'tax_rate' => 'decimal:2', 'tax_amount' => 'decimal:2']; }
    public function purchase(): BelongsTo { return $this->belongsTo(Purchase::class, 'purchase_invoice_number'); }
    public function details(): HasMany { return $this->hasMany(PurchaseReturnDetail::class, 'purchase_return_number'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
