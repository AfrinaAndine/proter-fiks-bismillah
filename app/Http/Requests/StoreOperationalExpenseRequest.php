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

    protected function prepareForValidation(): void
    {
        if ($this->has('total') && is_string($this->input('total'))) {
            $normalized = str_ireplace(['Rp', ' '], '', trim($this->input('total')));
            $normalized = str_replace('.', '', $normalized);
            $normalized = str_replace(',', '.', $normalized);

            if ($normalized !== '' && is_numeric($normalized)) {
                $this->merge(['total' => $normalized]);
            }
        }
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
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'total' => ['required', 'numeric', 'gt:0'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'transaction_date.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi tanggal hari ini.',
            'total.gt' => 'Nominal beban operasional harus lebih besar dari 0.',
        ];
    }
}
