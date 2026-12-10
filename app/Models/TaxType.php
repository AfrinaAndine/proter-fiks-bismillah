<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxType extends Model
{
    public const PATTERN_SIMPLE = 'simple';
    public const PATTERN_PPN = 'ppn_settlement';

    public const PATTERNS = [
        self::PATTERN_SIMPLE => 'Jurnal biasa (Dr akun debit / Cr akun kredit atau Kas/Bank)',
        self::PATTERN_PPN => 'Setor PPN (Dr PPN Keluaran / Cr PPN Masukan / Cr Kas/Bank)',
    ];

    protected $fillable = ['code', 'name', 'tax_group', 'journal_pattern', 'debit_account_code', 'credit_account_code', 'description', 'is_active'];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function debitAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'debit_account_code'); }
    public function creditAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'credit_account_code'); }
    public function transactions(): HasMany { return $this->hasMany(TaxTransaction::class); }

    /** Kredit ke Kas/Bank dipilih saat input transaksi. */
    public function paysWithCash(): bool
    {
        return $this->journal_pattern === self::PATTERN_PPN || $this->credit_account_code === null;
    }

    public function journalSummary(): string
    {
        if ($this->journal_pattern === self::PATTERN_PPN) {
            return 'Dr PPN Keluaran · Cr PPN Masukan · Cr Kas/Bank';
        }

        return 'Dr '.($this->debitAccount?->name ?? $this->debit_account_code)
            .' · Cr '.($this->credit_account_code ? ($this->creditAccount?->name ?? $this->credit_account_code) : 'Kas/Bank');
    }
}
