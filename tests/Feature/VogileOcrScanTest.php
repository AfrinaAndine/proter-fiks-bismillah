<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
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

        $this->seed(VogileAccessSeeder::class);
        config([
            'services.gemini.api_key' => 'test-gemini-key',
            'services.gemini.model' => 'gemini-2.5-flash',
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

        $this->assertSame('gemini-2.5-flash', config('services.gemini.model'));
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

            return str_contains($request->url(), 'models/gemini-2.5-flash:generateContent')
                && ! str_contains($request->url(), 'models/models/')
                && ($query['key'] ?? null) === 'test-gemini-key'
                && ($payload['generationConfig']['responseMimeType'] ?? null) === 'application/json'
                && ($payload['generationConfig']['temperature'] ?? null) === 0.1
                && collect($parts)->contains(fn ($part) => isset($part['inline_data']['data'], $part['inline_data']['mime_type']));
        });
    }

    public function test_model_config_with_models_prefix_is_normalized_in_request_url(): void
    {
        config(['services.gemini.model' => 'models/gemini-2.5-flash']);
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
            return str_contains($request->url(), '/models/gemini-2.5-flash:generateContent')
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
