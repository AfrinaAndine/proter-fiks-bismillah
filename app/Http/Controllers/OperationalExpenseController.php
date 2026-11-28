<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOperationalExpenseRequest;
use App\Models\ChartOfAccount;
use App\Models\OperationalExpense;
use App\Services\OperationalExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OperationalExpenseController extends Controller
{
    public function index(): View
    {
        return view('expenses.index', [
            'expenses' => OperationalExpense::with('account', 'creator', 'reviewer')->latest('transaction_date')->paginate(20),
        ]);
    }

    public function create(): View
    {
        $expenseTypes = ChartOfAccount::query()
            ->whereIn('name', config('vogile_journal.expense_input_accounts', []))
            ->where('category', 'Beban')
            ->where('account_group', 'Beban Operasional')
            ->where('status', 'active')
            ->orderBy('code')
            ->get();

        return view('expenses.create', compact('expenseTypes'));
    }

    public function store(StoreOperationalExpenseRequest $request, OperationalExpenseService $service): RedirectResponse
    {
        $expense = $service->create($request->validated(), $request->user());

        return redirect()->route('expenses.index')->with('status', "Beban operasional {$expense->getKey()} berhasil dicatat dan langsung masuk ke jurnal umum.");
    }
}
