<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Customer;
use App\Models\InventoryLayer;
use App\Models\InventoryLayerConsumption;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Supplier;
use App\Services\VerificationService;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Database\Seeders\VogileCoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileOpeningStockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([VogileAccessSeeder::class, VogileCoaSeeder::class]);
    }

    public function test_initial_stock_is_entered_when_creating_product_and_becomes_first_fifo_layer(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-opening-stock');

        $response = $this->actingAs($buyer)->post(route('products.store'), [ 'tax_id' => 'non_ppn', 'unit' => 'PCS',
            'name' => 'Benang Saldo Awal',
            'category' => 'Food',
            'unit_price' => 150000,
            'opening_stock_quantity' => 100,
            'opening_stock_date' => '2026-01-01',
            'opening_unit_cost' => 125000,
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::query()->where('name', 'Benang Saldo Awal')->firstOrFail();
        $this->assertSame('100.00', $product->stock_quantity);
        $this->assertSame('100.00', $product->opening_stock_quantity);
        $this->assertSame('2026-01-01', $product->opening_stock_date->format('Y-m-d'));
        $this->assertSame('125000.000000', $product->opening_unit_cost);

        $this->assertDatabaseHas('inventory_layers', [
            'product_code' => $product->code,
            'source_type' => 'opening',
            'purchase_invoice_number' => null,
            'initial_quantity' => 100,
            'remaining_quantity' => 100,
            'unit_cost' => 125000,
        ]);
        $this->assertTrue(
            InventoryLayer::query()
                ->where('product_code', $product->code)
                ->where('source_type', 'opening')
                ->whereDate('received_date', '2026-01-01')
                ->exists(),
            'Tanggal layer saldo awal harus sesuai dengan tanggal yang diinput.'
        );
    }

    public function test_opening_cost_and_date_are_required_when_opening_quantity_is_positive(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-opening-validation');

        $this->actingAs($buyer)->from(route('products.create'))
            ->post(route('products.store'), [ 'tax_id' => 'non_ppn', 'unit' => 'PCS',
                'name' => 'Barang Tanpa Nilai Awal',
                'category' => 'Food',
                'unit_price' => 150000,
                'opening_stock_quantity' => 5,
                'opening_stock_date' => null,
                'opening_unit_cost' => null,
            ])
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors(['opening_stock_date', 'opening_unit_cost']);

        $this->assertDatabaseMissing('products', ['name' => 'Barang Tanpa Nilai Awal']);
    }

    public function test_future_opening_stock_date_is_rejected_when_opening_quantity_is_positive(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-opening-future-date');

        $this->actingAs($buyer)->from(route('products.create'))
            ->post(route('products.store'), [ 'tax_id' => 'non_ppn', 'unit' => 'PCS',
                'name' => 'Barang Tanggal Saldo Awal Masa Depan',
                'category' => 'Food',
                'unit_price' => 150000,
                'opening_stock_quantity' => 5,
                'opening_stock_date' => now()->addDay()->toDateString(),
                'opening_unit_cost' => 125000,
            ])
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors('opening_stock_date');

        $this->assertDatabaseMissing('products', ['name' => 'Barang Tanggal Saldo Awal Masa Depan']);
    }

    public function test_zero_opening_unit_cost_is_accepted_for_positive_opening_stock(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-opening-zero-cost');

        $this->actingAs($buyer)->post(route('products.store'), [ 'tax_id' => 'non_ppn', 'unit' => 'PCS',
            'name' => 'Barang Biaya Saldo Awal Nol',
            'category' => 'Food',
            'unit_price' => 150000,
            'opening_stock_quantity' => 5,
            'opening_stock_date' => now()->toDateString(),
            'opening_unit_cost' => 0,
        ])->assertRedirect(route('products.index'));

        $product = Product::query()->where('name', 'Barang Biaya Saldo Awal Nol')->firstOrFail();
        $this->assertSame('5.00', $product->opening_stock_quantity);
        $this->assertSame('0.000000', $product->opening_unit_cost);
        $this->assertDatabaseHas('inventory_layers', [
            'product_code' => $product->code,
            'source_type' => 'opening',
            'unit_cost' => 0,
        ]);
    }

    public function test_negative_opening_stock_quantity_and_cost_are_rejected_on_their_fields(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-opening-negative-values');
        $basePayload = [ 'tax_id' => 'non_ppn', 'unit' => 'PCS',
            'category' => 'Food',
            'unit_price' => 150000,
            'opening_stock_quantity' => 5,
            'opening_stock_date' => now()->toDateString(),
            'opening_unit_cost' => 125000,
        ];

        foreach ([
            ['field' => 'opening_stock_quantity', 'value' => -0.01],
            ['field' => 'opening_unit_cost', 'value' => -0.01],
        ] as $index => $case) {
            $payload = [...$basePayload, 'name' => 'Nilai Saldo Awal Negatif '.$index];
            $payload[$case['field']] = $case['value'];

            $this->actingAs($buyer)->from(route('products.create'))
                ->post(route('products.store'), $payload)
                ->assertRedirect(route('products.create'))
                ->assertSessionHasErrors($case['field']);
        }
    }

    public function test_opening_balance_and_current_stock_cannot_be_changed_from_product_update(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-opening-immutable');

        $this->actingAs($buyer)->post(route('products.store'), [ 'tax_id' => 'non_ppn', 'unit' => 'PCS',
            'name' => 'Barang Stok Tetap',
            'category' => 'Food',
            'unit_price' => 150000,
            'opening_stock_quantity' => 8,
            'opening_stock_date' => '2026-01-01',
            'opening_unit_cost' => 120000,
        ])->assertRedirect(route('products.index'));

        $product = Product::query()->where('name', 'Barang Stok Tetap')->firstOrFail();

        $this->actingAs($buyer)->put(route('products.update', $product), [ 'tax_id' => 'non_ppn',
            'name' => 'Barang Stok Tetap Revisi',
            'category' => 'Food',
            'unit_price' => 160000,
            'opening_stock_quantity' => 80,
            'opening_stock_date' => '2026-02-01',
            'opening_unit_cost' => 999999,
            'stock_quantity' => 80,
        ])->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertSame('Barang Stok Tetap Revisi', $product->name);
        $this->assertSame('8.00', $product->stock_quantity);
        $this->assertSame('8.00', $product->opening_stock_quantity);
        $this->assertSame('2026-01-01', $product->opening_stock_date->format('Y-m-d'));
        $this->assertSame('120000.000000', $product->opening_unit_cost);

        $this->expectException(ValidationException::class);
        $product->forceFill(['stock_quantity' => 99])->save();
    }

    public function test_stock_card_displays_opening_balance_layer_as_first_fifo_source(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-opening-stock-card');

        $this->actingAs($buyer)->post(route('products.store'), [ 'tax_id' => 'non_ppn', 'unit' => 'PCS',
            'name' => 'Kain Saldo Awal',
            'category' => 'Food',
            'unit_price' => 200000,
            'opening_stock_quantity' => 12,
            'opening_stock_date' => '2026-01-01',
            'opening_unit_cost' => 175000,
        ])->assertRedirect(route('products.index'));

        $product = Product::query()->where('name', 'Kain Saldo Awal')->firstOrFail();

        $this->actingAs($buyer)
            ->get(route('reports.stock-card', ['product_code' => $product->code]))
            ->assertOk()
            ->assertSee('Saldo Awal')
            ->assertSee('Saldo Awal Master Data Barang');
    }


    public function test_sale_consumes_opening_balance_before_later_purchase_layers(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-opening-fifo');
        $purchaseReviewer = $this->makeUser('Kepala Admin', 'reviewer-opening-fifo');
        $seller = $this->makeUser('Sales', 'seller-opening-fifo');
        $salesReviewer = $this->makeUser('Admin Penjualan', 'sales-reviewer-opening-fifo');

        $this->actingAs($buyer)->post(route('products.store'), [ 'tax_id' => 'non_ppn', 'unit' => 'PCS',
            'name' => 'Barang FIFO Pembuka',
            'category' => 'Food',
            'unit_price' => 200000,
            'opening_stock_quantity' => 10,
            'opening_stock_date' => '2026-01-01',
            'opening_unit_cost' => 100000,
        ])->assertRedirect(route('products.index'));

        $product = Product::query()->where('name', 'Barang FIFO Pembuka')->firstOrFail();
        $supplier = Supplier::create(['supplier_code' => 'VD-00000000000000000088', 'name' => 'Supplier FIFO Pembuka']);
        $purchase = Purchase::create([
            'invoice_number' => 'PM-00000000000000000088',
            'supplier_code' => $supplier->getKey(),
            'transaction_date' => '2026-02-01',
            'payment_type' => 'cash',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => 750000,
            'status' => 'pending',
            'created_by' => $buyer->getKey(),
        ]);
        PurchaseDetail::create([
            'purchase_invoice_number' => $purchase->getKey(),
            'product_code' => $product->getKey(),
            'quantity' => 5,
            'unit_price' => 150000,
            'subtotal' => 750000,
        ]);
        app(VerificationService::class)->verifikasiPembelian($purchase, $purchaseReviewer);

        $customer = Customer::create(['id' => 'PL-00000000000000000088', 'name' => 'Customer FIFO Pembuka']);
        $sale = Sale::create([
            'id' => 'PJ-00000000000000000088',
            'customer_id' => $customer->getKey(),
            'transaction_date' => '2026-02-02',
            'payment_type' => 'cash',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'cash_discount_rate' => 0,
            'total' => 2400000,
            'status' => 'pending',
            'created_by' => $seller->getKey(),
        ]);
        $saleDetail = SaleDetail::create([
            'sale_id' => $sale->getKey(),
            'product_code' => $product->getKey(),
            'quantity' => 12,
            'unit_price' => 200000,
            'subtotal' => 2400000,
        ]);

        app(VerificationService::class)->verifikasiPenjualan($sale, $salesReviewer);

        $openingLayer = InventoryLayer::query()
            ->where('product_code', $product->code)
            ->where('source_type', 'opening')
            ->firstOrFail();
        $purchaseLayer = InventoryLayer::query()
            ->where('purchase_invoice_number', $purchase->getKey())
            ->firstOrFail();

        $this->assertSame('0.00', $openingLayer->fresh()->remaining_quantity);
        $this->assertSame('3.00', $purchaseLayer->fresh()->remaining_quantity);
        $this->assertSame('108333.333333', $saleDetail->fresh()->unit_cost);
        $this->assertSame('1300000.00', $saleDetail->fresh()->cost_subtotal);
        $this->assertSame('3.00', $product->fresh()->stock_quantity);
        $this->assertSame(2, InventoryLayerConsumption::query()->where('sale_detail_id', $saleDetail->getKey())->count());
    }

    private function makeUser(string $roleName, string $username): User
    {
        $role = Role::findByName($roleName, 'web');
        $user = User::create([
            'name' => $username,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$role]);

        Employee::create([
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 1), 20, '0', STR_PAD_LEFT),
            'name' => $username,
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }
}
