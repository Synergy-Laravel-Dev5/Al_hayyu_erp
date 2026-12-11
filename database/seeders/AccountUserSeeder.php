<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use App\Models\AccountUser;
use App\Models\AccountRole;
use App\Models\HajjSeason;
use App\Models\Account;

class AccountUserSeeder extends Seeder
{
    public function run(): void
    {
        // Call main AccountDatabaseSeeder
        $this->call(AccountDatabaseSeeder::class);
    }
}

