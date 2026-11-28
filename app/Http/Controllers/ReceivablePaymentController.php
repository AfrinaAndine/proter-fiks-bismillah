<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReceivablePaymentRequest;
use App\Models\ReceivablePayment;
use App\Models\Sale;
use App\Services\ReceivablePaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReceivablePaymentController extends Controller
{
    public function index(): View
    {
        return view('receivable-payments.index', [
            'payments' => ReceivablePayment::with('sale.customer', 'creator')->latest('created_at')->paginate(20),
            'viewMode' => 'payments',
        ]);
    }

    public function verificationIndex(): View
    {
        return view('receivable-payments.index', [
            'payments' => ReceivablePayment::with('sale.customer', 'creator')
                ->where('status', 'pending')
                ->latest('created_at')
                ->paginate(20),
            'viewMode' => 'verification',
        ]);
    }
    public function show(ReceivablePayment $receivablePayment): View
    {
        $payment = $receivablePayment->load([
            'sale.customer',
            'sale.details.product',
            'creator',
            'reviewer',
        ]);
        $sale = $payment->sale;

        $otherPayments = (float) $sale->payments()
            ->where('payment_number', '<>', $payment->payment_number)
            ->whereIn('status', ['pending', 'verified'])
            ->sum('total');
        $reservedReturns = (float) $sale->returns()
            ->whereIn('status', ['pending', 'verified'])
            ->sum('total');
        $balanceBeforePayment = max(0, (float) $sale->total - $otherPayments - $reservedReturns);
        $balanceAfterPayment = max(0, $balanceBeforePayment - (float) $payment->total);

        return view('receivable-payments.show', compact(
            'payment', 'sale', 'otherPayments', 'reservedReturns',
            'balanceBeforePayment', 'balanceAfterPayment'
        ));
    }

    public function create(): View
    {
        $sales = Sale::query()
            ->with(['customer', 'payments', 'returns'])
            ->where('status', 'verified')
            ->where('payment_type', 'credit')
            ->latest('transaction_date')
            ->get()
            ->map(function (Sale $sale) {
                $reservedPayments = (float) $sale->payments->whereIn('status', ['pending', 'verified'])->sum('total');
                $reservedReturns = (float) $sale->returns->whereIn('status', ['pending', 'verified'])->sum('total');
                $sale->outstanding = max(0, (float) $sale->total - $reservedPayments - $reservedReturns);
                return $sale;
            })
            ->filter(fn (Sale $sale) => $sale->outstanding > 0)
            ->values();

        return view('receivable-payments.create', compact('sales'));
    }
    public function store(StoreReceivablePaymentRequest $request, ReceivablePaymentService $service): RedirectResponse
    {
        $payment = $service->prosesPembayaran($request->validated(), $request->user());
        return redirect()->route('receivable-payments.index')->with('status', "Pembayaran piutang {$payment->payment_number} berhasil diajukan untuk verifikasi.");
    }
}
