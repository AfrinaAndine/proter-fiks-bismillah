<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseReturnRequest;
use App\Models\InventoryLayer;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Services\PurchaseReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PurchaseReturnController extends Controller
{
    public function index(): View
    {
        return view('purchase-returns.index', [
            'returns' => PurchaseReturn::with('purchase', 'creator')->latest()->paginate(15),
        ]);
    }

    public function create(): View
    {
        $availablePurchases = Purchase::query()
            ->with(['supplier', 'details.product', 'details.tax', 'returns.details'])
            ->where('status', 'verified')
            ->latest('transaction_date')
            ->get()
            ->map(function (Purchase $purchase): array {
                $previousReturns = $purchase->returns->whereIn('status', ['pending', 'verified']);
                $returned = $previousReturns
                    ->flatMap(fn ($return) => $return->details)
                    ->groupBy('product_code')
                    ->map(fn ($rows) => (float) $rows->sum('quantity'));
                $pendingReturned = $previousReturns
                    ->where('status', 'pending')
                    ->flatMap(fn ($return) => $return->details)
                    ->groupBy('product_code')
                    ->map(fn ($rows) => (float) $rows->sum('quantity'));

                $products = $purchase->details->map(function ($detail) use ($purchase, $returned, $pendingReturned): ?array {
                    $purchasedRemaining = max(0, (float) $detail->quantity - (float) $returned->get($detail->product_code, 0));
                    $fifoRemaining = (float) InventoryLayer::query()
                        ->where('purchase_invoice_number', $purchase->getKey())
                        ->where('product_code', $detail->product_code)
                        ->sum('remaining_quantity');
                    $fifoAvailable = max(0, $fifoRemaining - (float) $pendingReturned->get($detail->product_code, 0));
                    $remaining = round(min($purchasedRemaining, $fifoAvailable), 2);

                    if ($remaining <= 0) {
                        return null;
                    }

                    return [
                        'code' => $detail->product_code,
                        'name' => $detail->product?->name ?? $detail->product_code,
                        'unit' => $detail->product?->unit,
                        'available_quantity' => $remaining,
                        'unit_price' => (float) $detail->unit_price,
                        'tax_rate' => (float) ($detail->tax_rate ?? 0),
                        'tax_id' => $detail->tax_id,
                        'tax_name' => $detail->tax?->name ?? ((float) $detail->tax_rate > 0 ? 'PPN '.$detail->tax_rate.'%' : 'Non-PPN'),
                        'is_taxable' => (float) ($detail->tax_rate ?? 0) > 0,
                    ];
                })->filter()->values();

                $grossSubtotal = (float) $purchase->details->sum('subtotal');
                $netSubtotal = max(0, $grossSubtotal + (float) $purchase->shipping_cost - (float) $purchase->purchase_discount);

                return [
                    'id' => $purchase->getKey(),
                    'label' => $purchase->getKey().' — '.($purchase->supplier?->name ?? 'Supplier'),
                    'supplier' => $purchase->supplier?->name ?? 'Supplier',
                    'date' => $purchase->transaction_date?->format('d/m/Y'),
                    'products' => $products,
                    'gross_subtotal' => $grossSubtotal,
                    'net_subtotal' => $netSubtotal,
                ];
            })
            ->filter(fn (array $purchase) => $purchase['products']->isNotEmpty())
            ->values();

        return view('purchase-returns.create', compact('availablePurchases'));
    }

    public function store(StorePurchaseReturnRequest $request, PurchaseReturnService $service): RedirectResponse
    {
        $return = $service->tambahRetur($request->validated(), $request->user());

        return redirect()->route('purchase-returns.index')->with(
            'status',
            "Retur {$return->return_number} berhasil diajukan dan menunggu verifikasi Kepala Admin. PPN dihitung menggunakan tarif masing-masing barang yang diretur."
        );
    }

    public function previewDocument(PurchaseReturn $purchaseReturn)
    {
        abort_unless($purchaseReturn->return_invoice_path, 404, 'Faktur retur pembelian belum diunggah.');
        abort_unless(Storage::disk('local')->exists($purchaseReturn->return_invoice_path), 404, 'File faktur retur tidak ditemukan.');

        $viewName = $purchaseReturn->return_invoice_original_name ?: basename($purchaseReturn->return_invoice_path);
        $mimeType = Storage::disk('local')->mimeType($purchaseReturn->return_invoice_path) ?: 'application/octet-stream';

        return Storage::disk('local')->response(
            $purchaseReturn->return_invoice_path,
            $viewName,
            ['Content-Type' => $mimeType, 'X-Content-Type-Options' => 'nosniff'],
            'inline'
        );
    }
}
