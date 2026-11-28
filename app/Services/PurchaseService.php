<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\User;
use App\Repositories\PurchaseRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PurchaseService
{
    public function __construct(private readonly PurchaseRepository $repository, private readonly CodeGeneratorService $codes) {}

    /** Fungsi getInfoBarang() dari class diagram. */
    public function getInfoBarang(string $productCode): Product
    {
        return Product::query()->findOrFail($productCode);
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

                    return [
                        'product_code' => $product->getKey(),
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'subtotal' => $quantity * $unitPrice,
                    ];
                });

                $subtotal = round((float) $details->sum('subtotal'), 2);
                $shippingCost = round((float) ($data['shipping_cost'] ?? 0), 2);
                $purchaseDiscount = round((float) ($data['purchase_discount'] ?? 0), 2);
                $amountBeforeDiscount = round($subtotal + $shippingCost, 2);

                if ($purchaseDiscount > $amountBeforeDiscount) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'purchase_discount' => 'Diskon pembelian tidak boleh melebihi subtotal barang ditambah biaya angkut.',
                    ]);
                }

                // PPN 11% dihitung otomatis atas nilai setelah diskon.
                // Biaya angkut dimasukkan ke dasar perhitungan PPN pada versi ini.
                $taxableAmount = round(max(0, $amountBeforeDiscount - $purchaseDiscount), 2);
                $taxRate = 11.00;
                $taxAmount = round($taxableAmount * $taxRate / 100, 2);
                $grandTotal = round($taxableAmount + $taxAmount, 2);

                return $this->repository->simpanTransaksi([
                    'invoice_number' => $this->codes->next('purchase'),
                    'supplier_code' => $data['supplier_code'],
                    'transaction_date' => $data['transaction_date'],
                    'payment_type' => $data['payment_type'],
                    'tax_mode' => 'exclusive',
                    'tax_rate' => $taxRate,
                    'tax_amount' => $taxAmount,
                    'shipping_cost' => $data['shipping_cost'] ?? 0,
                    'purchase_discount' => $data['purchase_discount'] ?? 0,
                    'total' => $grandTotal,
                    'receipt_path' => $receiptPath,
                    'receipt_original_name' => $receiptOriginalName,
                    'status' => 'pending',
                    'created_by' => $actor->getKey(),
                ], $details->all());
            });
        } catch (Throwable $exception) {
            if ($receiptPath) {
                Storage::disk('local')->delete($receiptPath);
            }

            throw $exception;
        }
    }
}
