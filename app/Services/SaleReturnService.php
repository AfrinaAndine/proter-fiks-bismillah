<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\InventoryLayerConsumption;
use App\Models\SaleReturn;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleReturnService
{
    public function __construct(
        private readonly CodeGeneratorService $codes,
        private readonly FifoInventoryService $fifo,
        private readonly JournalPostingService $journals,
    ) {}

    public function tambahRetur(array $data, User $actor): SaleReturn
    {
        return DB::transaction(function () use ($data, $actor): SaleReturn {
            $sale = Sale::query()->with('details')->lockForUpdate()->findOrFail($data['sale_id']);
            if ($sale->status !== 'verified') {
                throw ValidationException::withMessages(['sale_id' => 'Retur hanya dapat dibuat dari penjualan yang telah diverifikasi.']);
            }

            $soldProducts = $sale->details->keyBy('product_code');
            $previousReturns = $sale->returns()->whereIn('status', ['pending', 'verified'])->with('details')->get();
            $alreadyReturned = $previousReturns
                ->flatMap(fn ($existingReturn) => $existingReturn->details)
                ->groupBy('product_code')->map(fn ($rows) => (float) $rows->sum('quantity'));
            $pendingReturned = $previousReturns
                ->where('status', 'pending')
                ->flatMap(fn ($existingReturn) => $existingReturn->details)
                ->groupBy('product_code')->map(fn ($rows) => (float) $rows->sum('quantity'));

            $details = collect($data['items'])->map(function (array $item) use ($soldProducts, $alreadyReturned, $pendingReturned): array {
                $original = $soldProducts->get($item['product_code']);
                $previousQuantity = (float) $alreadyReturned->get($item['product_code'], 0);

                if (! $original) {
                    throw ValidationException::withMessages([
                        'items' => 'Barang retur tidak terdapat pada faktur penjualan yang dipilih.',
                    ]);
                }

                $soldRemaining = max(0, (float) $original->quantity - $previousQuantity);
                $fifoRemaining = (float) InventoryLayerConsumption::query()
                    ->where('sale_detail_id', $original->getKey())
                    ->selectRaw('COALESCE(SUM(quantity - returned_quantity), 0) AS remaining_quantity')
                    ->value('remaining_quantity');
                $pendingQuantity = (float) $pendingReturned->get($item['product_code'], 0);
                $fifoAvailable = max(0, $fifoRemaining - $pendingQuantity);
                $availableQuantity = min($soldRemaining, $fifoAvailable);

                if ((float) $item['quantity'] > $availableQuantity + 0.00001) {
                    throw ValidationException::withMessages([
                        'items' => "Jumlah retur untuk barang {$item['product_code']} melebihi sisa kuantitas penjualan atau sisa FIFO yang dapat dikembalikan ({$availableQuantity}).",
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
            $originalGross = round((float) $sale->details->sum('subtotal'), 2);
            $returnRatio = $originalGross > 0 ? min(1, $grossReturn / $originalGross) : 0;
            $originalDiscount = (float) ($sale->sales_discount ?? 0);
            $allocatedDiscount = round(min($grossReturn, $originalDiscount * $returnRatio), 2);
            $taxableAmount = round(max(0, $grossReturn - $allocatedDiscount), 2);
            // PPN retur dihitung dari DPP barang yang benar-benar diretur,
            // bukan mengambil nominal PPN faktur penjualan asal secara proporsional.
            $taxRate = 11.00;
            $taxAmount = round($taxableAmount * $taxRate / 100, 2);
            $returnTotal = round($taxableAmount + $taxAmount, 2);

            $return = SaleReturn::create([
                'return_number' => $this->codes->next('sale_return'),
                'sale_id' => $sale->getKey(),
                'transaction_date' => $data['transaction_date'],
                'reason' => $data['reason'],
                'total' => $returnTotal,
                'tax_mode' => $sale->tax_mode ?: 'exclusive',
                'taxable_amount' => $taxableAmount,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'status' => 'verified',
                'created_by' => $actor->getKey(),
            ]);
            $return->details()->createMany($details->all());

            // Retur penjualan langsung berdampak pada stok FIFO dan jurnal saat dibuat.
            $this->fifo->restoreCustomerReturn($return);
            $return->load('details');

            $this->journals->postTaxedPair(
                'sale_return', $sale->payment_type, 'sale_return', $return->getKey(),
                $return->transaction_date->toDateString(), 'Retur Penjualan '.$return->getKey(),
                (float) $return->taxable_amount, (float) $return->tax_amount,
            );

            $cost = (float) $return->details->sum('cost_subtotal');
            if ($cost > 0) {
                $this->journals->postPair(
                    'sale_return_hpp', 'fifo', 'sale_return_hpp', $return->getKey(),
                    $return->transaction_date->toDateString(), 'Pembalikan HPP Retur Penjualan '.$return->getKey(), $cost,
                );
            }

            return $return->load('details.product', 'sale');
        });
    }

}
