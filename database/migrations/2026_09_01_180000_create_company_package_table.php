<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('company_package')) {
            Schema::create('company_package', function (Blueprint $table) {
                $table->id();
                $table->foreignId('package_id')->constrained('packages')->onDelete('cascade');
                $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
                $table->timestamps();

                $table->unique(['package_id', 'company_id']);
            });

            // Migrate existing company_id from packages table into company_package pivot table
            if (Schema::hasColumn('packages', 'company_id')) {
                $packagesWithCompany = DB::table('packages')->whereNotNull('company_id')->get(['id', 'company_id']);
                foreach ($packagesWithCompany as $pkg) {
                    $companyExists = DB::table('companies')->where('id', $pkg->company_id)->exists();
                    if ($companyExists) {
                        DB::table('company_package')->insertOrIgnore([
                            'package_id' => $pkg->id,
                            'company_id' => $pkg->company_id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_package');
    }
};
