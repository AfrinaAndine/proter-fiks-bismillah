<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('sales.manage') ?? false; }
    public function rules(): array
    {
        return [
            'sales_discount' => ['nullable', 'numeric', 'gte:0'],
            'customer_id' => ['required', 'exists:customers,id'],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'due_date' => ['exclude_unless:payment_type,credit', 'required', 'date', 'after:transaction_date'],
            'payment_type' => ['required', 'in:cash,credit'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_code' => ['required', 'exists:products,code', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'transaction_date.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi tanggal hari ini.',
            'due_date.after' => 'Tanggal jatuh tempo harus lebih besar dari tanggal transaksi.',
            'sales_discount.gte' => 'Diskon tidak boleh bernilai negatif.',
            'items.*.quantity.gt' => 'Kuantitas harus lebih besar dari 0.',
            'items.*.unit_price.gt' => 'Harga harus lebih besar dari 0.',
        ];
    }
}
