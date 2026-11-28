<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Supplier;
use Database\Seeders\VogileAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileMasterTransactionAccessRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VogileAccessSeeder::class);
    }

    public function test_master_data_exposes_create_read_and_update_routes_but_not_delete_routes(): void
    {
        $routes = app('router')->getRoutes();

        foreach (['employees', 'accounts', 'products', 'customers', 'suppliers'] as $resource) {
            foreach (['index', 'create', 'store', 'edit', 'update'] as $action) {
                $this->assertNotNull(
                    $routes->getByName($resource . '.' . $action),
                    "Route {$resource}.{$action} harus tersedia untuk CRU master data."
                );
            }

            $this->assertNull(
                $routes->getByName($resource . '.destroy'),
                "Master data {$resource} tidak boleh menyediakan fitur hapus."
            );
        }
    }

    public function test_transaction_resources_do_not_expose_update_or_delete_routes(): void
    {
        $routes = app('router')->getRoutes();

        $this->assertNull($routes->getByName('purchase-orders.index'), 'VOGILE tidak menggunakan modul Purchase Order.');
        $this->assertNotNull($routes->getByName('purchases.create'), 'Input pembelian langsung harus tersedia tanpa Purchase Order.');
        $this->assertNotNull($routes->getByName('purchases.store'), 'Penyimpanan pembelian langsung harus tersedia.');

        foreach ([
            'purchases',
            'purchase-returns',
            'sales',
            'sale-returns',
            'payable-payments',
            'receivable-payments',
            'expenses',
        ] as $resource) {
            $this->assertNull($routes->getByName($resource . '.update'), "Transaksi {$resource} tidak boleh diedit.");
            $this->assertNull($routes->getByName($resource . '.destroy'), "Transaksi {$resource} tidak boleh dihapus.");
        }
    }

    public function test_non_coa_master_data_codes_cannot_be_changed_after_creation(): void
    {
        $role = Role::findByName('Sales', 'web');

        $product = Product::create([
            'code' => 'BR-00000000000000000001',
            'name' => 'Produk Uji',
            'stock_quantity' => 0,
            'unit_price' => 1000,
        ]);
        $customer = Customer::create(['id' => 'PL-00000000000000000001', 'name' => 'Pelanggan Uji']);
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000000001',
            'name' => 'Supplier Uji',
        ]);
        $employee = Employee::create([
            'employee_code' => 'KY-00000000000000000001',
            'name' => 'Karyawan Uji',
            'company_email' => 'karyawan@example.test',
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $cases = [
            [$product, 'code', 'BR-00000000000000000002'],
            [$customer, 'id', 'PL-00000000000000000002'],
            [$supplier, 'supplier_code', 'VD-00000000000000000002'],
            [$employee, 'employee_code', 'KY-00000000000000000002'],
        ];

        foreach ($cases as [$model, $key, $replacement]) {
            $original = $model->getAttribute($key);
            $model->setAttribute($key, $replacement);

            try {
                $model->save();
                $this->fail("Kode master data {$key} seharusnya tidak dapat diubah.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey($key, $exception->errors());
            }

            $this->assertSame($original, $model->getOriginal($key));
            $this->assertDatabaseHas($model->getTable(), [$key => $original]);
            $this->assertDatabaseMissing($model->getTable(), [$key => $replacement]);
            $model->setAttribute($key, $original);
        }
    }

    public function test_owner_can_change_coa_code_and_references_follow_the_new_code(): void
    {
        $ownerRole = Role::findByName('Owner', 'web');
        $user = \App\Models\User::create([
            'name' => 'Owner Uji',
            'username' => 'owner.coa',
            'email' => 'owner.coa@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$ownerRole]);

        Employee::create([
            'employee_code' => 'KY-00000000000000000002',
            'name' => 'Owner Uji',
            'company_email' => 'owner.coa@example.test',
            'role_id' => $ownerRole->id,
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $account = ChartOfAccount::create([
            'code' => '1101',
            'name' => 'Kas',
            'category' => 'Aset',
            'normal_balance' => 'debit',
            'status' => 'active',
        ]);

        \App\Models\JournalEntry::create([
            'source_type' => 'test',
            'source_id' => 'TEST-001',
            'account_code' => '1101',
            'debit' => 1000,
            'credit' => 0,
            'description' => 'Jurnal uji COA',
            'entry_date' => '2026-11-22',
        ]);

        \App\Models\OperationalExpense::create([
            'id' => 'BO-00000000000000000001',
            'account_code' => '1101',
            'name' => 'Beban uji',
            'transaction_date' => '2026-11-22',
            'total' => 1000,
            'status' => 'recorded',
        ]);

        \Illuminate\Support\Facades\DB::table('transaction_account_mappings')->insert([
            'transaction_type' => 'expense',
            'debit_account_code' => '1101',
            'credit_account_code' => null,
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('accounts.edit', $account))
            ->assertOk()
            ->assertSee('name="code"', false);

        $this->actingAs($user)
            ->put(route('accounts.update', $account), [
                'code' => '1109',
                'name' => 'Kas Utama',
                'category' => 'Aset',
                'normal_balance' => 'debit',
                'status' => 'active',
            ])
            ->assertRedirect(route('accounts.index'));

        $this->assertDatabaseMissing('chart_of_accounts', ['code' => '1101']);
        $this->assertDatabaseHas('chart_of_accounts', [
            'code' => '1109',
            'name' => 'Kas Utama',
        ]);
        $this->assertDatabaseHas('journal_entries', ['account_code' => '1109']);
        $this->assertDatabaseHas('operational_expenses', ['account_code' => '1109']);
        $this->assertDatabaseHas('transaction_account_mappings', ['debit_account_code' => '1109']);
    }

    public function test_owner_cannot_change_coa_code_to_an_existing_code(): void
    {
        $ownerRole = Role::findByName('Owner', 'web');
        $user = \App\Models\User::create([
            'name' => 'Owner Uji',
            'username' => 'owner.coa.unique',
            'email' => 'owner.coa.unique@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$ownerRole]);

        Employee::create([
            'employee_code' => 'KY-00000000000000000003',
            'name' => 'Owner Uji',
            'company_email' => 'owner.coa.unique@example.test',
            'role_id' => $ownerRole->id,
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $account = ChartOfAccount::create([
            'code' => '1101',
            'name' => 'Kas',
            'category' => 'Aset',
            'normal_balance' => 'debit',
            'status' => 'active',
        ]);
        ChartOfAccount::create([
            'code' => '1102',
            'name' => 'Bank',
            'category' => 'Aset',
            'normal_balance' => 'debit',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->from(route('accounts.edit', $account))
            ->put(route('accounts.update', $account), [
                'code' => '1102',
                'name' => 'Kas',
                'category' => 'Aset',
                'normal_balance' => 'debit',
                'status' => 'active',
            ])
            ->assertRedirect(route('accounts.edit', $account))
            ->assertSessionHasErrors('code');

        $this->assertDatabaseHas('chart_of_accounts', ['code' => '1101', 'name' => 'Kas']);
        $this->assertDatabaseHas('chart_of_accounts', ['code' => '1102', 'name' => 'Bank']);
    }
}
