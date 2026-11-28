<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    protected $primaryKey = 'invoice_number';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['invoice_number', 'supplier_code', 'transaction_date', 'payment_type', 'tax_mode', 'tax_rate', 'tax_amount', 'shipping_cost', 'purchase_discount', 'due_date', 'total', 'receipt_path', 'receipt_original_name', 'status', 'created_by', 'reviewed_by', 'reviewed_at', 'rejection_reason'];
    protected function casts(): array { return ['transaction_date' => 'date', 'due_date' => 'date', 'total' => 'decimal:2', 'tax_rate' => 'decimal:2', 'tax_amount' => 'decimal:2', 'shipping_cost' => 'decimal:2', 'purchase_discount' => 'decimal:2']; }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class, 'supplier_code', 'supplier_code'); }
    public function details(): HasMany { return $this->hasMany(PurchaseDetail::class, 'purchase_invoice_number'); }
    public function returns(): HasMany { return $this->hasMany(PurchaseReturn::class, 'purchase_invoice_number'); }
    public function payments(): HasMany { return $this->hasMany(PayablePayment::class, 'purchase_invoice_number'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
