<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('companies') && !Schema::hasColumn('companies', 'permissions')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->json('permissions')->nullable()->after('current_company_status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'permissions')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('permissions');
            });
        }
    }
};
