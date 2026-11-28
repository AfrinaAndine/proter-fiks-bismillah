<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\InventoryLayer;
use App\Models\InventoryLayerConsumption;
use App\Models\PayablePayment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnDetail;
use App\Models\ReceivablePayment;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SaleReturn;
use App\Models\SaleReturnDetail;
use App\Services\AnomalyDetectionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Laporan merupakan read-only projection dari transaksi yang tersimpan.
     * Hasil laporan tidak disimpan ke tabel laporan atau snapshot terpisah.
     */
    public function purchases(Request $request): View
    {
        $filters = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $query = Purchase::query()->with('creator')->where('status', 'verified')->orderByDesc('transaction_date');
        $this->applyDateFilters($query, $filters);

        return view('reports.purchases', [
            'purchases' => $query->paginate(20)->withQueryString(),
            'total' => (clone $query)->sum('total'),
            'filters' => $filters,
        ]);
    }

    public function sales(Request $request): View
    {
        $filters = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $query = Sale::query()->with('customer', 'creator')->where('status', 'verified')->orderByDesc('transaction_date');
        $this->applyDateFilters($query, $filters);

        return view('reports.sales', [
            'sales' => $query->paginate(20)->withQueryString(),
            'total' => (clone $query)->sum('total'),
            'filters' => $filters,
        ]);
    }

    public function returns(Request $request): View
    {
        $filters = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $purchaseReturns = PurchaseReturn::query()->with('purchase', 'creator')->where('status', 'verified')->orderByDesc('transaction_date');
        $saleReturns = SaleReturn::query()->with('sale.customer', 'creator')->where('status', 'verified')->orderByDesc('transaction_date');
        $this->applyDateFilters($purchaseReturns, $filters);
        $this->applyDateFilters($saleReturns, $filters);

        return view('reports.returns', [
            'purchaseReturns' => $purchaseReturns->paginate(15, ['*'], 'purchase_page')->withQueryString(),
            'saleReturns' => $saleReturns->paginate(15, ['*'], 'sale_page')->withQueryString(),
            'purchaseTotal' => (clone $purchaseReturns)->sum('total'),
            'saleTotal' => (clone $saleReturns)->sum('total'),
            'filters' => $filters,
        ]);
    }

    /**
     * Kartu stok dihitung saat diminta dari transaksi terverifikasi dan catatan
     * layer FIFO. Tidak ada tabel stock_cards atau tabel mutasi laporan.
     */
    public function stockCard(Request $request): View
    {
        $products = Product::query()->orderBy('name')->get();
        $selectedCode = (string) $request->query('product_code', $products->first()?->code ?? '');
        $product = $selectedCode !== '' ? Product::query()->find($selectedCode) : null;
        $events = collect();
        $layersById = collect();

        if ($product) {
            $layersById = InventoryLayer::query()
                ->where('product_code', $product->code)
                ->orderBy('received_date')
                ->orderBy('id')
                ->get()
                ->keyBy('id');

            // 1. Saldo awal yang dimasukkan satu kali pada saat Create Master Data Barang.
            foreach ($layersById->where('source_type', 'opening') as $layer) {
                $quantity = (float) $layer->initial_quantity;
                $events->push($this->fifoMovement(
                    $layer->received_date,
                    $layer->created_at,
                    'SALDO-AWAL-'.$layer->product_code,
                    'Saldo Awal Master Data Barang',
                    $quantity,
                    0,
                    $layer->unit_cost !== null ? round($quantity * (float) $layer->unit_cost, 2) : null,
                    null,
                    (int) $layer->id,
                    (float) ($layer->unit_cost ?? 0),
                    0,
                ));
            }

            // 2. Pembelian terverifikasi menambah layer masing-masing faktur/barang.
            PurchaseDetail::query()->with('purchase')
                ->where('product_code', $product->code)
                ->whereHas('purchase', fn ($query) => $query->where('status', 'verified'))
                ->get()->each(function ($detail) use ($events, $layersById): void {
                    $layer = $layersById->first(fn ($item) => $item->source_type === 'purchase'
                        && $item->purchase_invoice_number === $detail->purchase_invoice_number);
                    $quantity = (float) $detail->quantity;
                    $unitCost = $layer?->unit_cost ?? $detail->unit_cost;
                    $events->push($this->fifoMovement(
                        $detail->purchase->transaction_date,
                        $detail->created_at,
                        $detail->purchase_invoice_number,
                        'Pembelian',
                        $quantity,
                        0,
                        $unitCost !== null ? round($quantity * (float) $unitCost, 2) : null,
                        null,
                        $layer ? (int) $layer->id : null,
                        $unitCost !== null ? (float) $unitCost : null,
                        10,
                    ));
                });

            // 3. Retur pembelian mengurangi layer dari faktur pembelian asal, bukan layer lain.
            PurchaseReturnDetail::query()->with('purchaseReturn')
                ->where('product_code', $product->code)
                ->whereHas('purchaseReturn', fn ($query) => $query->where('status', 'verified'))
                ->get()->each(function ($detail) use ($events, $layersById): void {
                    $layer = $layersById->first(fn ($item) => $item->source_type === 'purchase'
                        && $item->purchase_invoice_number === $detail->purchase_return->purchase_invoice_number);
                    $quantity = (float) $detail->quantity;
                    $unitCost = $layer?->unit_cost ?? $detail->unit_cost;
                    $value = $detail->cost_subtotal !== null
                        ? (float) $detail->cost_subtotal
                        : ($unitCost !== null ? round($quantity * (float) $unitCost, 2) : null);
                    $events->push($this->fifoMovement(
                        $detail->purchaseReturn->transaction_date,
                        $detail->created_at,
                        $detail->purchase_return_number,
                        'Retur Pembelian',
                        0,
                        $quantity,
                        null,
                        $value,
                        $layer ? (int) $layer->id : null,
                        $unitCost !== null ? (float) $unitCost : null,
                        20,
                    ));
                });

            // 4. Penjualan ditampilkan per layer konsumsi agar harga/unit tetap FIFO,
            // tidak dirata-ratakan jika satu penjualan mengambil beberapa layer.
            $saleDetails = SaleDetail::query()->with('sale')
                ->where('product_code', $product->code)
                ->whereHas('sale', fn ($query) => $query->where('status', 'verified'))
                ->get();

            foreach ($saleDetails as $detail) {
                $consumptions = InventoryLayerConsumption::query()
                    ->where('sale_detail_id', $detail->getKey())
                    ->orderBy('id')
                    ->get();

                if ($consumptions->isEmpty()) {
                    $events->push($this->fifoMovement(
                        $detail->sale->transaction_date,
                        $detail->created_at,
                        $detail->sale_id,
                        'Penjualan (biaya FIFO belum terlacak)',
                        0,
                        (float) $detail->quantity,
                        null,
                        $detail->cost_subtotal !== null ? (float) $detail->cost_subtotal : null,
                        null,
                        $detail->unit_cost !== null ? (float) $detail->unit_cost : null,
                        30,
                    ));
                    continue;
                }

                foreach ($consumptions as $consumption) {
                    $quantity = (float) $consumption->quantity;
                    $unitCost = (float) $consumption->unit_cost;
                    $events->push($this->fifoMovement(
                        $detail->sale->transaction_date,
                        $detail->created_at,
                        $detail->sale_id,
                        'Penjualan (FIFO)',
                        0,
                        $quantity,
                        null,
                        round($quantity * $unitCost, 2),
                        (int) $consumption->inventory_layer_id,
                        $unitCost,
                        30,
                    ));
                }
            }

            // 5. Retur penjualan mengembalikan barang ke layer asal penjualan.
            // Alokasi mengikuti urutan terbalik pemakaian yang digunakan service FIFO.
            $returnedByConsumption = [];
            $saleReturns = SaleReturnDetail::query()->with('saleReturn')
                ->where('product_code', $product->code)
                ->whereHas('saleReturn', fn ($query) => $query->where('status', 'verified'))
                ->get()
                ->sortBy(fn ($detail) => $detail->saleReturn->transaction_date->format('Y-m-d').'|'
                    .$detail->created_at?->format('Y-m-d H:i:s.u').'|'.$detail->sale_return_number)
                ->values();

            foreach ($saleReturns as $returnDetail) {
                $saleDetail = SaleDetail::query()
                    ->where('sale_id', $returnDetail->saleReturn->sale_id)
                    ->where('product_code', $product->code)
                    ->orderBy('id')
                    ->first();
                $remainingReturn = (float) $returnDetail->quantity;

                $consumptions = $saleDetail
                    ? InventoryLayerConsumption::query()->where('sale_detail_id', $saleDetail->getKey())->orderByDesc('id')->get()
                    : collect();

                foreach ($consumptions as $consumption) {
                    if ($remainingReturn <= 0.00001) break;
                    $alreadyReturned = (float) ($returnedByConsumption[$consumption->id] ?? 0);
                    $available = max(0, (float) $consumption->quantity - $alreadyReturned);
                    if ($available <= 0.00001) continue;

                    $take = min($remainingReturn, $available);
                    $returnedByConsumption[$consumption->id] = $alreadyReturned + $take;
                    $unitCost = (float) $consumption->unit_cost;
                    $events->push($this->fifoMovement(
                        $returnDetail->saleReturn->transaction_date,
                        $returnDetail->created_at,
                        $returnDetail->sale_return_number,
                        'Retur Penjualan',
                        $take,
                        0,
                        round($take * $unitCost, 2),
                        null,
                        (int) $consumption->inventory_layer_id,
                        $unitCost,
                        40,
                    ));
                    $remainingReturn -= $take;
                }

                if ($remainingReturn > 0.00001) {
                    $fallbackUnitCost = $returnDetail->unit_cost;
                    $events->push($this->fifoMovement(
                        $returnDetail->saleReturn->transaction_date,
                        $returnDetail->created_at,
                        $returnDetail->sale_return_number,
                        'Retur Penjualan (layer asal tidak terlacak)',
                        $remainingReturn,
                        0,
                        $fallbackUnitCost !== null ? round($remainingReturn * (float) $fallbackUnitCost, 2) : null,
                        null,
                        null,
                        $fallbackUnitCost !== null ? (float) $fallbackUnitCost : null,
                        40,
                    ));
                }
            }
        }

        $events = $events->sortBy(fn (array $event) => $event['date']->format('Y-m-d').'|'
            .str_pad((string) $event['sort_order'], 2, '0', STR_PAD_LEFT).'|'
            .$event['created_at'].'|'.$event['reference'].'|'.$event['layer_id'])->values();

        $layerBalances = [];
        $quantityBalance = 0.0;
        $valueBalance = 0.0;
        $costIncomplete = false;

        $movements = $events->map(function (array $event) use (&$layerBalances, &$quantityBalance, &$valueBalance, &$costIncomplete, $layersById): array {
            $quantityBalance += $event['incoming'] - $event['outgoing'];
            $valueKnown = ($event['incoming'] <= 0 || $event['value_in'] !== null)
                && ($event['outgoing'] <= 0 || $event['value_out'] !== null);
            if ($valueKnown) {
                $valueBalance += (float) ($event['value_in'] ?? 0) - (float) ($event['value_out'] ?? 0);
            } else {
                $costIncomplete = true;
            }

            if ($event['layer_id'] !== null) {
                $layerId = (int) $event['layer_id'];
                $layer = $layersById->get($layerId);
                if (! isset($layerBalances[$layerId]) && $layer) {
                    $layerBalances[$layerId] = [
                        'id' => $layerId,
                        'source' => $layer->source_type === 'opening' ? 'Saldo Awal Master Barang' : ($layer->purchase_invoice_number ?? '—'),
                        'date' => $layer->received_date,
                        'quantity' => 0.0,
                        'unit_cost' => $layer->unit_cost !== null ? (float) $layer->unit_cost : null,
                    ];
                }
                if (isset($layerBalances[$layerId])) {
                    $layerBalances[$layerId]['quantity'] += $event['incoming'] - $event['outgoing'];
                    if (abs($layerBalances[$layerId]['quantity']) < 0.00001) $layerBalances[$layerId]['quantity'] = 0.0;
                }
            }

            $event['balance_quantity'] = round($quantityBalance, 2);
            $event['balance_value'] = $costIncomplete ? null : round($valueBalance, 2);
            $event['balance_layers'] = collect($layerBalances)
                ->filter(fn (array $layer) => $layer['quantity'] > 0.00001)
                ->sortBy(fn (array $layer) => $layer['date']->format('Y-m-d').'|'.$layer['id'])
                ->map(fn (array $layer) => [
                    ...$layer,
                    'value' => $layer['unit_cost'] !== null ? round($layer['quantity'] * $layer['unit_cost'], 2) : null,
                ])->values();
            return $event;
        });

        $fifoLayers = $product
            ? $layersById->filter(fn ($layer) => (float) $layer->remaining_quantity > 0)->values()
            : collect();
        $layerQuantity = (float) $fifoLayers->sum('remaining_quantity');
        $layerValue = $fifoLayers->sum(fn ($layer) => (float) $layer->remaining_quantity * (float) $layer->unit_cost);
        $layerCostComplete = $fifoLayers->every(fn ($layer) => $layer->unit_cost !== null);

        return view('reports.stock-card', [
            'products' => $products,
            'product' => $product,
            'movements' => $movements,
            'calculatedBalance' => $quantityBalance,
            'calculatedValueBalance' => $valueBalance,
            'costIncomplete' => $costIncomplete,
            'fifoLayers' => $fifoLayers,
            'layerQuantity' => $layerQuantity,
            'layerValue' => $layerValue,
            'layerCostComplete' => $layerCostComplete,
        ]);
    }

    public function payables(): View
    {
        $purchases = Purchase::query()->with('payments', 'returns')
            ->where('status', 'verified')->where('payment_type', 'credit')
            ->orderByDesc('transaction_date')->get()
            ->map(function (Purchase $purchase) {
                $paid = (float) $purchase->payments->where('status', 'verified')->sum('total');
                $returned = (float) $purchase->returns->where('status', 'verified')->sum('total');
                $purchase->paid_total = $paid;
                $purchase->return_total = $returned;
                $purchase->outstanding = max(0, (float) $purchase->total - $paid - $returned);
                return $purchase;
            });

        return view('reports.payables', ['purchases' => $purchases]);
    }

    public function receivables(): View
    {
        $sales = Sale::query()->with('customer', 'payments', 'returns')
            ->where('status', 'verified')->where('payment_type', 'credit')
            ->orderByDesc('transaction_date')->get()
            ->map(function (Sale $sale) {
                $received = (float) $sale->payments->where('status', 'verified')->sum('total');
                $returned = (float) $sale->returns->where('status', 'verified')->sum('total');
                $sale->received_total = $received;
                $sale->return_total = $returned;
                $sale->outstanding = max(0, (float) $sale->total - $received - $returned);
                return $sale;
            });

        return view('reports.receivables', ['sales' => $sales]);
    }

    public function anomalies(AnomalyDetectionService $service): View
    {
        return view('reports.anomalies', $service->detect());
    }

    public function financial(): View
    {
        $entries = JournalEntry::query()->with('account')->orderByDesc('entry_date')->paginate(25);
        $hasActiveMappings = ChartOfAccount::query()->where('status', 'active')->exists()
            && \Illuminate\Support\Facades\Schema::hasTable('transaction_account_mappings')
            && \Illuminate\Support\Facades\DB::table('transaction_account_mappings')->where('status', 'active')->exists();

        return view('reports.financial', compact('entries', 'hasActiveMappings'));
    }

    private function applyDateFilters($query, array $filters): void
    {
        if (! empty($filters['from'])) $query->whereDate('transaction_date', '>=', $filters['from']);
        if (! empty($filters['to'])) $query->whereDate('transaction_date', '<=', $filters['to']);
    }

    private function fifoMovement(
        $date,
        $createdAt,
        string $reference,
        string $type,
        float $incoming,
        float $outgoing,
        ?float $valueIn,
        ?float $valueOut,
        ?int $layerId,
        ?float $unitCost,
        int $sortOrder,
    ): array {
        return [
            'date' => $date,
            'created_at' => $createdAt?->format('Y-m-d H:i:s.u') ?? '',
            'reference' => $reference,
            'type' => $type,
            'incoming' => $incoming,
            'outgoing' => $outgoing,
            'value_in' => $valueIn !== null ? round($valueIn, 2) : null,
            'value_out' => $valueOut !== null ? round($valueOut, 2) : null,
            'layer_id' => $layerId,
            'unit_cost' => $unitCost,
            'sort_order' => $sortOrder,
        ];
    }
}
