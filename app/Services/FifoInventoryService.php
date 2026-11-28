<?php

namespace App\Services;

use App\Models\InventoryLayer;
use App\Models\InventoryLayerConsumption;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SaleReturn;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * FIFO dilakukan terpisah untuk setiap product_code.
 * Layer dibentuk dari pembelian yang sudah diverifikasi, bukan dari transaksi pending.
 */
class FifoInventoryService
{
    public function receivePurchase(Purchase $purchase): void
    {
        $purchase->loadMissing('details');
        $subtotalBasis = (float) $purchase->details->sum('subtotal');
        $totalQuantity = (float) $purchase->details->sum('quantity');
        $shipping = (float) ($purchase->shipping_cost ?? 0);
        $discount = (float) ($purchase->purchase_discount ?? 0);

        if ($subtotalBasis <= 0 && ($shipping > 0 || $discount > 0)) {
            throw ValidationException::withMessages([
                'purchase' => 'Biaya angkut atau diskon tidak dapat dialokasikan karena nilai dasar seluruh barang bernilai nol.',
            ]);
        }

        foreach ($purchase->details as $detail) {
            $product = Product::query()->lockForUpdate()->findOrFail($detail->product_code);
            $quantity = (float) $detail->quantity;
            $weight = $subtotalBasis > 0
                ? ((float) $detail->subtotal / $subtotalBasis)
                : ($totalQuantity > 0 ? ((float) $detail->quantity / $totalQuantity) : 0);
            $allocatedShipping = $shipping * $weight;
            $allocatedDiscount = $discount * $weight;
            $lineCost = (float) $detail->subtotal + $allocatedShipping - $allocatedDiscount;

            if ($lineCost < 0) {
                throw ValidationException::withMessages([
                    'purchase_discount' => 'Alokasi diskon menghasilkan biaya perolehan negatif. Periksa nilai diskon pembelian.',
                ]);
            }

            $unitCost = $quantity > 0 ? round($lineCost / $quantity, 6) : 0;

            $existingLayer = InventoryLayer::query()
                ->where('purchase_invoice_number', $purchase->getKey())
                ->where('product_code', $product->getKey())
                ->lockForUpdate()
                ->first();

            if ($existingLayer) {
                throw ValidationException::withMessages(['purchase' => 'Layer FIFO untuk pembelian ini sudah terbentuk. Periksa status transaksi agar stok tidak tercatat dua kali.']);
            }

            $detail->update(['unit_cost' => $unitCost]);
            InventoryLayer::create([
                'product_code' => $product->getKey(),
                'source_type' => 'purchase',
                'purchase_invoice_number' => $purchase->getKey(),
                'received_date' => $purchase->transaction_date,
                'initial_quantity' => $quantity,
                'remaining_quantity' => $quantity,
                'unit_cost' => $unitCost,
            ]);

            $this->increaseProductStock($product, $quantity);
        }
    }

