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
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'can_approve_booking')) {
                    $table->boolean('can_approve_booking')->default(0)->after('status');
                }
            });
        }

        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (!Schema::hasColumn('bookings', 'first_approved_by')) {
                    $table->unsignedBigInteger('first_approved_by')->nullable()->after('status');
                }
                if (!Schema::hasColumn('bookings', 'first_approved_at')) {
                    $table->timestamp('first_approved_at')->nullable()->after('first_approved_by');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'can_approve_booking')) {
                    $table->dropColumn('can_approve_booking');
                }
            });
        }

        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (Schema::hasColumn('bookings', 'first_approved_at')) {
                    $table->dropColumn('first_approved_at');
                }
                if (Schema::hasColumn('bookings', 'first_approved_by')) {
                    $table->dropColumn('first_approved_by');
                }
            });
        }
    }
};
