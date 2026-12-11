<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vehicles') && !Schema::hasColumn('vehicles', 'capacity')) {
            Schema::table('vehicles', function (Blueprint $table) {
                $table->integer('capacity')->nullable()->default(45)->after('supplier_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vehicles') && Schema::hasColumn('vehicles', 'capacity')) {
            Schema::table('vehicles', function (Blueprint $table) {
                $table->dropColumn('capacity');
            });
        }
    }
};
