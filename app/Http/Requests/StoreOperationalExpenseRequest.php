<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOperationalExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('expenses.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'expense_type' => [
                'required',
                'string',
                Rule::exists('chart_of_accounts', 'code')->where(fn ($query) => $query
                    ->where('category', 'Beban')
                    ->where('account_group', 'Beban Operasional')
                    ->where('status', 'active')
                    ->whereIn('name', config('vogile_journal.expense_input_accounts', []))),
            ],
            'transaction_date' => ['required', 'date'],
            'total' => ['required', 'numeric', 'gt:0'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
