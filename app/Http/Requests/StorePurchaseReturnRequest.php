<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseReturnRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('purchase-returns.manage') ?? false; }
    public function rules(): array
    {
        return [
            'purchase_invoice_number' => ['required', 'exists:purchases,invoice_number'],
            'transaction_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:1000'],
            // Faktur retur dari pemasok wajib diunggah sebelum menyimpan transaksi.
            'return_invoice_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_code' => ['required', 'exists:products,code', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'return_invoice_file.required' => 'Bukti faktur retur wajib diunggah sebelum menyimpan transaksi.',
        ];
    }
}
