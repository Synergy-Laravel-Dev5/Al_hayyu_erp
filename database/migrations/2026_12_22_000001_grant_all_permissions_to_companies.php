<?php

use App\Models\Company;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $allPermissions = Permission::pluck('name')->toArray();

        if (empty($allPermissions)) {
            return;
        }

        Company::withTrashed()->get()->each(function (Company $company) use ($allPermissions) {
            $company->permissions = $allPermissions;
            $company->save();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
