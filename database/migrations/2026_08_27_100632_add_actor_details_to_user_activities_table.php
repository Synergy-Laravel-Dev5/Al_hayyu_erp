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
        Schema::table('user_activities', function (Blueprint $table) {
            if (!Schema::hasColumn('user_activities', 'company_id')) {
                $table->unsignedBigInteger('company_id')->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('user_activities', 'company_login_id')) {
                $table->unsignedBigInteger('company_login_id')->nullable()->after('company_id');
            }
            if (!Schema::hasColumn('user_activities', 'actor_name')) {
                $table->string('actor_name')->nullable()->after('company_login_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_activities', function (Blueprint $table) {
            if (Schema::hasColumn('user_activities', 'company_id')) {
                $table->dropColumn('company_id');
            }
            if (Schema::hasColumn('user_activities', 'company_login_id')) {
                $table->dropColumn('company_login_id');
            }
            if (Schema::hasColumn('user_activities', 'actor_name')) {
                $table->dropColumn('actor_name');
            }
        });
    }
};
