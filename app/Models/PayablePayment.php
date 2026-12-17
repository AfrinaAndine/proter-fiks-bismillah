<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayablePayment extends Model
{
    protected $primaryKey = 'payment_number';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'payment_number',
        'purchase_invoice_number',
        'transaction_date',
        'payment_method',
        'total',
        'status',
        'created_by',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason'
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'reviewed_at' => 'datetime',
            'total' => 'decimal:2'
        ];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class, 'purchase_invoice_number');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
