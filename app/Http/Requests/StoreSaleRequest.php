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
            'transaction_date' => ['required', 'date'],
            'due_date' => ['exclude_unless:payment_type,credit', 'required', 'date', 'after_or_equal:transaction_date'],
            'payment_type' => ['required', 'in:cash,credit'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_code' => ['required', 'exists:products,code', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'gte:0'],
        ];
    }
}
