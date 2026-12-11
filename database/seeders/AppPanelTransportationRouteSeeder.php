<?php

namespace Database\Seeders;

use App\Models\AppPanel\TransportationRoute;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AppPanelTransportationRouteSeeder extends Seeder
{
    public function run(): void
    {
        $routes = [
            ['name' => 'JEDDAH AIRPORT TO MAKKAH HOTEL', 'code' => 'JED-MAK', 'status' => 'active'],
            ['name' => 'MAKKAH HOTEL TO MADINAH HOTEL', 'code' => 'MAK-MED', 'status' => 'active'],
            ['name' => 'MADINAH HOTEL TO MAKKAH HOTEL', 'code' => 'MED-MAK', 'status' => 'active'],
            ['name' => 'MAKKAH HOTEL TO JEDDAH AIRPORT', 'code' => 'MAK-JED', 'status' => 'active'],
            ['name' => 'MADINAH HOTEL TO MADINAH AIRPORT', 'code' => 'MED-MEDAPT', 'status' => 'active'],
            ['name' => 'MADINAH HOTEL TO JEDDAH AIRPORT', 'code' => 'MED-JED', 'status' => 'active'],
            ['name' => 'MAKKAH TO MINA / ARAFAT (HAJJ DAYS)', 'code' => 'MAK-MINA', 'status' => 'active'],
            ['name' => 'FULL ZIYARAT MAKKAH', 'code' => 'ZIY-MAK', 'status' => 'active'],
            ['name' => 'FULL ZIYARAT MADINAH', 'code' => 'ZIY-MED', 'status' => 'active'],
        ];

        foreach ($routes as $r) {
            TransportationRoute::updateOrCreate(['code' => $r['code']], $r);
        }

        // Also check if original TSL routes and travel_routes table has entries
        if (\Illuminate\Support\Facades\Schema::hasTable('travel_routes')) {
            $tslRoutes = DB::table('travel_routes')->whereNull('deleted_at')->get();
            foreach ($tslRoutes as $tr) {
                if ($tr->name) {
                    $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $tr->name), 0, 10));
                    TransportationRoute::updateOrCreate(
                        ['name' => $tr->name],
                        [
                            'code'   => $code,
                            'status' => $tr->status ?: 'active',
                        ]
                    );
                }
            }
        }
    }
}
