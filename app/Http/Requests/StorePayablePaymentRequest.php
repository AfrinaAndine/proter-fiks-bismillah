<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePayablePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('payable-payments.manage') ?? false;
    }

    public function rules(): array
    {
        $configuredMethods = array_keys(config('vogile_journal.mappings.payable_payment', []));

        return [
            'purchase_invoice_number' => ['required', 'exists:purchases,invoice_number'],
            'transaction_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', Rule::in($configuredMethods)],
            'total' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
