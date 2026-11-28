<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('accounts.manage') ?? false;
    }

    public function rules(): array
    {
        $account = $this->route('account');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'normal_balance' => ['required', Rule::in(['debit', 'credit'])],
            'account_group' => ['nullable', 'string', 'max:100'],
            'usage_description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['draft', 'active', 'inactive'])],
        ];

        // COA merupakan pengecualian: kode dapat diubah oleh Owner.
        // Saat update, abaikan kode milik record yang sedang diedit, tetapi tetap cegah duplikasi.
        $uniqueCode = Rule::unique('chart_of_accounts', 'code');
        if ($account) {
            $uniqueCode->ignore($account->getKey(), 'code');
        }

        $rules['code'] = ['required', 'string', 'max:30', $uniqueCode];

        return $rules;
    }
}
