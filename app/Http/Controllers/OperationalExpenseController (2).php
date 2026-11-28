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
    public function index(): View { return view('expenses.index', ['expenses' => OperationalExpense::with('account', 'creator')->latest('transaction_date')->paginate(20)]); }
    public function create(): View { return view('expenses.create', ['accounts' => ChartOfAccount::query()->where('status', 'active')->orderBy('code')->get()]); }
    public function store(StoreOperationalExpenseRequest $request, OperationalExpenseService $service): RedirectResponse
    {
        $expense = $service->create($request->validated(), $request->user());
        return redirect()->route('expenses.index')->with('status', "Beban operasional {$expense->getKey()} berhasil dicatat.");
    }
}
