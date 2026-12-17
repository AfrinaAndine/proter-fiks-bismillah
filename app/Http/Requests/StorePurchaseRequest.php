<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('purchases.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'supplier_code' => ['required', 'exists:suppliers,supplier_code'],
            'payment_type' => ['required', 'in:cash,credit'],
            // Jatuh tempo wajib bila pembelian kredit, opsional bila tunai.
            'due_date' => ['nullable', 'required_if:payment_type,credit', 'date', 'after:transaction_date'],
            'shipping_cost' => ['nullable', 'numeric', 'gte:0'],
            'purchase_discount' => ['nullable', 'numeric', 'gte:0'],
            // Dokumen struk/faktur pemasok wajib diunggah sebelum menyimpan transaksi.
            'receipt_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_code' => ['required', 'exists:products,code', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'gt:0'],
            'items.*.is_taxable' => ['nullable', 'boolean'],
            'items.*.tax_id' => ['nullable', 'integer', 'exists:taxes,id,is_active,1'],
            'items.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'transaction_date.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi tanggal hari ini.',
            'due_date.required_if' => 'Tanggal jatuh tempo wajib diisi untuk pembelian kredit.',
            'due_date.after' => 'Tanggal jatuh tempo harus lebih besar dari tanggal transaksi.',
            'shipping_cost.gte' => 'Ongkir tidak boleh bernilai negatif.',
            'purchase_discount.gte' => 'Diskon tidak boleh bernilai negatif.',
            'receipt_file.required' => 'Bukti transaksi/struk wajib diunggah sebelum menyimpan transaksi.',
            'items.*.quantity.gt' => 'Kuantitas harus lebih besar dari 0.',
            'items.*.unit_price.gt' => 'Harga harus lebih besar dari 0.',
            'items.*.tax_rate.min' => 'Tarif pajak harus berada antara 0 sampai 100.',
            'items.*.tax_rate.max' => 'Tarif pajak harus berada antara 0 sampai 100.',
        ];
    }
}