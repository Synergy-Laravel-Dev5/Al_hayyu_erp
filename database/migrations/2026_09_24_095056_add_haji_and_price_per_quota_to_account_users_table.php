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
        Schema::table('account_users', function (Blueprint $table) {
            if (!Schema::hasColumn('account_users', 'haji_per_quota')) {
                $table->integer('haji_per_quota')->default(50)->nullable()->after('quota');
            }
            if (!Schema::hasColumn('account_users', 'price_per_haji')) {
                $table->decimal('price_per_haji', 15, 2)->default(2000.00)->nullable()->after('haji_per_quota');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('account_users', function (Blueprint $table) {
            if (Schema::hasColumn('account_users', 'price_per_haji')) {
                $table->dropColumn('price_per_haji');
            }
            if (Schema::hasColumn('account_users', 'haji_per_quota')) {
                $table->dropColumn('haji_per_quota');
            }
        });
    }
};
