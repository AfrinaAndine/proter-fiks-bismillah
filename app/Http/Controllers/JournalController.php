<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalController extends Controller
{
    /**
     * Jurnal Umum adalah tampilan baca dari baris jurnal yang dibentuk otomatis
     * setelah transaksi disetujui. Tidak ada input jurnal manual di halaman ini.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $query = JournalEntry::query()
            ->with('account')
            ->when($filters['from'] ?? null, fn($q, $from) => $q->whereDate('entry_date', '>=', $from))
            ->when($filters['to'] ?? null, fn($q, $to) => $q->whereDate('entry_date', '<=', $to));

        $totalDebit = (float) (clone $query)->sum('debit');
        $totalCredit = (float) (clone $query)->sum('credit');
        $balanceCheckApplicable = true;
        $isBalanced = abs($totalDebit - $totalCredit) < 0.01;
        $entries = (clone $query)
            ->orderBy('entry_date')
            // Kelompokkan seluruh jurnal berdasarkan nomor transaksi. Dengan
            // begitu jurnal Penjualan + PPN Keluaran berada dekat dengan HPP
            // untuk faktur yang sama, bukan terpisah dalam kelompok source_type.
            ->orderBy('source_id')
            ->orderByRaw('CASE WHEN debit > 0 THEN 0 ELSE 1 END')
            ->orderByRaw("CASE source_type WHEN 'sale_revenue' THEN 0 WHEN 'sale_hpp' THEN 1 ELSE 2 END")
            ->orderBy('source_type')
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        $requiredAccountNames = collect(config('vogile_journal.mappings', []))
            ->flatMap(fn(array $conditions) => collect($conditions)->flatMap(fn(array $mapping) => [
                $mapping['debit'] ?? null,
                $mapping['credit'] ?? null,
                $mapping['tax_debit'] ?? null,
                $mapping['tax_credit'] ?? null,
            ]))
            ->filter()
            ->map(fn(string $alias) => config("vogile_journal.accounts.{$alias}"))
            ->merge(config('vogile_journal.expense_input_accounts', []))
            ->filter()->unique()->values();
        $activeAccountNames = ChartOfAccount::query()
            ->whereIn('name', $requiredAccountNames)
            ->where('status', 'active')->pluck('name');
        $journalConfigurationReady = $requiredAccountNames->isNotEmpty()
            && $requiredAccountNames->diff($activeAccountNames)->isEmpty();

        return view('journals.index', compact(
            'entries',
            'filters',
            'totalDebit',
            'totalCredit',
            'isBalanced',
            'balanceCheckApplicable',
            'journalConfigurationReady'
        ));
    }
}
