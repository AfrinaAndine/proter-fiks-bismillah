<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalEntry extends Model
{
    protected $fillable = ['source_type', 'source_id', 'account_code', 'debit', 'credit', 'description', 'entry_date'];
    protected function casts(): array { return ['entry_date' => 'date', 'debit' => 'decimal:2', 'credit' => 'decimal:2']; }
    public function account(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'account_code'); }
}
