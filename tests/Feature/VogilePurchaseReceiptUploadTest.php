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

class VogilePurchaseReceiptUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VogileAccessSeeder::class);
    }

    public function test_admin_pembelian_can_upload_receipt_and_kepala_admin_can_preview_it_from_purchase_verification_list(): void
    {
        Storage::fake('local');

        $buyer = $this->makeUser('Admin Pembelian', 'buyer-purchase-receipt');
        $reviewer = $this->makeUser('Kepala Admin', 'reviewer-purchase-receipt');
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000000110',
            'name' => 'Supplier Dokumen Uji',
        ]);
        $product = Product::create([
            'code' => 'BR-00000000000000000110',
            'name' => 'Barang Dokumen Uji',
            'category' => 'Bahan Baku',
            'unit' => 'PCS',
            'stock_quantity' => 0,
            'unit_price' => 1000,
        ]);

        $this->actingAs($buyer)
            ->get(route('purchases.create'))
            ->assertOk()
            ->assertSee('name="receipt_file"', false)
            ->assertSee('enctype="multipart/form-data"', false);

        $response = $this->actingAs($buyer)->post(route('purchases.store'), [
            'transaction_date' => '2026-11-28',
            'supplier_code' => $supplier->getKey(),
            'payment_type' => 'cash',
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'items' => [[
                'product_code' => $product->getKey(),
                'quantity' => 2,
                'unit_price' => 1000,
            ]],
            'receipt_file' => UploadedFile::fake()->create('struk-pembelian.pdf', 100, 'application/pdf'),
        ]);

        $purchase = Purchase::query()->latest('created_at')->firstOrFail();

        $response->assertRedirect(route('purchases.index'));
        $this->assertNotNull($purchase->receipt_path);
        $this->assertSame('struk-pembelian.pdf', $purchase->receipt_original_name);
        Storage::disk('local')->assertExists($purchase->receipt_path);

        $this->actingAs($reviewer)
            ->get(route('purchases.index'))
            ->assertOk()
            ->assertSee('struk-pembelian.pdf')
            ->assertSee('Lihat Dokumen')
            ->assertSee(route('purchases.receipt', $purchase))
            ->assertDontSee('Detail Pembelian');

        $previewResponse = $this->actingAs($reviewer)
            ->get(route('purchases.receipt', $purchase))
            ->assertOk()
            ->assertHeader('content-disposition');
        $this->assertStringContainsString('inline', (string) $previewResponse->headers->get('content-disposition'));
    }

    public function test_receipt_upload_is_optional_for_existing_purchase_workflow(): void
    {
        Storage::fake('local');

        $buyer = $this->makeUser('Admin Pembelian', 'buyer-purchase-no-receipt');
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000000111',
            'name' => 'Supplier Tanpa Dokumen',
        ]);
        $product = Product::create([
            'code' => 'BR-00000000000000000111',
            'name' => 'Barang Tanpa Dokumen',
            'category' => 'Bahan Baku',
            'unit' => 'PCS',
            'stock_quantity' => 0,
            'unit_price' => 500,
        ]);

        $this->actingAs($buyer)->post(route('purchases.store'), [
            'transaction_date' => '2026-11-28',
            'supplier_code' => $supplier->getKey(),
            'payment_type' => 'cash',
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'items' => [[
                'product_code' => $product->getKey(),
                'quantity' => 1,
                'unit_price' => 500,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('purchases', [
            'supplier_code' => $supplier->getKey(),
            'receipt_path' => null,
            'receipt_original_name' => null,
        ]);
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
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 110), 20, '0', STR_PAD_LEFT),
            'name' => $username,
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }
}
