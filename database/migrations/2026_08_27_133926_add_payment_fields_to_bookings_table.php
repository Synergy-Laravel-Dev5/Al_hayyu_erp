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
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'payment_mode')) {
                $table->string('payment_mode')->nullable()->after('balance');
            }
            if (!Schema::hasColumn('bookings', 'receipt_no')) {
                $table->string('receipt_no')->nullable()->after('payment_mode');
            }
            if (!Schema::hasColumn('bookings', 'payment_proof')) {
                $table->string('payment_proof')->nullable()->after('receipt_no');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('bookings', 'payment_mode')) $cols[] = 'payment_mode';
            if (Schema::hasColumn('bookings', 'receipt_no')) $cols[] = 'receipt_no';
            if (Schema::hasColumn('bookings', 'payment_proof')) $cols[] = 'payment_proof';
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
