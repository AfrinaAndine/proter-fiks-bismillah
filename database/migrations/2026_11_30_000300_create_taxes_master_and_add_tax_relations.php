<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxes', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->decimal('rate', 5, 2)->default(0);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('taxes')->insert([
            ['code' => 'PPN-11', 'name' => 'PPN 11%', 'rate' => 11.00, 'description' => 'Pajak Pertambahan Nilai standar', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'NON-PPN', 'name' => 'Non-PPN / Bebas PPN', 'rate' => 0.00, 'description' => 'Barang tidak dikenai PPN', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::table('products', function (Blueprint $table): void {
            $table->foreignId('tax_id')->nullable()->after('tax_rate')->constrained('taxes')->nullOnDelete();
        });
        Schema::table('purchase_details', function (Blueprint $table): void {
            $table->foreignId('tax_id')->nullable()->after('tax_rate')->constrained('taxes')->nullOnDelete();
        });
        Schema::table('purchase_return_details', function (Blueprint $table): void {
            $table->foreignId('tax_id')->nullable()->after('tax_rate')->constrained('taxes')->nullOnDelete();
        });

        foreach (['purchase_details', 'purchase_return_details'] as $tableName) {
            foreach (DB::table($tableName)->select('tax_rate')->distinct()->get() as $line) {
                $rate = round((float) $line->tax_rate, 2);
                $code = $rate === 0.0 ? 'NON-PPN' : 'PPN-'.str_replace('.', '-', rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.'));
                $name = $rate === 0.0 ? 'Non-PPN / Bebas PPN' : 'PPN '.$rate.'%';
                $taxId = DB::table('taxes')->where('code', $code)->value('id');
                if ($taxId === null) {
                    $taxId = DB::table('taxes')->insertGetId([
                        'code' => $code, 'name' => $name, 'rate' => $rate, 'description' => 'Dibuat dari tarif transaksi yang sudah ada',
                        'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                DB::table($tableName)->where('tax_rate', $rate)->update(['tax_id' => $taxId]);
            }
        }

        foreach (DB::table('products')->select('tax_rate')->distinct()->get() as $product) {
            $rate = round((float) $product->tax_rate, 2);
            $taxId = DB::table('taxes')->where('rate', $rate)->orderBy('id')->value('id');
            DB::table('products')->where('tax_rate', $rate)->update(['tax_id' => $taxId]);
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE taxes ADD CONSTRAINT taxes_rate_range CHECK (rate BETWEEN 0 AND 100)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE taxes DROP CHECK taxes_rate_range');
        }
        Schema::table('purchase_return_details', fn (Blueprint $table) => $table->dropConstrainedForeignId('tax_id'));
        Schema::table('purchase_details', fn (Blueprint $table) => $table->dropConstrainedForeignId('tax_id'));
        Schema::table('products', fn (Blueprint $table) => $table->dropConstrainedForeignId('tax_id'));
        Schema::dropIfExists('taxes');
    }
};
