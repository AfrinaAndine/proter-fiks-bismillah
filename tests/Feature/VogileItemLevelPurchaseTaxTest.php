<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\JournalEntry;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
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

class VogileItemLevelPurchaseTaxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([VogileAccessSeeder::class, VogileCoaSeeder::class, VogileTaxSeeder::class]);
    }

    public function test_mixed_purchase_charges_eleven_percent_only_on_taxable_goods_and_posts_a_balanced_journal(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'tax-buyer-mixed');
        $reviewer = $this->makeUser('Kepala Admin', 'tax-reviewer-mixed');
        $supplier = $this->makeSupplier('Supplier PPN Campuran');
        $taxable = $this->makeProduct('BR-TAX-MIXED', 'Barang Kena PPN', 100, true);
        $nonTaxable = $this->makeProduct('BR-NON-TAX-MIXED', 'Jaminan Embalase', 20, false);

        $this->actingAs($buyer)->post(route('purchases.store'), [
            'transaction_date' => '2026-11-30',
            'supplier_code' => $supplier->getKey(),
            'payment_type' => 'cash',
            'shipping_cost' => 200,
            'purchase_discount' => 100,
            'receipt_file' => \Illuminate\Http\UploadedFile::fake()->create('struk.pdf', 50, 'application/pdf'),
            // Nominal client harus diabaikan; server menghitung ulang.
            'tax_amount' => 9999,
            'total' => 1,
            'items' => [
                ['product_code' => $taxable->getKey(), 'quantity' => 10, 'unit_price' => 100, 'is_taxable' => '1'],
                ['product_code' => $nonTaxable->getKey(), 'quantity' => 50, 'unit_price' => 20, 'is_taxable' => '0'],
            ],
        ])->assertRedirect(route('purchases.index'));

        $purchase = Purchase::query()->with('details')->firstOrFail();
        $taxableLine = $purchase->details->firstWhere('product_code', $taxable->getKey());
        $nonTaxableLine = $purchase->details->firstWhere('product_code', $nonTaxable->getKey());

        // Net 2.000 - 100 + 200 = 2.100; factor 1,05.
        $this->assertTrue($taxableLine->is_taxable);
        $this->assertFalse($nonTaxableLine->is_taxable);
        $this->assertSame('115.50', $taxableLine->tax_amount);
        $this->assertSame('0.00', $nonTaxableLine->tax_amount);
        $this->assertSame('11.00', $purchase->tax_rate);
        $this->assertSame('115.50', $purchase->tax_amount);
        $this->assertSame('2215.50', $purchase->total);
        $this->assertEquals(115.50, $purchase->details->sum('tax_amount'));

        app(VerificationService::class)->verifikasiPembelian($purchase, $reviewer);

        $journal = JournalEntry::query()->where('source_type', 'purchase')->where('source_id', $purchase->getKey())->get();
        $this->assertCount(4, $journal);
        $this->assertEquals(2215.50, (float) $journal->sum('debit'));
        $this->assertEquals(2215.50, (float) $journal->sum('credit'));
        $this->assertEquals(2100.00, (float) $journal->filter(fn (JournalEntry $entry): bool => $entry->account?->name === 'Persediaan Barang Dagang')->sum('debit'));
        $this->assertEquals(115.50, (float) $journal->filter(fn (JournalEntry $entry): bool => $entry->account?->name === 'PPN Masukan')->sum('debit'));
    }

    public function test_return_of_only_non_taxable_goods_has_zero_ppn_and_a_balanced_journal(): void
    {
        [$buyer, $reviewer, $purchase, $nonTaxable] = $this->verifiedMixedPurchase();

        $return = app(PurchaseReturnService::class)->tambahRetur([
            'purchase_invoice_number' => $purchase->getKey(),
            'transaction_date' => '2026-12-01',
            'reason' => 'Uji retur barang non-PPN',
            'items' => [['product_code' => $nonTaxable->getKey(), 'quantity' => 50]],
        ], $buyer);

        $this->assertSame('0.00', $return->taxable_amount);
        $this->assertSame('0.00', $return->tax_amount);
        $this->assertSame('1050.00', $return->total);
        $this->assertFalse($return->details->first()->is_taxable);
        $this->assertSame('0.00', $return->details->first()->tax_amount);

        app(VerificationService::class)->verifikasiReturPembelian($return, $reviewer);

        $journal = JournalEntry::query()->where('source_type', 'purchase_return')->where('source_id', $return->getKey())->get();
        $this->assertCount(2, $journal);
        $this->assertEquals(1050.00, (float) $journal->sum('debit'));
        $this->assertEquals(1050.00, (float) $journal->sum('credit'));
        $this->assertEquals(1050.00, (float) $journal->filter(fn (JournalEntry $entry): bool => $entry->account?->name === 'Persediaan Barang Dagang')->sum('credit'));
    }

    public function test_return_inherits_original_line_tax_snapshot_even_after_product_master_changes(): void
    {
        [$buyer, $reviewer, $purchase, $nonTaxable] = $this->verifiedMixedPurchase();
        $taxable = Product::query()->findOrFail($purchase->details->firstWhere('is_taxable', true)->product_code);

        $taxable->update(['is_taxable' => false]);
        $nonTaxable->update(['is_taxable' => true]);

        $return = app(PurchaseReturnService::class)->tambahRetur([
            'purchase_invoice_number' => $purchase->getKey(),
            'transaction_date' => '2026-12-02',
            'reason' => 'Uji snapshot status PPN faktur asal',
            'items' => [
                ['product_code' => $taxable->getKey(), 'quantity' => 10],
                ['product_code' => $nonTaxable->getKey(), 'quantity' => 50],
            ],
        ], $buyer);

        $taxableLine = $return->details->firstWhere('product_code', $taxable->getKey());
        $nonTaxableLine = $return->details->firstWhere('product_code', $nonTaxable->getKey());
        $this->assertTrue($taxableLine->is_taxable);
        $this->assertFalse($nonTaxableLine->is_taxable);
        $this->assertSame('1050.00', $return->taxable_amount);
        $this->assertSame('115.50', $return->tax_amount);
        $this->assertSame('2215.50', $return->total);
        $this->assertEquals(115.50, $return->details->sum('tax_amount'));

        app(VerificationService::class)->verifikasiReturPembelian($return, $reviewer);

        $journal = JournalEntry::query()->where('source_type', 'purchase_return')->where('source_id', $return->getKey())->get();
        $this->assertCount(4, $journal);
        $this->assertEquals(2215.50, (float) $journal->sum('debit'));
        $this->assertEquals(2215.50, (float) $journal->sum('credit'));
        $this->assertEquals(2100.00, (float) $journal->filter(fn (JournalEntry $entry): bool => $entry->account?->name === 'Persediaan Barang Dagang')->sum('credit'));
        $this->assertEquals(115.50, (float) $journal->filter(fn (JournalEntry $entry): bool => $entry->account?->name === 'PPN Masukan')->sum('credit'));
    }

    public function test_dynamic_mixed_purchase_rates_and_return_snapshots_are_calculated_and_posted(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'dynamic-tax-buyer');
        $reviewer = $this->makeUser('Kepala Admin', 'dynamic-tax-reviewer');
        $supplier = $this->makeSupplier('Supplier Tarif Dinamis');
        $eleven = $this->makeProduct('BR-DYNAMIC-11', 'Barang PPN 11', 100, true, 11);
        $twelve = $this->makeProduct('BR-DYNAMIC-12', 'Barang PPN 12', 50, true, 12);
        $zero = $this->makeProduct('BR-DYNAMIC-0', 'Barang Non-PPN', 20, false, 0);

        $purchase = app(PurchaseService::class)->prosesPembelian([
            'transaction_date' => '2026-11-30',
            'supplier_code' => $supplier->getKey(),
            'payment_type' => 'cash',
            'shipping_cost' => 130,
            'purchase_discount' => 30,
            'items' => [
                ['product_code' => $eleven->getKey(), 'quantity' => 10, 'unit_price' => 100],
                ['product_code' => $twelve->getKey(), 'quantity' => 10, 'unit_price' => 50],
                ['product_code' => $zero->getKey(), 'quantity' => 10, 'unit_price' => 20],
            ],
        ], $buyer);

        $this->assertSame('11.00', $purchase->details->firstWhere('product_code', $eleven->getKey())->tax_rate);
        $this->assertSame('12.00', $purchase->details->firstWhere('product_code', $twelve->getKey())->tax_rate);
        $this->assertSame('0.00', $purchase->details->firstWhere('product_code', $zero->getKey())->tax_rate);
        $this->assertSame('116.47', $purchase->details->firstWhere('product_code', $eleven->getKey())->tax_amount);
        $this->assertSame('63.53', $purchase->details->firstWhere('product_code', $twelve->getKey())->tax_amount);
        $this->assertSame('0.00', $purchase->tax_rate);
        $this->assertSame('180.00', $purchase->tax_amount);
        $this->assertSame('1980.00', $purchase->total);

        app(VerificationService::class)->verifikasiPembelian($purchase, $reviewer);
        $journal = JournalEntry::query()->where('source_type', 'purchase')->where('source_id', $purchase->getKey())->get();
        $this->assertCount(4, $journal);
        $this->assertEquals(1980, (float) $journal->sum('debit'));
        $this->assertEquals(1980, (float) $journal->sum('credit'));
        $this->assertEquals(1800, (float) $journal->filter(fn (JournalEntry $entry): bool => $entry->account?->name === 'Persediaan Barang Dagang')->sum('debit'));
        $this->assertEquals(180, (float) $journal->filter(fn (JournalEntry $entry): bool => $entry->account?->name === 'PPN Masukan')->sum('debit'));

        $eleven->update(['tax_rate' => 5]);
        $twelve->update(['tax_rate' => 6]);
        $zero->update(['tax_rate' => 7]);

        $return = app(PurchaseReturnService::class)->tambahRetur([
            'purchase_invoice_number' => $purchase->getKey(),
            'transaction_date' => '2026-12-01',
            'reason' => 'Uji retur tarif campuran',
            'items' => [
                ['product_code' => $eleven->getKey(), 'quantity' => 5],
                ['product_code' => $twelve->getKey(), 'quantity' => 5],
                ['product_code' => $zero->getKey(), 'quantity' => 5],
            ],
        ], $buyer);

        $this->assertSame('11.00', $return->details->firstWhere('product_code', $eleven->getKey())->tax_rate);
        $this->assertSame('12.00', $return->details->firstWhere('product_code', $twelve->getKey())->tax_rate);
        $this->assertSame('0.00', $return->details->firstWhere('product_code', $zero->getKey())->tax_rate);
        $this->assertSame('794.12', $return->taxable_amount);
        $this->assertSame('90.01', $return->tax_amount);
        $this->assertSame('990.01', $return->total);

        app(VerificationService::class)->verifikasiReturPembelian($return, $reviewer);
        $returnJournal = JournalEntry::query()->where('source_type', 'purchase_return')->where('source_id', $return->getKey())->get();
        $this->assertCount(4, $returnJournal);
        $this->assertEquals(990.01, (float) $returnJournal->sum('debit'));
        $this->assertEquals(990.01, (float) $returnJournal->sum('credit'));
        $this->assertEquals(900, (float) $returnJournal->filter(fn (JournalEntry $entry): bool => $entry->account?->name === 'Persediaan Barang Dagang')->sum('credit'));
        $this->assertEquals(90.01, (float) $returnJournal->filter(fn (JournalEntry $entry): bool => $entry->account?->name === 'PPN Masukan')->sum('credit'));
    }

    public function test_purchase_line_rate_can_override_product_master_rate(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'dynamic-tax-override');
        $supplier = $this->makeSupplier('Supplier Override Tarif');
        $product = $this->makeProduct('BR-DYNAMIC-OVERRIDE', 'Barang Override', 1000, true, 11);

        $purchase = app(PurchaseService::class)->prosesPembelian([
            'transaction_date' => '2026-11-30',
            'supplier_code' => $supplier->getKey(),
            'payment_type' => 'cash',
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'items' => [['product_code' => $product->getKey(), 'quantity' => 1, 'unit_price' => 1000, 'tax_rate' => 1.1]],
        ], $buyer);

        $this->assertSame('11.00', $product->fresh()->tax_rate);
        $this->assertSame('1.10', $purchase->details->first()->tax_rate);
        $this->assertSame('1.10', $purchase->tax_rate);
        $this->assertSame('1011.00', $purchase->total);
    }

    public function test_product_tax_rate_blank_is_zero_and_out_of_range_values_are_rejected(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'dynamic-tax-validation');
        $payload = [ 'tax_id' => 'non_ppn',
            'name' => 'Validasi Tarif PPN',
            'category' => 'Oreka',
            'unit' => 'PCS',
            'unit_price' => 1000,
            'opening_stock_quantity' => 0,
            'tax_rate' => '',
        ];

        $this->actingAs($buyer)->post(route('products.store'), $payload)->assertRedirect(route('products.index'));
        $product = Product::query()->firstOrFail();
        $this->assertSame('0.00', $product->tax_rate);
        $this->assertFalse($product->is_taxable);

        foreach ([-0.01, 100.01] as $invalidRate) {
            $this->actingAs($buyer)->put(route('products.update', $product), [...$payload, 'tax_rate' => $invalidRate])
                ->assertSessionHasErrors('tax_rate');
        }
    }

    public function test_product_price_zero_and_negative_values_are_rejected_and_tax_rate_one_hundred_is_accepted(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'product-price-boundary-validation');

        foreach ([0, -0.01] as $index => $invalidPrice) {
            $this->actingAs($buyer)->from(route('products.create'))
                ->post(route('products.store'), [ 'tax_id' => 'non_ppn', 'unit' => 'PCS',
                    'name' => 'Harga Produk Tidak Valid '.$index,
                    'category' => 'Food',
                    'unit_price' => $invalidPrice,
                    'opening_stock_quantity' => 0,
                    'tax_rate' => 0,
                ])
                ->assertRedirect(route('products.create'))
                ->assertSessionHasErrors('unit_price');
        }

        $this->actingAs($buyer)->post(route('products.store'), [ 'tax_id' => 'non_ppn', 'unit' => 'PCS',
            'name' => 'Produk Tarif Pajak Seratus',
            'category' => 'Food',
            'unit_price' => 1000,
            'opening_stock_quantity' => 0,
            'tax_rate' => 100,
        ])->assertRedirect(route('products.index'));

        $product = Product::query()->where('name', 'Produk Tarif Pajak Seratus')->firstOrFail();
        $this->assertSame('100.00', $product->tax_rate);
        $this->assertTrue($product->is_taxable);
    }

    public function test_missing_line_tax_flag_defaults_from_product_master(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'tax-buyer-default');
        $supplier = $this->makeSupplier('Supplier Default Master');
        $product = $this->makeProduct('BR-NON-TAX-DEFAULT', 'Barang Default Non-PPN', 50, false);

        $purchase = app(PurchaseService::class)->prosesPembelian([
            'transaction_date' => '2026-11-30',
            'supplier_code' => $supplier->getKey(),
            'payment_type' => 'cash',
            'shipping_cost' => 0,
            'purchase_discount' => 0,
            'items' => [['product_code' => $product->getKey(), 'quantity' => 2, 'unit_price' => 50]],
        ], $buyer);

        $this->assertFalse($purchase->details->first()->is_taxable);
        $this->assertSame('0.00', $purchase->tax_amount);
        $this->assertSame('100.00', $purchase->total);
    }

    public function test_product_tax_rate_can_be_created_updated_and_displayed(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'tax-master-buyer');
        $payload = [ 'tax_id' => 'non_ppn',
            'name' => 'Barang Status PPN',
            'category' => 'Oreka',
            'unit' => 'PCS',
            'unit_price' => 1000,
            'opening_stock_quantity' => 0,
            'tax_rate' => 0,
        ];

        $this->actingAs($buyer)->post(route('products.store'), $payload)->assertRedirect(route('products.index'));
        $product = Product::query()->firstOrFail();
        $this->assertFalse($product->is_taxable);

        $this->actingAs($buyer)->get(route('products.index'))
            ->assertOk()
            ->assertSee('Tarif PPN', false)
            ->assertSee('Non-PPN 0%', false);

        $payload['tax_rate'] = 12;
        $this->actingAs($buyer)->put(route('products.update', $product), $payload)->assertRedirect(route('products.index'));
        $this->assertTrue($product->fresh()->is_taxable);
        $this->assertSame('12.00', $product->fresh()->tax_rate);

        $this->actingAs($buyer)->get(route('products.index'))->assertOk()->assertSee('PPN 12%', false);
    }

    /** @return array{User, User, Purchase, Product} */
    private function verifiedMixedPurchase(): array
    {
        $buyer = $this->makeUser('Admin Pembelian', 'tax-buyer-'.Employee::count());
        $reviewer = $this->makeUser('Kepala Admin', 'tax-reviewer-'.Employee::count());
        $supplier = $this->makeSupplier('Supplier Retur PPN '.Employee::count());
        $taxable = $this->makeProduct('BR-TAX-RETURN-'.Employee::count(), 'Barang Kena PPN Retur', 100, true);
        $nonTaxable = $this->makeProduct('BR-NON-TAX-RETURN-'.Employee::count(), 'Barang Non-PPN Retur', 20, false);

        $purchase = app(PurchaseService::class)->prosesPembelian([
            'transaction_date' => '2026-11-30',
            'supplier_code' => $supplier->getKey(),
            'payment_type' => 'cash',
            'shipping_cost' => 200,
            'purchase_discount' => 100,
            'receipt_file' => \Illuminate\Http\UploadedFile::fake()->create('struk.pdf', 50, 'application/pdf'),
            'items' => [
                ['product_code' => $taxable->getKey(), 'quantity' => 10, 'unit_price' => 100, 'is_taxable' => true],
                ['product_code' => $nonTaxable->getKey(), 'quantity' => 50, 'unit_price' => 20, 'is_taxable' => false],
            ],
        ], $buyer);
        app(VerificationService::class)->verifikasiPembelian($purchase, $reviewer);

        return [$buyer, $reviewer, $purchase->fresh('details'), $nonTaxable];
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
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 1400), 20, '0', STR_PAD_LEFT),
            'name' => $username,
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }

    private function makeSupplier(string $name): Supplier
    {
        return Supplier::create([
            'supplier_code' => 'VD-'.str_pad((string) (Supplier::count() + 1400), 20, '0', STR_PAD_LEFT),
            'name' => $name,
        ]);
    }

    private function makeProduct(string $code, string $name, float $price, bool $isTaxable, ?float $taxRate = null): Product
    {
        return Product::create([
            'code' => $code,
            'name' => $name,
            'category' => 'Food',
            'unit' => 'PCS',
            'stock_quantity' => 0,
            'unit_price' => $price,
            'is_taxable' => $isTaxable,
            'tax_rate' => $taxRate ?? ($isTaxable ? 11 : 0),
        ]);
    }
}
