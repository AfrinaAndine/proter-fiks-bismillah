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
        $configuredMethods = array_keys(
            config('vogile_journal.mappings.payable_payment', [])
        );

        return [
            'purchase_invoice_number' => [
                'required',
                'exists:purchases,invoice_number',
            ],

            'transaction_date' => [
                'required',
                'date',
            ],

            'payment_method' => [
                'required',
                'string',
                Rule::in($configuredMethods),
            ],

            'total' => [
                'required',
                'numeric',
                'gt:0',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'purchase_invoice_number.required' =>
                'Faktur pembelian wajib dipilih.',

            'purchase_invoice_number.exists' =>
                'Faktur pembelian yang dipilih tidak ditemukan.',

            'transaction_date.required' =>
                'Tanggal pembayaran wajib diisi.',

            'transaction_date.date' =>
                'Format tanggal pembayaran tidak valid.',

            'payment_method.required' =>
                'Metode pembayaran wajib dipilih.',

            'payment_method.in' =>
                'Metode pembayaran yang dipilih tidak valid.',

            'total.required' =>
                'Nominal pembayaran wajib diisi.',

            'total.numeric' =>
                'Nominal pembayaran harus berupa angka.',

            'total.gt' =>
                'Nominal pembayaran harus lebih dari 0.',
        ];
    }
}
