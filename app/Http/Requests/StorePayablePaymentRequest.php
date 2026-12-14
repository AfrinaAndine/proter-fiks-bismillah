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
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'payment_method' => ['required', 'string', Rule::in($configuredMethods)],
            'total' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'transaction_date.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi tanggal hari ini.',
            'total.gt' => 'Nominal pembayaran harus lebih besar dari 0.',
        ];
    }
}
