<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->integer('allocated_quota')->nullable()->after('quota');
        });

        // Initialize allocated_quota for existing records
        $companies = \Illuminate\Support\Facades\DB::table('companies')->get();
        foreach ($companies as $comp) {
            $approvedPax = \Illuminate\Support\Facades\DB::table('bookings')
                ->where('company_id', $comp->id)
                ->whereIn('status', ['approved', 'confirmed'])
                ->whereNull('deleted_at')
                ->sum('no_of_pax');
            $initialQuota = (int)($comp->quota ?? 0) + (int)$approvedPax;
            \Illuminate\Support\Facades\DB::table('companies')->where('id', $comp->id)->update([
                'allocated_quota' => $initialQuota
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('allocated_quota');
        });
    }
};
