<?php

namespace Database\Seeders;

use App\Models\AppPanel\Hotel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AppPanelHotelSeeder extends Seeder
{
    public function run(): void
    {
        $hotels = [
            [
                'name'        => 'ANJUM HOTEL MAKKAH',
                'city'        => 'Makkah',
                'distance'    => 'Umm Al Qura Street (Facing Holy Haram)',
                'star_rating' => '5 Star',
                'description' => '5 Star Luxury Hotel in Makkah with direct access to Holy Haram.',
                'status'      => 'active',
            ],
            [
                'name'        => 'PULLMAN ZAMZAM MAKKAH',
                'city'        => 'Makkah',
                'distance'    => '50 meters (Clock Tower)',
                'star_rating' => '5 Star',
                'description' => 'Luxury 5-star hotel in the heart of Makkah facing the Holy Haram.',
                'status'      => 'active',
            ],
            [
                'name'        => 'SWISSOTEL MAKKAH',
                'city'        => 'Makkah',
                'distance'    => '100 meters',
                'star_rating' => '5 Star',
                'description' => 'Direct access to the King Abdul Aziz gate with premium amenities.',
                'status'      => 'active',
            ],
            [
                'name'        => 'FAIRMONT MAKKAH CLOCK ROYAL TOWER',
                'city'        => 'Makkah',
                'distance'    => '0 meters (Inside Clock Tower)',
                'star_rating' => '5 Star',
                'description' => 'Iconic 5-star hotel adjacent to Masjid Al Haram.',
                'status'      => 'active',
            ],
            [
                'name'        => 'RUKON AL ZAWYA',
                'city'        => 'Makkah',
                'distance'    => '600 meters',
                'star_rating' => '3 Star',
                'description' => 'Standard economy accommodation in Makkah.',
                'status'      => 'active',
            ],
            [
                'name'        => 'BUILDING MAKKAH (TENTATIVE)',
                'city'        => 'Makkah',
                'distance'    => '800 meters',
                'star_rating' => '3 Star',
                'description' => 'Comfortable building accommodation for pilgrims in Makkah.',
                'status'      => 'active',
            ],
            [
                'name'        => 'DURRAT IMAN MADINAH',
                'city'        => 'Madinah',
                'distance'    => 'Central Northern Area',
                'star_rating' => '4 Star',
                'description' => 'Close to the Prophet Mosque with modern facilities.',
                'status'      => 'active',
            ],
            [
                'name'        => 'ANWAR AL MADINAH MOVENPICK',
                'city'        => 'Madinah',
                'distance'    => '50 meters (Northern Central Area)',
                'star_rating' => '5 Star',
                'description' => 'Directly connected to the shopping mall and steps from the Prophet Mosque.',
                'status'      => 'active',
            ],
            [
                'name'        => 'MADINAH HILTON',
                'city'        => 'Madinah',
                'distance'    => '150 meters',
                'star_rating' => '5 Star',
                'description' => 'Walking distance to the Holy Haram with exquisite city & haram views.',
                'status'      => 'active',
            ],
            [
                'name'        => 'MADINAH HOTEL (TENTATIVE)',
                'city'        => 'Madinah',
                'distance'    => '250 meters',
                'star_rating' => '3 Star',
                'description' => 'Economy hotel option for Madinah ziyarat.',
                'status'      => 'active',
            ],
            [
                'name'        => 'BUILDING AZIZIA (TENTATIVE)',
                'city'        => 'Azizia',
                'distance'    => '2 km from Jamarat',
                'star_rating' => '3 Star',
                'description' => 'Equipped building for pilgrims during Hajj days with air conditioning and catering.',
                'status'      => 'active',
            ],
            [
                'name'        => 'MINA & ARAFAT VIP CAMP',
                'city'        => 'Mina',
                'distance'    => 'Zone 1 / Block B',
                'star_rating' => 'VIP Camp',
                'description' => 'Upgraded tents with AC, sofa beds, buffet meals during Hajj.',
                'status'      => 'active',
            ],
        ];

        foreach ($hotels as $h) {
            Hotel::updateOrCreate(['name' => $h['name']], $h);
        }

        // Also check if original TSL hotels table has any other hotels and import them
        if (\Illuminate\Support\Facades\Schema::hasTable('hotels')) {
            $tslHotels = DB::table('hotels')->whereNull('deleted_at')->get();
            foreach ($tslHotels as $th) {
                if ($th->name) {
                    Hotel::updateOrCreate(
                        ['name' => $th->name],
                        [
                            'city'        => $th->place ?: 'Makkah',
                            'distance'    => $th->address ?: 'Standard Location',
                            'star_rating' => $th->accommodation_category ?: '3 Star',
                            'description' => $th->address ?: $th->name,
                            'status'      => $th->status ?: 'active',
                        ]
                    );
                }
            }
        }
    }
}
