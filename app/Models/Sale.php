<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'receipt_number', 'customer_id', 'transaction_date', 'payment_type', 'tax_mode', 'tax_rate', 'tax_amount', 'sales_discount', 'cash_discount_rate', 'cash_discount_deadline', 'due_date', 'total', 'status', 'created_by', 'reviewed_by', 'reviewed_at', 'rejection_reason'];
    protected function casts(): array { return ['transaction_date' => 'date', 'cash_discount_deadline' => 'date', 'due_date' => 'date', 'total' => 'decimal:2', 'sales_discount' => 'decimal:2', 'tax_rate' => 'decimal:2', 'tax_amount' => 'decimal:2', 'cash_discount_rate' => 'decimal:2']; }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function details(): HasMany { return $this->hasMany(SaleDetail::class); }
    public function returns(): HasMany { return $this->hasMany(SaleReturn::class); }
    public function payments(): HasMany { return $this->hasMany(ReceivablePayment::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
