<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\InventoryLayer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseReturnService;
use App\Services\VerificationService;
use Database\Seeders\VogileAccessSeeder;
use Database\Seeders\VogileCoaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogilePurchaseReturnDocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([VogileAccessSeeder::class, VogileCoaSeeder::class]);
    }

    public function test_admin_pembelian_can_upload_return_invoice_and_kepala_admin_can_preview_it_from_verification_list(): void
    {
        Storage::fake('local');

        $buyer = $this->makeUser('Admin Pembelian', 'buyer-return-invoice');
        $reviewer = $this->makeUser('Kepala Admin', 'reviewer-return-invoice');
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000120100',
            'name' => 'Supplier Faktur Retur Uji',
        ]);
        $product = Product::create([
            'code' => 'BR-00000000000000120100',
            'name' => 'Barang Faktur Retur Uji',
            'category' => 'Bahan Baku',
            'unit' => 'PCS',
            'stock_quantity' => 0,
            'unit_price' => 1000,
        ]);
        $purchase = Purchase::create([
            'invoice_number' => 'PM-00000000000000120100',
            'supplier_code' => $supplier->getKey(),
            'transaction_date' => '2026-11-20',
            'payment_type' => 'cash',
            'tax_mode' => 'exclusive',
            'tax_rate' => 11,
            'tax_amount' => 220,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => 2220,
            'status' => 'pending',
            'created_by' => $buyer->getKey(),
        ]);
        PurchaseDetail::create([
            'purchase_invoice_number' => $purchase->getKey(),
            'product_code' => $product->getKey(),
            'quantity' => 2,
            'unit_price' => 1000,
            'subtotal' => 2000,
        ]);
        app(VerificationService::class)->verifikasiPembelian($purchase, $reviewer);

        $this->actingAs($buyer)
            ->get(route('purchase-returns.create'))
            ->assertOk()
            ->assertSee('name="return_invoice_file"', false)
            ->assertSee('enctype="multipart/form-data"', false);

        $this->actingAs($buyer)->post(route('purchase-returns.store'), [
            'purchase_invoice_number' => $purchase->getKey(),
            'transaction_date' => '2026-11-28',
            'reason' => 'Barang rusak dan dikembalikan ke pemasok',
            'items' => [[
                'product_code' => $product->getKey(),
                'quantity' => 1,
            ]],
            'return_invoice_file' => UploadedFile::fake()->create('faktur-retur-pembelian.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('purchase-returns.index'));

        $return = PurchaseReturn::query()->latest('created_at')->firstOrFail();
        $this->assertNotNull($return->return_invoice_path);
        $this->assertSame('faktur-retur-pembelian.pdf', $return->return_invoice_original_name);
        Storage::disk('local')->assertExists($return->return_invoice_path);

        $this->actingAs($reviewer)
            ->get(route('purchase-returns.index'))
            ->assertOk()
            ->assertSee('faktur-retur-pembelian.pdf')
            ->assertSee('Lihat Faktur Retur')
            ->assertSee(route('purchase-returns.document', $return));

        $previewResponse = $this->actingAs($reviewer)
            ->get(route('purchase-returns.document', $return))
            ->assertOk()
            ->assertHeader('content-disposition');
        $this->assertStringContainsString('inline', (string) $previewResponse->headers->get('content-disposition'));
    }

    public function test_return_invoice_upload_is_optional(): void
    {
        Storage::fake('local');

        $buyer = $this->makeUser('Admin Pembelian', 'buyer-return-no-invoice');
        $reviewer = $this->makeUser('Kepala Admin', 'reviewer-return-no-invoice');
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000120101',
            'name' => 'Supplier Tanpa Faktur Retur',
        ]);
        $product = Product::create([
            'code' => 'BR-00000000000000120101',
            'name' => 'Barang Tanpa Faktur Retur',
            'category' => 'Bahan Baku',
            'unit' => 'PCS',
            'stock_quantity' => 0,
            'unit_price' => 500,
        ]);
        $purchase = Purchase::create([
            'invoice_number' => 'PM-00000000000000120101',
            'supplier_code' => $supplier->getKey(),
            'transaction_date' => '2026-11-20',
            'payment_type' => 'cash',
            'tax_mode' => 'exclusive',
            'tax_rate' => 0,
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => 500,
            'status' => 'pending',
            'created_by' => $buyer->getKey(),
        ]);
        PurchaseDetail::create([
            'purchase_invoice_number' => $purchase->getKey(),
            'product_code' => $product->getKey(),
            'quantity' => 1,
            'unit_price' => 500,
            'subtotal' => 500,
        ]);
        app(VerificationService::class)->verifikasiPembelian($purchase, $reviewer);

        $this->actingAs($buyer)->post(route('purchase-returns.store'), [
            'purchase_invoice_number' => $purchase->getKey(),
            'transaction_date' => '2026-11-28',
            'reason' => 'Retur tanpa lampiran dokumen',
            'items' => [[
                'product_code' => $product->getKey(),
                'quantity' => 1,
            ]],
        ])->assertRedirect(route('purchase-returns.index'));

        $return = PurchaseReturn::query()->latest('created_at')->firstOrFail();
        $this->assertNull($return->return_invoice_path);
        $this->assertNull($return->return_invoice_original_name);
    }

    public function test_purchase_return_tax_is_eleven_percent_of_the_return_dpp_not_source_invoice_tax_amount(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'buyer-return-tax-base');
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000120102',
            'name' => 'Supplier Dasar PPN Retur',
        ]);
        $product = Product::create([
            'code' => 'BR-00000000000000120102',
            'name' => 'Barang Dasar PPN Retur',
            'category' => 'Bahan Baku',
            'unit' => 'PCS',
            'stock_quantity' => 2,
            'unit_price' => 1000,
        ]);
        $purchase = Purchase::create([
            'invoice_number' => 'PM-00000000000000120102',
            'supplier_code' => $supplier->getKey(),
            'transaction_date' => '2026-11-20',
            'payment_type' => 'cash',
            'tax_mode' => 'exclusive',
            'tax_rate' => 11,
            // Nominal pajak faktur asal sengaja nol untuk menguji agar retur
            // tetap menghitung PPN dari nilai retur, bukan menyalin tax_amount.
            'tax_amount' => 0,
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'total' => 2220,
            'status' => 'verified',
            'created_by' => $buyer->getKey(),
        ]);
        PurchaseDetail::create([
            'purchase_invoice_number' => $purchase->getKey(),
            'product_code' => $product->getKey(),
            'quantity' => 2,
            'unit_price' => 1000,
            'subtotal' => 2000,
            'unit_cost' => 1000,
        ]);
        InventoryLayer::create([
            'product_code' => $product->getKey(),
            'source_type' => 'purchase',
            'purchase_invoice_number' => $purchase->getKey(),
            'received_date' => '2026-11-20',
            'initial_quantity' => 2,
            'remaining_quantity' => 2,
            'unit_cost' => 1000,
        ]);

        $return = app(PurchaseReturnService::class)->tambahRetur([
            'purchase_invoice_number' => $purchase->getKey(),
            'transaction_date' => '2026-11-28',
            'reason' => 'Uji perhitungan PPN berdasarkan nilai retur',
            'items' => [[
                'product_code' => $product->getKey(),
                'quantity' => 1,
            ]],
        ], $buyer);

        $this->assertSame('1000.00', $return->taxable_amount);
        $this->assertSame('11.00', $return->tax_rate);
        $this->assertSame('110.00', $return->tax_amount);
        $this->assertSame('1110.00', $return->total);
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
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 1200), 20, '0', STR_PAD_LEFT),
            'name' => $username,
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }
}
