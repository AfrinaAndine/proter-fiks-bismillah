<?php

namespace App\Http\Controllers;

use App\Models\PayablePayment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\ReceivablePayment;
use App\Models\Sale;
use App\Models\SaleReturn;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = request()->user();

        $canViewSales = $user->can('reports.sales.view');
        $canViewPurchases = $user->can('reports.purchase.view');
        $canViewStock = $user->can('reports.stock-card.view');

        $pendingCount = 0;
        $canViewPending = false;

        if ($user->can('purchases.verify')) {
            $pendingCount += Purchase::where('status', 'pending')->count()
                + PurchaseReturn::where('status', 'pending')->count();
            $canViewPending = true;
        }

        if ($user->can('sales.verify')) {
            $pendingCount += Sale::where('status', 'pending')->count();
            $canViewPending = true;
        }

        if ($user->can('purchase-returns.verify')) {
            $canViewPending = true;
        }

        if ($user->can('payable-payments.verify')) {
            $pendingCount += PayablePayment::where('status', 'pending')->count();
            $canViewPending = true;
        }

        if ($user->can('receivable-payments.verify')) {
            $pendingCount += ReceivablePayment::where('status', 'pending')->count();
            $canViewPending = true;
        }


        return view('dashboard', [
            'canViewSales' => $canViewSales,
            'canViewPurchases' => $canViewPurchases,
            'canViewStock' => $canViewStock,
            'canViewPending' => $canViewPending,
            'verifiedSales' => $canViewSales ? Sale::where('status', 'verified')->sum('total') : null,
            'salesReturns' => $canViewSales ? SaleReturn::where('status', 'verified')->sum('total') : null,
            'verifiedPurchases' => $canViewPurchases ? Purchase::where('status', 'verified')->sum('total') : null,
            'pendingCount' => $pendingCount,
            'products' => $canViewStock
                ? Product::orderBy('stock_quantity')->limit(5)->get()
                : collect(),
        ]);
    }
}
