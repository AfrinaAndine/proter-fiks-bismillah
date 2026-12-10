<?php

namespace App\Http\Requests;

use App\Models\TaxTransaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaxTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('tax-transactions.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('transaction_type')) {
            $this->merge(['transaction_type' => TaxTransaction::TYPE_INCOME_TAX]);
        }
    }

    public function rules(): array
    {
        $isPph25 = $this->input('transaction_type') === TaxTransaction::TYPE_PPH25;

        return [
            'transaction_type' => ['required', Rule::in(array_keys(TaxTransaction::TYPES))],
            'tax_year' => [Rule::requiredIf(! $isPph25), 'nullable', 'integer', 'min:2000', 'max:2100'],
            'tax_month' => [Rule::requiredIf($isPph25), 'nullable', 'date_format:Y-m'],
            'transaction_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'settlement' => ['required', Rule::in(array_keys(TaxTransaction::SETTLEMENTS))],
            'debit_account_code' => [Rule::requiredIf(! $isPph25), 'nullable', 'string', 'exists:chart_of_accounts,code'],
            'prepaid_account_code' => [Rule::requiredIf($isPph25), 'nullable', 'string', 'exists:chart_of_accounts,code'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'transaction_type' => 'jenis transaksi pajak',
            'tax_year' => 'tahun pajak',
            'tax_month' => 'masa pajak',
            'amount' => 'nominal',
            'settlement' => 'dibayar dari',
            'debit_account_code' => 'akun beban pajak penghasilan',
            'prepaid_account_code' => 'akun PPh 25 dibayar di muka',
            'reference_number' => 'nomor bukti/NTPN',
        ];
    }
}
