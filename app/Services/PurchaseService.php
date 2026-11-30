<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\Tax;
use App\Models\User;
use App\Repositories\PurchaseRepository;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class PurchaseService
{
    public function __construct(
        private readonly PurchaseRepository $repository,
        private readonly CodeGeneratorService $codes,
        private readonly ItemTaxService $itemTax,
    ) {}

    /** Fungsi getInfoBarang() dari class diagram. */
    public function getInfoBarang(string $productCode): Product
    {
        return Product::query()->with('tax')->findOrFail($productCode);
    }

    /** Pembelian dicatat langsung tanpa Purchase Order. */
    public function prosesPembelian(array $data, User $actor): Purchase
    {
        $receiptFile = $data['receipt_file'] ?? null;
        unset($data['receipt_file']);

        // Dokumen disimpan pada disk lokal privat, bukan folder public.
        $receiptPath = $receiptFile?->store('purchase-receipts', 'local');
        if ($receiptFile && ! $receiptPath) {
            throw new \RuntimeException('Dokumen struk pembelian gagal disimpan. Silakan coba kembali.');
        }

        $receiptOriginalName = $receiptFile
            ? mb_substr(basename(str_replace('\\', '/', $receiptFile->getClientOriginalName())), 0, 255)
            : null;

        try {
            return DB::transaction(function () use ($data, $actor, $receiptPath, $receiptOriginalName): Purchase {
                $details = collect($data['items'])->map(function (array $item): array {
                    $product = $this->getInfoBarang($item['product_code']);
                    $quantity = (float) $item['quantity'];
                    $unitPrice = (float) $item['unit_price'];
                    $hasRateOverride = array_key_exists('tax_rate', $item) && $item['tax_rate'] !== null && $item['tax_rate'] !== '';
                    $hasTaxOverride = array_key_exists('tax_id', $item) && $item['tax_id'] !== null && $item['tax_id'] !== '';
                    $taxId = null;

                    if ($hasTaxOverride) {
                        $tax = Tax::query()->where('is_active', true)->findOrFail($item['tax_id']);
                        $taxId = $tax->getKey();
                        $taxRate = (float) $tax->rate;
                    } elseif ($hasRateOverride) {
                        $taxRate = (float) $item['tax_rate'];
                    } elseif (array_key_exists('is_taxable', $item) && ! filter_var($item['is_taxable'], FILTER_VALIDATE_BOOLEAN)) {
                        $taxRate = 0.0;
                    } else {
                        $taxId = $product->tax_id;
                        $taxRate = (float) $product->tax_rate;
                    }

                    return [
                        'product_code' => $product->getKey(),
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'subtotal' => $quantity * $unitPrice,
                        'is_taxable' => $taxRate > 0,
                        'tax_rate' => $taxRate,
                        'tax_id' => $taxId,
                    ];
                });

                $shippingCost = round((float) ($data['shipping_cost'] ?? 0), 2);
                $purchaseDiscount = round((float) ($data['purchase_discount'] ?? 0), 2);

                if ($purchaseDiscount > round((float) $details->sum('subtotal') + $shippingCost, 2)) {
                    throw ValidationException::withMessages([
                        'purchase_discount' => 'Diskon pembelian tidak boleh melebihi subtotal barang ditambah biaya angkut.',
                    ]);
                }

                // Seluruh DPP, PPN, dan total dihitung ulang di server dari baris barang;
                // nominal dari form/OCR tidak pernah dipakai sebagai nilai pajak.
                $tax = $this->itemTax->calculate(
                    $details,
                    round((float) $details->sum('subtotal') - $purchaseDiscount + $shippingCost, 2),
                );

                return $this->repository->simpanTransaksi([
                    'invoice_number' => $this->codes->next('purchase'),
                    'supplier_code' => $data['supplier_code'],
                    'transaction_date' => $data['transaction_date'],
                    'due_date' => $data['due_date'] ?? null,
                    'payment_type' => $data['payment_type'],
                    'tax_mode' => 'exclusive',
                    'tax_rate' => $tax['tax_rate'],
                    'tax_amount' => $tax['tax_amount'],
                    'shipping_cost' => $shippingCost,
                    'purchase_discount' => $purchaseDiscount,
                    'total' => $tax['total'],
                    'receipt_path' => $receiptPath,
                    'receipt_original_name' => $receiptOriginalName,
                    'status' => 'pending',
                    'created_by' => $actor->getKey(),
                ], $tax['lines']->map(fn (array $line): array => Arr::except($line, ['net_amount']))->all());
            });
        } catch (Throwable $exception) {
            if ($receiptPath) {
                Storage::disk('local')->delete($receiptPath);
            }

            throw $exception;
        }
    }
}
