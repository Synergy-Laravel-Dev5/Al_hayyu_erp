<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hotels') && !Schema::hasColumn('hotels', 'company_id')) {
            Schema::table('hotels', function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable()->after('id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hotels') && Schema::hasColumn('hotels', 'company_id')) {
            Schema::table('hotels', function (Blueprint $table) {
                $table->dropColumn('company_id');
            });
        }
    }
};
