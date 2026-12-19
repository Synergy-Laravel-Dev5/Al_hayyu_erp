<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('al_afuw_users') && !Schema::hasColumn('al_afuw_users', 'hgo_id')) {
            Schema::table('al_afuw_users', function (Blueprint $table) {
                $table->unsignedBigInteger('hgo_id')->nullable()->index()->after('company_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('al_afuw_users', 'hgo_id')) {
            Schema::table('al_afuw_users', function (Blueprint $table) {
                $table->dropColumn('hgo_id');
            });
        }
    }
};
