<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['name' => 'Piece', 'abbr' => 'pc', 'is_default' => true, 'is_active' => true],
            ['name' => 'Kilogram', 'abbr' => 'kg', 'is_default' => false, 'is_active' => true],
            ['name' => 'Gram', 'abbr' => 'g', 'is_default' => false, 'is_active' => true],
            ['name' => 'Liter', 'abbr' => 'L', 'is_default' => false, 'is_active' => true],
            ['name' => 'Box', 'abbr' => 'box', 'is_default' => false, 'is_active' => true],
            ['name' => 'Pack', 'abbr' => 'pk', 'is_default' => false, 'is_active' => true],
        ];

        foreach ($rows as $row) {
            Unit::query()->updateOrCreate(['abbr' => $row['abbr']], $row);
        }
    }
}
