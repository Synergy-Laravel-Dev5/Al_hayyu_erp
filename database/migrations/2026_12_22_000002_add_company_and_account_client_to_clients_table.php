<?php

use App\Models\AccountClient;
use App\Models\AccountUser;
use App\Models\Client;
use App\Services\LedgerSyncService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (!Schema::hasColumn('clients', 'company_id')) {
                $table->unsignedBigInteger('company_id')->nullable()->after('package_id')->index();
            }
            if (!Schema::hasColumn('clients', 'account_client_id')) {
                $table->unsignedBigInteger('account_client_id')->nullable()->after('company_id')->index();
            }
        });

        // Pre-map all active/existing HGO AccountUsers to Main ERP Companies
        $agentCompanyMap = [];
        $agents = AccountUser::where('role_id', 2)->get();
        foreach ($agents as $agent) {
            $comp = LedgerSyncService::findOrCreateCompanyForAccountUser($agent);
            if ($comp) {
                $agentCompanyMap[$agent->id] = [
                    'id'   => $comp->id,
                    'name' => $comp->company_name,
                ];
            }
        }

        // Track existing unique CNICs and passport numbers to avoid unique constraint violations
        $usedCnics = DB::table('clients')->whereNotNull('cnic')->pluck('cnic')->flip()->all();
        $usedPassports = DB::table('clients')->whereNotNull('passport_number')->pluck('passport_number')->flip()->all();
        $existingAccClientIds = DB::table('clients')->whereNotNull('account_client_id')->pluck('account_client_id')->flip()->all();

        $now = now();
        $batch = [];

        AccountClient::whereNull('deleted_at')->orderBy('id')->chunk(500, function ($rows) use (
            &$batch,
            $agentCompanyMap,
            &$usedCnics,
            &$usedPassports,
            &$existingAccClientIds,
            $now
        ) {
            foreach ($rows as $ac) {
                if (isset($existingAccClientIds[$ac->id])) {
                    continue;
                }

                $compInfo = $agentCompanyMap[$ac->agent_id] ?? null;
                $companyId = $compInfo['id'] ?? null;
                $companyName = $compInfo['name'] ?? null;

                $cnic = !empty($ac->cnic) ? formatCnic($ac->cnic) : null;
                if ($cnic && isset($usedCnics[$cnic])) {
                    $cnic = null;
                } elseif ($cnic) {
                    $usedCnics[$cnic] = true;
                }

                $passport = !empty($ac->passport_no) ? mb_strtoupper(trim($ac->passport_no)) : null;
                if ($passport && isset($usedPassports[$passport])) {
                    $passport = null;
                } elseif ($passport) {
                    $usedPassports[$passport] = true;
                }

                $batch[] = [
                    'name'              => mb_strtoupper(trim($ac->name)),
                    'company_id'        => $companyId,
                    'company_name'      => $companyName ? mb_strtoupper(trim($companyName)) : null,
                    'account_client_id' => $ac->id,
                    'passport_number'   => $passport,
                    'cnic'              => $cnic,
                    'phone'             => $ac->phone_number,
                    'type'              => 'client',
                    'status'            => 'active',
                    'created_at'        => $ac->created_at ?? $now,
                    'updated_at'        => $ac->updated_at ?? $now,
                ];

                if (count($batch) >= 500) {
                    DB::table('clients')->insert($batch);
                    $batch = [];
                }
            }
        });

        if (!empty($batch)) {
            DB::table('clients')->insert($batch);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (Schema::hasColumn('clients', 'account_client_id')) {
                $table->dropColumn('account_client_id');
            }
            if (Schema::hasColumn('clients', 'company_id')) {
                $table->dropColumn('company_id');
            }
        });
    }
};
