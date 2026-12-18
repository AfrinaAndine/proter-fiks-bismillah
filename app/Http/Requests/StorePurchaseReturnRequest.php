<?php

namespace App\Http\Requests;

use App\Models\Purchase;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class StorePurchaseReturnRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()?->can('purchase-returns.manage') ?? false; }

    private function sourcePurchase(): ?Purchase
    {
        $invoice = $this->input('purchase_invoice_number');

        return $invoice ? Purchase::query()->with('details')->find($invoice) : null;
    }

    public function rules(): array
    {
        return [
            // Faktur pembelian: wajib, harus faktur yang tersimpan & sudah diverifikasi (tidak dibatalkan).
            'purchase_invoice_number' => [
                'required',
                'exists:purchases,invoice_number',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $purchase = $this->sourcePurchase();
                    if ($purchase && $purchase->status !== 'verified') {
                        $fail('Faktur pembelian harus transaksi pembelian yang valid dan belum dibatalkan.');
                    }
                },
            ],

            // Tanggal retur: wajib, tidak sebelum tanggal pembelian, tidak melebihi hari ini.
            'transaction_date' => [
                'required',
                'date',
                'before_or_equal:today',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $purchase = $this->sourcePurchase();
                    if ($purchase && strtotime((string) $value) !== false
                        && Carbon::parse($value)->startOfDay()->lt(Carbon::parse($purchase->transaction_date)->startOfDay())) {
                        $fail('Tanggal retur tidak boleh sebelum tanggal pembelian.');
                    }
                },
            ],

            // Alasan retur: wajib diisi dan tidak boleh hanya "-".
            'reason' => [
                'required',
                'string',
                'max:1000',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (trim((string) $value, " \t\n\r\0\x0B-") === '') {
                        $fail("Alasan retur harus diisi dan tidak boleh diisi '-'.");
                    }
                },
            ],

            // Faktur retur: wajib, PDF/JPG/JPEG/PNG, maksimal 5 MB.
            'return_invoice_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],

            'items' => ['required', 'array', 'min:1'],

            // Barang: wajib dan harus ada di faktur pembelian yang dipilih.
            'items.*.product_code' => [
                'required',
                'distinct',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $purchase = $this->sourcePurchase();
                    if ($purchase && ! $purchase->details->contains('product_code', $value)) {
                        $fail('Barang harus dipilih dari daftar barang pada faktur pembelian yang dipilih.');
                    }
                },
            ],

            // Jumlah retur: wajib, bilangan bulat > 0. Batas sisa dicek di PurchaseReturnService.
            'items.*.quantity' => ['required', 'integer', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'purchase_invoice_number.required' => 'Faktur pembelian harus dipilih.',
            'purchase_invoice_number.exists' => 'Faktur pembelian tidak ditemukan.',
            'transaction_date.required' => 'Tanggal retur harus diisi.',
            'transaction_date.date' => 'Format tanggal retur tidak valid.',
            'transaction_date.before_or_equal' => 'Tanggal retur tidak boleh melebihi tanggal hari ini.',
            'reason.required' => "Alasan retur harus diisi dan tidak boleh diisi '-'.",
            'reason.max' => 'Alasan retur maksimal 1000 karakter.',
            'return_invoice_file.required' => 'Faktur retur pembelian harus diunggah.',
            'return_invoice_file.file' => 'Dokumen harus berupa PDF/PNG/JPG.',
            'return_invoice_file.mimes' => 'Dokumen harus berupa PDF/PNG/JPG.',
            'return_invoice_file.max' => 'Dokumen tidak boleh melebihi 5MB.',
            'items.required' => 'Barang harus dipilih.',
            'items.*.product_code.required' => 'Barang harus dipilih.',
            'items.*.product_code.distinct' => 'Barang yang sama tidak boleh dipilih lebih dari sekali.',
            'items.*.quantity.required' => 'Jumlah retur harus diisi.',
            'items.*.quantity.integer' => 'Jumlah retur harus berupa bilangan bulat.',
            'items.*.quantity.gt' => 'Jumlah retur harus lebih dari 0. Jumlah retur maksimal sesuai dengan jumlah barang yang dibeli.',
        ];
    }
}
