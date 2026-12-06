<?php

use App\Http\Controllers\AnomalyController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ChartOfAccountController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\OcrController;
use App\Http\Controllers\OperationalExpenseController;
use App\Http\Controllers\PayablePaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\ReceivablePaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\TaxTransactionController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'selectRole'])->name('login');
    Route::get('/login/{role}', [AuthenticatedSessionController::class, 'create'])->name('login.role');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', [AuthenticatedSessionController::class, 'createRegistration'])->name('register');
    Route::post('/register', [AuthenticatedSessionController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware(['auth', 'employee.active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')->name('dashboard');

    // Master Data Karyawan dan COA hanya dikelola Owner.
    Route::resource('employees', EmployeeController::class)
        ->except(['show', 'destroy'])->middleware('permission:employees.manage');
    Route::resource('accounts', ChartOfAccountController::class)
        ->parameters(['accounts' => 'account'])->except(['show', 'destroy'])->middleware('permission:accounts.manage');

    // Master barang: Admin Pembelian mengelola; Sales dan Admin Penjualan melihat.
    Route::get('/products', [ProductController::class, 'index'])
        ->middleware('permission:products.view|products.manage')->name('products.index');
    Route::middleware('permission:products.manage')->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    });

    Route::resource('customers', CustomerController::class)
        ->except(['show', 'destroy'])->middleware('permission:customers.manage');
    Route::resource('suppliers', SupplierController::class)
        ->except(['show', 'destroy'])->middleware('permission:suppliers.manage');
    Route::resource('taxes', TaxController::class)
        ->except(['show'])->middleware('permission:taxes.manage');
    Route::patch('/taxes/{tax}/toggle-active', [TaxController::class, 'toggleActive'])
        ->middleware('permission:taxes.manage')->name('taxes.toggle-active');

    // Semua modul transaksi bersifat create-only: data transaksi tidak memiliki
    // route update atau delete. Route index/show dipertahankan hanya untuk baca,
    // penelusuran, dan pemeriksaan. Perubahan status hanya melalui aksi verifikasi
    // khusus sesuai permission, bukan pengubahan isi transaksi.
    // Pembelian: Admin Pembelian menginput, Kepala Admin memverifikasi.
    Route::get('/purchases', [PurchaseController::class, 'index'])
        ->middleware('permission:purchases.manage|purchases.verify')->name('purchases.index');
    Route::get('/purchases/create', [PurchaseController::class, 'create'])
        ->middleware('permission:purchases.manage')->name('purchases.create');
    Route::post('/purchases', [PurchaseController::class, 'store'])
        ->middleware('permission:purchases.manage')->name('purchases.store');
    Route::get('/purchases/{purchase}/receipt', [PurchaseController::class, 'previewReceipt'])
        ->middleware('permission:purchases.manage|purchases.verify')->name('purchases.receipt');

    Route::get('/purchase-returns', [PurchaseReturnController::class, 'index'])
        ->middleware('permission:purchase-returns.manage|purchase-returns.verify')->name('purchase-returns.index');
    Route::get('/purchase-returns/create', [PurchaseReturnController::class, 'create'])
        ->middleware('permission:purchase-returns.manage')->name('purchase-returns.create');
    Route::post('/purchase-returns', [PurchaseReturnController::class, 'store'])
        ->middleware('permission:purchase-returns.manage')->name('purchase-returns.store');
    Route::get('/purchase-returns/{purchaseReturn}/document', [PurchaseReturnController::class, 'previewDocument'])
        ->middleware('permission:purchase-returns.manage|purchase-returns.verify')->name('purchase-returns.document');

    // Penjualan: Sales menginput, Admin Penjualan memverifikasi.
    Route::get('/sales', [SaleController::class, 'index'])
        ->middleware('permission:sales.manage|sales.verify')->name('sales.index');
    Route::get('/sales/create', [SaleController::class, 'create'])
        ->middleware('permission:sales.manage')->name('sales.create');
    Route::post('/sales', [SaleController::class, 'store'])
        ->middleware('permission:sales.manage')->name('sales.store');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])
        ->middleware('permission:sales.manage|sales.verify')->name('sales.show');

    Route::get('/sale-returns', [SaleReturnController::class, 'index'])
        ->middleware('permission:sale-returns.manage')->name('sale-returns.index');
    Route::get('/sale-returns/create', [SaleReturnController::class, 'create'])
        ->middleware('permission:sale-returns.manage')->name('sale-returns.create');
    Route::get('/sale-returns/{saleReturn}', [SaleReturnController::class, 'show'])
        ->middleware('permission:sale-returns.manage|sale-returns.print')->name('sale-returns.show');
    Route::post('/sale-returns', [SaleReturnController::class, 'store'])
        ->middleware('permission:sale-returns.manage')->name('sale-returns.store');

    // Kepala Admin memiliki dua menu terpisah: Pembayaran Utang dan Verif Hutang.
    Route::get('/payable-payments', [PayablePaymentController::class, 'index'])
        ->middleware('permission:payable-payments.manage')->name('payable-payments.index');
    Route::get('/payable-payments/verification', [PayablePaymentController::class, 'verificationIndex'])
        ->middleware('permission:payable-payments.verify')->name('payable-payments.verification-index');
    Route::get('/payable-payments/create', [PayablePaymentController::class, 'create'])
        ->middleware('permission:payable-payments.manage')->name('payable-payments.create');
    Route::get('/payable-payments/{payablePayment}', [PayablePaymentController::class, 'show'])
        ->middleware('permission:payable-payments.manage|payable-payments.verify')->name('payable-payments.show');
    Route::post('/payable-payments', [PayablePaymentController::class, 'store'])
        ->middleware('permission:payable-payments.manage')->name('payable-payments.store');

    // Pembayaran piutang sepenuhnya dikelola Admin Piutang: input dan verifikasi.
    Route::get('/receivable-payments', [ReceivablePaymentController::class, 'index'])
        ->middleware('permission:receivable-payments.manage')->name('receivable-payments.index');
    Route::get('/receivable-payments/verification', [ReceivablePaymentController::class, 'verificationIndex'])
        ->middleware('permission:receivable-payments.verify')->name('receivable-payments.verification-index');
    Route::get('/receivable-payments/create', [ReceivablePaymentController::class, 'create'])
        ->middleware('permission:receivable-payments.manage')->name('receivable-payments.create');
    Route::get('/receivable-payments/{receivablePayment}', [ReceivablePaymentController::class, 'show'])
        ->middleware('permission:receivable-payments.manage|receivable-payments.verify')->name('receivable-payments.show');
    Route::post('/receivable-payments', [ReceivablePaymentController::class, 'store'])
        ->middleware('permission:receivable-payments.manage')->name('receivable-payments.store');

    Route::get('/expenses', [OperationalExpenseController::class, 'index'])
        ->middleware('permission:expenses.manage|expenses.view')->name('expenses.index');
    Route::get('/expenses/create', [OperationalExpenseController::class, 'create'])
        ->middleware('permission:expenses.manage')->name('expenses.create');
    Route::post('/expenses', [OperationalExpenseController::class, 'store'])
        ->middleware('permission:expenses.manage')->name('expenses.store');
    Route::post('/expenses/{expense}/verify', [VerificationController::class, 'expense'])
        ->middleware('permission:expenses.verify')->name('expenses.verify');

    // Transaksi Pajak: Kepala Admin menginput, Owner memverifikasi dan jurnal terbentuk.
    Route::get('/tax-transactions', [TaxTransactionController::class, 'index'])
        ->middleware('permission:tax-transactions.manage|tax-transactions.verify')->name('tax-transactions.index');
    Route::get('/tax-transactions/create', [TaxTransactionController::class, 'create'])
        ->middleware('permission:tax-transactions.manage')->name('tax-transactions.create');
    Route::post('/tax-transactions', [TaxTransactionController::class, 'store'])
        ->middleware('permission:tax-transactions.manage')->name('tax-transactions.store');
    Route::post('/tax-transactions/{taxTransaction}/verify', [TaxTransactionController::class, 'verify'])
        ->middleware('permission:tax-transactions.verify')->name('tax-transactions.verify');
    Route::post('/tax-transactions/{taxTransaction}/reject', [TaxTransactionController::class, 'reject'])
        ->middleware('permission:tax-transactions.verify')->name('tax-transactions.reject');

    // Pemindaian bukti transaksi dengan OCR AI. Hanya role yang memiliki
    // permission ini (Admin Pembelian, Kasir) yang dapat memanggil endpoint.
    Route::post('/ocr/scan', [OcrController::class, 'scan'])
        ->middleware('permission:ocr.upload')->name('ocr.scan');

    // Laporan operasional yang dihitung dari transaksi tersimpan dan terverifikasi.
    Route::get('/reports/purchases', [ReportController::class, 'purchases'])
        ->middleware('permission:reports.purchase.view')->name('reports.purchases');
    Route::get('/reports/sales', [ReportController::class, 'sales'])
        ->middleware('permission:reports.sales.view')->name('reports.sales');
    Route::get('/reports/stock-card', [ReportController::class, 'stockCard'])
        ->middleware('permission:reports.stock-card.view')->name('reports.stock-card');
    Route::get('/anomalies', [AnomalyController::class, 'index'])
        ->middleware('permission:anomalies.view')->name('anomalies.index');
    Route::redirect('/reports/anomalies', '/anomalies')
        ->middleware('permission:anomalies.view')->name('reports.anomalies');
    Route::middleware('permission:reports.financial.view')->group(function () {
        Route::get('/reports/returns', [ReportController::class, 'returns'])->name('reports.returns');
        Route::get('/reports/payables', [ReportController::class, 'payables'])->name('reports.payables');
        Route::get('/reports/receivables', [ReportController::class, 'receivables'])->name('reports.receivables');
        Route::get('/journals', [JournalController::class, 'index'])->name('journals.index');
        Route::get('/reports/financial', fn () => redirect()->route('journals.index'))->name('reports.financial');
        Route::get('/reports/general-ledger', [ReportController::class, 'generalLedger'])->name('reports.general-ledger');
        Route::get('/reports/income-statement', [ReportController::class, 'incomeStatement'])->name('reports.income-statement');
        Route::get('/reports/balance-sheet', [ReportController::class, 'balanceSheet'])->name('reports.balance-sheet');
    });

    // Verifikasi transaksi.
    Route::middleware('permission:purchases.verify')->group(function () {
        Route::post('/purchases/{purchase}/verify', [VerificationController::class, 'purchase'])->name('purchases.verify');
        Route::post('/purchases/{purchase}/reject', [VerificationController::class, 'rejectPurchase'])->name('purchases.reject');
    });
    Route::middleware('permission:purchase-returns.verify')->group(function () {
        Route::post('/purchase-returns/{purchaseReturn}/verify', [VerificationController::class, 'purchaseReturn'])->name('purchase-returns.verify');
        Route::post('/purchase-returns/{purchaseReturn}/reject', [VerificationController::class, 'rejectPurchaseReturn'])->name('purchase-returns.reject');
    });
    Route::middleware('permission:sales.verify')->group(function () {
        Route::post('/sales/{sale}/verify', [VerificationController::class, 'sale'])->name('sales.verify');
        Route::post('/sales/{sale}/reject', [VerificationController::class, 'rejectSale'])->name('sales.reject');
    });
    Route::middleware('permission:payable-payments.verify')->group(function () {
        Route::post('/payable-payments/{payablePayment}/verify', [VerificationController::class, 'payablePayment'])->name('payable-payments.verify');
        Route::post('/payable-payments/{payablePayment}/reject', [VerificationController::class, 'rejectPayablePayment'])->name('payable-payments.reject');
    });
    Route::middleware('permission:receivable-payments.verify')->group(function () {
        Route::post('/receivable-payments/{receivablePayment}/verify', [VerificationController::class, 'receivablePayment'])->name('receivable-payments.verify');
        Route::post('/receivable-payments/{receivablePayment}/reject', [VerificationController::class, 'rejectReceivablePayment'])->name('receivable-payments.reject');
    });
});
