<?php

namespace App\Models;

use App\Models\Concerns\HasImmutablePrimaryKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Permission\Models\Role;

class Employee extends Model
{
    use HasImmutablePrimaryKey;
    protected $primaryKey = 'employee_code';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['employee_code', 'name', 'company_email', 'phone_number', 'role_id', 'user_id', 'is_active'];
    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function role(): BelongsTo { return $this->belongsTo(Role::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id', 'id'); }
}
