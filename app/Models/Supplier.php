<?php

namespace App\Models;

use App\Models\Concerns\HasImmutablePrimaryKey;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasImmutablePrimaryKey;
    protected $primaryKey = 'supplier_code';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['supplier_code', 'name', 'company_email', 'phone_number', 'address'];
}
