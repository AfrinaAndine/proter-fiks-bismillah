<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseOrderRequest;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\PurchaseOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(): View { return view('purchase-orders.index', ['orders' => PurchaseOrder::with('supplier', 'creator')->latest()->paginate(15)]); }
    public function create(): View { return view('purchase-orders.create', ['suppliers' => Supplier::orderBy('name')->get(), 'products' => Product::orderBy('name')->get()]); }
    public function store(StorePurchaseOrderRequest $request, PurchaseOrderService $service): RedirectResponse
    {
        $order = $service->create($request->validated(), $request->user());
        return redirect()->route('purchase-orders.show', $order)->with('status', 'Purchase Order berhasil dibuat.');
    }
    public function show(PurchaseOrder $purchaseOrder): View { return view('purchase-orders.show', ['order' => $purchaseOrder->load('supplier', 'details.product', 'creator')]); }
}
