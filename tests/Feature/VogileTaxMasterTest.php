<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Tax;
use App\Models\User;
use App\Services\PurchaseReturnService;
use App\Services\PurchaseService;
use App\Services\VerificationService;
use Database\Seeders\VogileAccessSeeder;
use Database\Seeders\VogileCoaSeeder;
use Database\Seeders\VogileTaxSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileTaxMasterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([VogileAccessSeeder::class, VogileCoaSeeder::class, VogileTaxSeeder::class]);
    }

    public function test_initial_taxes_and_management_permissions_are_seeded(): void
    {
        $this->assertSame('11.00', Tax::query()->where('code', 'PPN-11')->value('rate'));
        $this->assertSame('0.00', Tax::query()->where('code', 'NON-PPN')->value('rate'));

        foreach (['Admin Pembelian', 'Kepala Admin', 'Owner'] as $role) {
            $this->assertTrue(Role::findByName($role, 'web')->hasPermissionTo('taxes.manage'));
        }
        foreach (['Sales', 'Admin Penjualan', 'Kasir', 'Admin Piutang'] as $role) {
            $this->assertFalse(Role::findByName($role, 'web')->hasPermissionTo('taxes.manage'));
        }
    }

    public function test_tax_crud_toggle_and_used_tax_deletion_protection(): void
    {
        $admin = $this->makeUser('Admin Pembelian', 'tax.crud');
        $tax = Tax::query()->where('code', 'PPN-11')->firstOrFail();

        $this->actingAs($admin)->get(route('taxes.index'))->assertOk()->assertSee('Master Data Pajak')->assertSee('PPN 11%')
            ->assertSee('name="_method" value="PATCH"', false);
        $this->actingAs($admin)->post(route('taxes.store'), [
            'code' => 'PPN-12', 'name' => 'PPN 12%', 'rate' => 12, 'description' => 'Tarif uji', 'is_active' => '1',
        ])->assertRedirect(route('taxes.index'));
        $twelve = Tax::query()->where('code', 'PPN-12')->firstOrFail();
        $this->assertSame('12.00', $twelve->rate);

        $this->actingAs($admin)->put(route('taxes.update', $twelve), [
            'code' => 'PPN-12', 'name' => 'PPN Dua Belas', 'rate' => 12.5, 'description' => null, 'is_active' => '1',
        ])->assertRedirect(route('taxes.index'));
        $this->assertSame('12.50', $twelve->fresh()->rate);

        $this->actingAs($admin)->patch(route('taxes.toggle-active', $twelve))->assertRedirect(route('taxes.index'));
        $this->assertFalse($twelve->fresh()->is_active);
        $this->actingAs($admin)->get(route('products.create'))->assertOk()->assertDontSee('PPN-12');

        $this->actingAs($admin)->patch(route('taxes.toggle-active', $twelve))->assertRedirect(route('taxes.index'));
        $this->actingAs($admin)->post(route('products.store'), [ 'unit' => 'PCS',
            'name' => 'Barang Pemakai Pajak', 'category' => 'Food', 'unit_price' => 1000, 'opening_stock_quantity' => 0, 'tax_id' => $tax->id,
        ])->assertRedirect(route('products.index'));
        $this->actingAs($admin)->delete(route('taxes.destroy', $tax))->assertSessionHasErrors('tax');
        $this->assertDatabaseHas('taxes', ['id' => $tax->id]);
        $this->actingAs($admin)->delete(route('taxes.destroy', $twelve))->assertRedirect(route('taxes.index'));
        $this->assertDatabaseMissing('taxes', ['id' => $twelve->id]);

        $this->actingAs($this->makeUser('Sales', 'tax.forbidden'))->get(route('taxes.index'))->assertForbidden();
    }

    public function test_tax_master_accepts_zero_and_one_hundred_and_rejects_rates_outside_the_range(): void
    {
        $admin = $this->makeUser('Admin Pembelian', 'tax-rate-boundaries');

        foreach ([
            ['code' => 'TEST-RATE-ZERO', 'name' => 'Tarif Nol', 'rate' => 0],
            ['code' => 'TEST-RATE-100', 'name' => 'Tarif Seratus', 'rate' => 100],
        ] as $taxData) {
            $this->actingAs($admin)->post(route('taxes.store'), [
                ...$taxData,
                'description' => 'Uji batas tarif',
                'is_active' => '1',
            ])->assertRedirect(route('taxes.index'));

            $this->assertSame(
                number_format($taxData['rate'], 2, '.', ''),
                Tax::query()->where('code', $taxData['code'])->value('rate')
            );
        }

        foreach ([
            ['code' => 'TEST-RATE-NEGATIVE', 'rate' => -0.01],
            ['code' => 'TEST-RATE-OVER', 'rate' => 100.01],
        ] as $taxData) {
            $this->actingAs($admin)->from(route('taxes.create'))
                ->post(route('taxes.store'), [
                    'code' => $taxData['code'],
                    'name' => 'Tarif Tidak Valid',
                    'rate' => $taxData['rate'],
                    'description' => 'Uji batas tarif',
                    'is_active' => '1',
                ])
                ->assertRedirect(route('taxes.create'))
                ->assertSessionHasErrors('rate');
        }
    }

    public function test_product_categories_and_tax_relation_are_saved_and_rate_changes_do_not_rewrite_history(): void
    {
        $admin = $this->makeUser('Admin Pembelian', 'tax.products');
        $tax = Tax::query()->where('code', 'PPN-11')->firstOrFail();
        $supplier = $this->makeSupplier();

        foreach (['Food', 'Non Food', 'Oreka'] as $index => $category) {
            $this->actingAs($admin)->post(route('products.store'), [
                'name' => 'Barang '.$category, 'category' => $category, 'unit' => 'PCS', 'unit_price' => 1000,
                'opening_stock_quantity' => 0, 'tax_id' => $tax->id,
            ])->assertRedirect(route('products.index'));
            $product = Product::query()->where('name', 'Barang '.$category)->firstOrFail();
            $this->assertSame($category, $product->category);
            $this->assertSame($tax->id, $product->tax_id);
            $this->assertSame('11.00', $product->tax_rate);
            $this->assertTrue($product->is_taxable);
        }

        $product = Product::query()->where('category', 'Food')->firstOrFail();
        $purchase = app(PurchaseService::class)->prosesPembelian([
            'transaction_date' => '2026-11-30', 'supplier_code' => $supplier->getKey(), 'payment_type' => 'cash',
            'shipping_cost' => 0, 'purchase_discount' => 0,
            'receipt_file' => \Illuminate\Http\UploadedFile::fake()->create('struk.pdf', 50, 'application/pdf'),
            'items' => [['product_code' => $product->getKey(), 'quantity' => 1, 'unit_price' => 1000, 'tax_id' => $tax->id]],
        ], $admin);
        $this->assertSame($tax->id, $purchase->details->first()->tax_id);
        $this->assertSame('11.00', $purchase->details->first()->tax_rate);
        $this->assertSame('110.00', $purchase->details->first()->tax_amount);

        $this->actingAs($admin)->put(route('taxes.update', $tax), [
            'code' => $tax->code, 'name' => $tax->name, 'rate' => 12, 'description' => $tax->description, 'is_active' => '1',
        ])->assertRedirect(route('taxes.index'));
        $this->assertSame('12.00', $product->fresh()->tax_rate);
        $this->assertSame('11.00', $purchase->details->first()->fresh()->tax_rate);
        $this->assertSame('110.00', $purchase->details->first()->fresh()->tax_amount);

        $this->actingAs($admin)->post(route('products.store'), [ 'tax_id' => 'non_ppn', 'unit' => 'PCS',
            'name' => 'Kategori Salah', 'category' => 'Kemasan', 'unit_price' => 1000, 'opening_stock_quantity' => 0,
        ])->assertSessionHasErrors('category');
    }

    public function test_product_non_ppn_selection_resets_legacy_tax_rate_to_zero(): void
    {
        $admin = $this->makeUser('Admin Pembelian', 'tax.product-zero');
        $tax = Tax::query()->where('code', 'PPN-11')->firstOrFail();

        $this->actingAs($admin)->post(route('products.store'), [
            'name' => 'Barang Biskuit Uji', 'category' => 'Food', 'unit' => 'PCS', 'unit_price' => 1000,
            'opening_stock_quantity' => 0, 'tax_id' => $tax->id,
        ])->assertRedirect(route('products.index'));

        $product = Product::query()->where('name', 'Barang Biskuit Uji')->firstOrFail();
        $this->assertSame('11.00', $product->tax_rate);

        $this->actingAs($admin)->put(route('products.update', $product), [
            'name' => $product->name, 'category' => 'Food', 'unit' => 'PCS', 'unit_price' => 1000, 'tax_id' => 'non_ppn',
        ])->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertNull($product->tax_id);
        $this->assertSame('0.00', $product->tax_rate);
        $this->assertFalse($product->is_taxable);

        // Data lama dapat memiliki tax_id kosong tetapi tarif 11% tersisa.
        $product->update(['tax_rate' => 11, 'is_taxable' => true]);
        $this->actingAs($admin)->put(route('products.update', $product), [
            'name' => $product->name, 'category' => 'Food', 'unit' => 'PCS', 'unit_price' => 1000, 'tax_id' => 'non_ppn',
        ])->assertRedirect(route('products.index'));

        $this->assertSame('0.00', $product->fresh()->tax_rate);
        $this->actingAs($admin)->get(route('products.index'))->assertSee('Non-PPN 0%');

        // Pajak tidak dipilih (kosong) ditolak dengan pesan "Pajak harus dipilih."
        $this->actingAs($admin)->post(route('products.store'), [
            'name' => 'Barang Tanpa Pilihan Pajak', 'category' => 'Food', 'unit' => 'PCS', 'unit_price' => 1000,
            'opening_stock_quantity' => 0, 'tax_id' => '',
        ])->assertSessionHasErrors(['tax_id' => 'Pajak harus dipilih.']);
        $this->assertDatabaseMissing('products', ['name' => 'Barang Tanpa Pilihan Pajak']);
    }

    public function test_mixed_tax_purchase_and_return_preserve_tax_ids_and_balanced_journals(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'tax.mixed');
        $reviewer = $this->makeUser('Kepala Admin', 'tax.mixed.reviewer');
        $supplier = $this->makeSupplier();
        $elevenTax = Tax::query()->where('code', 'PPN-11')->firstOrFail();
        $twelveTax = Tax::create(['code' => 'PPN-12', 'name' => 'PPN 12%', 'rate' => 12, 'is_active' => true]);
        $zeroTax = Tax::query()->where('code', 'NON-PPN')->firstOrFail();
        $eleven = $this->makeProduct('BR-TAX-MASTER-11', 'Barang Master Sebelas', $elevenTax);
        $twelve = $this->makeProduct('BR-TAX-MASTER-12', 'Barang Master Dua Belas', $twelveTax);
        $zero = $this->makeProduct('BR-TAX-MASTER-0', 'Barang Master Non-PPN', $zeroTax);

        $this->actingAs($buyer)->post(route('purchases.store'), [
            'transaction_date' => '2026-11-30', 'supplier_code' => $supplier->getKey(), 'payment_type' => 'credit',
            'due_date' => '2026-12-30', 'shipping_cost' => 0, 'purchase_discount' => 0,
            'receipt_file' => \Illuminate\Http\UploadedFile::fake()->create('struk.pdf', 50, 'application/pdf'),
            'items' => [
                ['product_code' => $eleven->getKey(), 'quantity' => 1, 'unit_price' => 1000, 'tax_id' => $elevenTax->id, 'tax_rate' => 99],
                ['product_code' => $twelve->getKey(), 'quantity' => 1, 'unit_price' => 1000, 'tax_id' => $twelveTax->id, 'tax_rate' => 12],
                ['product_code' => $zero->getKey(), 'quantity' => 1, 'unit_price' => 1000, 'tax_id' => $zeroTax->id, 'tax_rate' => 0],
            ],
        ])->assertRedirect(route('purchases.index'));

        $purchase = \App\Models\Purchase::query()->with('details')->firstOrFail();
        $this->assertSame($elevenTax->id, $purchase->details->firstWhere('product_code', $eleven->getKey())->tax_id);
        $this->assertSame($twelveTax->id, $purchase->details->firstWhere('product_code', $twelve->getKey())->tax_id);
        $this->assertSame($zeroTax->id, $purchase->details->firstWhere('product_code', $zero->getKey())->tax_id);
        $this->assertSame('110.00', $purchase->details->firstWhere('product_code', $eleven->getKey())->tax_amount);
        $this->assertSame('120.00', $purchase->details->firstWhere('product_code', $twelve->getKey())->tax_amount);
        $this->assertSame('0.00', $purchase->details->firstWhere('product_code', $zero->getKey())->tax_amount);
        $this->assertSame('230.00', $purchase->tax_amount);
        $this->assertSame('3230.00', $purchase->total);

        app(VerificationService::class)->verifikasiPembelian($purchase, $reviewer);
        $journal = JournalEntry::query()->where('source_type', 'purchase')->where('source_id', $purchase->getKey())->get();
        $this->assertEquals(3230, (float) $journal->sum('debit'));
        $this->assertEquals(3230, (float) $journal->sum('credit'));
        $this->assertEquals(230, (float) $journal->filter(fn (JournalEntry $entry): bool => $entry->account?->name === config('vogile_journal.accounts.ppn_input'))->sum('debit'));

        $elevenTax->update(['rate' => 5]);
        $return = app(PurchaseReturnService::class)->tambahRetur([
            'purchase_invoice_number' => $purchase->getKey(), 'transaction_date' => '2026-12-01', 'reason' => 'Uji master pajak',
            'items' => [
                ['product_code' => $eleven->getKey(), 'quantity' => 1],
                ['product_code' => $twelve->getKey(), 'quantity' => 1],
                ['product_code' => $zero->getKey(), 'quantity' => 1],
            ],
        ], $buyer);
        $this->assertSame($elevenTax->id, $return->details->firstWhere('product_code', $eleven->getKey())->tax_id);
        $this->assertSame('11.00', $return->details->firstWhere('product_code', $eleven->getKey())->tax_rate);
        $this->assertSame('120.00', $return->details->firstWhere('product_code', $twelve->getKey())->tax_amount);
        $this->assertSame('230.00', $return->tax_amount);
        $this->assertSame('3230.00', $return->total);

        app(VerificationService::class)->verifikasiReturPembelian($return, $reviewer);
        $returnJournal = JournalEntry::query()->where('source_type', 'purchase_return')->where('source_id', $return->getKey())->get();
        $this->assertEquals(3230, (float) $returnJournal->sum('debit'));
        $this->assertEquals(3230, (float) $returnJournal->sum('credit'));
        $this->assertEquals(230, (float) $returnJournal->filter(fn (JournalEntry $entry): bool => $entry->account?->name === config('vogile_journal.accounts.ppn_input'))->sum('credit'));
    }

    private function makeUser(string $roleName, string $username): User
    {
        $role = Role::findByName($roleName, 'web');
        $user = User::create(['name' => $username, 'username' => $username, 'email' => $username.'@example.test', 'password' => 'PasswordUji123!']);
        $user->syncRoles([$role]);
        Employee::create([
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 3100), 20, '0', STR_PAD_LEFT),
            'name' => $username, 'company_email' => $user->email, 'role_id' => $role->id, 'user_id' => $user->id, 'is_active' => true,
        ]);

        return $user;
    }

    private function makeSupplier(): Supplier
    {
        return Supplier::create(['supplier_code' => 'VD-'.str_pad((string) (Supplier::count() + 3100), 20, '0', STR_PAD_LEFT), 'name' => 'Supplier Master Pajak']);
    }

    private function makeProduct(string $code, string $name, Tax $tax): Product
    {
        return Product::create([
            'code' => $code, 'name' => $name, 'category' => 'Food', 'unit' => 'PCS', 'stock_quantity' => 0,
            'unit_price' => 1000, 'tax_id' => $tax->id, 'tax_rate' => $tax->rate, 'is_taxable' => (float) $tax->rate > 0,
        ]);
    }
}