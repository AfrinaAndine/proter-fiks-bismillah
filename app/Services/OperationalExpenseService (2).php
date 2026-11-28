<?php

namespace App\Services;

use App\Models\OperationalExpense;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OperationalExpenseService
{
    public function __construct(private readonly CodeGeneratorService $codes) {}

    public function create(array $data, User $actor): OperationalExpense
    {
        return DB::transaction(fn () => OperationalExpense::create([
            ...$data,
            'id' => $this->codes->next('operational_expense'),
            'status' => 'recorded',
            'created_by' => $actor->getKey(),
        ]));
    }
}
