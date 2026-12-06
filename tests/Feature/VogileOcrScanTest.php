<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Database\Seeders\VogileTaxSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileOcrScanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([VogileAccessSeeder::class, VogileTaxSeeder::class]);
        config([
            'services.gemini.api_key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
        ]);
    }

    public function test_ocr_upload_permission_is_exclusive_to_purchase_admin(): void
    {
        $this->assertTrue(Role::findByName('Admin Pembelian', 'web')->hasPermissionTo('ocr.upload'));

        foreach (['Kasir', 'Sales', 'Admin Penjualan', 'Owner', 'Kepala Admin', 'Admin Piutang'] as $roleName) {
            $this->assertFalse(
                Role::findByName($roleName, 'web')->hasPermissionTo('ocr.upload'),
                "Role {$roleName} tidak boleh memiliki permission ocr.upload.",
            );
        }

        $this->assertSame('gemini-3.5-flash-lite', config('services.gemini.model'));
    }

    public function test_purchase_receipt_is_extracted_and_supplier_and_items_are_matched(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'ocr.buyer');
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000000201',
            'name' => 'Sumber Makmur',
        ]);
        $product = Product::create([
            'code' => 'BR-00000000000000000201',
            'name' => 'Kertas A4',
            'category' => 'Bahan Baku',
            'unit' => 'RIM',
            'stock_quantity' => 0,
            'unit_price' => 50000,
        ]);

        $this->fakeGemini([
            'supplier_name' => 'Sumber Makmur',
            'invoice_number' => 'INV-001',
            'transaction_date' => '28/11/2026',
            'due_date' => '2026-12-05',
            'payment_type' => 'Tempo',
            'tax_mode' => 'exclusive',
            'tax_rate' => '11%',
            'tax_amount' => 'Rp 55.000',
            'shipping_cost' => '25.000',
            'purchase_discount' => '5.000',
            'total' => 'Rp 570.000',
            'items' => [
                ['product_name' => 'Kertas A4', 'quantity' => '10', 'unit_price' => '50.000', 'subtotal' => '500.000'],
                ['product_name' => 'Barang Tidak Dikenal', 'quantity' => 2, 'unit_price' => 10000, 'subtotal' => 20000],
            ],
        ]);

        $response = $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'purchase',
            'file' => UploadedFile::fake()->create('struk.jpg', 200, 'image/jpeg'),
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        $result = $response->json('result');
        $this->assertSame('purchase', $result['document_type']);
        $this->assertSame('2026-11-28', $result['data']['transaction_date']);
        $this->assertSame('2026-12-05', $result['data']['due_date']);
        $this->assertSame('credit', $result['data']['payment_type']);
        $this->assertSame('exclusive', $result['data']['tax_mode']);
        $this->assertEquals(11, $result['data']['tax_rate']);
        $this->assertEquals(55000, $result['data']['tax_amount']);
        $this->assertEquals(25000, $result['data']['shipping_cost']);
        $this->assertEquals(5000, $result['data']['purchase_discount']);
        $this->assertEquals(570000, $result['data']['total']);

        $this->assertSame($supplier->getKey(), $result['supplier']['supplier_code']);
        $this->assertSame($product->getKey(), $result['items'][0]['product_code']);
        $this->assertTrue($result['items'][0]['matched']);
        $this->assertNull($result['items'][1]['product_code']);
        $this->assertFalse($result['items'][1]['matched']);
        $this->assertSame(1, $result['summary']['items_matched']);
        $this->assertSame(1, $result['summary']['items_unmatched']);

        Http::assertSent(function (Request $request): bool {
            $payload = $request->data();
            $parts = $payload['contents'][0]['parts'] ?? [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return str_contains($request->url(), 'models/gemini-3.5-flash-lite:generateContent')
                && ! str_contains($request->url(), 'models/models/')
                && ($query['key'] ?? null) === 'test-gemini-key'
                && ($payload['generationConfig']['responseMimeType'] ?? null) === 'application/json'
                && ($payload['generationConfig']['temperature'] ?? null) === 0.1
                && collect($parts)->contains(fn ($part) => isset($part['inline_data']['data'], $part['inline_data']['mime_type']));
        });
    }

    public function test_model_config_with_models_prefix_is_normalized_in_request_url(): void
    {
        config(['services.gemini.model' => 'models/gemini-3.5-flash-lite']);
        $buyer = $this->makeUser('Admin Pembelian', 'ocr.model-normalize');

        $this->fakeGemini([
            'supplier_name' => null,
            'items' => [],
        ]);

        $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'purchase',
            'file' => UploadedFile::fake()->create('struk.jpg', 200, 'image/jpeg'),
        ])->assertOk();

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), '/models/gemini-3.5-flash-lite:generateContent')
                && ! str_contains($request->url(), 'models/models/');
        });
    }

    public function test_purchase_return_receipt_is_extracted_and_supplier_is_matched(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'ocr.return-buyer');
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000000202',
            'name' => 'Sumber Makmur',
        ]);

        $this->fakeGemini([
            'supplier_name' => 'Sumber Makmur',
            'invoice_number' => 'RET-009',
            'transaction_date' => '2026-11-29',
            'payment_type' => 'Tunai',
            'items' => [
                ['product_name' => 'Barang Tidak Dikenal', 'quantity' => '3', 'unit_price' => '20.000', 'subtotal' => '60.000'],
            ],
        ]);

        $response = $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'purchase_return',
            'file' => UploadedFile::fake()->create('retur.pdf', 200, 'application/pdf'),
        ]);

        $response->assertOk()->assertJsonPath('success', true);

        $result = $response->json('result');
        $this->assertSame('purchase_return', $result['document_type']);
        $this->assertSame('2026-11-29', $result['data']['transaction_date']);
        $this->assertSame('cash', $result['data']['payment_type']);
        $this->assertSame($supplier->getKey(), $result['supplier']['supplier_code']);
        $this->assertSame(1, $result['summary']['items_unmatched']);
    }

    public function test_ocr_item_tax_defaults_from_master_and_flags_document_conflicts(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'ocr.item-tax');
        $taxable = Product::create([
            'code' => 'BR-OCR-TAXABLE',
            'name' => 'Kertas Kena PPN',
            'category' => 'Bahan Baku',
            'unit' => 'RIM',
            'stock_quantity' => 0,
            'unit_price' => 50000,
            'is_taxable' => true,
            'tax_rate' => 11,
        ]);
        $nonTaxable = Product::create([
            'code' => 'BR-OCR-NON-TAX',
            'name' => 'Jaminan Embalase',
            'category' => 'Kemasan',
            'unit' => 'PCS',
            'stock_quantity' => 0,
            'unit_price' => 2000,
            'is_taxable' => false,
            'tax_rate' => 0,
        ]);

        $this->fakeGemini([
            'supplier_name' => null,
            'items' => [
                ['product_name' => 'Kertas Kena PPN', 'quantity' => 2, 'unit_price' => 50000, 'is_taxable' => false],
                ['product_name' => 'Jaminan Embalase', 'quantity' => 10, 'unit_price' => 2000, 'is_taxable' => false],
                ['product_name' => 'Barang Tanpa Master', 'quantity' => 1, 'unit_price' => 10000, 'is_taxable' => false],
            ],
        ]);

        $response = $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'purchase',
            'file' => UploadedFile::fake()->create('struk-pajak.jpg', 200, 'image/jpeg'),
        ]);

        $response->assertOk()
            ->assertJsonPath('result.items.0.product_code', $taxable->getKey())
            ->assertJsonPath('result.items.0.is_taxable', true)
            ->assertJsonPath('result.items.0.document_is_taxable', false)
            ->assertJsonPath('result.items.0.tax_conflict', true)
            ->assertJsonPath('result.items.1.product_code', $nonTaxable->getKey())
            ->assertJsonPath('result.items.1.is_taxable', false)
            ->assertJsonPath('result.items.1.document_is_taxable', false)
            ->assertJsonPath('result.items.1.tax_conflict', false)
            ->assertJsonPath('result.items.2.is_taxable', false)
            ->assertJsonPath('result.items.2.tax_conflict', false)
            ->assertJsonPath('result.summary.items_taxable', 1)
            ->assertJsonPath('result.summary.items_non_taxable', 2)
            ->assertJsonPath('result.summary.tax_conflicts', 1);

        Http::assertSent(function (Request $request): bool {
            $prompt = collect($request->data()['contents'][0]['parts'])->firstWhere('text')['text'] ?? '';

            return str_contains($prompt, 'is_taxable')
                && str_contains($prompt, 'DPP/PPN')
                && str_contains($prompt, 'jaminan embalase');
        });
    }

    public function test_ocr_detects_item_tax_rates_and_compares_them_with_master_rates(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'ocr.dynamic-rates');
        $eleven = Product::create([
            'code' => 'BR-OCR-RATE-11', 'name' => 'Barang Tarif Sebelas', 'category' => 'Bahan Baku',
            'unit' => 'PCS', 'stock_quantity' => 0, 'unit_price' => 1000, 'is_taxable' => true, 'tax_rate' => 11,
            'tax_id' => \App\Models\Tax::query()->where('code', 'PPN-11')->value('id'),
        ]);
        $twelve = Product::create([
            'code' => 'BR-OCR-RATE-12', 'name' => 'Barang Tarif Dua Belas', 'category' => 'Bahan Baku',
            'unit' => 'PCS', 'stock_quantity' => 0, 'unit_price' => 2000, 'is_taxable' => true, 'tax_rate' => 12,
            'tax_id' => \App\Models\Tax::query()->create(['code' => 'PPN-12', 'name' => 'PPN 12%', 'rate' => 12, 'is_active' => true])->id,
        ]);
        $zero = Product::create([
            'code' => 'BR-OCR-RATE-0', 'name' => 'Barang Tanpa PPN', 'category' => 'Kemasan',
            'unit' => 'PCS', 'stock_quantity' => 0, 'unit_price' => 500, 'is_taxable' => false, 'tax_rate' => 0,
        ]);

        $this->fakeGemini([
            'tax_rate' => 11,
            'items' => [
                ['product_name' => $eleven->name, 'quantity' => 1, 'unit_price' => 1000, 'tax_rate' => '1.1%'],
                ['product_name' => $twelve->name, 'quantity' => 1, 'unit_price' => 2000, 'tax_rate' => 12],
                ['product_name' => $zero->name, 'quantity' => 1, 'unit_price' => 500, 'tax_rate' => 0],
            ],
        ]);

        $response = $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'purchase',
            'file' => UploadedFile::fake()->create('tarif-campuran.jpg', 200, 'image/jpeg'),
        ])->assertOk();

        $response->assertJsonPath('result.items.0.tax_rate', 11)
            ->assertJsonPath('result.items.0.tax_id', $eleven->tax_id)
            ->assertJsonPath('result.items.0.master_tax_rate', 11)
            ->assertJsonPath('result.items.0.document_tax_rate', 1.1)
            ->assertJsonPath('result.items.0.tax_conflict', true)
            ->assertJsonPath('result.items.1.tax_rate', 12)
            ->assertJsonPath('result.items.1.document_tax_rate', 12)
            ->assertJsonPath('result.items.1.tax_conflict', false)
            ->assertJsonPath('result.items.2.tax_rate', 0)
            ->assertJsonPath('result.items.2.tax_conflict', false)
            ->assertJsonPath('result.summary.tax_conflicts', 1);
    }

    public function test_return_ocr_uses_source_purchase_tax_snapshot_and_reports_conflicts(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'ocr.return-source-tax');
        $oldTax = \App\Models\Tax::query()->create(['code' => 'PPN-11-OLD', 'name' => 'PPN 11 Lama', 'rate' => 11, 'is_active' => false]);
        $newTax = \App\Models\Tax::query()->create(['code' => 'PPN-12-NEW', 'name' => 'PPN 12 Baru', 'rate' => 12, 'is_active' => true]);
        $product = Product::create([
            'code' => 'BR-OCR-RETURN-SOURCE', 'name' => 'Barang Retur Pajak', 'category' => 'Food',
            'unit' => 'PCS', 'stock_quantity' => 0, 'unit_price' => 1000, 'is_taxable' => true, 'tax_rate' => 12, 'tax_id' => $newTax->id,
        ]);
        $supplier = Supplier::create(['supplier_code' => 'VD-00000000000000000301', 'name' => 'Supplier Retur Pajak']);
        $purchase = \App\Models\Purchase::create([
            'invoice_number' => 'INV-OCR-RETURN-SOURCE', 'supplier_code' => $supplier->getKey(), 'transaction_date' => '2026-11-20',
            'payment_type' => 'credit', 'total' => 1110, 'tax_rate' => 11, 'tax_amount' => 110, 'shipping_cost' => 0, 'purchase_discount' => 0, 'status' => 'verified',
        ]);
        $purchase->details()->create([
            'product_code' => $product->getKey(), 'quantity' => 1, 'unit_price' => 1000, 'subtotal' => 1000,
            'is_taxable' => true, 'tax_rate' => 11, 'tax_id' => $oldTax->id, 'tax_amount' => 110,
        ]);
        $this->fakeGemini([
            'supplier_name' => $supplier->name,
            'items' => [['product_name' => $product->name, 'quantity' => 1, 'unit_price' => 1000, 'tax_rate' => 12]],
        ]);

        $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'purchase_return', 'purchase_invoice_number' => $purchase->getKey(),
            'file' => UploadedFile::fake()->create('retur-pajak.jpg', 200, 'image/jpeg'),
        ])->assertOk()
            ->assertJsonPath('result.items.0.tax_id', $oldTax->id)
            ->assertJsonPath('result.items.0.tax_rate', 11)
            ->assertJsonPath('result.items.0.master_tax_rate', 11)
            ->assertJsonPath('result.items.0.document_tax_rate', 12)
            ->assertJsonPath('result.items.0.tax_conflict', true);
    }

    public function test_roles_without_ocr_permission_cannot_call_ocr_endpoint(): void
    {
        foreach (['Sales' => 'ocr.sales', 'Kasir' => 'ocr.cashier'] as $roleName => $username) {
            $user = $this->makeUser($roleName, $username);

            $this->actingAs($user)->postJson(route('ocr.scan'), [
                'document_type' => 'purchase',
                'file' => UploadedFile::fake()->create('struk.jpg', 200, 'image/jpeg'),
            ])->assertForbidden();
        }
    }

    public function test_ocr_endpoint_validates_file_type_size_and_document_type(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'ocr.validation');

        $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'purchase',
            'file' => UploadedFile::fake()->create('dokumen.txt', 10, 'text/plain'),
        ])->assertStatus(422)->assertJsonValidationErrors('file');

        $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'purchase',
            'file' => UploadedFile::fake()->create('besar.jpg', 6000, 'image/jpeg'),
        ])->assertStatus(422)->assertJsonValidationErrors('file');

        $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'operational_expense',
            'file' => UploadedFile::fake()->create('struk.jpg', 200, 'image/jpeg'),
        ])->assertStatus(422)->assertJsonValidationErrors('document_type');

        $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'sale',
            'file' => UploadedFile::fake()->create('struk.jpg', 200, 'image/jpeg'),
        ])->assertStatus(422)->assertJsonValidationErrors('document_type');
    }

    public function test_ocr_falls_back_to_stable_model_when_primary_is_overloaded(): void
    {
        config([
            'services.gemini.model' => 'gemini-3-flash-preview',
            'services.gemini.fallback_models' => ['gemini-3.5-flash-lite'],
        ]);
        $buyer = $this->makeUser('Admin Pembelian', 'ocr.fallback');

        $requestedModels = [];
        Http::fake(function (Request $request) use (&$requestedModels) {
            $requestedModels[] = $request->url();

            if (str_contains($request->url(), 'gemini-3-flash-preview')) {
                return Http::response([
                    'error' => [
                        'code' => 503,
                        'message' => 'This model is currently experiencing high demand.',
                        'status' => 'UNAVAILABLE',
                    ],
                ], 503);
            }

            return Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode([
                        'supplier_name' => null,
                        'transaction_date' => '2026-12-02',
                        'items' => [],
                    ])]]],
                    'finishReason' => 'STOP',
                ]],
            ], 200);
        });

        $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'purchase',
            'file' => UploadedFile::fake()->create('struk.jpg', 200, 'image/jpeg'),
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('result.data.transaction_date', '2026-12-02');

        $this->assertCount(2, $requestedModels);
        $this->assertStringContainsString('gemini-3-flash-preview', $requestedModels[0]);
        $this->assertStringContainsString('gemini-3.5-flash-lite', $requestedModels[1]);
    }

    public function test_ocr_reports_friendly_busy_message_when_all_models_return_503(): void
    {
        config([
            'services.gemini.model' => 'gemini-3-flash-preview',
            'services.gemini.fallback_models' => ['gemini-3.5-flash-lite'],
        ]);
        $buyer = $this->makeUser('Admin Pembelian', 'ocr.busy');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['code' => 503, 'message' => 'high demand', 'status' => 'UNAVAILABLE'],
            ], 503),
        ]);

        $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'purchase',
            'file' => UploadedFile::fake()->create('struk.jpg', 200, 'image/jpeg'),
        ])
            ->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'sibuk'));

        Http::assertSentCount(2);
    }

    public function test_gemini_api_failure_returns_friendly_indonesian_message(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'ocr.api-error');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'quota']], 500),
        ]);

        $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'purchase',
            'file' => UploadedFile::fake()->create('struk.jpg', 200, 'image/jpeg'),
        ])
            ->assertStatus(502)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'OCR AI'));
    }

    public function test_gemini_timeout_returns_friendly_indonesian_message(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'ocr.timeout');

        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

        $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'purchase',
            'file' => UploadedFile::fake()->create('struk.jpg', 200, 'image/jpeg'),
        ])
            ->assertStatus(504)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'batas waktu'));
    }

    public function test_missing_api_key_returns_configuration_message(): void
    {
        config(['services.gemini.api_key' => null]);
        $buyer = $this->makeUser('Admin Pembelian', 'ocr.no-key');

        $this->actingAs($buyer)->postJson(route('ocr.scan'), [
            'document_type' => 'purchase',
            'file' => UploadedFile::fake()->create('struk.jpg', 200, 'image/jpeg'),
        ])
            ->assertStatus(503)
            ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'GEMINI_API_KEY'));
    }

    public function test_ocr_panel_only_exists_on_purchase_and_purchase_return_forms(): void
    {
        $buyer = $this->makeUser('Admin Pembelian', 'ocr.ui-buyer');

        $this->actingAs($buyer)->get(route('purchases.create'))
            ->assertOk()
            ->assertSee('Scan Bukti dengan OCR AI')
            ->assertSee('id="ocr-scan-button"', false)
            ->assertSee('id="receipt-file"', false);

        $this->actingAs($buyer)->get(route('purchase-returns.create'))
            ->assertOk()
            ->assertSee('Scan Bukti dengan OCR AI')
            ->assertSee('id="ocr-scan-button"', false)
            ->assertSee('id="return-invoice-file"', false);

        $cashier = $this->makeUser('Kasir', 'ocr.ui-cashier');
        $this->actingAs($cashier)->get(route('expenses.create'))
            ->assertOk()
            ->assertDontSee('Scan Bukti dengan OCR AI')
            ->assertDontSee('id="ocr-scan-button"', false);

        $sales = $this->makeUser('Sales', 'ocr.ui-sales');
        $this->actingAs($sales)->get(route('sales.create'))
            ->assertOk()
            ->assertDontSee('Scan Bukti dengan OCR AI')
            ->assertDontSee('id="ocr-scan-button"', false);
    }

    private function fakeGemini(array $payload): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => json_encode($payload)]]],
                    'finishReason' => 'STOP',
                ]],
            ], 200),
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
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 201), 20, '0', STR_PAD_LEFT),
            'name' => $username,
            'company_email' => $user->email,
            'role_id' => $role->id,
            'user_id' => $user->getKey(),
            'is_active' => true,
        ]);

        return $user;
    }
}
