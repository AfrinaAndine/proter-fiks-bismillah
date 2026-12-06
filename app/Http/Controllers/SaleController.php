<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(): View
    {
        return view('sales.index', [
            'sales' => Sale::with('customer', 'creator.employee')
                ->latest()
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('sales.create', [
            'customers' => Customer::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(),
        ]);
    }

    public function store(StoreSaleRequest $request, SaleService $service): RedirectResponse
    {
        $sale = $service->prosesPenjualan($request->validated(), $request->user());

        return redirect()
            ->route('sales.show', $sale)
            ->with('status', 'Penjualan berhasil diajukan dan menunggu verifikasi.');
    }

    public function show(Sale $sale): View
    {
        return view('sales.show', [
            'sale' => $sale->load(
                'customer',
                'details.product',
                'creator.employee',
                'reviewer'
            ),
        ]);
    }
}
