<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReceivablePaymentRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('receivable-payments.manage') ?? false; }
    public function rules(): array
    {
        return [
            'sale_id' => ['required', 'exists:sales,id'],
            'transaction_date' => ['required', 'date'],
            'total' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
