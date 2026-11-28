<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSaleReturnRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('sale-returns.manage') ?? false; }
    public function rules(): array
    {
        return [
            'sale_id' => ['required', 'exists:sales,id'],
            'transaction_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_code' => ['required', 'exists:products,code', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
