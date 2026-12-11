<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\AccountUser;
use App\Models\AccountRole;
use App\Models\HajjSeason;
use App\Models\Account;
use App\Models\VendorType;
use App\Models\MunazzamExpenseHead;

class AccountDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        $tablesToTruncate = [
            'agent_transactions',
            'vendor_wallets',
            'account_client_payments',
            'account_clients',
            'hgo_hotel_requests',
            'hgo_transport_requests',
            'hgo_food_requests',
            'hgo_quota_payments',
            'accommodation_documents',
            'transportation_documents',
            'food_documents',
            'otherd_documents',
            'zone_documents',
            'account_user_activities',
            'bank_transactions',
            'expense_transactions',
            'expenses',
            'munazzam_expenses',
            'munazzam_expense_heads',
            'vendors',
            'vendor_types',
            'accounts',
            'account_users',
            'hajj_seasons',
            'account_roles',
        ];

        foreach ($tablesToTruncate as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 1. Seed Roles
        AccountRole::create(['id' => 1, 'name' => 'Admin']);
        AccountRole::create(['id' => 2, 'name' => 'Agent / HGO']);

        $adminPassword = Hash::make('Admin@12345');

        // 2. Seed Clean Admin Users
        AccountUser::create([
            'name' => 'Al-Afuw Admin',
            'email' => 'admin@alafuw.com',
            'password' => $adminPassword,
            'role_id' => 1,
            'status' => 1,
            'account_no' => 'HGO-0001',
            'quota' => 1000,
            'mora_percentage' => 5.00,
            'user_role' => 1,
        ]);

        AccountUser::create([
            'name' => 'Admin User',
            'email' => 'admin@gmail.com',
            'password' => $adminPassword,
            'role_id' => 1,
            'status' => 1,
            'account_no' => 'HGO-0002',
            'quota' => 1000,
            'mora_percentage' => 5.00,
            'user_role' => 1,
        ]);

        // 3. Seed Clean Hajj Seasons
        $season2026 = HajjSeason::create([
            'name' => 'Hajj Season 2026',
            'year' => 2026,
            'is_active' => true,
            'start_date' => '2025-07-01',
            'end_date' => '2026-06-30',
        ]);

        HajjSeason::create([
            'name' => 'Hajj Season 2027',
            'year' => 2027,
            'is_active' => false,
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
        ]);

        // 4. Seed Standard Accounts
        $standardAccounts = [
            1 => ['name' => 'Munazzam (PKR)', 'account_no' => 'PK00ALAFUW001', 'iban_no' => 'PK00ALAFUW001000000', 'balance' => 0.00],
            2 => ['name' => 'Munazzam (USD)', 'account_no' => 'US00ALAFUW001', 'iban_no' => 'US00ALAFUW001000000', 'balance' => 0.00],
            3 => ['name' => 'OPAP', 'account_no' => 'OPAP001', 'iban_no' => 'OPAP001000000', 'balance' => 0.00],
            4 => ['name' => 'E WALLET', 'account_no' => 'EWALL001', 'iban_no' => 'EWALL001000000', 'balance' => 0.00],
            5 => ['name' => 'Al-Azeem (PKR)', 'account_no' => 'PK00ALAZEEM001', 'iban_no' => 'PK00ALAZEEM001000000', 'balance' => 0.00],
            6 => ['name' => 'Al-Azeem (USD)', 'account_no' => 'US00ALAZEEM001', 'iban_no' => 'US00ALAZEEM001000000', 'balance' => 0.00],
        ];

        foreach ($standardAccounts as $id => $accData) {
            Account::updateOrCreate(['id' => $id], $accData);
        }

        // 5. Seed Vendor Types
        $vendorTypes = [
            'Hotel',
            'Transportation',
            'Food & Catering',
            'Visa & OPAP',
            'Other Services',
        ];

        foreach ($vendorTypes as $vt) {
            if (Schema::hasTable('vendor_types')) {
                DB::table('vendor_types')->insert([
                    'vendor_type' => $vt,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 6. Seed Munazzam Expense Heads
        if (Schema::hasTable('munazzam_expense_heads')) {
            DB::table('munazzam_expense_heads')->insert([
                ['name' => 'Office Operations', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Staff Salaries', 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Marketing & Logistics', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        $this->command->info('✅ Account Panel tables cleanly truncated and re-seeded with Al-Afuw data!');
    }
}
