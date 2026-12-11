<?php

namespace Database\Seeders;

use App\Models\AppPanel\City;
use Illuminate\Database\Seeder;

class AppPanelCitySeeder extends Seeder
{
    public function run(): void
    {
        $cities = [
            ['name' => 'Makkah', 'country' => 'Saudi Arabia', 'status' => 'active'],
            ['name' => 'Madinah', 'country' => 'Saudi Arabia', 'status' => 'active'],
            ['name' => 'Jeddah', 'country' => 'Saudi Arabia', 'status' => 'active'],
            ['name' => 'Azizia', 'country' => 'Saudi Arabia', 'status' => 'active'],
            ['name' => 'Riyadh', 'country' => 'Saudi Arabia', 'status' => 'active'],
            ['name' => 'Karachi', 'country' => 'Pakistan', 'status' => 'active'],
            ['name' => 'Lahore', 'country' => 'Pakistan', 'status' => 'active'],
            ['name' => 'Islamabad', 'country' => 'Pakistan', 'status' => 'active'],
            ['name' => 'Dubai', 'country' => 'United Arab Emirates', 'status' => 'active'],
            ['name' => 'Istanbul', 'country' => 'Turkey', 'status' => 'active'],
            ['name' => 'Kuala Lumpur', 'country' => 'Malaysia', 'status' => 'active'],
            ['name' => 'Bangkok', 'country' => 'Thailand', 'status' => 'active'],
            ['name' => 'Baku', 'country' => 'Azerbaijan', 'status' => 'active'],
        ];

        foreach ($cities as $c) {
            City::updateOrCreate(['name' => $c['name']], $c);
        }
    }
}
