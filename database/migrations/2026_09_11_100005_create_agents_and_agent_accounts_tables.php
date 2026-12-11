<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('agents')) {
            Schema::create('agents', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('agent_accounts')) {
            Schema::create('agent_accounts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('agent_id');
                $table->decimal('balance', 15, 2)->default(0.00);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_accounts');
        Schema::dropIfExists('agents');
    }
};