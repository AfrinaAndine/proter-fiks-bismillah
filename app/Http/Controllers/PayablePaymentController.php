<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePayablePaymentRequest;
use App\Models\ChartOfAccount;
use App\Models\PayablePayment;
use App\Models\Purchase;
use App\Services\PayablePaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PayablePaymentController extends Controller
{
    public function index(): View
    {
        return view('payable-payments.index', [
            'payments' => PayablePayment::with('purchase.supplier', 'creator')->latest('created_at')->paginate(15),
            'viewMode' => 'payments',
        ]);
    }

    public function verificationIndex(): View
    {
        return view('payable-payments.index', [
            'payments' => PayablePayment::with('purchase.supplier', 'creator')
                ->where('status', 'pending')
                ->latest()
                ->paginate(15),
            'viewMode' => 'verification',
        ]);
    }

    public function show(PayablePayment $payablePayment): View
    {
        $payment = $payablePayment->load([
            'purchase.supplier',
            'purchase.details.product',
            'creator',
            'reviewer',
        ]);
        $purchase = $payment->purchase;

        $otherPayments = (float) $purchase->payments()
            ->where('payment_number', '<>', $payment->payment_number)
            ->whereIn('status', ['pending', 'verified'])
            ->sum('total');
        $reservedReturns = (float) $purchase->returns()
            ->whereIn('status', ['pending', 'verified'])
            ->sum('total');
        $balanceBeforePayment = max(0, (float) $purchase->total - $otherPayments - $reservedReturns);
        $balanceAfterPayment = max(0, $balanceBeforePayment - (float) $payment->total);

        return view('payable-payments.show', compact(
            'payment', 'purchase', 'otherPayments', 'reservedReturns',
            'balanceBeforePayment', 'balanceAfterPayment'
        ));
    }

    public function create(): View
    {
        $purchases = Purchase::query()
            ->with(['supplier', 'payments', 'returns'])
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

        $configuredMethods = config('vogile_journal.mappings.payable_payment', []);
        $accountNames = collect($configuredMethods)
            ->pluck('credit')
            ->filter()
            ->map(fn (string $alias) => config("vogile_journal.accounts.{$alias}"))
            ->filter()
            ->unique()
            ->values();
        $accounts = ChartOfAccount::query()
            ->whereIn('name', $accountNames)
            ->where('status', 'active')
            ->get()
            ->keyBy('name');

        $paymentMethods = collect($configuredMethods)
            ->map(function (array $mapping, string $method) use ($accounts) {
                $accountName = config('vogile_journal.accounts.'.($mapping['credit'] ?? ''));
                $account = $accounts->get($accountName);
                if (! $account) {
                    return null;
                }

                return (object) [
                    'condition_key' => $method,
                    'account_code' => $account->code,
                    'account_name' => $account->name,
                ];
            })
            ->filter()
            ->values();

        return view('payable-payments.create', compact('purchases', 'paymentMethods'));
    }

    public function store(StorePayablePaymentRequest $request, PayablePaymentService $service): RedirectResponse
    {
        $payment = $service->prosesPembayaran($request->validated(), $request->user());

        return redirect()->route('payable-payments.index')->with('status', "Pembayaran hutang {$payment->payment_number} berhasil diajukan untuk verifikasi.");
    }
}
