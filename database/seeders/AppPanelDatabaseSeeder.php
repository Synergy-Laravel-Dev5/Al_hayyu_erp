<?php

namespace Database\Seeders;

use App\Models\AppPanel\User;
use App\Models\AppPanel\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AppPanelDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AppPanelCitySeeder::class,
            AppPanelMealTypeSeeder::class,
            AppPanelTransportationRouteSeeder::class,
            AppPanelVisaCountrySeeder::class,
            AppPanelHotelSeeder::class,
        ]);

        // Default Admin User
        User::updateOrCreate(
            ['email' => 'admin@alafuw.com'],
            [
                'name'     => 'Al-Afuw Admin',
                'password' => Hash::make('Admin@111'),
                'status'   => 'active',
                'role'     => 'admin',
                'user_type'=> 'client',
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@alafuw.com'],
            [
                'name'     => 'App Admin',
                'password' => Hash::make('Admin@111'),
                'status'   => 'active',
                'role'     => 'admin',
                'user_type'=> 'client',
            ]
        );

        // Default Pages
        Page::updateOrCreate(
            ['slug' => 'terms-and-conditions'],
            [
                'title' => 'Terms and Conditions',
                'content' => '<h2>Terms & Conditions</h2><p>Welcome to Al-Afuw Munazzam App Panel. By using our services, packages, visa processing, and hotel bookings, you agree to abide by our policies and Saudi Ministry guidelines.</p>',
            ]
        );

        Page::updateOrCreate(
            ['slug' => 'privacy-policy'],
            [
                'title' => 'Privacy Policy',
                'content' => '<h2>Privacy Policy</h2><p>Al-Afuw Munazzam respects your privacy. All passport data, CNIC, and personal travel information are securely encrypted and handled in compliance with privacy regulations.</p>',
            ]
        );
    }
}
