<?php

namespace App\Services;

use App\Models\InventoryLayer;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class PurchaseReturnService
{
    public function __construct(
        private readonly CodeGeneratorService $codes,
        private readonly FifoInventoryService $fifo,
        private readonly ItemTaxService $itemTax,
    ) {}

    public function tambahRetur(array $data, User $actor): PurchaseReturn
    {
        $documentFile = $data['return_invoice_file'] ?? null;
        unset($data['return_invoice_file']);

        // Simpan faktur retur pada disk lokal privat, bukan folder public.
        $documentPath = $documentFile?->store('purchase-return-invoices', 'local');
        if ($documentFile && ! $documentPath) {
            throw new \RuntimeException('Faktur retur pembelian gagal disimpan. Silakan coba kembali.');
        }

        $documentOriginalName = $documentFile
            ? mb_substr(basename(str_replace('\\', '/', $documentFile->getClientOriginalName())), 0, 255)
            : null;

        try {
            return DB::transaction(function () use ($data, $actor, $documentPath, $documentOriginalName): PurchaseReturn {
                $purchase = Purchase::query()->with('details')->lockForUpdate()->findOrFail($data['purchase_invoice_number']);
                if ($purchase->status !== 'verified') {
                    throw ValidationException::withMessages(['purchase_invoice_number' => 'Retur hanya dapat dibuat dari pembelian yang telah diverifikasi.']);
                }

                $purchasedProducts = $purchase->details->keyBy('product_code');
                $previousReturns = $purchase->returns()->whereIn('status', ['pending', 'verified'])->with('details')->get();
                $alreadyReturned = $previousReturns
                    ->flatMap(fn ($existingReturn) => $existingReturn->details)
                    ->groupBy('product_code')->map(fn ($rows) => (float) $rows->sum('quantity'));
                $pendingReturned = $previousReturns
                    ->where('status', 'pending')
                    ->flatMap(fn ($existingReturn) => $existingReturn->details)
                    ->groupBy('product_code')->map(fn ($rows) => (float) $rows->sum('quantity'));

                $details = collect($data['items'])->map(function (array $item) use ($purchase, $purchasedProducts, $alreadyReturned, $pendingReturned): array {
                    $original = $purchasedProducts->get($item['product_code']);
                    $previousQuantity = (float) $alreadyReturned->get($item['product_code'], 0);

                    if (! $original) {
                        throw ValidationException::withMessages([
                            'items' => 'Barang retur tidak terdapat pada faktur pembelian yang dipilih.',
                        ]);
                    }

                    $purchasedRemaining = max(0, (float) $original->quantity - $previousQuantity);
                    $fifoRemaining = (float) InventoryLayer::query()
                        ->where('purchase_invoice_number', $purchase->getKey())
                        ->where('product_code', $item['product_code'])
                        ->sum('remaining_quantity');
                    $pendingQuantity = (float) $pendingReturned->get($item['product_code'], 0);
                    $fifoAvailable = max(0, $fifoRemaining - $pendingQuantity);
                    $availableQuantity = min($purchasedRemaining, $fifoAvailable);

                    if ((float) $item['quantity'] > $availableQuantity + 0.00001) {
                        throw ValidationException::withMessages([
                            'items' => "Jumlah retur maksimal sesuai dengan jumlah barang yang dibeli. Sisa yang dapat diretur untuk barang {$item['product_code']}: {$availableQuantity}.",
                        ]);
                    }

                    $sourceTaxRate = $original->tax_rate;
                    if ($sourceTaxRate === null || ((float) $sourceTaxRate === 0.0 && $original->is_taxable && (float) $purchase->tax_rate > 0)) {
                        $sourceTaxRate = $purchase->tax_rate;
                    }
                    $taxRate = (float) ($sourceTaxRate ?? 0);

                    return [
                        'product_code' => $item['product_code'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $original->unit_price,
                        'subtotal' => $item['quantity'] * $original->unit_price,
                        'is_taxable' => $taxRate > 0,
                        'tax_rate' => $taxRate,
                        'tax_id' => $original->tax_id,
                    ];
                });

                // Nilai bersih retur memakai proporsi diskon dan biaya angkut faktur asal,
                // sama seperti biaya perolehan layer FIFO, agar jurnal tetap seimbang.
                $originalGross = round((float) $purchase->details->sum('subtotal'), 2);
                $originalNet = round(max(0, $originalGross + (float) $purchase->shipping_cost - (float) $purchase->purchase_discount), 2);
                $returnNet = $originalGross > 0
                    ? round((float) $details->sum('subtotal') * ($originalNet / $originalGross), 2)
                    : 0.0;
                $tax = $this->itemTax->calculate($details, $returnNet);

                $return = PurchaseReturn::create([
                    'return_number' => $this->codes->next('purchase_return'),
                    'purchase_invoice_number' => $purchase->getKey(),
                    'transaction_date' => $data['transaction_date'],
                    'reason' => $data['reason'],
                    'total' => $tax['total'],
                    'return_invoice_path' => $documentPath,
                    'return_invoice_original_name' => $documentOriginalName,
                    'tax_mode' => 'exclusive',
                    'taxable_amount' => $tax['taxable_amount'],
                    'tax_rate' => $tax['tax_rate'],
                    'tax_amount' => $tax['tax_amount'],
                    'status' => 'pending',
                    'created_by' => $actor->getKey(),
                ]);
                $return->details()->createMany($tax['lines']->map(fn (array $line): array => Arr::except($line, ['net_amount']))->all());

                return $return->load('details.product', 'details.tax', 'purchase');
            });
        } catch (Throwable $exception) {
            if ($documentPath) {
                Storage::disk('local')->delete($documentPath);
            }

            throw $exception;
        }
    }

    public function mengurangiStok(PurchaseReturn $return): void
    {
        $this->fifo->returnToSupplier($return);
    }
}
