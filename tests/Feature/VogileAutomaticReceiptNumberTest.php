<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileAutomaticReceiptNumberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VogileAccessSeeder::class);
    }

    public function test_receipt_number_is_not_entered_on_form_and_is_generated_when_sale_is_saved(): void
    {
        $role = Role::findByName('Sales', 'web');
        $user = User::create([
            'name' => 'Sales Uji',
            'username' => 'sales-receipt-auto',
            'email' => 'sales-receipt-auto@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$role]);

        Employee::create([
            'employee_code' => 'KY-00000000000000000091',
            'name' => 'Sales Uji',
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'id' => 'PL-00000000000000000091',
            'name' => 'Pelanggan Faktur Uji',
            'address' => 'Jl. Contoh No. 1',
        ]);
        $product = Product::create([
            'code' => 'BR-00000000000000000091',
            'name' => 'Barang Faktur Uji',
            'stock_quantity' => 10,
            'unit_price' => 15000,
        ]);

        $this->actingAs($user)
            ->get(route('sales.create'))
            ->assertOk()
            ->assertDontSee('name="receipt_number"', false)
            ->assertSee('Nomor faktur dibuat otomatis')
            ->assertSee('id="sale-due-date-field" hidden', false);

        $this->actingAs($user)->post(route('sales.store'), [
            'customer_id' => $customer->getKey(),
            'transaction_date' => '2026-11-28',
            'payment_type' => 'cash',
            'sales_discount' => 0,
            'items' => [[
                'product_code' => $product->getKey(),
                'quantity' => 2,
                'unit_price' => 15000,
            ]],
        ])->assertRedirect();

        $sale = Sale::query()->firstOrFail();
        $this->assertSame('26026375 - 21', $sale->receipt_number);
        $this->assertEquals(11.00, (float) $sale->tax_rate);
        $this->assertEquals(3300.00, (float) $sale->tax_amount);
        $this->assertEquals(33300.00, (float) $sale->total);
        $this->assertNull($sale->due_date, 'Penjualan tunai tidak boleh menyimpan tanggal jatuh tempo.');
        $this->assertDatabaseHas('sales', [
            'id' => $sale->getKey(),
            'receipt_number' => '26026375 - 21',
        ]);

        $this->actingAs($user)->get(route('sales.index'))
            ->assertOk()
            ->assertSee('26026375 - 21')
            ->assertSee('Lihat Faktur');

        $this->actingAs($user)->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('FAKTUR')
            ->assertSee('Dikirim Kepada')
            ->assertSee('Disc<br>Promo', false)
            ->assertSee('Jl. Contoh No. 1')
            ->assertSee('TUNAI')
            ->assertDontSee('Jatuh Tempo');
    }
}
