<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Transaksi Pajak:
 * - PPh 25 (angsuran bulanan): Dr PPh 25 Dibayar di Muka / Cr Kas atau Bank.
 * - PPh Badan akhir tahun: Dr Beban Pajak Penghasilan / Cr PPh 25 Dibayar di Muka
 *   (angsuran setahun) / Cr Kas atau Bank (kekurangan = PPh 29).
 */
class TaxTransaction extends Model
{
    /** PPh Badan akhir tahun (beban PPh Badan + setor PPh 29). Nilai lama dipertahankan. */
    public const TYPE_INCOME_TAX = 'pph_badan_terutang';

    public const TYPE_PPH25 = 'pph25';

    public const TYPES = [
        self::TYPE_PPH25 => 'PPh 25 (Angsuran Bulanan)',
        self::TYPE_INCOME_TAX => 'PPh Badan Akhir Tahun (PPh 29)',
    ];

    public const SETTLEMENTS = [
        'bank' => 'Langsung dibayar dari Bank',
        'cash' => 'Langsung dibayar dari Kas',
    ];

    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = [
        'id', 'transaction_type', 'tax_period', 'profit_before_tax', 'tax_rate', 'transaction_date',
        'debit_account_code', 'credit_account_code', 'payment_method', 'prepaid_account_code', 'prepaid_amount', 'amount', 'reference_number',
        'description', 'status', 'created_by', 'reviewed_by', 'reviewed_at', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'reviewed_at' => 'datetime',
            'profit_before_tax' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'prepaid_amount' => 'decimal:2',
        ];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->transaction_type] ?? 'PPh Badan Akhir Tahun (PPh 29)';
    }

    public function isPph25(): bool
    {
        return $this->transaction_type === self::TYPE_PPH25;
    }

    /** Nominal yang dibayar dari Kas/Bank (untuk akhir tahun = PPh 29). */
    public function cashAmount(): float
    {
        return round((float) $this->amount - (float) ($this->prepaid_amount ?? 0), 2);
    }

    public function settlementLabel(): string
    {
        return self::SETTLEMENTS[$this->payment_method ?? ''] ?? '—';
    }

    public function debitAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'debit_account_code'); }
    public function creditAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'credit_account_code'); }
    public function prepaidAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'prepaid_account_code'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
