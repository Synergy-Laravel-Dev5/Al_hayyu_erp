<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('account_users')) {
            Schema::create('account_users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->string('update_balance')->nullable();
                $table->string('account_no')->nullable();
                $table->integer('package_amount')->nullable();
                $table->integer('quota')->nullable();
                $table->decimal('mora_percentage', 5, 2)->default(5.00)->nullable();
                $table->integer('user_Munazzam')->default(0);
                $table->integer('user_opap')->default(0);
                $table->integer('wallet_vendor')->default(0);
                $table->integer('vendor_payment')->default(0);
                $table->unsignedBigInteger('role_id')->default(1);
                $table->tinyInteger('status')->default(1)->comment('1: Active, 0: Inactive');
                $table->tinyInteger('user_role')->default(0);
                $table->rememberToken();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_users');
    }
};