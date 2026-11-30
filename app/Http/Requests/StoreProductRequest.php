<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('products.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('tax_rate') && ($this->input('tax_rate') === null || $this->input('tax_rate') === '')) {
            $this->merge(['tax_rate' => 0]);
        }
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(['Food', 'Non Food', 'Oreka'])],
            'unit' => ['nullable', 'string', 'max:40'],
            'unit_price' => ['required', 'numeric', 'gte:0'],
            'is_taxable' => ['nullable', 'boolean'],
            'tax_id' => ['nullable', 'integer', Rule::exists('taxes', 'id')->where('is_active', true)],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];

        if ($this->isMethod('post')) {
            $hasOpeningStock = (float) $this->input('opening_stock_quantity', 0) > 0;

            $rules += [
                'opening_stock_quantity' => ['required', 'numeric', 'gte:0'],
                'opening_stock_date' => [Rule::requiredIf($hasOpeningStock), 'nullable', 'date'],
                'opening_unit_cost' => [Rule::requiredIf($hasOpeningStock), 'nullable', 'numeric', 'gte:0'],
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'opening_stock_date.required' => 'Tanggal saldo awal wajib diisi jika jumlah stok awal lebih dari nol.',
            'opening_unit_cost.required' => 'Harga perolehan awal per unit wajib diisi jika jumlah stok awal lebih dari nol.',
            'is_taxable.boolean' => 'Status PPN barang harus dipilih antara Kena PPN atau Non-PPN.',
            'category.in' => 'Kategori barang harus dipilih dari Food, Non Food, atau Oreka.',
            'tax_id.exists' => 'Pajak yang dipilih tidak tersedia atau nonaktif.',
            'tax_rate.numeric' => 'Tarif PPN harus berupa angka.',
            'tax_rate.min' => 'Tarif PPN tidak boleh kurang dari 0%.',
            'tax_rate.max' => 'Tarif PPN tidak boleh melebihi 100%.',
        ];
    }
}
