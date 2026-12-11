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
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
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
            'transaction_date.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi tanggal hari ini.',
            'return_invoice_file.required' => 'Bukti faktur retur wajib diunggah sebelum menyimpan transaksi.',
            'items.*.quantity.gt' => 'Kuantitas harus lebih besar dari 0.',
        ];
    }
}
