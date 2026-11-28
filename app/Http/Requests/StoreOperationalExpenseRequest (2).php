<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOperationalExpenseRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('expenses.manage') ?? false; }
    public function rules(): array
    {
        return [
            'account_code' => ['required', Rule::exists('chart_of_accounts', 'code')->where('status', 'active')],
            'name' => ['required', 'string', 'max:255'],
            'transaction_date' => ['required', 'date'],
            'total' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
