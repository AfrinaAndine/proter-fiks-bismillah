<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\Customer;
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
use App\Models\Supplier;
use App\Services\AnomalyDetectionService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Laporan merupakan read-only projection dari transaksi yang tersimpan.
     * Hasil laporan tidak disimpan ke tabel laporan atau snapshot terpisah.
     */
    public function purchases(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'supplier_code' => ['nullable', 'string', 'exists:suppliers,supplier_code'],
        ]);
        $query = Purchase::query()->with('creator')->where('status', 'verified')->orderByDesc('transaction_date');
        $this->applyDateFilters($query, $filters);
        if (! empty($filters['supplier_code'])) {
            $query->where('supplier_code', $filters['supplier_code']);
        }

        return view('reports.purchases', [
            'purchases' => $query->paginate(20)->withQueryString(),
            'total' => (clone $query)->sum('total'),
            'filters' => $filters,
            'suppliers' => Supplier::query()->orderBy('name')->get(['supplier_code', 'name']),
        ]);
    }

    public function sales(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'customer_id' => ['nullable', 'string', 'exists:customers,id'],
        ], [
            // Pesan tanggal memakai bawaan Laravel: "The to field must be a date after or equal to from."
            'customer_id.exists' => 'Pelanggan tidak ada.',
        ]);
        $query = Sale::query()->with('customer', 'creator')->where('status', 'verified')->orderByDesc('transaction_date');
        $this->applyDateFilters($query, $filters);
        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        return view('reports.sales', [
            'sales' => $query->paginate(20)->withQueryString(),
            'total' => (clone $query)->sum('total'),
            'filters' => $filters,
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name']),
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
                        && $item->purchase_invoice_number === $detail->purchaseReturn->purchase_invoice_number);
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
                        'Penjualan',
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
                        'Penjualan',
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

        // Kartu stok tetap harus dapat dibuka untuk setiap Master Barang,
        // termasuk barang yang belum pernah dibeli dan tidak memiliki saldo awal.
        // Baris ini hanya penanda saldo nol untuk tampilan; bukan mutasi transaksi
        // dan tidak membuat layer FIFO maupun menulis data ke database.
        if ($product && $events->isEmpty()) {
            $events->push($this->fifoMovement(
                Carbon::today(),
                null,
                '—',
                'Saldo Awal (Belum Ada Mutasi)',
                0.0,
                0.0,
                0.0,
                0.0,
                null,
                null,
                0,
            ));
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

            // Tampilkan sumber layer yang dipakai/dikembalikan agar alur FIFO dapat ditelusuri.
            $sourceLayer = $event['layer_id'] !== null ? $layersById->get((int) $event['layer_id']) : null;
            $event['fifo_layer_source'] = $sourceLayer
                ? ($sourceLayer->source_type === 'opening'
                    ? 'Saldo Awal'
                    : ($sourceLayer->purchase_invoice_number ?? 'Pembelian'))
                : null;
            $event['fifo_layer_date'] = $sourceLayer?->received_date;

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

    public function payables(Request $request): View
    {
        $filters = $request->validate([
            'supplier_code' => ['nullable', 'string', 'exists:suppliers,supplier_code'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $query = Purchase::query()
            ->with('payments', 'returns')
            ->where('status', 'verified')
            ->where('payment_type', 'credit')
            ->orderByDesc('transaction_date');

        if (! empty($filters['supplier_code'])) {
            $query->where('supplier_code', $filters['supplier_code']);
        }

        $this->applyDateFilters($query, $filters);

        $purchases = $query->get()->map(function (Purchase $purchase) {
            $paid = (float) $purchase->payments
                ->where('status', 'verified')
                ->sum('total');

            $returned = (float) $purchase->returns
                ->where('status', 'verified')
                ->sum('total');

            $purchase->paid_total = $paid;
            $purchase->return_total = $returned;
            $purchase->outstanding = max(
                0,
                (float) $purchase->total - $paid - $returned
            );

            return $purchase;
        });

        return view('reports.payables', [
            'purchases' => $purchases,
            'filters' => $filters,
            'suppliers' => Supplier::query()->orderBy('name')->get(['supplier_code', 'name']),
        ]);
    }

    public function receivables(Request $request): View
    {
        $filters = $request->validate([
            'customer_id' => ['nullable', 'string', 'exists:customers,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $query = Sale::query()
            ->with('customer', 'payments', 'returns')
            ->where('status', 'verified')
            ->where('payment_type', 'credit')
            ->orderByDesc('transaction_date');

        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        $this->applyDateFilters($query, $filters);

        $sales = $query->get()->map(function (Sale $sale) {
            $received = (float) $sale->payments
                ->where('status', 'verified')
                ->sum('total');

            $returned = (float) $sale->returns
                ->where('status', 'verified')
                ->sum('total');

            $sale->received_total = $received;
            $sale->return_total = $returned;
            $sale->outstanding = max(
                0,
                (float) $sale->total - $received - $returned
            );

            return $sale;
        });

        return view('reports.receivables', [
            'sales' => $sales,
            'filters' => $filters,
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function anomalies(AnomalyDetectionService $service): View
    {
        return view('reports.anomalies', $service->detect());
    }

    /**
     * Buku Besar dihitung langsung dari jurnal umum. Saldo awal merupakan
     * akumulasi jurnal sebelum tanggal awal periode; saldo berjalan dihitung
     * dari setiap baris jurnal pada periode yang dipilih.
     */
    public function generalLedger(Request $request): View
    {
        $today = Carbon::today();
        $defaultFrom = $today->copy()->startOfMonth()->toDateString();
        $defaultTo = $today->toDateString();
        $filters = $request->validate([
            'account_code' => ['nullable', 'string', 'exists:chart_of_accounts,code'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $filters['from'] ?? $defaultFrom;
        $to = $filters['to'] ?? $defaultTo;
        $accounts = ChartOfAccount::query()->orderBy('code')->get();
        $selectedCode = $filters['account_code'] ?? null;
        $selectedAccounts = $selectedCode
            ? $accounts->where('code', $selectedCode)->values()
            : $accounts;

        // Satu halaman dapat menampilkan semua akun seperti format kartu Buku Besar
        // pada template, atau satu akun bila filter Akun COA dipilih.
        $ledgerBooks = $selectedAccounts->map(function (ChartOfAccount $account) use ($from, $to) {
            $opening = JournalEntry::query()
                ->where('account_code', $account->code)
                ->whereDate('entry_date', '<', $from)
                ->selectRaw('COALESCE(SUM(debit), 0) as total_debit, COALESCE(SUM(credit), 0) as total_credit')
                ->first();

            $openingTotals = [
                'debit' => round((float) ($opening->total_debit ?? 0), 2),
                'credit' => round((float) ($opening->total_credit ?? 0), 2),
            ];
            $openingBalance = $account->normal_balance === 'credit'
                ? $openingTotals['credit'] - $openingTotals['debit']
                : $openingTotals['debit'] - $openingTotals['credit'];
            $openingDebitDisplay = 0.0;
            $openingCreditDisplay = 0.0;
            if ($openingBalance >= 0) {
                if ($account->normal_balance === 'credit') $openingCreditDisplay = $openingBalance;
                else $openingDebitDisplay = $openingBalance;
            } else {
                if ($account->normal_balance === 'credit') $openingDebitDisplay = abs($openingBalance);
                else $openingCreditDisplay = abs($openingBalance);
            }

            $runningBalance = $openingBalance;
            $periodEntries = JournalEntry::query()
                ->where('account_code', $account->code)
                ->whereDate('entry_date', '>=', $from)
                ->whereDate('entry_date', '<=', $to)
                ->orderBy('entry_date')
                ->orderBy('id')
                ->get();

            // Keterangan Buku Besar menampilkan akun lawan dari jurnal yang
            // memiliki source_type dan source_id yang sama dengan baris akun ini.
            // Jika satu transaksi memiliki beberapa pasangan (misalnya DPP dan PPN),
            // seluruh akun lawannya ditampilkan tanpa duplikasi.
            $counterpartsByEntry = \Illuminate\Support\Facades\DB::table('journal_entries as ledger_entry')
                ->join('journal_entries as contra_entry', function ($join) use ($account): void {
                    $join->on('contra_entry.source_type', '=', 'ledger_entry.source_type')
                        ->on('contra_entry.source_id', '=', 'ledger_entry.source_id')
                        ->on('contra_entry.description', '=', 'ledger_entry.description')
                        ->where('contra_entry.account_code', '<>', $account->code);
                })
                ->join('chart_of_accounts as contra_account', 'contra_account.code', '=', 'contra_entry.account_code')
                ->where('ledger_entry.account_code', $account->code)
                ->whereDate('ledger_entry.entry_date', '>=', $from)
                ->whereDate('ledger_entry.entry_date', '<=', $to)
                ->select([
                    'ledger_entry.id as ledger_entry_id',
                    'contra_account.code as counterpart_code',
                    'contra_account.name as counterpart_name',
                ])
                ->distinct()
                ->get()
                ->groupBy('ledger_entry_id');

            $entries = $periodEntries->map(function (JournalEntry $entry) use ($account, &$runningBalance, $counterpartsByEntry): array {
                $debit = (float) $entry->debit;
                $credit = (float) $entry->credit;
                $movement = $account->normal_balance === 'credit' ? $credit - $debit : $debit - $credit;
                $runningBalance = round($runningBalance + $movement, 2);
                $balanceDebit = 0.0;
                $balanceCredit = 0.0;
                if ($runningBalance >= 0) {
                    if ($account->normal_balance === 'credit') $balanceCredit = $runningBalance;
                    else $balanceDebit = $runningBalance;
                } else {
                    if ($account->normal_balance === 'credit') $balanceDebit = abs($runningBalance);
                    else $balanceCredit = abs($runningBalance);
                }

                $counterparts = $counterpartsByEntry->get($entry->getKey(), collect());
                $counterpartNames = $counterparts->pluck('counterpart_name')->unique()->implode(', ');
                $counterpartCodes = $counterparts->pluck('counterpart_code')->unique()->implode(', ');

                return [
                    'entry' => $entry,
                    'counterpart_names' => $counterpartNames !== '' ? $counterpartNames : '—',
                    'counterpart_codes' => $counterpartCodes !== '' ? $counterpartCodes : '—',
                    'running_balance' => $runningBalance,
                    'balance_position' => $runningBalance >= 0
                        ? ucfirst($account->normal_balance)
                        : ($account->normal_balance === 'debit' ? 'Kredit' : 'Debit'),
                    'balance_debit' => $balanceDebit,
                    'balance_credit' => $balanceCredit,
                ];
            });

            $periodDebit = round((float) $entries->sum(fn (array $row) => (float) $row['entry']->debit), 2);
            $periodCredit = round((float) $entries->sum(fn (array $row) => (float) $row['entry']->credit), 2);
            $closingBalance = round($runningBalance, 2);
            $closingDebit = $entries->last()['balance_debit'] ?? $openingDebitDisplay;
            $closingCredit = $entries->last()['balance_credit'] ?? $openingCreditDisplay;

            return (object) [
                'account' => $account,
                'opening_totals' => $openingTotals,
                'opening_balance' => $openingBalance,
                'opening_debit' => $openingDebitDisplay,
                'opening_credit' => $openingCreditDisplay,
                'entries' => $entries,
                'period_debit' => $periodDebit,
                'period_credit' => $periodCredit,
                'closing_balance' => $closingBalance,
                'closing_debit' => $closingDebit,
                'closing_credit' => $closingCredit,
            ];
        })->filter(function (object $book) use ($selectedCode): bool {
            return $selectedCode !== null
                || abs($book->opening_balance) >= 0.005
                || $book->entries->isNotEmpty();
        })->values();

        // Variabel kompatibilitas dipertahankan untuk pengujian lama ketika satu akun dipilih.
        $firstBook = $selectedCode !== null ? $ledgerBooks->first() : null;
        $account = $firstBook?->account;
        $entries = $firstBook?->entries ?? collect();
        $openingTotals = $firstBook?->opening_totals ?? ['debit' => 0.0, 'credit' => 0.0];
        $openingBalance = $firstBook?->opening_balance ?? 0.0;
        $openingDebitDisplay = $firstBook?->opening_debit ?? 0.0;
        $openingCreditDisplay = $firstBook?->opening_credit ?? 0.0;
        $periodDebit = $firstBook?->period_debit ?? 0.0;
        $periodCredit = $firstBook?->period_credit ?? 0.0;
        $closingBalance = $firstBook?->closing_balance ?? 0.0;

        return view('reports.general-ledger', compact(
            'accounts', 'account', 'entries', 'ledgerBooks', 'filters', 'from', 'to',
            'openingTotals', 'openingBalance', 'openingDebitDisplay', 'openingCreditDisplay',
            'periodDebit', 'periodCredit', 'closingBalance', 'selectedCode'
        ));
    }

    /**
     * Laporan Laba Rugi berasal dari saldo akun Pendapatan, Kontra Pendapatan,
     * dan Beban pada jurnal umum dalam periode yang dipilih.
     */
    public function incomeStatement(Request $request): View
    {
        $today = Carbon::today();
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $from = $filters['from'] ?? $today->copy()->startOfYear()->toDateString();
        $to = $filters['to'] ?? $today->toDateString();
        $accounts = $this->journalAccountBalances($from, $to);

        $revenues = $accounts->where('category', 'Pendapatan')->values();
        $contraRevenues = $accounts->where('category', 'Kontra Pendapatan')->values();
        $expenses = $accounts->where('category', 'Beban')->values();

        $operatingRevenues = $revenues->filter(fn ($row) => $row->account_group === 'Pendapatan Usaha')->values();
        $otherRevenues = $revenues->reject(fn ($row) => $row->account_group === 'Pendapatan Usaha')->values();
        $costOfGoodsSold = $expenses->filter(fn ($row) => $row->account_group === 'Beban Pokok Penjualan')->values();
        $operatingExpenses = $expenses->filter(fn ($row) => $row->account_group === 'Beban Operasional')->values();
        $incomeTaxExpenses = $expenses->filter(fn ($row) => in_array($row->account_group, ['Beban Pajak Penghasilan', 'Pajak Penghasilan'], true))->values();
        $otherExpenses = $expenses->reject(fn ($row) => in_array($row->account_group, ['Beban Pokok Penjualan', 'Beban Operasional', 'Beban Pajak Penghasilan', 'Pajak Penghasilan'], true))->values();

        $totalOperatingRevenue = $this->sumAccountBalances($operatingRevenues);
        $totalContraRevenue = $this->sumAccountBalances($contraRevenues);
        $netSales = round($totalOperatingRevenue - $totalContraRevenue, 2);
        // VOGILE menggunakan persediaan perpetual FIFO. HPP diambil dari jurnal
        // hasil konsumsi layer FIFO, bukan dihitung ulang dengan formula periodik.
        $totalCogs = $this->sumAccountBalances($costOfGoodsSold);
        $grossProfit = round($netSales - $totalCogs, 2);
        $totalOperatingExpenses = $this->sumAccountBalances($operatingExpenses);
        $operatingProfit = round($grossProfit - $totalOperatingExpenses, 2);
        $totalOtherRevenue = $this->sumAccountBalances($otherRevenues);
        $totalOtherExpenses = $this->sumAccountBalances($otherExpenses);
        $profitBeforeTax = round($operatingProfit + $totalOtherRevenue - $totalOtherExpenses, 2);

        // Pajak penghasilan hanya dikurangkan jika terdapat akun pajak dan
        // jurnal pajak yang benar-benar tercatat pada periode laporan.
        // Keberadaan akun COA tanpa jurnal pajak bukan dasar untuk menyebut
        // laba sebagai laba setelah pajak.
        $incomeTaxAccountCodes = ChartOfAccount::query()
            ->whereIn('account_group', ['Beban Pajak Penghasilan', 'Pajak Penghasilan'])
            ->where('category', 'Beban')
            ->pluck('code');
        $incomeTaxAccountExists = $incomeTaxAccountCodes->isNotEmpty();
        $incomeTaxRecorded = $incomeTaxAccountExists
            && JournalEntry::query()->whereIn('account_code', $incomeTaxAccountCodes)
                ->whereDate('entry_date', '>=', $from)
                ->whereDate('entry_date', '<=', $to)
                ->exists();
        $incomeTaxAccountAvailable = $incomeTaxRecorded;
        $totalIncomeTax = $incomeTaxRecorded ? $this->sumAccountBalances($incomeTaxExpenses) : 0.0;
        $netProfit = $incomeTaxRecorded ? round($profitBeforeTax - $totalIncomeTax, 2) : null;

        return view('reports.income-statement', compact(
            'filters', 'from', 'to', 'operatingRevenues', 'contraRevenues', 'costOfGoodsSold',
            'operatingExpenses', 'otherRevenues', 'otherExpenses', 'incomeTaxExpenses', 'totalOperatingRevenue',
            'totalContraRevenue', 'netSales', 'totalCogs', 'grossProfit', 'totalOperatingExpenses',
            'operatingProfit', 'totalOtherRevenue', 'totalOtherExpenses', 'profitBeforeTax',
            'totalIncomeTax', 'incomeTaxAccountAvailable', 'incomeTaxAccountExists', 'netProfit'
        ));
    }

    /**
     * Neraca merupakan posisi saldo akun sampai tanggal laporan. Laba tahun
     * berjalan ditambahkan ke bagian ekuitas sebagai hasil perhitungan query
     * dari 1 Januari sampai tanggal laporan (diasumsikan tahun buku kalender).
     */
    public function balanceSheet(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'as_of' => ['nullable', 'date'],
        ]);
        // Kompatibel dengan tautan lama ?as_of=...: dipakai sebagai tanggal akhir periode.
        $to = $filters['to'] ?? $filters['as_of'] ?? Carbon::today()->toDateString();
        $from = $filters['from'] ?? Carbon::parse($to)->startOfYear()->toDateString();

        // Reset hanya mengosongkan tampilan input; perhitungan Neraca
        // tetap menggunakan periode default jika tanggal tidak dikirim.
        $isReset = $request->boolean('reset');
        $displayFrom = $isReset ? '' : $from;
        $displayTo = $isReset ? '' : $to;

        $openingDate = Carbon::parse($from)->subDay()->toDateString();

        // Neraca komparatif: saldo awal adalah posisi sebelum periode dimulai;
        // saldo akhir adalah posisi kumulatif sampai tanggal akhir periode.
        $openingBalances = $this->journalAccountBalances(null, $openingDate);
        $closingBalances = $this->journalAccountBalances(null, $to);
        $openingByCode = $openingBalances->keyBy('code');
        $balances = $closingBalances->map(function (object $row) use ($openingByCode) {
            $row->opening_balance = (float) ($openingByCode->get($row->code)?->balance ?? 0);
            return $row;
        });

        $assets = $balances->where('category', 'Aset')->values();
        $contraAssets = $balances->where('category', 'Kontra Aset')->values();
        $liabilities = $balances->where('category', 'Liabilitas')->values();
        $equity = $balances->where('category', 'Ekuitas')->values();
        $contraEquity = $balances->where('category', 'Kontra Ekuitas')->values();

        $calculateTotals = function (Collection $rows, string $date): array {
            $assetRows = $rows->where('category', 'Aset');
            $contraAssetRows = $rows->where('category', 'Kontra Aset');
            $liabilityRows = $rows->where('category', 'Liabilitas');
            $equityRows = $rows->where('category', 'Ekuitas');
            $contraEquityRows = $rows->where('category', 'Kontra Ekuitas');

            $totalAssets = round($this->sumAccountBalances($assetRows) - $this->sumAccountBalances($contraAssetRows), 2);
            $totalLiabilities = $this->sumAccountBalances($liabilityRows);
            $equityBeforeProfit = round($this->sumAccountBalances($equityRows) - $this->sumAccountBalances($contraEquityRows), 2);
            $profitFrom = Carbon::parse($date)->startOfYear()->toDateString();
            $profit = $this->calculateProfitAndLoss($profitFrom, $date);
            $currentProfit = $profit['net_profit'];
            $totalEquity = round($equityBeforeProfit + $currentProfit, 2);

            return [
                'total_assets' => $totalAssets,
                'total_liabilities' => $totalLiabilities,
                'current_profit' => $currentProfit,
                'current_profit_is_before_tax' => ! ($profit['tax_recorded'] ?? false),
                'total_equity' => $totalEquity,
                'total_liabilities_and_equity' => round($totalLiabilities + $totalEquity, 2),
            ];
        };

        $openingTotals = $calculateTotals($openingBalances, $openingDate);
        $closingTotals = $calculateTotals($closingBalances, $to);
        $totalAssetsBeforeContra = $this->sumAccountBalances($assets);
        $totalContraAssets = $this->sumAccountBalances($contraAssets);
        $totalAssets = $closingTotals['total_assets'];
        $totalLiabilities = $closingTotals['total_liabilities'];
        $totalEquityBeforeContra = $this->sumAccountBalances($equity);
        $totalContraEquity = $this->sumAccountBalances($contraEquity);
        $totalEquityBeforeCurrentProfit = round($totalEquityBeforeContra - $totalContraEquity, 2);
        $currentYearProfit = $closingTotals['current_profit'];
        $currentYearProfitIsBeforeTax = $closingTotals['current_profit_is_before_tax'];
        $totalEquity = $closingTotals['total_equity'];
        $totalLiabilitiesAndEquity = $closingTotals['total_liabilities_and_equity'];
        $difference = round($totalAssets - $totalLiabilitiesAndEquity, 2);
        $isBalanced = abs($difference) < 0.01;

        $openingDifference = round($openingTotals['total_assets'] - $openingTotals['total_liabilities_and_equity'], 2);
        $openingIsBalanced = abs($openingDifference) < 0.01;

        // Rekonsiliasi FIFO ditampilkan untuk posisi akhir periode.
        $inventoryAccount = ChartOfAccount::query()->where('name', 'Persediaan Barang Dagang')->first();
        $inventoryControlBalance = $inventoryAccount
            ? (float) ($closingBalances->firstWhere('code', $inventoryAccount->code)?->balance ?? 0)
            : 0.0;
        $fifoInventoryValue = (float) InventoryLayer::query()
            ->selectRaw('COALESCE(SUM(remaining_quantity * COALESCE(unit_cost, 0)), 0) as total_value')
            ->value('total_value');
        $inventoryDifference = round($fifoInventoryValue - $inventoryControlBalance, 2);
        $inventoryReconciled = $inventoryAccount !== null && abs($inventoryDifference) < 0.01;

        // Periksa aktivitas jurnal khusus di dalam periode yang dipilih.
        // Jangan memakai pemeriksaan sampai tanggal akhir saja, karena saldo
        // periode sebelumnya tetap dibawa ke Neraca meskipun periode ini kosong.
        $hasJournalInPeriod = JournalEntry::query()
            ->whereDate('entry_date', '>=', $from)
            ->whereDate('entry_date', '<=', $to)
            ->exists();

        $lastJournalBeforePeriod = JournalEntry::query()
            ->whereDate('entry_date', '<=', $openingDate)
            ->max('entry_date');

        return view('reports.balance-sheet', compact(
            'filters', 'from', 'to', 'displayFrom', 'displayTo', 'openingDate',
            'hasJournalInPeriod', 'lastJournalBeforePeriod',
            'assets', 'contraAssets', 'liabilities', 'equity', 'contraEquity',
            'totalAssetsBeforeContra', 'totalContraAssets', 'totalAssets', 'totalLiabilities',
            'totalEquityBeforeContra', 'totalContraEquity', 'totalEquityBeforeCurrentProfit',
            'currentYearProfit', 'currentYearProfitIsBeforeTax', 'totalEquity', 'totalLiabilitiesAndEquity',
            'difference', 'isBalanced', 'openingTotals', 'openingDifference', 'openingIsBalanced',
            'inventoryControlBalance', 'fifoInventoryValue', 'inventoryDifference', 'inventoryReconciled'
        ));
    }

    /** Menghitung saldo natural setiap akun langsung dari journal_entries. */
    private function journalAccountBalances(?string $from, string $to): Collection
    {
        $totals = JournalEntry::query()
            ->select('account_code')
            ->selectRaw('COALESCE(SUM(debit), 0) as total_debit')
            ->selectRaw('COALESCE(SUM(credit), 0) as total_credit')
            ->whereDate('entry_date', '<=', $to)
            ->when($from, fn ($query) => $query->whereDate('entry_date', '>=', $from))
            ->groupBy('account_code')
            ->get()
            ->keyBy('account_code');

        return ChartOfAccount::query()->orderBy('code')->get()->map(function (ChartOfAccount $account) use ($totals): object {
            $total = $totals->get($account->code);
            $debit = round((float) ($total->total_debit ?? 0), 2);
            $credit = round((float) ($total->total_credit ?? 0), 2);
            $balance = $account->normal_balance === 'credit' ? $credit - $debit : $debit - $credit;

            return (object) [
                'code' => $account->code,
                'name' => $account->name,
                'category' => $account->category,
                'account_group' => $account->account_group,
                'normal_balance' => $account->normal_balance,
                'total_debit' => $debit,
                'total_credit' => $credit,
                'balance' => round($balance, 2),
            ];
        })->filter(fn (object $row) => abs($row->total_debit) >= 0.005 || abs($row->total_credit) >= 0.005)->values();
    }

    private function calculateProfitAndLoss(string $from, string $to): array
    {
        $accounts = $this->journalAccountBalances($from, $to);
        $revenues = $accounts->where('category', 'Pendapatan');
        $contraRevenues = $accounts->where('category', 'Kontra Pendapatan');
        $expenses = $accounts->where('category', 'Beban');

        $operatingRevenue = $this->sumAccountBalances($revenues->where('account_group', 'Pendapatan Usaha'));
        $otherRevenue = $this->sumAccountBalances($revenues->reject(fn ($row) => $row->account_group === 'Pendapatan Usaha'));
        $contraRevenue = $this->sumAccountBalances($contraRevenues);
        $cogs = $this->sumAccountBalances($expenses->where('account_group', 'Beban Pokok Penjualan'));
        $operatingExpense = $this->sumAccountBalances($expenses->where('account_group', 'Beban Operasional'));
        $taxGroupNames = ['Beban Pajak Penghasilan', 'Pajak Penghasilan'];
        $otherExpense = $this->sumAccountBalances($expenses->reject(fn ($row) => in_array($row->account_group, array_merge(['Beban Pokok Penjualan', 'Beban Operasional'], $taxGroupNames), true)));
        $netSales = round($operatingRevenue - $contraRevenue, 2);
        $grossProfit = round($netSales - $cogs, 2);
        $operatingProfit = round($grossProfit - $operatingExpense, 2);
        $profitBeforeTax = round($operatingProfit + $otherRevenue - $otherExpense, 2);

        $taxAccountCodes = ChartOfAccount::query()
            ->whereIn('account_group', $taxGroupNames)
            ->where('category', 'Beban')
            ->pluck('code');
        $taxRecorded = $taxAccountCodes->isNotEmpty()
            && JournalEntry::query()->whereIn('account_code', $taxAccountCodes)
                ->whereDate('entry_date', '>=', $from)
                ->whereDate('entry_date', '<=', $to)
                ->exists();
        $taxAccounts = $accounts->whereIn('account_group', $taxGroupNames);
        $incomeTax = $taxRecorded ? $this->sumAccountBalances($taxAccounts) : 0.0;
        $currentProfit = $taxRecorded ? round($profitBeforeTax - $incomeTax, 2) : $profitBeforeTax;

        return ['net_profit' => $currentProfit, 'profit_before_tax' => $profitBeforeTax, 'tax_recorded' => $taxRecorded];
    }

    private function sumAccountBalances(Collection $accounts): float
    {
        return round((float) $accounts->sum('balance'), 2);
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