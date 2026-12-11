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
            'company_email' => ['required', 'email', 'max:255', Rule::unique('suppliers', 'company_email')->ignore($supplier?->getKey(), 'supplier_code')],
            'phone_number' => ['required', 'string', 'regex:/^\+62[0-9]{10,11}$/'],
            'address' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama supplier wajib diisi.',
            'company_email.required' => 'Email perusahaan wajib diisi.',
            'company_email.email' => 'Format email perusahaan tidak valid.',
            'company_email.unique' => 'Email perusahaan sudah dipakai supplier lain.',
            'phone_number.required' => 'Nomor telepon wajib diisi.',
            'phone_number.regex' => 'Nomor telepon harus diawali +62 dan berisi 12 sampai 13 digit angka tanpa spasi, contoh +6281362682157.',
            'address.required' => 'Alamat supplier wajib diisi.',
        ];
    }

    /**
     * Nomor lokal 0813... atau 62813... disimpan sebagai +62813...
     */
    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone_number');
        if (is_string($phone) && preg_match('/^(0|62)([0-9]+)$/', $phone, $match)) {
            $this->merge(['phone_number' => '+62'.$match[2]]);
        }
    }
}