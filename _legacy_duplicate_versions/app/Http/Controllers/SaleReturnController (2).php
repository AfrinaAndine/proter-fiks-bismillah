<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleReturnRequest;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Product;
use App\Services\SaleReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SaleReturnController extends Controller
{
    public function index(): View { return view('sale-returns.index', ['returns' => SaleReturn::with('sale.customer', 'creator')->latest()->paginate(15)]); }
    public function create(): View { return view('sale-returns.create', ['sales' => Sale::with('details.product')->where('status', 'verified')->latest('transaction_date')->get(), 'products' => Product::orderBy('name')->get()]); }
    public function store(StoreSaleReturnRequest $request, SaleReturnService $service): RedirectResponse
    {
        $return = $service->tambahRetur($request->validated(), $request->user());
        return redirect()->route('sale-returns.index')->with('status', "Retur {$return->return_number} berhasil diajukan.");
    }
}
