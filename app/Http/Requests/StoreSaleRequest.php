<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sales.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'sales_discount' => ['nullable', 'numeric', 'gte:0'],
            'customer_id' => ['required', 'exists:customers,id'],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'due_date' => ['exclude_unless:payment_type,credit', 'required', 'date', 'after:transaction_date'],
            'payment_type' => ['required', 'in:cash,credit'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_code' => ['required', 'exists:products,code', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'sales_discount.numeric' => 'Diskon penjualan harus berupa angka.',
            'sales_discount.gte' => 'Diskon penjualan tidak boleh kurang dari 0.',

            'customer_id.required' => 'Pelanggan wajib dipilih.',
            'customer_id.exists' => 'Pelanggan yang dipilih tidak ditemukan.',

            'transaction_date.required' => 'Tanggal penjualan wajib diisi.',
            'transaction_date.date' => 'Tanggal penjualan tidak valid.',
            'transaction_date.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi tanggal hari ini.',

            'due_date.required' => 'Tanggal jatuh tempo wajib diisi untuk penjualan kredit.',
            'due_date.date' => 'Tanggal jatuh tempo tidak valid.',
            'due_date.after' => 'Tanggal jatuh tempo harus lebih besar dari tanggal transaksi.',

            'payment_type.required' => 'Jenis penjualan wajib dipilih.',
            'payment_type.in' => 'Jenis penjualan tidak valid.',

            'items.required' => 'Barang penjualan wajib diisi.',
            'items.array' => 'Format detail barang tidak valid.',
            'items.min' => 'Minimal harus ada satu barang dalam penjualan.',

            'items.*.product_code.required' => 'Barang wajib dipilih.',
            'items.*.product_code.exists' => 'Barang yang dipilih tidak ditemukan.',
            'items.*.product_code.distinct' => 'Barang tidak boleh dipilih lebih dari satu kali dalam satu baris.',

            'items.*.quantity.required' => 'Jumlah barang wajib diisi.',
            'items.*.quantity.numeric' => 'Jumlah barang harus berupa angka.',
            'items.*.quantity.gt' => 'Jumlah barang harus lebih dari 0.',

            'items.*.unit_price.required' => 'Harga jual satuan wajib diisi.',
            'items.*.unit_price.numeric' => 'Harga jual satuan harus berupa angka.',
            'items.*.unit_price.gt' => 'Harga jual satuan harus lebih dari 0.',
        ];
    }
}
