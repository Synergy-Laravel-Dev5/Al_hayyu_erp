<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('room_types')) {
            Schema::create('room_types', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('code')->nullable();
                $table->integer('capacity')->default(2);
                $table->text('description')->nullable();
                $table->string('status')->default('active');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        Schema::table('haji_groups', function (Blueprint $table) {
            if (!Schema::hasColumn('haji_groups', 'route_name')) {
                $table->string('route_name')->nullable();
            }
        });

        Schema::table('packages', function (Blueprint $table) {
            if (!Schema::hasColumn('packages', 'package_title')) {
                $table->string('package_title')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_types');

        Schema::table('haji_groups', function (Blueprint $table) {
            if (Schema::hasColumn('haji_groups', 'route_name')) {
                $table->dropColumn('route_name');
            }
        });

        Schema::table('packages', function (Blueprint $table) {
            if (Schema::hasColumn('packages', 'package_title')) {
                $table->dropColumn('package_title');
            }
        });
    }
};
