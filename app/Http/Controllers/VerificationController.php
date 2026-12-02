<?php

namespace App\Http\Controllers;

use App\Models\PayablePayment;
use App\Models\Purchase;
use App\Models\ReceivablePayment;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\OperationalExpense;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function purchase(Purchase $purchase, VerificationService $service): RedirectResponse { $service->verifikasiPembelian($purchase, request()->user()); return back()->with('status', 'Pembelian berhasil disetujui.'); }
    public function purchaseReturn(PurchaseReturn $purchaseReturn, VerificationService $service): RedirectResponse { $service->verifikasiReturPembelian($purchaseReturn, request()->user()); return back()->with('status', 'Retur pembelian berhasil disetujui.'); }
    public function sale(Sale $sale, VerificationService $service): RedirectResponse { $service->verifikasiPenjualan($sale, request()->user()); return back()->with('status', 'Penjualan berhasil disetujui.'); }
    public function payablePayment(PayablePayment $payablePayment, VerificationService $service): RedirectResponse { $service->verifikasiPembayaranHutang($payablePayment, request()->user()); return back()->with('status', 'Pembayaran utang berhasil disetujui.'); }
    public function receivablePayment(ReceivablePayment $receivablePayment, VerificationService $service): RedirectResponse
    {
        $service->verifikasiPembayaranPiutang($receivablePayment, request()->user());
        return redirect()->route('receivable-payments.verification-index')->with('status', 'Pembayaran piutang berhasil disetujui.');
    }
    public function expense(OperationalExpense $expense, VerificationService $service): RedirectResponse
    {
        $service->verifikasiBeban($expense, request()->user());
        return redirect()->route('expenses.index')->with('status', "Beban operasional {$expense->getKey()} berhasil diverifikasi dan dicatat ke jurnal umum.");
    }
    public function rejectPurchase(Request $request, Purchase $purchase, VerificationService $service): RedirectResponse { $service->reject($purchase, $request->user(), $request->validate(['reason' => ['required', 'string', 'max:1000']])['reason']); return back()->with('status', 'Pembelian ditolak.'); }
    public function rejectPurchaseReturn(Request $request, PurchaseReturn $purchaseReturn, VerificationService $service): RedirectResponse { $service->reject($purchaseReturn, $request->user(), $request->validate(['reason' => ['required', 'string', 'max:1000']])['reason']); return back()->with('status', 'Retur pembelian ditolak.'); }
    public function rejectSale(Request $request, Sale $sale, VerificationService $service): RedirectResponse { $service->reject($sale, $request->user(), $request->validate(['reason' => ['required', 'string', 'max:1000']])['reason']); return back()->with('status', 'Penjualan ditolak.'); }
    public function rejectPayablePayment(Request $request, PayablePayment $payablePayment, VerificationService $service): RedirectResponse { $service->reject($payablePayment, $request->user(), $request->validate(['reason' => ['required', 'string', 'max:1000']])['reason']); return back()->with('status', 'Pembayaran utang ditolak.'); }
    public function rejectReceivablePayment(Request $request, ReceivablePayment $receivablePayment, VerificationService $service): RedirectResponse
    {
        $service->reject($receivablePayment, $request->user(), $request->validate(['reason' => ['required', 'string', 'max:1000']])['reason']);
        return redirect()->route('receivable-payments.verification-index')->with('status', 'Pembayaran piutang ditolak.');
    }
}
