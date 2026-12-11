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
        Schema::table('booking_persons', function (Blueprint $table) {
            if (!Schema::hasColumn('booking_persons', 'hajj_app_no')) {
                $table->string('hajj_app_no')->nullable()->after('cnic');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('booking_persons', function (Blueprint $table) {
            if (Schema::hasColumn('booking_persons', 'hajj_app_no')) {
                $table->dropColumn('hajj_app_no');
            }
        });
    }
};
