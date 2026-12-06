<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaxTransactionRequest;
use App\Models\TaxTransaction;
use App\Services\TaxTransactionService;
use App\Services\VerificationService;
use App\Support\TaxTransactionSchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaxTransactionController extends Controller
{
    public function index(): View
    {
        return view('tax-transactions.index', [
            'transactions' => TaxTransaction::with('creator', 'reviewer', 'debitAccount', 'creditAccount', 'prepaidAccount')->latest('transaction_date')->latest('created_at')->paginate(20),
        ]);
    }

    public function create(Request $request, TaxTransactionService $service): View
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:'.implode(',', array_keys(TaxTransaction::TYPES))],
            'tax_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);
        // Akun PPh 25 Dibayar di Muka & Beban Pajak Penghasilan dibuat otomatis bila belum ada.
        TaxTransactionSchema::ensureTaxAccounts();
        $type = $validated['type'] ?? TaxTransaction::TYPE_PPH25;
        $year = (int) ($validated['tax_year'] ?? now()->year);
        $suggestedAmount = $service->suggestedAmount($year);
        $pph25Paid = $service->pph25Paid($year);

        return view('tax-transactions.create', [
            'type' => $type,
            'types' => TaxTransaction::TYPES,
            'year' => $year,
            'rate' => $service->rate(),
            'profitBeforeTax' => $service->profitBeforeTax($year),
            'suggestedAmount' => $suggestedAmount,
            'pph25Paid' => $pph25Paid,
            'pph25Pending' => $service->pph25PendingCount($year),
            'pph29Amount' => round(max($suggestedAmount - $pph25Paid, 0), 2),
            'settlements' => TaxTransaction::SETTLEMENTS,
            'expenseAccounts' => $service->expenseAccounts(),
            'prepaidAccounts' => $service->prepaidAccounts(),
        ]);
    }

    public function store(StoreTaxTransactionRequest $request, TaxTransactionService $service): RedirectResponse
    {
        $tax = $service->create($request->validated(), $request->user());

        return redirect()->route('tax-transactions.index')
            ->with('status', "{$tax->typeLabel()} {$tax->getKey()} berhasil diajukan untuk verifikasi Owner.");
    }

    public function verify(TaxTransaction $taxTransaction, VerificationService $service): RedirectResponse
    {
        $service->verifikasiPajak($taxTransaction, request()->user());

        return redirect()->route('tax-transactions.index')
            ->with('status', "Transaksi pajak {$taxTransaction->getKey()} berhasil diverifikasi dan dicatat ke jurnal umum.");
    }

    public function reject(Request $request, TaxTransaction $taxTransaction, VerificationService $service): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:1000']])['reason'];
        $service->reject($taxTransaction, $request->user(), $reason);

        return redirect()->route('tax-transactions.index')->with('status', "Transaksi pajak {$taxTransaction->getKey()} ditolak.");
    }
}
