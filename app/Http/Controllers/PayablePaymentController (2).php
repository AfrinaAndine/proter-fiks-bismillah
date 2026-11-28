<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePayablePaymentRequest;
use App\Models\PayablePayment;
use App\Models\Purchase;
use App\Services\PayablePaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PayablePaymentController extends Controller
{
    public function index(): View { return view('payable-payments.index', ['payments' => PayablePayment::with('purchase', 'creator')->latest()->paginate(15)]); }
    public function create(): View
    {
        $purchases = Purchase::query()
            ->with(['payments', 'returns'])
            ->where('status', 'verified')
            ->where('payment_type', 'credit')
            ->orderByDesc('transaction_date')
            ->get()
            ->map(function (Purchase $purchase) {
                $reservedPayments = (float) $purchase->payments->whereIn('status', ['pending', 'verified'])->sum('total');
                $reservedReturns = (float) $purchase->returns->whereIn('status', ['pending', 'verified'])->sum('total');
                $purchase->outstanding = max(0, (float) $purchase->total - $reservedPayments - $reservedReturns);
                return $purchase;
            })
            ->filter(fn (Purchase $purchase) => $purchase->outstanding > 0)
            ->values();

        return view('payable-payments.create', compact('purchases'));
    }
    public function store(StorePayablePaymentRequest $request, PayablePaymentService $service): RedirectResponse
    {
        $payment = $service->prosesPembayaran($request->validated(), $request->user());
        return redirect()->route('payable-payments.index')->with('status', "Pembayaran {$payment->payment_number} berhasil diajukan.");
    }
}
