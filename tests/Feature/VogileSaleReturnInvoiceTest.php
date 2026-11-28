<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\SaleReturnDetail;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileSaleReturnInvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VogileAccessSeeder::class);
    }

    public function test_admin_penjualan_can_open_and_print_sale_return_form(): void
    {
        $sales = $this->makeUser('Sales', 'sales-return-invoice-owner');
        $adminPenjualan = $this->makeUser('Admin Penjualan', 'admin-sale-return-invoice');
        $customer = Customer::create([
            'id' => 'PL-00000000000000000171',
            'name' => 'Toko Uji Retur',
            'address' => 'Jl. Contoh No. 10, Padang',
        ]);
        $product = Product::create([
            'code' => 'BR-00000000000000000171',
            'name' => 'Cantong Peket 10 kg',
            'category' => 'Barang Jadi',
            'unit' => 'PCS',
            'stock_quantity' => 0,
            'unit_price' => 25000,
        ]);
        $sale = Sale::create([
            'id' => 'PJ-00000000000000000171',
            'receipt_number' => '26026375 - 21',
            'customer_id' => $customer->getKey(),
            'transaction_date' => '2026-11-25',
            'payment_type' => 'cash',
            'tax_mode' => 'exclusive',
            'tax_rate' => 11,
            'tax_amount' => 2750,
            'sales_discount' => 0,
            'cash_discount_rate' => 0,
            'total' => 27750,
            'status' => 'verified',
            'created_by' => $sales->getKey(),
        ]);
        $return = SaleReturn::create([
            'return_number' => 'RJ-00000000000000000171',
            'sale_id' => $sale->getKey(),
            'transaction_date' => '2026-11-28',
            'reason' => 'Barang tidak sesuai pesanan',
            'total' => 27750,
            'tax_mode' => 'exclusive',
            'taxable_amount' => 25000,
            'tax_rate' => 11,
            'tax_amount' => 2750,
            'status' => 'verified',
            'created_by' => $adminPenjualan->getKey(),
        ]);
        SaleReturnDetail::create([
            'sale_return_number' => $return->getKey(),
            'product_code' => $product->getKey(),
            'quantity' => 1,
            'unit_price' => 25000,
            'subtotal' => 25000,
        ]);

        $this->actingAs($adminPenjualan)
            ->get(route('sale-returns.show', $return))
            ->assertOk()
            ->assertSee('FORM RETUR')
            ->assertSee('Toko Uji Retur')
            ->assertSee('Jl. Contoh No. 10, Padang')
            ->assertSee('Cantong Peket 10 kg')
            ->assertSee('JUMLAH')
            ->assertSee('Ditarik Oleh')
            ->assertSee('Cetak Form Retur');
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
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 171), 20, '0', STR_PAD_LEFT),
            'name' => $username,
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }
}
