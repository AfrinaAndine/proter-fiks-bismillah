<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\OperationalExpense;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OperationalExpenseService
{
    public function __construct(
        private readonly CodeGeneratorService $codes,
    ) {}

    public function create(array $data, User $actor): OperationalExpense
    {
        return DB::transaction(function () use ($data, $actor): OperationalExpense {
            $account = ChartOfAccount::query()
                ->where('code', $data['expense_type'])
                ->where('category', 'Beban')
                ->where('account_group', 'Beban Operasional')
                ->where('status', 'active')
                ->whereIn('name', config('vogile_journal.expense_input_accounts', []))
                ->first();

            if (! $account) {
                throw ValidationException::withMessages(['expense_type' => 'Jenis beban tidak tersedia atau akun COA tidak aktif.']);
            }

            $expense = OperationalExpense::query()->create([
                'id' => $this->codes->next('operational_expense'),
                'account_code' => $account->getKey(),
                'name' => $account->name,
                'description' => $data['description'] ?? null,
                'transaction_date' => $data['transaction_date'],
                'total' => $data['total'],
                'status' => 'pending',
                'created_by' => $actor->getKey(),
            ]);

            return $expense;
        });
    }
}
