<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAccountRequest;
use App\Models\ChartOfAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ChartOfAccountController extends Controller
{
    public function index(): View { return view('accounts.index', ['accounts' => ChartOfAccount::query()->orderBy('code')->paginate(25)]); }
    public function create(): View { return view('accounts.form', ['account' => new ChartOfAccount()]); }
    public function store(StoreAccountRequest $request): RedirectResponse
    {
        ChartOfAccount::create($request->validated());
        return redirect()->route('accounts.index')->with('status', 'Akun berhasil ditambahkan.');
    }
    public function edit(ChartOfAccount $account): View { return view('accounts.form', compact('account')); }
    public function update(StoreAccountRequest $request, ChartOfAccount $account): RedirectResponse
    {
        DB::transaction(function () use ($account, $request): void {
            // ChartOfAccount memakai code sebagai primary key. Relasi database
            // ke jurnal, beban, dan mapping COA memakai ON UPDATE CASCADE.
            $account->update($request->validated());
        });
        return redirect()->route('accounts.index')->with('status', 'Data akun berhasil diperbarui.');
    }
}
