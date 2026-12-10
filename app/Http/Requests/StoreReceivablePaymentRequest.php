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
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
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
