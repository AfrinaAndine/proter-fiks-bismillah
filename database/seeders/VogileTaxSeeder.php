<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VogileTaxSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'PPN-11', 'name' => 'PPN 11%', 'rate' => 11.00, 'description' => 'Pajak Pertambahan Nilai standar'],
            ['code' => 'NON-PPN', 'name' => 'Non-PPN / Bebas PPN', 'rate' => 0.00, 'description' => 'Barang tidak dikenai PPN'],
        ] as $tax) {
            DB::table('taxes')->updateOrInsert(['code' => $tax['code']], [...$tax, 'is_active' => true, 'updated_at' => now()]);
        }
    }
}
