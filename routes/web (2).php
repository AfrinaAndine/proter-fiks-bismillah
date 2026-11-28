<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ChartOfAccountController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\OperationalExpenseController;
use App\Http\Controllers\PayablePaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReceivablePaymentController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\SupplierController;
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
    Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])
        ->middleware('permission:purchases.manage|purchases.verify')->name('purchases.show');

    Route::get('/purchase-returns', [PurchaseReturnController::class, 'index'])
        ->middleware('permission:purchase-returns.manage|purchase-returns.verify')->name('purchase-returns.index');
    Route::get('/purchase-returns/create', [PurchaseReturnController::class, 'create'])
        ->middleware('permission:purchase-returns.manage')->name('purchase-returns.create');
    Route::post('/purchase-returns', [PurchaseReturnController::class, 'store'])
        ->middleware('permission:purchase-returns.manage')->name('purchase-returns.store');

    // Penjualan: Sales menginput, Admin Penjualan memverifikasi.
    Route::get('/sales', [SaleController::class, 'index'])
        ->middleware('permission:sales.manage|sales.verify')->name('sales.index');
    Route::get('/sales/create', [SaleController::class, 'create'])
        ->middleware('permission:sales.manage')->name('sales.create');
    Route::post('/sales', [SaleController::class, 'store'])
        ->middleware('permission:sales.manage')->name('sales.store');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])
        ->middleware('permission:sales.manage|sales.verify')->name('sales.show');

    Route::resource('sale-returns', SaleReturnController::class)
        ->only(['index', 'create', 'store'])->middleware('permission:sale-returns.manage');

    // Pembayaran utang: Admin Pembelian menginput, Kepala Admin memverifikasi.
    Route::get('/payable-payments', [PayablePaymentController::class, 'index'])
        ->middleware('permission:payable-payments.manage|payable-payments.verify')->name('payable-payments.index');
    Route::get('/payable-payments/create', [PayablePaymentController::class, 'create'])
        ->middleware('permission:payable-payments.manage')->name('payable-payments.create');
    Route::post('/payable-payments', [PayablePaymentController::class, 'store'])
        ->middleware('permission:payable-payments.manage')->name('payable-payments.store');

    // Pembayaran piutang: Sales menginput, Admin Piutang memverifikasi.
    Route::get('/receivable-payments', [ReceivablePaymentController::class, 'index'])
        ->middleware('permission:receivable-payments.manage|receivable-payments.verify')->name('receivable-payments.index');
    Route::get('/receivable-payments/create', [ReceivablePaymentController::class, 'create'])
        ->middleware('permission:receivable-payments.manage')->name('receivable-payments.create');
    Route::post('/receivable-payments', [ReceivablePaymentController::class, 'store'])
        ->middleware('permission:receivable-payments.manage')->name('receivable-payments.store');

    Route::resource('expenses', OperationalExpenseController::class)
        ->only(['index', 'create', 'store'])->middleware('permission:expenses.manage');

    // Laporan operasional yang dihitung dari transaksi tersimpan dan terverifikasi.
    Route::get('/reports/purchases', [ReportController::class, 'purchases'])
        ->middleware('permission:reports.purchase.view')->name('reports.purchases');
    Route::get('/reports/sales', [ReportController::class, 'sales'])
        ->middleware('permission:reports.sales.view')->name('reports.sales');
    Route::get('/reports/stock-card', [ReportController::class, 'stockCard'])
        ->middleware('permission:reports.stock-card.view')->name('reports.stock-card');
    Route::get('/reports/anomalies', [ReportController::class, 'anomalies'])
        ->middleware('permission:anomalies.view')->name('reports.anomalies');
    Route::middleware('permission:reports.financial.view')->group(function () {
        Route::get('/reports/returns', [ReportController::class, 'returns'])->name('reports.returns');
        Route::get('/reports/payables', [ReportController::class, 'payables'])->name('reports.payables');
        Route::get('/reports/receivables', [ReportController::class, 'receivables'])->name('reports.receivables');
        Route::get('/reports/financial', [ReportController::class, 'financial'])->name('reports.financial');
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
