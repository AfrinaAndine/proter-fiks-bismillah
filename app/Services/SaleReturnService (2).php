<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleReturnService
{
    public function __construct(private readonly CodeGeneratorService $codes, private readonly FifoInventoryService $fifo) {}

    public function tambahRetur(array $data, User $actor): SaleReturn
    {
        return DB::transaction(function () use ($data, $actor): SaleReturn {
            $sale = Sale::query()->with('details')->lockForUpdate()->findOrFail($data['sale_id']);
            if ($sale->status !== 'verified') {
                throw ValidationException::withMessages(['sale_id' => 'Retur hanya dapat dibuat dari penjualan yang telah diverifikasi.']);
            }

            $soldProducts = $sale->details->keyBy('product_code');
            $alreadyReturned = $sale->returns()->whereIn('status', ['pending', 'verified'])->with('details')->get()
                ->flatMap(fn ($existingReturn) => $existingReturn->details)
                ->groupBy('product_code')->map(fn ($rows) => (float) $rows->sum('quantity'));

            $details = collect($data['items'])->map(function (array $item) use ($soldProducts, $alreadyReturned): array {
                $original = $soldProducts->get($item['product_code']);
                $previousQuantity = (float) $alreadyReturned->get($item['product_code'], 0);
                if (! $original || ($previousQuantity + (float) $item['quantity']) > (float) $original->quantity) {
                    throw ValidationException::withMessages(['items' => 'Jumlah retur melebihi jumlah barang pada penjualan setelah memperhitungkan retur sebelumnya.']);
                }
                return ['product_code' => $item['product_code'], 'quantity' => $item['quantity'], 'unit_price' => $original->unit_price, 'subtotal' => $item['quantity'] * $original->unit_price];
            });

            $return = SaleReturn::create([
                'return_number' => $this->codes->next('sale_return'),
                'sale_id' => $sale->getKey(),
                'transaction_date' => $data['transaction_date'],
                'reason' => $data['reason'],
                'total' => $details->sum('subtotal'),
                'status' => 'verified',
                'created_by' => $actor->getKey(),
            ]);
            $return->details()->createMany($details->all());
            $this->penambahanStok($return->load('sale', 'details'));

            return $return->load('details.product', 'sale');
        });
    }

    public function penambahanStok(SaleReturn $return): void
    {
        $this->fifo->restoreCustomerReturn($return);
    }
}
