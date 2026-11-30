<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Tax;
use App\Services\PurchaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage;

class PurchaseController extends Controller
{
    public function index(): View
    {
        return view('purchases.index', ['purchases' => Purchase::with(['creator', 'supplier'])->latest()->paginate(15)]);
    }

    public function create(): View
    {
        return view('purchases.create', [
            'products' => Product::query()->with('tax')->orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'taxes' => Tax::query()->where('is_active', true)->orderBy('rate')->orderBy('name')->get(),
        ]);
    }

    public function store(StorePurchaseRequest $request, PurchaseService $service): RedirectResponse
    {
        $service->prosesPembelian($request->validated(), $request->user());
        return redirect()->route('purchases.index')->with('status', 'Pembelian berhasil diajukan dan menunggu verifikasi.');
    }

    /** Tampilkan dokumen struk/faktur pembelian secara inline untuk pemeriksaan Kepala Admin. */
    public function previewReceipt(Purchase $purchase)
    {
        abort_unless($purchase->receipt_path, 404, 'Dokumen struk belum diunggah.');
        abort_unless(Storage::disk('local')->exists($purchase->receipt_path), 404, 'File dokumen tidak ditemukan.');

        $viewName = $purchase->receipt_original_name ?: basename($purchase->receipt_path);
        $mimeType = Storage::disk('local')->mimeType($purchase->receipt_path) ?: 'application/octet-stream';

        return Storage::disk('local')->response(
            $purchase->receipt_path,
            $viewName,
            ['Content-Type' => $mimeType, 'X-Content-Type-Options' => 'nosniff'],
            'inline'
        );
    }
}
