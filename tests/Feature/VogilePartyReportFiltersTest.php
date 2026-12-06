<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogilePartyReportFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VogileAccessSeeder::class);
    }

    public function test_supplier_and_customer_filters_scope_their_related_reports_and_totals(): void
    {
        $owner = $this->makeOwner();
        $supplierOne = Supplier::create(['supplier_code' => 'VD-FILTER-1', 'name' => 'Supplier Satu']);
        $supplierTwo = Supplier::create(['supplier_code' => 'VD-FILTER-2', 'name' => 'Supplier Dua']);
        $customerOne = Customer::create(['id' => 'PL-FILTER-1', 'name' => 'Pelanggan Satu']);
        $customerTwo = Customer::create(['id' => 'PL-FILTER-2', 'name' => 'Pelanggan Dua']);

        $this->createPurchase('PM-FILTER-1', $supplierOne, 100, $owner);
        $this->createPurchase('PM-FILTER-2', $supplierTwo, 200, $owner);
        $this->createSale('PJ-FILTER-1', $customerOne, 300, $owner);
        $this->createSale('PJ-FILTER-2', $customerTwo, 400, $owner);

        $purchases = $this->actingAs($owner)->get(route('reports.purchases', [
            'supplier_code' => $supplierOne->getKey(),
        ]))->assertOk()->assertSee('name="supplier_code"', false)->assertSee('Supplier Satu')
            ->assertViewHas('total', 100);
        $this->assertSame(['PM-FILTER-1'], $purchases->viewData('purchases')->getCollection()->pluck('invoice_number')->all());

        $payables = $this->actingAs($owner)->get(route('reports.payables', [
            'supplier_code' => $supplierOne->getKey(),
        ]))->assertOk()->assertSee('name="supplier_code"', false)->assertSee('Supplier Satu');
        $this->assertSame(['PM-FILTER-1'], $payables->viewData('purchases')->pluck('invoice_number')->all());

        $sales = $this->actingAs($owner)->get(route('reports.sales', [
            'customer_id' => $customerOne->getKey(),
        ]))->assertOk()->assertSee('name="customer_id"', false)->assertSee('Pelanggan Satu')
            ->assertViewHas('total', 300);
        $this->assertSame(['PJ-FILTER-1'], $sales->viewData('sales')->getCollection()->pluck('id')->all());

        $receivables = $this->actingAs($owner)->get(route('reports.receivables', [
            'customer_id' => $customerOne->getKey(),
        ]))->assertOk()->assertSee('name="customer_id"', false)->assertSee('Pelanggan Satu');
        $this->assertSame(['PJ-FILTER-1'], $receivables->viewData('sales')->pluck('id')->all());
    }

    private function createPurchase(string $invoiceNumber, Supplier $supplier, float $total, User $creator): void
    {
        Purchase::query()->create([
            'invoice_number' => $invoiceNumber,
            'supplier_code' => $supplier->getKey(),
            'transaction_date' => '2026-12-01',
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => $total,
            'status' => 'verified',
            'created_by' => $creator->getKey(),
        ]);
    }

    private function createSale(string $id, Customer $customer, float $total, User $creator): void
    {
        Sale::query()->create([
            'id' => $id,
            'customer_id' => $customer->getKey(),
            'transaction_date' => '2026-12-01',
            'payment_type' => 'credit',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'sales_discount' => 0,
            'cash_discount_rate' => 0,
            'total' => $total,
            'status' => 'verified',
            'created_by' => $creator->getKey(),
        ]);
    }

    private function makeOwner(): User
    {
        $role = Role::findByName('Owner', 'web');
        $user = User::query()->create([
            'name' => 'Owner Laporan',
            'username' => 'owner-party-report',
            'email' => 'owner-party-report@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$role]);

        Employee::query()->create([
            'employee_code' => 'KY-PARTY-REPORT',
            'name' => $user->name,
            'company_email' => $user->email,
            'role_id' => $role->getKey(),
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }
}
