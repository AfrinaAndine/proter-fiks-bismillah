<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('purchases.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'transaction_date' => ['required', 'date'],
            'supplier_code' => ['required', 'exists:suppliers,supplier_code'],
            'payment_type' => ['required', 'in:cash,credit'],
            'due_date' => ['nullable', 'date', 'after_or_equal:transaction_date'],
            'shipping_cost' => ['nullable', 'numeric', 'gte:0'],
            'purchase_discount' => ['nullable', 'numeric', 'gte:0'],
            // Dokumen struk/faktur pemasok wajib diunggah sebelum menyimpan transaksi.
            'receipt_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_code' => ['required', 'exists:products,code', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'gte:0'],
            'items.*.is_taxable' => ['nullable', 'boolean'],
            'items.*.tax_id' => ['nullable', 'integer', 'exists:taxes,id,is_active,1'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'receipt_file.required' => 'Bukti transaksi/struk wajib diunggah sebelum menyimpan transaksi.',
        ];
    }
}
