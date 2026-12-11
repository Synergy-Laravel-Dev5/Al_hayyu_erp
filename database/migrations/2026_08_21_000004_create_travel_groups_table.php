<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('travel_groups', function (Blueprint $table) {
            $table->id();
            $table->enum('group_type', ['arrival', 'departure']);
            $table->string('group_name');
            $table->foreignId('airline_id')->nullable()->constrained('airlines')->onDelete('set null');
            $table->foreignId('flight_id')->nullable()->constrained('flights')->onDelete('set null');
            $table->string('flight_number')->nullable();
            $table->date('flight_date')->nullable();
            $table->string('flight_time')->nullable();
            $table->string('pnr')->nullable();
            $table->string('departure_city')->nullable();
            $table->string('arrival_city')->nullable();
            $table->string('status')->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('travel_groups');
    }
};
