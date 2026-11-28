<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleReturnRequest;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\InventoryLayerConsumption;
use App\Services\SaleReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SaleReturnController extends Controller
{
    public function index(): View
    {
        return view('sale-returns.index', [
            'returns' => SaleReturn::with('sale.customer', 'creator', 'reviewer', 'details.product')->latest()->paginate(15),
        ]);
    }

    public function show(SaleReturn $saleReturn): View
    {
        $saleReturn->load([
            'sale.customer',
            'sale.creator.employee',
            'details.product',
            'creator.employee',
        ]);

        return view('sale-returns.show', ['saleReturn' => $saleReturn]);
    }

    public function create(): View
    {
        $availableSales = Sale::query()
            ->with(['customer', 'details.product', 'returns.details'])
            ->where('status', 'verified')
            ->latest('transaction_date')
            ->get()
            ->map(function (Sale $sale): array {
                $previousReturns = $sale->returns->whereIn('status', ['pending', 'verified']);
                $returned = $previousReturns
                    ->flatMap(fn ($return) => $return->details)
                    ->groupBy('product_code')
                    ->map(fn ($rows) => (float) $rows->sum('quantity'));
                $pendingReturned = $previousReturns
                    ->where('status', 'pending')
                    ->flatMap(fn ($return) => $return->details)
                    ->groupBy('product_code')
                    ->map(fn ($rows) => (float) $rows->sum('quantity'));

                $products = $sale->details->map(function ($detail) use ($returned, $pendingReturned): ?array {
                    $soldRemaining = max(0, (float) $detail->quantity - (float) $returned->get($detail->product_code, 0));
                    $fifoRemaining = (float) InventoryLayerConsumption::query()
                        ->where('sale_detail_id', $detail->getKey())
                        ->selectRaw('COALESCE(SUM(quantity - returned_quantity), 0) AS remaining_quantity')
                        ->value('remaining_quantity');
                    $fifoAvailable = max(0, $fifoRemaining - (float) $pendingReturned->get($detail->product_code, 0));
                    $remaining = round(min($soldRemaining, $fifoAvailable), 2);

                    if ($remaining <= 0) {
                        return null;
                    }

                    return [
                        'code' => $detail->product_code,
                        'name' => $detail->product?->name ?? $detail->product_code,
                        'unit' => $detail->product?->unit,
                        'available_quantity' => $remaining,
                        'unit_price' => (float) $detail->unit_price,
                    ];
                })->filter()->values();

                return [
                    'id' => $sale->getKey(),
                    'label' => $sale->getKey().' — '.($sale->customer?->name ?? 'Pelanggan'),
                    'customer' => $sale->customer?->name ?? 'Pelanggan',
                    'date' => $sale->transaction_date?->format('d/m/Y'),
                    'products' => $products,
                    'gross_subtotal' => (float) $sale->details->sum('subtotal'),
                    'taxable_base' => max(0, (float) $sale->details->sum('subtotal') - (float) ($sale->sales_discount ?? 0)),
                ];
            })
            ->filter(fn (array $sale) => $sale['products']->isNotEmpty())
            ->values();

        return view('sale-returns.create', compact('availableSales'));
    }

    public function store(StoreSaleReturnRequest $request, SaleReturnService $service): RedirectResponse
    {
        $return = $service->tambahRetur($request->validated(), $request->user());

        return redirect()->route('sale-returns.show', $return)->with(
            'status',
            "Retur {$return->return_number} berhasil dicatat. Form retur siap dicetak; stok FIFO dan jurnal umum langsung diperbarui."
        );
    }
}
