<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_persons', function (Blueprint $table) {
            $table->date('passport_issue_date')->nullable()->after('passport_number');
            $table->date('passport_expiry_date')->nullable()->after('passport_issue_date');
        });
    }

    public function down(): void
    {
        Schema::table('booking_persons', function (Blueprint $table) {
            $table->dropColumn(['passport_issue_date', 'passport_expiry_date']);
        });
    }
};
