<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $decimalCols = [
                'maktab_c_quad_pkr', 'maktab_c_quad_usd',
                'maktab_c_triple_pkr', 'maktab_c_triple_usd',
                'maktab_c_double_pkr', 'maktab_c_double_usd',
                'maktab_a_quad_pkr', 'maktab_a_quad_usd',
                'maktab_a_triple_pkr', 'maktab_a_triple_usd',
                'maktab_a_double_pkr', 'maktab_a_double_usd',
                'azizia_quad_pkr', 'azizia_quad_usd',
                'azizia_triple_pkr', 'azizia_triple_usd',
                'azizia_double_pkr', 'azizia_double_usd',
                'qurbani_charges',
            ];
            foreach ($decimalCols as $col) {
                if (!Schema::hasColumn('packages', $col)) {
                    $table->decimal($col, 12, 2)->nullable()->default(0);
                }
            }

            $stringCols = [
                'stay_type', 'stay_duration', 'departure_date_str', 'arrival_date_str',
                'departure_sector', 'arrival_sector', 'hijri_year', 'gregorian_year',
                'qurbani_status', 'package_image',
            ];
            foreach ($stringCols as $col) {
                if (!Schema::hasColumn('packages', $col)) {
                    $table->string($col)->nullable();
                }
            }

            $textCols = ['qurbani_note', 'package_included_points', 'instructions_points', 'important_note'];
            foreach ($textCols as $col) {
                if (!Schema::hasColumn('packages', $col)) {
                    $table->longText($col)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        //
    }
};
