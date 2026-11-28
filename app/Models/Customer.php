<?php

namespace App\Models;

use App\Models\Concerns\HasImmutablePrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasImmutablePrimaryKey;
    public $incrementing = false;
    protected $keyType = 'string';
    protected $primaryKey = 'id';
    protected $fillable = ['id', 'name', 'address'];
    public function sales(): HasMany { return $this->hasMany(Sale::class, 'customer_id'); }
}
