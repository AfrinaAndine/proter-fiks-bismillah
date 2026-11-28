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

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:120'],
            'unit' => ['nullable', 'string', 'max:40'],
            'unit_price' => ['required', 'numeric', 'gte:0'],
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
        ];
    }
}
