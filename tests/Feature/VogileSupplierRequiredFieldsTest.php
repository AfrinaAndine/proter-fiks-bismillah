<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\VogileAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VogileSupplierRequiredFieldsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VogileAccessSeeder::class);
    }

    public function test_supplier_cannot_be_created_without_email_phone_or_address(): void
    {
        $admin = $this->makeUser('Admin Pembelian', 'supplier.wajib');

        $this->actingAs($admin)->get(route('suppliers.create'))->assertOk()
            ->assertSee('name="company_email"', false)
            ->assertSee('name="phone_number"', false);

        $this->actingAs($admin)->from(route('suppliers.create'))->post(route('suppliers.store'), [
            'name' => 'Supplier Tanpa Kontak', 'company_email' => '', 'phone_number' => '   ', 'address' => '',
        ])->assertRedirect(route('suppliers.create'))
            ->assertSessionHasErrors(['company_email', 'phone_number', 'address']);

        $this->assertSame(0, Supplier::count());

        $html = $this->actingAs($admin)->get(route('suppliers.create'))->getContent();
        $this->assertMatchesRegularExpression('/name="company_email".*?class="\s*is-invalid/s', $html, 'Kolom kosong harus ditandai agar otomatis difokuskan.');
        $this->assertStringContainsString('pattern="\\+62[0-9]{10,11}"', $html);

        $this->actingAs($admin)->post(route('suppliers.store'), [
            'name' => 'Supplier Lengkap', 'company_email' => 'lengkap@supplier.test', 'phone_number' => '+6281234567890', 'address' => 'Medan',
        ])->assertRedirect(route('suppliers.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('suppliers', ['name' => 'Supplier Lengkap', 'company_email' => 'lengkap@supplier.test', 'phone_number' => '+6281234567890']);
    }

    public function test_supplier_update_cannot_empty_email_or_phone(): void
    {
        $admin = $this->makeUser('Admin Pembelian', 'supplier.ubah');
        $supplier = Supplier::create([
            'supplier_code' => 'VD-00000000000000000777', 'name' => 'Supplier Lama',
            'company_email' => 'lama@supplier.test', 'phone_number' => '+62611234567', 'address' => 'Medan',
        ]);

        $this->actingAs($admin)->put(route('suppliers.update', $supplier), [
            'name' => 'Supplier Lama', 'company_email' => '', 'phone_number' => '', 'address' => 'Medan',
        ])->assertSessionHasErrors(['company_email', 'phone_number']);

        $this->assertDatabaseHas('suppliers', ['supplier_code' => $supplier->supplier_code, 'company_email' => 'lama@supplier.test', 'phone_number' => '+62611234567']);
    }

    public function test_supplier_phone_must_use_plus62_with_12_to_13_digits(): void
    {
        $admin = $this->makeUser('Admin Pembelian', 'supplier.telepon');
        $base = ['name' => 'Supplier Telepon', 'address' => 'Medan'];

        foreach (['+62813626821', '+628136268215712', '+6581362682157', '+081362682157', '0813-6268-2157', '+62 813 6268 2157', '0813626821', '0813abc682157', '(022) 5894687', '+62'] as $i => $invalid) {
            $this->actingAs($admin)->post(route('suppliers.store'), [...$base, 'company_email' => "salah{$i}@supplier.test", 'phone_number' => $invalid])
                ->assertSessionHasErrors(['phone_number' => 'Nomor telepon harus diawali +62 dan berisi 12 sampai 13 digit angka tanpa spasi, contoh +6281362682157.']);
        }
        $this->assertSame(0, Supplier::count());

        foreach (['+6281362682157', '+628136268215', '081362682158', '6281362682159', '02258946870'] as $i => $valid) {
            $this->actingAs($admin)->post(route('suppliers.store'), [...$base, 'company_email' => "benar{$i}@supplier.test", 'phone_number' => $valid])
                ->assertSessionHasNoErrors();
        }
        $this->assertSame(5, Supplier::count());
        foreach (['+6281362682157', '+628136268215', '+6281362682158', '+6281362682159', '+622258946870'] as $stored) {
            $this->assertDatabaseHas('suppliers', ['phone_number' => $stored]);
        }
    }

    private function makeUser(string $roleName, string $username): User
    {
        $role = Role::findByName($roleName, 'web');
        $user = User::create(['name' => $username, 'username' => $username, 'email' => $username.'@example.test', 'password' => 'PasswordUji123!']);
        $user->syncRoles([$role]);
        Employee::create([
            'employee_code' => 'KY-'.str_pad((string) (Employee::count() + 3200), 20, '0', STR_PAD_LEFT),
            'name' => $username, 'company_email' => $user->email, 'role_id' => $role->id, 'user_id' => $user->id, 'is_active' => true,
        ]);

        return $user;
    }
}