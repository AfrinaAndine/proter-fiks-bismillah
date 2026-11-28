<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleReturn extends Model
{
    protected $primaryKey = 'return_number';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['return_number', 'sale_id', 'transaction_date', 'reason', 'total', 'tax_mode', 'taxable_amount', 'tax_rate', 'tax_amount', 'status', 'created_by', 'reviewed_by', 'reviewed_at', 'rejection_reason'];
    protected function casts(): array { return ['transaction_date' => 'date', 'total' => 'decimal:2', 'taxable_amount' => 'decimal:2', 'tax_rate' => 'decimal:2', 'tax_amount' => 'decimal:2']; }
    public function sale(): BelongsTo { return $this->belongsTo(Sale::class); }
    public function details(): HasMany { return $this->hasMany(SaleReturnDetail::class, 'sale_return_number'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
