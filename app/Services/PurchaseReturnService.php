<?php

namespace App\Services;

use App\Models\Purchase;
use App\Models\InventoryLayer;
use App\Models\PurchaseReturn;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class PurchaseReturnService
{
    public function __construct(private readonly CodeGeneratorService $codes, private readonly FifoInventoryService $fifo) {}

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
                            'items' => "Jumlah retur untuk barang {$item['product_code']} melebihi sisa kuantitas faktur atau stok FIFO yang tersedia ({$availableQuantity}).",
                        ]);
                    }

                    return [
                        'product_code' => $item['product_code'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $original->unit_price,
                        'subtotal' => $item['quantity'] * $original->unit_price,
                    ];
                });

                $grossReturn = round((float) $details->sum('subtotal'), 2);
                $originalGross = round((float) $purchase->details->sum('subtotal'), 2);
                $returnRatio = $originalGross > 0 ? min(1, $grossReturn / $originalGross) : 0;
                $originalTaxable = max(0, $originalGross + (float) $purchase->shipping_cost - (float) $purchase->purchase_discount);
                $taxableAmount = round($originalTaxable * $returnRatio, 2);
                // PPN retur dihitung dari DPP nilai barang yang benar-benar diretur.
                // Jangan mengambil tax_amount faktur asal karena nominal PPN retur
                // harus mengikuti nilai retur ini sendiri.
                $taxRate = 11.00;
                $taxAmount = round($taxableAmount * $taxRate / 100, 2);
                $returnTotal = round($taxableAmount + $taxAmount, 2);

                $return = PurchaseReturn::create([
                    'return_number' => $this->codes->next('purchase_return'),
                    'purchase_invoice_number' => $purchase->getKey(),
                    'transaction_date' => $data['transaction_date'],
                    'reason' => $data['reason'],
                    'total' => $returnTotal,
                    'return_invoice_path' => $documentPath,
                    'return_invoice_original_name' => $documentOriginalName,
                    'tax_mode' => $purchase->tax_mode ?: 'exclusive',
                    'taxable_amount' => $taxableAmount,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $taxAmount,
                    'status' => 'pending',
                    'created_by' => $actor->getKey(),
                ]);
                $return->details()->createMany($details->all());

                return $return->load('details.product', 'purchase');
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
