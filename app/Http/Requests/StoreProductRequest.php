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

        // Jumlah stok awal bersifat opsional: kosong dianggap 0.
        if ($this->isMethod('post') && ($this->input('opening_stock_quantity') === null || $this->input('opening_stock_quantity') === '')) {
            $this->merge(['opening_stock_quantity' => 0]);
        }
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(['Food', 'Non Food', 'Oreka'])],
            'unit' => ['required', 'string', 'max:40'],
            'unit_price' => ['required', 'numeric', 'gt:0'],
            'is_taxable' => ['nullable', 'boolean'],
            'tax_id' => [
                'required',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === 'non_ppn') {
                        return;
                    }
                    $exists = ctype_digit((string) $value)
                        && \App\Models\Tax::query()->whereKey($value)->where('is_active', true)->exists();
                    if (! $exists) {
                        $fail('Pajak yang dipilih tidak tersedia atau nonaktif.');
                    }
                },
            ],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];

        if ($this->isMethod('post')) {
            $hasOpeningStock = (float) $this->input('opening_stock_quantity', 0) > 0;
            $openingStockDateRules = [Rule::requiredIf($hasOpeningStock), 'nullable', 'date'];
            if ($hasOpeningStock) {
                $openingStockDateRules[] = 'before_or_equal:today';
            }

            $rules += [
                'opening_stock_quantity' => ['required', 'numeric', 'gte:0'],
                'opening_stock_date' => $openingStockDateRules,
                'opening_unit_cost' => [Rule::requiredIf($hasOpeningStock), 'nullable', 'numeric', 'gte:0'],
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'unit_price.gt' => 'Harga harus lebih besar dari 0.',
            'name.required' => 'Nama barang harus diisi.',
            'category.required' => 'Kategori barang harus dipilih.',
            'unit.required' => 'Kolom satuan barang harus diisi.',
            'opening_stock_quantity.numeric' => 'Jumlah satuan harus berupa angka.',
            'opening_stock_quantity.gte' => 'Jumlah satuan tidak boleh kurang dari 0.',
            'opening_stock_date.date' => 'Tanggal stok awal tidak valid.',
            'opening_unit_cost.numeric' => 'Harga perolehan harus berupa angka.',
            'opening_stock_date.before_or_equal' => 'Tanggal stok awal tidak boleh melebihi tanggal hari ini.',
            'opening_stock_date.required' => 'Tanggal stok awal harus diisi jika ada stok awal.',
            'opening_unit_cost.gte' => 'Harga perolehan harus lebih besar sama dengan 0.',
            'opening_unit_cost.required' => 'Harga perolehan awal per unit wajib diisi jika jumlah stok awal lebih dari nol.',
            'is_taxable.boolean' => 'Status PPN barang harus dipilih antara Kena PPN atau Non-PPN.',
            'category.in' => 'Kategori barang harus dipilih dari Food, Non Food, atau Oreka.',
            'tax_id.required' => 'Pajak harus dipilih.',
            'tax_rate.numeric' => 'Tarif PPN harus berupa angka.',
            'tax_rate.min' => 'Tarif PPN tidak boleh kurang dari 0%.',
            'tax_rate.max' => 'Tarif PPN tidak boleh melebihi 100%.',
        ];
    }
}
