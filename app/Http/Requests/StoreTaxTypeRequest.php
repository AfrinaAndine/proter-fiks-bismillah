<?php

namespace App\Http\Requests;

use App\Models\TaxType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaxTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('tax-types.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(trim((string) $this->input('code'))),
            'is_active' => $this->boolean('is_active'),
            'tax_group' => trim((string) $this->input('tax_group')),
            'credit_account_code' => $this->input('credit_account_code') ?: null,
            'debit_account_code' => $this->input('debit_account_code') ?: null,
        ]);
    }

    public function rules(): array
    {
        $taxType = $this->route('taxType');
        $simple = $this->input('journal_pattern') === TaxType::PATTERN_SIMPLE;
        $activeAccount = Rule::exists('chart_of_accounts', 'code')->where('status', 'active');

        return [
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9._\-]+$/', Rule::unique('tax_types', 'code')->ignore($taxType?->getKey())],
            'name' => ['required', 'string', 'max:255'],
            'tax_group' => ['required', 'string', 'max:50'],
            'journal_pattern' => ['required', Rule::in(array_keys(TaxType::PATTERNS))],
            'debit_account_code' => [Rule::requiredIf($simple), 'nullable', 'string', $activeAccount],
            'credit_account_code' => ['nullable', 'string', 'different:debit_account_code', $activeAccount],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'kode jenis pajak',
            'tax_group' => 'kelompok pajak',
            'journal_pattern' => 'pola jurnal',
            'debit_account_code' => 'akun debit',
            'credit_account_code' => 'akun kredit',
        ];
    }

    public function validated($key = null, $default = null): mixed
    {
        $data = parent::validated($key, $default);
        if (is_array($data) && ($data['journal_pattern'] ?? null) === TaxType::PATTERN_PPN) {
            $data['debit_account_code'] = null;
            $data['credit_account_code'] = null;
        }

        return $data;
    }
}
