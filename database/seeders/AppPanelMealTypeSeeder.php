<?php

namespace Database\Seeders;

use App\Models\AppPanel\MealType;
use Illuminate\Database\Seeder;

class AppPanelMealTypeSeeder extends Seeder
{
    public function run(): void
    {
        $mealTypes = [
            ['name' => 'Room Only', 'status' => 'active'],
            ['name' => 'Bed & Breakfast (BB)', 'status' => 'active'],
            ['name' => 'Half Board (HB)', 'status' => 'active'],
            ['name' => 'Full Board (FB)', 'status' => 'active'],
            ['name' => 'All Inclusive', 'status' => 'active'],
        ];

        foreach ($mealTypes as $m) {
            MealType::updateOrCreate(['name' => $m['name']], $m);
        }
    }
}