    public function issueSale(Sale $sale): void
    {
        $sale->loadMissing('details');

        foreach ($sale->details as $detail) {
            $product = Product::query()->lockForUpdate()->findOrFail($detail->product_code);
            $required = (float) $detail->quantity;

            if ((float) $product->stock_quantity + 0.00001 < $required) {
                throw ValidationException::withMessages(['sale' => "Stok {$product->name} tidak mencukupi."]);
            }

            $layers = InventoryLayer::query()
                ->where('product_code', $product->getKey())
                ->where('remaining_quantity', '>', 0)
                ->orderBy('received_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $available = (float) $layers->sum('remaining_quantity');

            if ($available + 0.00001 < $required) {
                throw ValidationException::withMessages([
                    'sale' => "Layer FIFO untuk {$product->name} belum mencukupi. Saldo stok lama perlu direkonsiliasi dengan biaya perolehan sebelum penjualan dapat disetujui.",
                ]);
            }

            $remaining = $required;
            $totalCost = 0.0;
            foreach ($layers as $layer) {
                if ($remaining <= 0.00001) break;
                $take = min($remaining, (float) $layer->remaining_quantity);
                $cost = round($take * (float) $layer->unit_cost, 2);

                $layer->update(['remaining_quantity' => round((float) $layer->remaining_quantity - $take, 2)]);
                InventoryLayerConsumption::create([
                    'sale_detail_id' => $detail->getKey(),
                    'inventory_layer_id' => $layer->getKey(),
                    'quantity' => $take,
                    'returned_quantity' => 0,
                    'unit_cost' => $layer->unit_cost,
                ]);

                $totalCost += $cost;
                $remaining -= $take;
            }

            $detail->update([
                'unit_cost' => $required > 0 ? round($totalCost / $required, 6) : 0,
                'cost_subtotal' => round($totalCost, 2),
            ]);
            $this->decreaseProductStock($product, $required);
        }
    }

    public function returnToSupplier(PurchaseReturn $return): void
    {
        $return->loadMissing('purchase', 'details');

        foreach ($return->details as $detail) {
            $product = Product::query()->lockForUpdate()->findOrFail($detail->product_code);
            $required = (float) $detail->quantity;
            $layers = InventoryLayer::query()
                ->where('source_type', 'purchase')
                ->where('purchase_invoice_number', $return->purchase_invoice_number)
                ->where('product_code', $product->getKey())
                ->where('remaining_quantity', '>', 0)
                ->orderBy('received_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $available = (float) $layers->sum('remaining_quantity');
            if ($available + 0.00001 < $required) {
                throw ValidationException::withMessages([
                    'return' => "Jumlah {$product->name} yang masih tersedia dari faktur pembelian asal tidak cukup untuk retur. FIFO tidak mengambil stok dari pembelian lain.",
                ]);
            }

            $remaining = $required;
            $totalCost = 0.0;
            foreach ($layers as $layer) {
                if ($remaining <= 0.00001) break;
                $take = min($remaining, (float) $layer->remaining_quantity);
                $totalCost += round($take * (float) $layer->unit_cost, 2);
                $layer->decrement('remaining_quantity', $take);
                $remaining -= $take;
            }

            $detail->update([
                'unit_cost' => $required > 0 ? round($totalCost / $required, 6) : 0,
                'cost_subtotal' => round($totalCost, 2),
            ]);
            $this->decreaseProductStock($product, $required);
        }
    }

    public function restoreCustomerReturn(SaleReturn $return): void
    {
        $return->loadMissing('sale', 'details');

        foreach ($return->details as $returnDetail) {
            $product = Product::query()->lockForUpdate()->findOrFail($returnDetail->product_code);
            $saleDetail = $return->sale->details()
                ->where('product_code', $returnDetail->product_code)
                ->lockForUpdate()
                ->first();

            if (! $saleDetail) {
                throw ValidationException::withMessages(['return' => 'Detail penjualan asal tidak ditemukan untuk barang retur.']);
            }

            $consumptions = InventoryLayerConsumption::query()
                ->where('sale_detail_id', $saleDetail->getKey())
                ->whereRaw('quantity > returned_quantity')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->get();
            $returnable = (float) $consumptions->sum(
                fn (InventoryLayerConsumption $row) => max(0, (float) $row->quantity - (float) $row->returned_quantity)
            );
            $required = (float) $returnDetail->quantity;

            if ($returnable + 0.00001 < $required) {
                throw ValidationException::withMessages([
                    'return' => "Riwayat pemakaian FIFO untuk {$product->name} belum tersedia atau jumlah retur melebihi kuantitas yang belum dikembalikan.",
                ]);
            }

            $remaining = $required;
            $totalCost = 0.0;
            foreach ($consumptions as $consumption) {
                if ($remaining <= 0.00001) break;
                $availableInConsumption = (float) $consumption->quantity - (float) $consumption->returned_quantity;
                $take = min($remaining, $availableInConsumption);
                $layer = InventoryLayer::query()->lockForUpdate()->findOrFail($consumption->inventory_layer_id);

                $consumption->increment('returned_quantity', $take);
                $layer->increment('remaining_quantity', $take);
                $totalCost += round($take * (float) $consumption->unit_cost, 2);
                $remaining -= $take;
            }

            $returnDetail->update([
                'unit_cost' => $required > 0 ? round($totalCost / $required, 6) : 0,
                'cost_subtotal' => round($totalCost, 2),
            ]);
            $this->increaseProductStock($product, $required);
        }
    }

    /**
     * Mutasi stok hanya dipanggil untuk transaksi yang berstatus verified, termasuk retur penjualan yang otomatis berstatus verified saat dibuat.
     * Query builder sengaja digunakan agar event Product::updating yang melindungi
     * saldo stok pada Master Data tidak menghalangi mutasi persediaan yang sah.
     */
    private function increaseProductStock(Product $product, float $quantity): void
    {
        if ($quantity <= 0) {
            return;
        }

        $updated = DB::table($product->getTable())
            ->where($product->getKeyName(), $product->getKey())
            ->increment('stock_quantity', round($quantity, 2));

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'stock' => "Saldo stok {$product->name} gagal diperbarui.",
            ]);
        }
    }

    /** Mutasi keluar stok melalui FIFO setelah verifikasi transaksi. */
    private function decreaseProductStock(Product $product, float $quantity): void
    {
        if ($quantity <= 0) {
            return;
        }

        $updated = DB::table($product->getTable())
            ->where($product->getKeyName(), $product->getKey())
            ->decrement('stock_quantity', round($quantity, 2));

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'stock' => "Saldo stok {$product->name} gagal diperbarui.",
            ]);
        }
    }
}
