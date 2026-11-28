<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupplierRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('suppliers.manage') ?? false; }
    public function rules(): array
    {
        $supplier = $this->route('supplier');
        return [
            'name' => ['required', 'string', 'max:255'],
            'company_email' => ['nullable', 'email', 'max:255', Rule::unique('suppliers', 'company_email')->ignore($supplier?->getKey(), 'supplier_code')],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
