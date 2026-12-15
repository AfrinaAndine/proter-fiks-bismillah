<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\InventoryLayer;
use App\Models\InventoryLayerConsumption;
use App\Models\PurchaseDetail;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SaleReturn;
use App\Models\Supplier;
use App\Models\User;
use App\Services\AnomalyDetectionService;
use App\Services\CodeGeneratorService;
use App\Services\OperationalExpenseService;
use App\Services\PurchaseReturnService;
use App\Services\PurchaseService;
use App\Services\ReceivablePaymentService;
use App\Services\PayablePaymentService;
use App\Services\SaleService;
use App\Services\SaleReturnService;
use App\Services\VerificationService;
use Database\Seeders\VogileAccessSeeder;
use Database\Seeders\VogileCoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileTransactionRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([VogileAccessSeeder::class, VogileCoaSeeder::class]);
    }

    public function test_anomaly_screening_only_flags_values_above_the_statistical_upper_fence(): void
    {
        $adminPembelian = $this->makeUser('Admin Pembelian', 'admin-pembelian-anomaly');
        $amounts = [200, 210, 220, 230, 240, 1000];

        foreach ($amounts as $index => $amount) {
            Purchase::create([
                'invoice_number' => 'PM-' . str_pad((string) ($index + 100), 20, '0', STR_PAD_LEFT),
                'transaction_date' => now()->subDays($index)->toDateString(),
                'payment_type' => 'cash',
                'tax_mode' => 'exclusive',
                'tax_rate' => 0,
                'tax_amount' => 0,
                'shipping_cost' => 0,
                'purchase_discount' => 0,
                'total' => $amount,
                'status' => 'verified',
                'created_by' => $adminPembelian->getKey(),
            ]);
        }

        $result = app(AnomalyDetectionService::class)->detect();

        $this->assertTrue($result['baselines']['Pembelian']['ready']);
        $this->assertCount(1, $result['anomalies']);
        $this->assertSame('PM-00000000000000000105', $result['anomalies']->first()['reference']);
    }

    public function test_receipt_number_is_generated_automatically_in_company_invoice_format(): void
    {
        $codes = app(CodeGeneratorService::class);

        $this->assertSame('26026375 - 21', $codes->nextReceiptNumber());
        $this->assertSame('26026376 - 21', $codes->nextReceiptNumber());
    }

    public function test_pending_short_codes_remain_short_with_their_details(): void
    {
        $user = $this->makeUser('Sales', 'sales-pad');
        $customer = Customer::create(['id' => 'PL-00000000000000000009', 'name' => 'Pelanggan Pad']);
        \Illuminate\Support\Facades\DB::table('products')->insert(['code' => 'BR-00000000000000000009', 'name' => 'Barang Pad', 'created_at' => now(), 'updated_at' => now()]);
        foreach (['PJ-3' => 'pending', 'PJ-5' => 'verified'] as $id => $status) {
            Sale::create(['id' => $id, 'customer_id' => $customer->getKey(), 'transaction_date' => now()->toDateString(), 'payment_type' => 'cash',
                'tax_mode' => 'exclusive', 'tax_rate' => 0, 'tax_amount' => 0, 'cash_discount_rate' => 0, 'total' => 1000, 'status' => $status, 'created_by' => $user->getKey()]);
        }
        \Illuminate\Support\Facades\DB::table('sale_details')->insert(['sale_id' => 'PJ-3', 'product_code' => 'BR-00000000000000000009', 'quantity' => 1, 'unit_price' => 1000, 'subtotal' => 1000, 'created_at' => now(), 'updated_at' => now()]);

        $migration = require database_path('migrations/2026_12_06_000200_pad_short_transaction_codes.php');
        $migration->up();

        $this->assertDatabaseHas('sales', ['id' => 'PJ-3']);
        $this->assertDatabaseHas('sales', ['id' => 'PJ-5']);
        $this->assertDatabaseMissing('sales', ['id' => 'PJ-00000000000000000003']);
        $this->assertDatabaseMissing('sales', ['id' => 'PJ-00000000000000000005']);
        $this->assertDatabaseHas('sale_details', ['sale_id' => 'PJ-3']);
        $this->assertDatabaseMissing('sale_details', ['sale_id' => 'PJ-00000000000000000003']);
    }

    public function test_code_generator_uses_separate_sequential_counters(): void
    {
        $codes = app(CodeGeneratorService::class);

        $expectedCodes = [
            'sale' => 'PJ-1',
            'purchase' => 'PM-1',
            'sale_return' => 'RJ-1',
            'purchase_return' => 'RM-1',
            'payable_payment' => 'PH-1',
            'receivable_payment' => 'PP-1',
            'operational_expense' => 'BO-1',
            'tax_transaction' => 'TP-1',
            'customer' => 'PL-1',
            'supplier' => 'VD-1',
            'product' => 'BR-1',
            'employee' => 'KY-1',
        ];

        foreach ($expectedCodes as $type => $expectedCode) {
            $this->assertSame($expectedCode, $codes->next($type));
        }

        $this->assertSame('BR-2', $codes->next('product'));
    }

    public function test_admin_piutang_can_submit_and_head_admin_can_verify_receivable_payments(): void
    {
        $salesUser = $this->makeUser('Sales', 'sales-payment');
        $adminPiutang = $this->makeUser('Admin Piutang', 'admin-piutang-payment');
        $headAdmin = $this->makeUser('Kepala Admin', 'head-admin-receivable-payment');
        $this->assertFalse($salesUser->can('receivable-payments.manage'));
        $this->assertTrue($adminPiutang->can('receivable-payments.manage'));
        $this->assertFalse($adminPiutang->can('receivable-payments.verify'));
        $this->assertTrue($headAdmin->can('receivable-payments.verify'));
        $customer = Customer::create(['id' => 'PL-00000000000000000001', 'name' => 'Pelanggan Uji']);
        $sale = Sale::create([
            'id' => 'PJ-00000000000000000001',
            'customer_id' => $customer->getKey(),
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'cash_discount_rate' => 0,
            'total' => 1000,
            'status' => 'verified',
            'created_by' => $salesUser->getKey(),
        ]);

        $this->actingAs($salesUser)->get(route('receivable-payments.create'))->assertForbidden();
        $this->actingAs($adminPiutang)->get(route('receivable-payments.create'))->assertOk();

        $payment = app(ReceivablePaymentService::class)->prosesPembayaran([
            'sale_id' => $sale->getKey(),
            'transaction_date' => now()->toDateString(),
            'total' => 400,
        ], $adminPiutang);

        $this->assertSame('pending', $payment->status);

        app(VerificationService::class)->verifikasiPembayaranPiutang($payment, $headAdmin);
        $this->assertDatabaseHas('receivable_payments', [
            'payment_number' => $payment->getKey(),
            'status' => 'verified',
            'reviewed_by' => $headAdmin->getKey(),
        ]);
    }

    public function test_pending_receivable_payments_reserve_the_unpaid_balance(): void
    {
        $adminPiutang = $this->makeUser('Admin Piutang', 'admin-piutang-reserve');
        $customer = Customer::create(['id' => 'PL-00000000000000000002', 'name' => 'Pelanggan Uji 2']);
        $sale = Sale::create([
            'id' => 'PJ-00000000000000000002',
            'customer_id' => $customer->getKey(),
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'cash_discount_rate' => 0,
            'total' => 1000,
            'status' => 'verified',
            'created_by' => $adminPiutang->getKey(),
        ]);
        $service = app(ReceivablePaymentService::class);
        $service->prosesPembayaran(['sale_id' => $sale->getKey(), 'transaction_date' => now()->toDateString(), 'total' => 700], $adminPiutang);

        try {
            $service->prosesPembayaran(['sale_id' => $sale->getKey(), 'transaction_date' => now()->toDateString(), 'total' => 400], $adminPiutang);
            $this->fail('Pengajuan pembayaran yang melampaui sisa piutang seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('total', $exception->errors());
            $this->assertSame(
                'Nominal pembayaran melebihi sisa piutang. Sisa piutang saat ini Rp300,00.',
                $exception->errors()['total'][0]
            );
        }
    }

    public function test_fully_reserved_payable_and_receivable_balances_reject_additional_payments(): void
    {
        $adminPembelian = $this->makeUser('Admin Pembelian', 'admin-pembelian-fully-reserved');
        $purchase = Purchase::create([
            'invoice_number' => 'PM-00000000000000000090',
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => 1000,
            'status' => 'verified',
            'created_by' => $adminPembelian->getKey(),
        ]);
        $payableService = app(PayablePaymentService::class);
        $payableData = [
            'purchase_invoice_number' => $purchase->getKey(),
            'transaction_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'total' => 1000,
        ];
        $payableService->prosesPembayaran($payableData, $adminPembelian);

        try {
            $payableService->prosesPembayaran([...$payableData, 'total' => 1], $adminPembelian);
            $this->fail('Pembayaran tambahan pada hutang yang sudah lunas seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Tagihan sudah lunas dan tidak dapat menerima pembayaran tambahan.',
                $exception->errors()['total'][0]
            );
        }

        $adminPiutang = $this->makeUser('Admin Piutang', 'admin-piutang-fully-reserved');
        $customer = Customer::create(['id' => 'PL-00000000000000000090', 'name' => 'Pelanggan Uji 90']);
        $sale = Sale::create([
            'id' => 'PJ-00000000000000000090',
            'customer_id' => $customer->getKey(),
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'cash_discount_rate' => 0,
            'total' => 1000,
            'status' => 'verified',
            'created_by' => $adminPiutang->getKey(),
        ]);
        $receivableService = app(ReceivablePaymentService::class);
        $receivableData = [
            'sale_id' => $sale->getKey(),
            'transaction_date' => now()->toDateString(),
            'total' => 1000,
        ];
        $receivableService->prosesPembayaran($receivableData, $adminPiutang);

        try {
            $receivableService->prosesPembayaran([...$receivableData, 'total' => 1], $adminPiutang);
            $this->fail('Pembayaran tambahan pada piutang yang sudah lunas seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Tagihan sudah lunas dan tidak dapat menerima pembayaran tambahan.',
                $exception->errors()['total'][0]
            );
        }
    }

    public function test_transaction_forms_reject_future_dates_and_due_dates_not_after_transactions(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-date-validation');
        $today = now()->toDateString();

        $this->actingAs($buyer)->from(route('purchases.create'))
            ->post(route('purchases.store'), [
                'transaction_date' => now()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('purchases.create'))
            ->assertSessionHasErrors('transaction_date');

        $this->actingAs($buyer)->from(route('purchases.create'))
            ->post(route('purchases.store'), [
                'transaction_date' => $today,
                'due_date' => $today,
            ])
            ->assertRedirect(route('purchases.create'))
            ->assertSessionHasErrors('due_date');

        $seller = $this->makeUser('Sales', 'seller-date-validation');
        $this->actingAs($seller)->from(route('sales.create'))
            ->post(route('sales.store'), [
                'transaction_date' => $today,
                'payment_type' => 'credit',
                'due_date' => $today,
            ])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors('due_date');
    }

    public function test_purchase_and_sale_forms_reject_nonpositive_item_prices_and_quantities(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-number-validation');
        $seller = $this->makeUser('Sales', 'seller-number-validation');
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000000095',
            'name' => 'Supplier Validasi Angka',
        ]);
        $customer = Customer::create([
            'id' => 'PL-00000000000000000095',
            'name' => 'Pelanggan Validasi Angka',
        ]);
        $product = Product::create([
            'code' => 'BR-00000000000000000095',
            'name' => 'Produk Validasi Angka',
            'stock_quantity' => 10,
            'unit_price' => 100,
        ]);

        $this->mock(PurchaseService::class)->shouldNotReceive('prosesPembelian');
        $purchasePayload = [
            'transaction_date' => now()->toDateString(),
            'supplier_code' => $supplier->getKey(),
            'payment_type' => 'cash',
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'items' => [[
                'product_code' => $product->getKey(),
                'quantity' => 1,
                'unit_price' => 100,
            ]],
        ];

        foreach ([
            ['field' => 'unit_price', 'error' => 'items.0.unit_price'],
            ['field' => 'quantity', 'error' => 'items.0.quantity'],
        ] as $case) {
            foreach ([0, -0.01] as $invalidValue) {
                $payload = $purchasePayload;
                $payload['items'][0][$case['field']] = $invalidValue;

                $this->actingAs($buyer)->from(route('purchases.create'))
                    ->post(route('purchases.store'), $payload)
                    ->assertRedirect(route('purchases.create'))
                    ->assertSessionHasErrors($case['error']);
            }
        }

        $this->mock(SaleService::class)->shouldNotReceive('prosesPenjualan');
        $salePayload = [
            'customer_id' => $customer->getKey(),
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'cash',
            'sales_discount' => 0,
            'items' => [[
                'product_code' => $product->getKey(),
                'quantity' => 1,
                'unit_price' => 100,
            ]],
        ];

        foreach ([
            ['field' => 'unit_price', 'error' => 'items.0.unit_price'],
            ['field' => 'quantity', 'error' => 'items.0.quantity'],
        ] as $case) {
            foreach ([0, -0.01] as $invalidValue) {
                $payload = $salePayload;
                $payload['items'][0][$case['field']] = $invalidValue;

                $this->actingAs($seller)->from(route('sales.create'))
                    ->post(route('sales.store'), $payload)
                    ->assertRedirect(route('sales.create'))
                    ->assertSessionHasErrors($case['error']);
            }
        }
    }

    public function test_purchase_and_sale_return_forms_reject_nonpositive_quantities(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-return-number-validation');
        $salesAdmin = $this->makeUser('Admin Penjualan', 'sales-return-number-validation');
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000000096',
            'name' => 'Supplier Validasi Retur',
        ]);
        $customer = Customer::create([
            'id' => 'PL-00000000000000000096',
            'name' => 'Pelanggan Validasi Retur',
        ]);
        $product = Product::create([
            'code' => 'BR-00000000000000000096',
            'name' => 'Produk Validasi Retur',
            'stock_quantity' => 10,
            'unit_price' => 100,
        ]);
        $purchase = Purchase::create([
            'invoice_number' => 'PM-00000000000000000096',
            'supplier_code' => $supplier->getKey(),
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'cash',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => 100,
            'status' => 'verified',
            'created_by' => $buyer->getKey(),
        ]);
        $sale = Sale::create([
            'id' => 'PJ-00000000000000000096',
            'customer_id' => $customer->getKey(),
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'cash',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'cash_discount_rate' => 0,
            'total' => 100,
            'status' => 'verified',
            'created_by' => $salesAdmin->getKey(),
        ]);

        $this->mock(PurchaseReturnService::class)->shouldNotReceive('tambahRetur');
        foreach ([0, -0.01] as $invalidQuantity) {
            $this->actingAs($buyer)->from(route('purchase-returns.create'))
                ->post(route('purchase-returns.store'), [
                    'purchase_invoice_number' => $purchase->getKey(),
                    'transaction_date' => now()->toDateString(),
                    'reason' => 'Uji validasi kuantitas retur',
                    'items' => [[
                        'product_code' => $product->getKey(),
                        'quantity' => $invalidQuantity,
                    ]],
                ])
                ->assertRedirect(route('purchase-returns.create'))
                ->assertSessionHasErrors('items.0.quantity');
        }

        $this->mock(SaleReturnService::class)->shouldNotReceive('tambahRetur');
        foreach ([0, -0.01] as $invalidQuantity) {
            $this->actingAs($salesAdmin)->from(route('sale-returns.create'))
                ->post(route('sale-returns.store'), [
                    'sale_id' => $sale->getKey(),
                    'transaction_date' => now()->toDateString(),
                    'reason' => 'Uji validasi kuantitas retur',
                    'items' => [[
                        'product_code' => $product->getKey(),
                        'quantity' => $invalidQuantity,
                    ]],
                ])
                ->assertRedirect(route('sale-returns.create'))
                ->assertSessionHasErrors('items.0.quantity');
        }
    }

    public function test_payment_and_expense_forms_reject_zero_and_negative_amounts(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-payment-number-validation');
        $headAdmin = $this->makeUser('Kepala Admin', 'head-payment-number-validation');
        $adminPiutang = $this->makeUser('Admin Piutang', 'receivable-number-validation');
        $cashier = $this->makeUser('Kasir', 'expense-number-validation');
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000000097',
            'name' => 'Supplier Validasi Pembayaran',
        ]);
        $customer = Customer::create([
            'id' => 'PL-00000000000000000097',
            'name' => 'Pelanggan Validasi Pembayaran',
        ]);
        $purchase = Purchase::create([
            'invoice_number' => 'PM-00000000000000000097',
            'supplier_code' => $supplier->getKey(),
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => 1000,
            'status' => 'verified',
            'created_by' => $buyer->getKey(),
        ]);
        $sale = Sale::create([
            'id' => 'PJ-00000000000000000097',
            'customer_id' => $customer->getKey(),
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'cash_discount_rate' => 0,
            'total' => 1000,
            'status' => 'verified',
            'created_by' => $adminPiutang->getKey(),
        ]);

        $this->mock(PayablePaymentService::class)->shouldNotReceive('prosesPembayaran');
        foreach ([0, -0.01] as $invalidAmount) {
            $this->actingAs($headAdmin)->from(route('payable-payments.create'))
                ->post(route('payable-payments.store'), [
                    'purchase_invoice_number' => $purchase->getKey(),
                    'transaction_date' => now()->toDateString(),
                    'payment_method' => 'cash',
                    'total' => $invalidAmount,
                ])
                ->assertRedirect(route('payable-payments.create'))
                ->assertSessionHasErrors('total');
        }

        $this->mock(ReceivablePaymentService::class)->shouldNotReceive('prosesPembayaran');
        foreach ([0, -0.01] as $invalidAmount) {
            $this->actingAs($adminPiutang)->from(route('receivable-payments.create'))
                ->post(route('receivable-payments.store'), [
                    'sale_id' => $sale->getKey(),
                    'transaction_date' => now()->toDateString(),
                    'total' => $invalidAmount,
                ])
                ->assertRedirect(route('receivable-payments.create'))
                ->assertSessionHasErrors('total');
        }

        $this->mock(OperationalExpenseService::class)->shouldNotReceive('create');
        foreach ([0, -0.01] as $invalidAmount) {
            $this->actingAs($cashier)->from(route('expenses.create'))
                ->post(route('expenses.store'), [
                    'expense_type' => '6103',
                    'transaction_date' => now()->toDateString(),
                    'total' => $invalidAmount,
                    'description' => 'Uji validasi nominal beban',
                ])
                ->assertRedirect(route('expenses.create'))
                ->assertSessionHasErrors('total');
        }
    }

    public function test_purchase_discounts_shipping_and_sales_discounts_reject_negative_values(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-charge-number-validation');
        $seller = $this->makeUser('Sales', 'seller-discount-number-validation');
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000000098',
            'name' => 'Supplier Validasi Biaya',
        ]);
        $customer = Customer::create([
            'id' => 'PL-00000000000000000098',
            'name' => 'Pelanggan Validasi Diskon',
        ]);
        $product = Product::create([
            'code' => 'BR-00000000000000000098',
            'name' => 'Produk Validasi Biaya',
            'stock_quantity' => 10,
            'unit_price' => 100,
        ]);

        $this->mock(PurchaseService::class)->shouldNotReceive('prosesPembelian');
        $purchasePayload = [
            'transaction_date' => now()->toDateString(),
            'supplier_code' => $supplier->getKey(),
            'payment_type' => 'cash',
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'items' => [[
                'product_code' => $product->getKey(),
                'quantity' => 1,
                'unit_price' => 100,
            ]],
        ];

        foreach (['shipping_cost', 'purchase_discount'] as $field) {
            $payload = $purchasePayload;
            $payload[$field] = -0.01;

            $this->actingAs($buyer)->from(route('purchases.create'))
                ->post(route('purchases.store'), $payload)
                ->assertRedirect(route('purchases.create'))
                ->assertSessionHasErrors($field);
        }

        $this->mock(SaleService::class)->shouldNotReceive('prosesPenjualan');
        $this->actingAs($seller)->from(route('sales.create'))
            ->post(route('sales.store'), [
                'customer_id' => $customer->getKey(),
                'transaction_date' => now()->toDateString(),
                'payment_type' => 'cash',
                'sales_discount' => -0.01,
                'items' => [[
                    'product_code' => $product->getKey(),
                    'quantity' => 1,
                    'unit_price' => 100,
                ]],
            ])
            ->assertRedirect(route('sales.create'))
            ->assertSessionHasErrors('sales_discount');
    }

    public function test_verified_sale_returns_reduce_the_remaining_receivable(): void
    {
        $salesUser = $this->makeUser('Sales', 'sales-after-return');
        $customer = Customer::create(['id' => 'PL-00000000000000000004', 'name' => 'Pelanggan Uji 4']);
        $sale = Sale::create([
            'id' => 'PJ-00000000000000000004',
            'customer_id' => $customer->getKey(),
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'cash_discount_rate' => 0,
            'total' => 1000,
            'status' => 'verified',
            'created_by' => $salesUser->getKey(),
        ]);
        SaleReturn::create([
            'return_number' => 'RJ-00000000000000000001',
            'sale_id' => $sale->getKey(),
            'transaction_date' => now()->toDateString(),
            'reason' => 'Retur yang sudah disetujui',
            'total' => 300,
            'status' => 'verified',
            'created_by' => $salesUser->getKey(),
        ]);

        $adminPiutang = $this->makeUser('Admin Piutang', 'admin-piutang-after-return');
        try {
            app(ReceivablePaymentService::class)->prosesPembayaran([
                'sale_id' => $sale->getKey(),
                'transaction_date' => now()->toDateString(),
                'total' => 800,
            ], $adminPiutang);
            $this->fail('Pembayaran yang melebihi saldo piutang seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Nominal pembayaran melebihi sisa piutang. Sisa piutang saat ini Rp700,00.',
                $exception->errors()['total'][0]
            );
        }
    }

    public function test_verified_purchase_returns_reduce_the_remaining_payable(): void
    {
        $adminPembelian = $this->makeUser('Admin Pembelian', 'admin-pembelian-after-return');
        $purchase = Purchase::create([
            'invoice_number' => 'PM-00000000000000000004',
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => 1000,
            'status' => 'verified',
            'created_by' => $adminPembelian->getKey(),
        ]);
        PurchaseReturn::create([
            'return_number' => 'RM-00000000000000000001',
            'purchase_invoice_number' => $purchase->getKey(),
            'transaction_date' => now()->toDateString(),
            'reason' => 'Retur yang sudah disetujui',
            'total' => 300,
            'status' => 'verified',
            'created_by' => $adminPembelian->getKey(),
        ]);

        try {
            app(PayablePaymentService::class)->prosesPembayaran([
                'purchase_invoice_number' => $purchase->getKey(),
                'transaction_date' => now()->toDateString(),
                'total' => 800,
            ], $adminPembelian);
            $this->fail('Pembayaran yang melebihi saldo hutang seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Nominal pembayaran melebihi sisa hutang. Sisa hutang saat ini Rp700,00.',
                $exception->errors()['total'][0]
            );
        }
    }


    public function test_sale_return_cannot_exceed_the_quantity_sold_across_multiple_returns(): void
    {
        $adminPenjualan = $this->makeUser(
            'Admin Penjualan',
            'admin-penjualan-return'
        );


        $customer = Customer::create([
            'id' => 'PL-00000000000000000003',
            'name' => 'Pelanggan Uji 3',
        ]);

        $product = Product::create([
            'code' => 'BR-00000000000000000001',
            'name' => 'Barang Uji',
            'stock_quantity' => 0,
            'unit_price' => 100,
        ]);

        $sale = Sale::create([
            'id' => 'PJ-00000000000000000003',
            'customer_id' => $customer->getKey(),
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'cash',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'cash_discount_rate' => 0,
            'total' => 500,
            'status' => 'verified',
            'created_by' => $adminPenjualan->getKey(),
        ]);

        $saleDetail = SaleDetail::create([
            'sale_id' => $sale->getKey(),
            'product_code' => $product->getKey(),
            'quantity' => 5,
            'unit_price' => 100,
            'subtotal' => 500,
            'unit_cost' => 80,
            'cost_subtotal' => 400,
        ]);

        $purchase = Purchase::create([
            'invoice_number' => 'PM-00000000000000000030',
            'transaction_date' => now()->subDays(3)->toDateString(),
            'payment_type' => 'cash',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => 400,
            'status' => 'verified',
            'created_by' => $adminPenjualan->getKey(),
        ]);

        PurchaseDetail::create([
            'purchase_invoice_number' => $purchase->getKey(),
            'product_code' => $product->getKey(),
            'quantity' => 5,
            'unit_price' => 80,
            'subtotal' => 400,
            'unit_cost' => 80,
        ]);

        $layer = InventoryLayer::create([
            'product_code' => $product->getKey(),
            'purchase_invoice_number' => $purchase->getKey(),
            'received_date' => $purchase->transaction_date,
            'initial_quantity' => 5,
            'remaining_quantity' => 0,
            'unit_cost' => 80,
        ]);

        InventoryLayerConsumption::create([
            'sale_detail_id' => $saleDetail->getKey(),
            'inventory_layer_id' => $layer->getKey(),
            'quantity' => 5,
            'returned_quantity' => 0,
            'unit_cost' => 80,
        ]);

        $service = app(SaleReturnService::class);

        // Admin Penjualan membuat retur pertama.
        $return = $service->tambahRetur([
            'sale_id' => $sale->getKey(),
            'transaction_date' => now()->toDateString(),
            'reason' => 'Retur pertama',
            'items' => [
                [
                    'product_code' => $product->getKey(),
                    'quantity' => 3,
                ],
            ],
        ], $adminPenjualan);

        // Retur langsung berstatus verified dan stok bertambah saat dibuat.
        $this->assertSame('verified', $return->fresh()->status);
        $this->assertSame('3.00', $product->fresh()->stock_quantity);

        // Retur kedua sebanyak 3 unit harus ditolak,
        // karena total retur akan menjadi 6 unit dari penjualan 5 unit.
        try {
            $service->tambahRetur([
                'sale_id' => $sale->getKey(),
                'transaction_date' => now()->toDateString(),
                'reason' => 'Retur kedua melebihi jumlah',
                'items' => [
                    [
                        'product_code' => $product->getKey(),
                        'quantity' => 3,
                    ],
                ],
            ], $adminPenjualan);

            $this->fail(
                'Retur kumulatif yang melebihi kuantitas penjualan seharusnya ditolak.'
            );
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }
    }


    public function test_purchase_return_cannot_exceed_the_quantity_purchased_across_multiple_requests(): void
    {
        $adminPembelian = $this->makeUser('Admin Pembelian', 'admin-pembelian-return');
        $purchase = Purchase::create([
            'invoice_number' => 'PM-00000000000000000001',
            'transaction_date' => now()->toDateString(),
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => 500,
            'status' => 'verified',
            'created_by' => $adminPembelian->getKey(),
        ]);
        $product = Product::create(['code' => 'BR-00000000000000000002', 'name' => 'Barang Beli', 'stock_quantity' => 5, 'unit_price' => 100]);
        PurchaseDetail::create([
            'purchase_invoice_number' => $purchase->getKey(),
            'product_code' => $product->getKey(),
            'quantity' => 5,
            'unit_price' => 100,
            'subtotal' => 500,
            'unit_cost' => 100,
        ]);

        // Retur pembelian hanya boleh mengambil stok dari FIFO layer faktur asal.
        // Sediakan layer 5 unit agar fixture sesuai dengan sumber persediaan nyata.
        InventoryLayer::create([
            'product_code' => $product->getKey(),
            'source_type' => 'purchase',
            'purchase_invoice_number' => $purchase->getKey(),
            'received_date' => $purchase->transaction_date,
            'initial_quantity' => 5,
            'remaining_quantity' => 5,
            'unit_cost' => 100,
        ]);

        $service = app(PurchaseReturnService::class);
        $service->tambahRetur([
            'purchase_invoice_number' => $purchase->getKey(),
            'transaction_date' => now()->toDateString(),
            'reason' => 'Retur pertama',
            'items' => [['product_code' => $product->getKey(), 'quantity' => 3]],
        ], $adminPembelian);

        try {
            $service->tambahRetur([
                'purchase_invoice_number' => $purchase->getKey(),
                'transaction_date' => now()->toDateString(),
                'reason' => 'Retur kedua melebihi jumlah',
                'items' => [['product_code' => $product->getKey(), 'quantity' => 3]],
            ], $adminPembelian);
            $this->fail('Retur kumulatif yang melebihi kuantitas pembelian seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }
    }

    private function makeUser(string $roleName, string $username): User
    {
        $role = Role::findByName($roleName, 'web');
        $user = User::create([
            'name' => $username,
            'username' => $username,
            'email' => $username . '@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$role]);

        Employee::create([
            'employee_code' => 'KY-' . str_pad((string) (Employee::count() + 1), 20, '0', STR_PAD_LEFT),
            'name' => $username,
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }
}
