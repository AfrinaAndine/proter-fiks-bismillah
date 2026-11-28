<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CodeSequence extends Model
{
    protected $primaryKey = 'sequence_key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['sequence_key', 'next_value'];
}
