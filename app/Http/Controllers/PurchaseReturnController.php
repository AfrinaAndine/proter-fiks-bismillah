<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseReturnRequest;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\InventoryLayer;
use App\Services\PurchaseReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;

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
            ->with(['supplier', 'details.product', 'returns.details'])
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
                    ];
                })->filter()->values();

                return [
                    'id' => $purchase->getKey(),
                    'label' => $purchase->getKey().' — '.($purchase->supplier?->name ?? 'Supplier'),
                    'supplier' => $purchase->supplier?->name ?? 'Supplier',
                    'date' => $purchase->transaction_date?->format('d/m/Y'),
                    'products' => $products,
                    'gross_subtotal' => (float) $purchase->details->sum('subtotal'),
                    'taxable_base' => max(0, (float) $purchase->details->sum('subtotal') + (float) $purchase->shipping_cost - (float) $purchase->purchase_discount),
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
            "Retur {$return->return_number} berhasil diajukan dan menunggu verifikasi Kepala Admin. PPN 11% dihitung dari DPP nilai retur."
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
