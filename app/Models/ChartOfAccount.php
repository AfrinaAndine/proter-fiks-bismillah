<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChartOfAccount extends Model
{
    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['code', 'name', 'category', 'normal_balance', 'account_group', 'usage_description', 'status'];

    public function journalEntries(): HasMany { return $this->hasMany(JournalEntry::class, 'account_code'); }
    public function operationalExpenses(): HasMany { return $this->hasMany(OperationalExpense::class, 'account_code'); }
}
