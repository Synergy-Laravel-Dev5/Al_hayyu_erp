<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hajj_seasons')) {
            Schema::create('hajj_seasons', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->integer('year');
                $table->tinyInteger('is_active')->default(0);
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hajj_seasons');
    }
};