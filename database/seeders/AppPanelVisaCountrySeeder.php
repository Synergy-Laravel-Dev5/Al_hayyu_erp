<?php

namespace Database\Seeders;

use App\Models\AppPanel\VisaCountry;
use Illuminate\Database\Seeder;

class AppPanelVisaCountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['country_name' => 'Saudi Arabia (Umrah / Tourist)', 'country_code' => 'SA', 'b2b_rate' => 'PKR 35,000/-', 'visa_fee' => 'SAR 450'],
            ['country_name' => 'United Arab Emirates (UAE)', 'country_code' => 'AE', 'b2b_rate' => 'PKR 18,000/-', 'visa_fee' => 'AED 350'],
            ['country_name' => 'Turkey', 'country_code' => 'TR', 'b2b_rate' => 'PKR 7,000/-', 'visa_fee' => '$158'],
            ['country_name' => 'Malaysia', 'country_code' => 'MY', 'b2b_rate' => 'PKR 5,000/-', 'visa_fee' => 'PKR 14,500/-'],
            ['country_name' => 'Thailand', 'country_code' => 'TH', 'b2b_rate' => 'PKR 6,000/-', 'visa_fee' => 'PKR 16,500/-'],
            ['country_name' => 'Azerbaijan (Baku)', 'country_code' => 'AZ', 'b2b_rate' => 'PKR 5,000/-', 'visa_fee' => 'PKR 13,000/-'],
            ['country_name' => 'United Kingdom (UK)', 'country_code' => 'GB', 'b2b_rate' => 'PKR 20,000/-', 'visa_fee' => '£115'],
            ['country_name' => 'United States (USA)', 'country_code' => 'US', 'b2b_rate' => 'PKR 25,000/-', 'visa_fee' => '$185'],
            ['country_name' => 'Canada', 'country_code' => 'CA', 'b2b_rate' => 'PKR 25,000/-', 'visa_fee' => 'CAD 185'],
            ['country_name' => 'Schengen (Europe)', 'country_code' => 'EU', 'b2b_rate' => 'PKR 20,000/-', 'visa_fee' => '€90'],
            ['country_name' => 'Egypt', 'country_code' => 'EG', 'b2b_rate' => 'PKR 8,000/-', 'visa_fee' => 'PKR 14,000/-'],
            ['country_name' => 'Singapore', 'country_code' => 'SG', 'b2b_rate' => 'PKR 8,000/-', 'visa_fee' => 'PKR 16,800/-'],
            ['country_name' => 'Indonesia', 'country_code' => 'ID', 'b2b_rate' => 'PKR 8,000/-', 'visa_fee' => 'PKR 26,000/-'],
            ['country_name' => 'China', 'country_code' => 'CN', 'b2b_rate' => 'PKR 10,000/-', 'visa_fee' => 'PKR 7,000/-'],
            ['country_name' => 'Japan', 'country_code' => 'JP', 'b2b_rate' => 'PKR 10,000/-', 'visa_fee' => 'PKR 12,000/-'],
        ];

        $defaultRequirements = [
            'Valid Passport (6+ months validity)',
            'Passport Size Picture (White Background)',
            'CNIC Copy Front & Back',
            'Bank Statement (Last 6 Months)',
            'Account Maintenance Certificate',
        ];

        foreach ($countries as $row) {
            $country = VisaCountry::updateOrCreate(
                ['country_name' => $row['country_name']],
                [
                    'country_code' => $row['country_code'],
                    'b2b_rate'     => $row['b2b_rate'],
                    'visa_fee'     => $row['visa_fee'],
                    'is_active'    => true,
                ]
            );

            $country->visaTypes()->updateOrCreate(
                ['visa_name' => 'Standard Tourist Visa'],
                [
                    'b2b_rate'        => $row['b2b_rate'],
                    'visa_fee'        => $row['visa_fee'],
                    'processing_time' => '15-20 Working Days',
                    'process_time'    => '15-20 Working Days',
                    'requirements'    => $defaultRequirements,
                    'is_active'       => true,
                ]
            );
        }
    }
}
