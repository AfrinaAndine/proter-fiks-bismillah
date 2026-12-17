<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogilePurchaseDueDateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VogileAccessSeeder::class);
        Storage::fake('local');
    }

    public function test_credit_purchase_requires_due_date(): void
    {
        $buyer = $this->makeUser();

        $this->actingAs($buyer)->from(route('purchases.create'))
            ->post(route('purchases.store'), $this->payload('credit'))
            ->assertRedirect(route('purchases.create'))
            ->assertSessionHasErrors([
                'due_date' => 'Tanggal jatuh tempo wajib diisi untuk pembelian kredit.',
            ]);

        $this->assertSame(0, Purchase::count());

        $this->actingAs($buyer)
            ->post(route('purchases.store'), $this->payload('credit', '2026-12-28'))
            ->assertRedirect(route('purchases.index'));

        $this->assertSame('2026-12-28', substr((string) Purchase::firstOrFail()->due_date, 0, 10));
    }

    public function test_cash_purchase_due_date_is_optional(): void
    {
        $this->actingAs($this->makeUser())
            ->post(route('purchases.store'), $this->payload('cash'))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('purchases.index'));

        $this->assertSame(1, Purchase::count());
    }

    public function test_form_toggles_due_date_requirement_by_payment_type(): void
    {
        $this->actingAs($this->makeUser())
            ->get(route('purchases.create'))
            ->assertOk()
            ->assertSee('id="due-date-required-mark"', false)
            ->assertSee('syncDueDateRequirement', false)
            ->assertSee('Opsional untuk pembelian tunai.');
    }

    private function payload(string $paymentType, ?string $dueDate = null): array
    {
        $supplier = Supplier::firstOrCreate(
            ['supplier_code' => 'VD-00000000000000000210'],
            ['name' => 'Supplier Jatuh Tempo Uji'],
        );
        $product = Product::firstOrCreate(['code' => 'BR-00000000000000000210'], [
            'name' => 'Barang Jatuh Tempo Uji',
            'category' => 'Bahan Baku',
            'unit' => 'PCS',
            'stock_quantity' => 0,
            'unit_price' => 1000,
        ]);

        return array_filter([
            'transaction_date' => '2026-11-28',
            'supplier_code' => $supplier->getKey(),
            'payment_type' => $paymentType,
            'due_date' => $dueDate,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'items' => [[
                'product_code' => $product->getKey(),
                'quantity' => 2,
                'unit_price' => 1000,
            ]],
            'receipt_file' => UploadedFile::fake()->create('struk.pdf', 100, 'application/pdf'),
        ], fn ($value) => $value !== null);
    }

    private function makeUser(): User
    {
        $role = Role::findByName('Admin Pembelian', 'web');
        $user = User::create([
            'name' => 'buyer-due-date',
            'username' => 'buyer-due-date',
            'email' => 'buyer-due-date@example.test',
            'password' => 'PasswordUji123!',
        ]);
        $user->syncRoles([$role]);

        Employee::create([
            'employee_code' => 'KY-'.str_pad('210', 20, '0', STR_PAD_LEFT),
            'name' => 'buyer-due-date',
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }
}
