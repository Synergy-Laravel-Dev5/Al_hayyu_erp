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
            if (!Schema::hasColumn('bookings', 'extra_facilities_details')) {
                $table->text('extra_facilities_details')->nullable()->after('extra_facilities_amount');
            }
        });

        Schema::table('booking_persons', function (Blueprint $table) {
            if (!Schema::hasColumn('booking_persons', 'marital_status')) {
                $table->string('marital_status')->nullable()->after('gender');
            }
            if (!Schema::hasColumn('booking_persons', 'fiqa')) {
                $table->string('fiqa')->nullable()->after('marital_status');
            }
            if (!Schema::hasColumn('booking_persons', 'whatsapp_number')) {
                $table->string('whatsapp_number')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('booking_persons', 'province')) {
                $table->string('province')->nullable()->after('city');
            }
            if (!Schema::hasColumn('booking_persons', 'district')) {
                $table->string('district')->nullable()->after('province');
            }
            if (!Schema::hasColumn('booking_persons', 'tehsil')) {
                $table->string('tehsil')->nullable()->after('district');
            }
            if (!Schema::hasColumn('booking_persons', 'residential_address')) {
                $table->text('residential_address')->nullable()->after('tehsil');
            }
            if (!Schema::hasColumn('booking_persons', 'postal_address')) {
                $table->text('postal_address')->nullable()->after('residential_address');
            }
            if (!Schema::hasColumn('booking_persons', 'passport_type')) {
                $table->string('passport_type')->nullable()->default('P')->after('passport_expiry_date');
            }
            if (!Schema::hasColumn('booking_persons', 'bank_name')) {
                $table->string('bank_name')->nullable()->after('nominee_mobile');
            }
            if (!Schema::hasColumn('booking_persons', 'account_number')) {
                $table->string('account_number')->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('booking_persons', 'iban')) {
                $table->string('iban')->nullable()->after('account_number');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'extra_facilities_details')) {
                $table->dropColumn('extra_facilities_details');
            }
        });

        Schema::table('booking_persons', function (Blueprint $table) {
            $table->dropColumn([
                'marital_status',
                'fiqa',
                'whatsapp_number',
                'province',
                'district',
                'tehsil',
                'residential_address',
                'postal_address',
                'passport_type',
                'bank_name',
                'account_number',
                'iban',
            ]);
        });
    }
};
