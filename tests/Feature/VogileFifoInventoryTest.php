<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\InventoryLayer;
use App\Models\InventoryLayerConsumption;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnDetail;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SaleReturn;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseReturnService;
use App\Services\SaleReturnService;
use App\Services\VerificationService;
use Database\Seeders\VogileAccessSeeder;
use Database\Seeders\VogileCoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileFifoInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([VogileAccessSeeder::class, VogileCoaSeeder::class]);
    }

    public function test_admin_pembelian_can_create_purchase_directly_without_purchase_order(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-direct-purchase');
        $supplier = Supplier::create(['supplier_code' => 'VD-00000000000000000010', 'name' => 'Supplier Langsung']);
        $product = Product::create(['code' => 'BR-00000000000000000010', 'name' => 'Barang Langsung', 'category' => 'Kain', 'stock_quantity' => 0, 'unit_price' => 250]);

        $this->actingAs($buyer)
            ->get(route('purchases.create'))
            ->assertOk()
            ->assertSee('name="supplier_code"', false)
            ->assertDontSee('purchase_order_id');

        $response = $this->actingAs($buyer)->post(route('purchases.store'), [
            'transaction_date' => '2026-11-10',
            'supplier_code' => $supplier->getKey(),
            'payment_type' => 'cash',
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'receipt_file' => \Illuminate\Http\UploadedFile::fake()->create('struk.pdf', 50, 'application/pdf'),
            'items' => [[
                'product_code' => $product->getKey(),
                'quantity' => 4,
                'unit_price' => 250,
            ]],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('purchases', [
            'supplier_code' => $supplier->getKey(),
            'status' => 'pending',
        ]);
        $this->assertDatabaseCount('inventory_layers', 0);
        $this->assertSame('0.00', $product->fresh()->stock_quantity);
    }

    public function test_purchase_approval_creates_a_fifo_layer_for_the_selected_product(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-fifo');
        $reviewer = $this->makeUser('Kepala Admin', 'reviewer-fifo');
        $supplier = Supplier::create(['supplier_code' => 'VD-00000000000000000001', 'name' => 'Supplier FIFO']);
        $product = Product::create(['code' => 'BR-00000000000000000001', 'name' => 'Kain A', 'category' => 'Kain', 'stock_quantity' => 0, 'unit_price' => 200]);
        $purchase = Purchase::create([
            'invoice_number' => 'PM-00000000000000000001',
            'supplier_code' => $supplier->getKey(),
            'transaction_date' => '2026-11-01',
            'payment_type' => 'cash', 'tax_mode' => 'exclusive', 'tax_rate' => 0, 'tax_amount' => 0,
            'shipping_cost' => 20, 'purchase_discount' => 10, 'total' => 1010,
            'status' => 'pending', 'created_by' => $buyer->getKey(),
        ]);
        PurchaseDetail::create([
            'purchase_invoice_number' => $purchase->getKey(), 'product_code' => $product->getKey(),
            'quantity' => 10, 'unit_price' => 100, 'subtotal' => 1000,
        ]);

        app(VerificationService::class)->verifikasiPembelian($purchase, $reviewer);

        $layer = InventoryLayer::where('purchase_invoice_number', $purchase->getKey())->firstOrFail();
        $this->assertSame('10.00', $layer->remaining_quantity);
        $this->assertSame('101.000000', $layer->unit_cost);
        $this->assertSame('101.000000', PurchaseDetail::where('purchase_invoice_number', $purchase->getKey())->firstOrFail()->unit_cost);
        $this->assertSame('10.00', $product->fresh()->stock_quantity);
        $purchaseJournal = \App\Models\JournalEntry::query()->where('source_type', 'purchase')->where('source_id', $purchase->getKey())->get();
        $this->assertCount(2, $purchaseJournal); // fixture ini tax_amount = 0
        $this->assertEquals($purchaseJournal->sum('debit'), $purchaseJournal->sum('credit'));
    }

    public function test_sale_approval_consumes_oldest_fifo_layer_for_that_product(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-fifo-2');
        $reviewer = $this->makeUser('Kepala Admin', 'reviewer-fifo-2');
        $seller = $this->makeUser('Sales', 'seller-fifo-2');
        $salesReviewer = $this->makeUser('Admin Penjualan', 'sales-reviewer-fifo-2');
        $supplier = Supplier::create(['supplier_code' => 'VD-00000000000000000002', 'name' => 'Supplier FIFO 2']);
        $customer = Customer::create(['id' => 'PL-00000000000000000002', 'name' => 'Customer FIFO']);
        $product = Product::create(['code' => 'BR-00000000000000000002', 'name' => 'Kain B', 'category' => 'Kain', 'stock_quantity' => 0, 'unit_price' => 300]);

        foreach ([['PM-00000000000000000011', '2026-11-01', 5, 100], ['PM-00000000000000000012', '2026-11-02', 5, 150]] as [$invoice, $date, $qty, $price]) {
            $purchase = Purchase::create([
                'invoice_number' => $invoice, 'supplier_code' => $supplier->getKey(), 'transaction_date' => $date,
                'payment_type' => 'cash', 'tax_mode' => 'exclusive', 'tax_rate' => 0, 'tax_amount' => 0,
                'shipping_cost' => 0, 'purchase_discount' => 0, 'total' => $qty * $price,
                'status' => 'pending', 'created_by' => $buyer->getKey(),
            ]);
            PurchaseDetail::create(['purchase_invoice_number' => $invoice, 'product_code' => $product->getKey(), 'quantity' => $qty, 'unit_price' => $price, 'subtotal' => $qty * $price]);
            app(VerificationService::class)->verifikasiPembelian($purchase, $reviewer);
        }

        $sale = Sale::create([
            'id' => 'PJ-00000000000000000011', 'customer_id' => $customer->getKey(), 'transaction_date' => '2026-11-03',
            'payment_type' => 'cash', 'tax_mode' => 'exclusive', 'tax_rate' => 0, 'tax_amount' => 0,
            'cash_discount_rate' => 0, 'total' => 2100, 'status' => 'pending', 'created_by' => $seller->getKey(),
        ]);
        $saleDetail = SaleDetail::create(['sale_id' => $sale->getKey(), 'product_code' => $product->getKey(), 'quantity' => 7, 'unit_price' => 300, 'subtotal' => 2100]);

        app(VerificationService::class)->verifikasiPenjualan($sale, $salesReviewer);

        $this->assertSame('0.00', InventoryLayer::where('purchase_invoice_number', 'PM-00000000000000000011')->value('remaining_quantity'));
        $this->assertSame('3.00', InventoryLayer::where('purchase_invoice_number', 'PM-00000000000000000012')->value('remaining_quantity'));
        $this->assertSame('800.00', $saleDetail->fresh()->cost_subtotal);
        $this->assertSame('3.00', $product->fresh()->stock_quantity);
        $this->assertSame(2, InventoryLayerConsumption::where('sale_detail_id', $saleDetail->getKey())->count());
    }

    public function test_purchase_return_reduces_only_the_original_purchase_fifo_layer(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-fifo-return');
        $reviewer = $this->makeUser('Kepala Admin', 'reviewer-fifo-return');
        $supplier = Supplier::create(['supplier_code' => 'VD-00000000000000000020', 'name' => 'Supplier Retur FIFO']);
        $product = Product::create(['code' => 'BR-00000000000000000020', 'name' => 'Kain Retur', 'category' => 'Kain', 'stock_quantity' => 0, 'unit_price' => 100]);
        $purchase = Purchase::create([
            'invoice_number' => 'PM-00000000000000000020', 'supplier_code' => $supplier->getKey(),
            'transaction_date' => '2026-11-01', 'payment_type' => 'cash', 'tax_mode' => 'exclusive',
            'tax_rate' => 11, 'tax_amount' => 110, 'shipping_cost' => 0, 'purchase_discount' => 0,
            'total' => 1110, 'status' => 'pending', 'created_by' => $buyer->getKey(),
        ]);
        PurchaseDetail::create([
            'purchase_invoice_number' => $purchase->getKey(), 'product_code' => $product->getKey(),
            'quantity' => 10, 'unit_price' => 100, 'subtotal' => 1000,
        ]);
        app(VerificationService::class)->verifikasiPembelian($purchase, $reviewer);

        $return = PurchaseReturn::create([
            'return_number' => 'RM-00000000000000000020', 'purchase_invoice_number' => $purchase->getKey(),
            'transaction_date' => '2026-11-04', 'reason' => 'Barang rusak', 'total' => 333,
            'tax_mode' => 'exclusive', 'taxable_amount' => 300, 'tax_rate' => 11, 'tax_amount' => 33,
            'status' => 'pending', 'created_by' => $buyer->getKey(),
        ]);
        $return->details()->create([
            'product_code' => $product->getKey(), 'quantity' => 3, 'unit_price' => 100, 'subtotal' => 300,
        ]);

        app(VerificationService::class)->verifikasiReturPembelian($return, $reviewer);

        $layer = InventoryLayer::where('purchase_invoice_number', $purchase->getKey())->firstOrFail();
        $this->assertSame('7.00', $layer->fresh()->remaining_quantity);
        $this->assertSame('7.00', $product->fresh()->stock_quantity);
        $this->assertSame('100.000000', $return->fresh()->details->first()->unit_cost);
        $this->assertSame('300.00', $return->fresh()->details->first()->cost_subtotal);
        $this->assertSame('300.00', $return->fresh()->taxable_amount);
        $this->assertSame('33.00', $return->fresh()->tax_amount);
        $this->assertSame('333.00', $return->fresh()->total);
        $purchaseJournal = \App\Models\JournalEntry::query()
            ->where('source_type', 'purchase')->where('source_id', $purchase->getKey())->get();
        $this->assertCount(4, $purchaseJournal);
        $this->assertSame('1107', $purchaseJournal->firstWhere('account_code', '1107')->account_code);
        $this->assertEquals(110, (float) $purchaseJournal->firstWhere('account_code', '1107')->debit);
        $this->assertEquals(1110, (float) $purchaseJournal->sum('credit'));
        $this->assertEquals($purchaseJournal->sum('debit'), $purchaseJournal->sum('credit'));

        $returnJournal = \App\Models\JournalEntry::query()
            ->where('source_type', 'purchase_return')->where('source_id', $return->getKey())->get();
        $this->assertCount(4, $returnJournal);
        $this->assertEquals(33, (float) $returnJournal->firstWhere('account_code', '1107')->credit);
        $this->assertEquals($returnJournal->sum('debit'), $returnJournal->sum('credit'));
    }

    public function test_customer_return_restores_stock_to_the_original_fifo_layer(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-fifo-customer-return');
        $purchaseReviewer = $this->makeUser('Kepala Admin', 'reviewer-fifo-customer-return');
        $seller = $this->makeUser('Sales', 'seller-fifo-customer-return');
        $salesReviewer = $this->makeUser('Admin Penjualan', 'reviewer-sale-fifo-return');
        $returnActor = $this->makeUser('Admin Penjualan', 'return-admin-fifo');
        $supplier = Supplier::create(['supplier_code' => 'VD-00000000000000000021', 'name' => 'Supplier FIFO Return']);
        $customer = Customer::create(['id' => 'PL-00000000000000000021', 'name' => 'Customer FIFO Return']);
        $product = Product::create(['code' => 'BR-00000000000000000021', 'name' => 'Kain Customer Return', 'category' => 'Kain', 'stock_quantity' => 0, 'unit_price' => 200]);

        $purchase = Purchase::create([
            'invoice_number' => 'PM-00000000000000000021', 'supplier_code' => $supplier->getKey(),
            'transaction_date' => '2026-11-01', 'payment_type' => 'cash', 'tax_mode' => 'exclusive',
            'tax_rate' => 0, 'tax_amount' => 0, 'shipping_cost' => 0, 'purchase_discount' => 0,
            'total' => 500, 'status' => 'pending', 'created_by' => $buyer->getKey(),
        ]);
        PurchaseDetail::create([
            'purchase_invoice_number' => $purchase->getKey(), 'product_code' => $product->getKey(),
            'quantity' => 5, 'unit_price' => 100, 'subtotal' => 500,
        ]);
        app(VerificationService::class)->verifikasiPembelian($purchase, $purchaseReviewer);

        $sale = Sale::create([
            'id' => 'PJ-00000000000000000021', 'customer_id' => $customer->getKey(),
            'transaction_date' => '2026-11-02', 'payment_type' => 'cash', 'tax_mode' => 'exclusive',
            'tax_rate' => 11, 'tax_amount' => 66, 'cash_discount_rate' => 0,
            'total' => 666, 'status' => 'pending', 'created_by' => $seller->getKey(),
        ]);
        SaleDetail::create([
            'sale_id' => $sale->getKey(), 'product_code' => $product->getKey(),
            'quantity' => 3, 'unit_price' => 200, 'subtotal' => 600,
        ]);
        app(VerificationService::class)->verifikasiPenjualan($sale, $salesReviewer);
        $saleJournal = \App\Models\JournalEntry::query()
            ->where('source_type', 'sale_revenue')->where('source_id', $sale->getKey())->get();
        $this->assertCount(4, $saleJournal);
        $this->assertEquals(66, (float) $saleJournal->firstWhere('account_code', '2105')->credit);
        $this->assertEquals($saleJournal->sum('debit'), $saleJournal->sum('credit'));

        $return = app(SaleReturnService::class)->tambahRetur([
            'sale_id' => $sale->getKey(), 'transaction_date' => '2026-11-03',
            'reason' => 'Barang dikembalikan pelanggan',
            'items' => [['product_code' => $product->getKey(), 'quantity' => 1]],
        ], $returnActor);

        $this->assertSame('verified', $return->status);
        $this->assertSame('3.00', $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('journal_entries', ['source_type' => 'sale_return', 'source_id' => $return->getKey()]);
        $returnJournal = \App\Models\JournalEntry::query()
            ->where('source_type', 'sale_return')->where('source_id', $return->getKey())->get();
        $this->assertCount(4, $returnJournal);
        $this->assertEquals(22, (float) $returnJournal->firstWhere('account_code', '2105')->debit);
        $this->assertEquals($returnJournal->sum('debit'), $returnJournal->sum('credit'));

        $layer = InventoryLayer::where('purchase_invoice_number', $purchase->getKey())->firstOrFail();
        $this->assertSame('3.00', $layer->fresh()->remaining_quantity);
        $this->assertSame('3.00', $product->fresh()->stock_quantity);
        $this->assertSame('1.00', InventoryLayerConsumption::where('sale_detail_id', $sale->details()->first()->getKey())->value('returned_quantity'));
        $this->assertSame('100.00', $return->fresh()->details->first()->cost_subtotal);
        $this->assertSame('200.00', $return->fresh()->taxable_amount);
        $this->assertSame('22.00', $return->fresh()->tax_amount);
        $this->assertSame('222.00', $return->fresh()->total);
    }

    public function test_sale_is_not_approved_when_stock_has_no_fifo_cost_layers(): void
    {
        $seller = $this->makeUser('Sales', 'seller-no-layer');
        $salesReviewer = $this->makeUser('Admin Penjualan', 'reviewer-no-layer');
        $customer = Customer::create(['id' => 'PL-00000000000000000003', 'name' => 'Customer tanpa layer']);
        $product = Product::create(['code' => 'BR-00000000000000000003', 'name' => 'Kain tanpa layer', 'category' => 'Kain', 'stock_quantity' => 5, 'unit_price' => 100]);
        $sale = Sale::create([
            'id' => 'PJ-00000000000000000012', 'customer_id' => $customer->getKey(), 'transaction_date' => now()->toDateString(),
            'payment_type' => 'cash', 'tax_mode' => 'exclusive', 'tax_rate' => 0, 'tax_amount' => 0,
            'cash_discount_rate' => 0, 'total' => 100, 'status' => 'pending', 'created_by' => $seller->getKey(),
        ]);
        SaleDetail::create(['sale_id' => $sale->getKey(), 'product_code' => $product->getKey(), 'quantity' => 1, 'unit_price' => 100, 'subtotal' => 100]);

        try {
            app(VerificationService::class)->verifikasiPenjualan($sale, $salesReviewer);
            $this->fail('Penjualan dengan saldo tanpa layer FIFO seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('sale', $exception->errors());
        }

        $this->assertSame('pending', $sale->fresh()->status);
        $this->assertSame('5.00', $product->fresh()->stock_quantity);
    }

    private function makeUser(string $roleName, string $username): User
    {
        $role = Role::findByName($roleName, 'web');
        $user = User::create([
            'name' => $username, 'username' => $username,
            'email' => $username.'@example.test', 'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$role]);
        Employee::create([
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 10), 20, '0', STR_PAD_LEFT),
            'name' => $username, 'company_email' => $user->email,
            'role_id' => $role->id, 'user_id' => $user->getKey(), 'is_active' => true,
        ]);
        return $user;
    }
}
