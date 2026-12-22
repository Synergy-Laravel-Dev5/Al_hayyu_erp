<?php

namespace App\Services;

use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUser;
use App\Models\AgentTransaction;
use App\Models\Company;
use App\Models\HajjSeason;
use App\Models\Transaction;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LedgerSyncService
{
    /**
     * Normalize string for reliable matching.
     */
    public static function normalizeName(string $name): string
    {
        $name = strtolower($name);
        $name = str_replace([
            '(pvt) ltd', '(pvt.) ltd.', 'pvt ltd', 'pvt. ltd.', 'pvt ltd.', 'pvt', 'ltd',
            'services', 'travels', 'travel', 'tours', 'tour', 'international', 'hajj', 'umrah', 'umerah',
            '&', 'and', '-', '_', '.', ',', 'group'
        ], ' ', $name);

        // Normalize common phonetic variations
        $name = str_replace('ibraheem', 'ibrahim', $name);
        $name = str_replace('rehman', 'rahman', $name);
        $name = str_replace('al ', '', $name);
        $name = str_replace('e ', '', $name);

        $name = preg_replace('/[^a-z0-9]/', '', $name);
        return trim($name);
    }

    /**
     * Find matching AccountUser (Agent / HGO) for a Main ERP Company.
     */
    public static function findMatchingAccountUser(Company $company): ?AccountUser
    {
        if ($company->account_user_id) {
            $user = AccountUser::find($company->account_user_id);
            if ($user) {
                return $user;
            }
        }

        $allAgents = AccountUser::where('role_id', 2)->get();
        $normalizedCompany = self::normalizeName($company->company_name);

        // 1. Exact string match after normalization
        foreach ($allAgents as $agent) {
            $normalizedAgent = self::normalizeName($agent->name);
            if ($normalizedAgent === $normalizedCompany && !empty($normalizedCompany)) {
                $company->update(['account_user_id' => $agent->id]);
                return $agent;
            }
        }

        // 2. Substring match
        foreach ($allAgents as $agent) {
            $normalizedAgent = self::normalizeName($agent->name);
            if (empty($normalizedAgent) || empty($normalizedCompany)) {
                continue;
            }
            if (str_contains($normalizedCompany, $normalizedAgent) || str_contains($normalizedAgent, $normalizedCompany)) {
                $company->update(['account_user_id' => $agent->id]);
                return $agent;
            }
        }

        return null;
    }

    /**
     * Find or automatically create an AccountUser (Agent / HGO) for a Main ERP Company.
     */
    public static function findOrCreateAccountUserForCompany(Company $company, ?string $preferredEmail = null, ?string $plainPassword = null): AccountUser
    {
        $user = null;

        // 1. Check if valid AccountUser already linked by ID
        if ($company->account_user_id) {
            $user = AccountUser::find($company->account_user_id);
        }

        // 2. If not found, look up by preferred email (case-insensitive)
        if (!$user && $preferredEmail) {
            $user = AccountUser::where(function($q) use ($preferredEmail) {
                $q->where(DB::raw('LOWER(email)'), strtolower(trim($preferredEmail)));
            })->first();
        }

        // 3. If not found by email, look up by company name
        if (!$user) {
            $user = self::findMatchingAccountUser($company);
        }

        $companyName = $company->company_name ?? $company->name;
        $email = $preferredEmail ?: (optional($company->login)->email ?? (optional($company->emails()->first())->email ?? (\Illuminate\Support\Str::slug($companyName) . '@alafuw.com')));

        if ($user) {
            // Update existing user details
            $user->name = $companyName;
            $user->quota = $company->allocated_quota ?: ($company->quota ?? $user->quota ?? 0);
            $user->haji_per_quota = 1;
            if ($preferredEmail && strtolower(trim($user->email)) !== strtolower(trim($preferredEmail))) {
                if (!AccountUser::where('id', '!=', $user->id)->where(DB::raw('LOWER(email)'), strtolower(trim($preferredEmail)))->exists()) {
                    $user->email = strtolower(trim($preferredEmail));
                }
            }
            if (!empty($plainPassword)) {
                $user->password = \Illuminate\Support\Facades\Hash::make($plainPassword);
            }
            $user->save();

            if ($company->account_user_id != $user->id) {
                $company->update(['account_user_id' => $user->id]);
            }
            return $user;
        }

        // Ensure unique email in account_users
        $baseEmail = strtolower(trim($email));
        $finalEmail = $baseEmail;
        $counter = 1;
        while (AccountUser::where(DB::raw('LOWER(email)'), $finalEmail)->exists()) {
            $parts = explode('@', $baseEmail);
            $finalEmail = $parts[0] . $counter . '@' . ($parts[1] ?? 'alafuw.com');
            $counter++;
        }

        $code = trim($company->company_code ?? '');
        $accNo = !empty($code) ? $code : ('HGO-' . str_pad($company->id, 3, '0', STR_PAD_LEFT));
        $hashedPass = !empty($plainPassword) ? \Illuminate\Support\Facades\Hash::make($plainPassword) : \Illuminate\Support\Facades\Hash::make('123456');

        $accountUser = AccountUser::create([
            'name'            => $companyName,
            'email'           => $finalEmail,
            'password'        => $hashedPass,
            'role_id'         => 2, // Agent / HGO
            'status'          => 1, // Active
            'account_no'      => $accNo,
            'quota'           => $company->allocated_quota ?: ($company->quota ?? 0),
            'haji_per_quota'  => 1,
            'mora_percentage' => 5.00,
            'user_role'       => 0,
        ]);

        $company->update(['account_user_id' => $accountUser->id]);
        return $accountUser;
    }

    /**
     * Find or automatically create a Main ERP Company for an AccountUser (Agent / HGO).
     */
    public static function findOrCreateCompanyForAccountUser(AccountUser $user): ?Company
    {
        if ((int)$user->role_id !== 2) {
            return null;
        }

        $existing = Company::where('account_user_id', $user->id)->first();
        if ($existing) {
            return $existing;
        }

        $normalizedAgent = self::normalizeName($user->name);
        $allCompanies = Company::all();
        foreach ($allCompanies as $comp) {
            $normalizedComp = self::normalizeName($comp->company_name);
            if ($normalizedComp === $normalizedAgent && !empty($normalizedAgent)) {
                $comp->update(['account_user_id' => $user->id]);
                return $comp;
            }
        }

        // Generate unique company code
        $code = trim($user->account_no ?? '');
        if (empty($code) || Company::where('company_code', $code)->exists()) {
            $code = 'HGO-' . str_pad($user->id, 3, '0', STR_PAD_LEFT);
        }
        $counter = 1;
        $baseCode = $code;
        while (Company::where('company_code', $code)->exists()) {
            $code = $baseCode . '-' . $counter;
            $counter++;
        }

        $company = Company::create([
            'company_name'                    => $user->name,
            'account_user_id'                 => $user->id,
            'company_code'                    => $code,
            'company_year'                    => (int) session('dashboard_year', 2027),
            'currency_type'                   => \App\Enums\CurrencyType::PKR ?? 'PKR',
            'allocated_quota'                 => $user->quota ?? 0,
            'quota'                           => $user->quota ?? 0,
            'current_company_status'          => 'Active',
            'company_status_on_establishment' => 'Active',
            'permissions'                     => \Spatie\Permission\Models\Permission::pluck('name')->toArray(),
            'created_at'                      => $user->created_at ?: now(),
            'updated_at'                      => $user->updated_at ?: now(),
        ]);

        if (!empty($user->email)) {
            if (!\App\Models\CompanyLogin::where('email', $user->email)->exists()) {
                \App\Models\CompanyLogin::create([
                    'company_id' => $company->id,
                    'email'      => $user->email,
                    'password'   => $user->password ?: \Illuminate\Support\Facades\Hash::make('123456'),
                ]);
            }
            \App\Models\CompanyEmail::create([
                'company_id'   => $company->id,
                'email_type'   => 'Official',
                'email'        => $user->email,
                'is_preferred' => 1,
            ]);
        }

        return $company;
    }

    /**
     * Find or automatically create a CompanyLogin for an AccountUser (Agent / HGO).
     */
    public static function findOrCreateCompanyLoginForAccountUser(AccountUser $user): ?\App\Models\CompanyLogin
    {
        if ((int)$user->role_id !== 2) {
            return null;
        }

        $company = self::findOrCreateCompanyForAccountUser($user);
        if (!$company) {
            return null;
        }

        $compLogin = \App\Models\CompanyLogin::where('company_id', $company->id)->first();
        if (!$compLogin && !empty($user->email)) {
            $compLogin = \App\Models\CompanyLogin::where(DB::raw('LOWER(email)'), strtolower(trim($user->email)))->first();
        }

        if (!$compLogin) {
            $email = !empty($user->email) ? strtolower(trim($user->email)) : ('hgo' . $company->id . '@alafuw.com');
            $compLogin = \App\Models\CompanyLogin::create([
                'company_id' => $company->id,
                'email'      => $email,
                'password'   => $user->password ?: \Illuminate\Support\Facades\Hash::make('123456'),
            ]);
        } else {
            if ($compLogin->company_id != $company->id) {
                $compLogin->company_id = $company->id;
            }
            if (!empty($user->password) && $compLogin->password !== $user->password) {
                $compLogin->password = $user->password;
            }
            $compLogin->save();
        }

        return $compLogin;
    }

    /**
     * Auto-map all existing Companies in Main ERP with Account Users.
     */
    public static function autoMapAllCompanies(): array
    {
        $companies = Company::all();
        $matched = [];
        $unmatched = [];

        foreach ($companies as $company) {
            $agent = self::findMatchingAccountUser($company);
            if ($agent) {
                $matched[] = [
                    'company_id' => $company->id,
                    'company_name' => $company->company_name,
                    'agent_id' => $agent->id,
                    'agent_name' => $agent->name,
                ];
            } else {
                $unmatched[] = [
                    'company_id' => $company->id,
                    'company_name' => $company->company_name,
                ];
            }
        }

        return [
            'matched' => $matched,
            'unmatched' => $unmatched,
        ];
    }

    /**
     * Synchronize all Company allocated quotas and basic info to Account Users (HGOs).
     */
    public static function syncAllCompanyQuotasToAccountUsers(): int
    {
        $companies = Company::all();
        $synced = 0;

        foreach ($companies as $company) {
            $agent = self::findMatchingAccountUser($company);
            if ($agent) {
                $allocated = (int) ($company->allocated_quota ?: ($company->quota ?? 0));
                $agent->quota = $allocated;
                $agent->haji_per_quota = 1;
                $agent->save();

                if ($company->account_user_id != $agent->id) {
                    $company->update(['account_user_id' => $agent->id]);
                }
                $synced++;
            }
        }

        return $synced;
    }

    /**
     * Sync a Main ERP Transaction to Account Panel AgentTransaction (Ledger).
     */
     public static function syncTransactionToLedger(Transaction $transaction): ?AgentTransaction
     {
         try {
             // Only post confirmed transactions to ledger
             if ($transaction->status !== 'confirmed') {
                 if ($transaction->agent_transaction_id) {
                     AgentTransaction::where('id', $transaction->agent_transaction_id)->delete();
                     $transaction->update(['agent_transaction_id' => null]);
                 }
                 return null;
             }

             // If transaction belongs to a booking, the booking MUST be approved
             if ($transaction->booking_id || $transaction->booking) {
                 $booking = $transaction->booking ?: Booking::with(['persons', 'client', 'company'])->find($transaction->booking_id);
                 if ($booking) {
                     $isApproved = (bool) $booking->is_final_approved || in_array($booking->status, ['approved', 'confirmed']);
                     if (!$isApproved) {
                         if ($transaction->agent_transaction_id) {
                             AgentTransaction::where('id', $transaction->agent_transaction_id)->delete();
                             $transaction->update(['agent_transaction_id' => null]);
                         }
                         return null;
                     }
                 }
             }

             // Find Company
             $company = null;
             if ($transaction->company_id) {
                 $company = Company::find($transaction->company_id);
             } elseif ($transaction->booking && $transaction->booking->company_id) {
                 $company = Company::find($transaction->booking->company_id);
             } elseif ($transaction->client && $transaction->client->company_id) {
                 $company = Company::find($transaction->client->company_id);
             }

             if (!$company) {
                 return null;
             }

             $agent = self::findOrCreateAccountUserForCompany($company);
             if (!$agent) {
                 Log::warning("LedgerSyncService: No matching AccountUser found for Company ID {$company->id} ({$company->company_name})");
                 return null;
             }

             // Resolve Client / Passenger Name
             $clientName = null;
             $clientPassport = null;
             $clientCnic = null;
             $clientPhone = null;

             if ($transaction->client) {
                 $clientName = $transaction->client->name ?: ($transaction->client->first_name ?? null);
                 $clientPassport = $transaction->client->passport_number ?? null;
                 $clientCnic = $transaction->client->cnic ?? null;
                 $clientPhone = $transaction->client->phone ?? null;
             } elseif ($transaction->booking) {
                 $person = $transaction->booking->persons ? $transaction->booking->persons->first() : null;
                 if ($person) {
                     $clientName = $person->full_name ?: trim(($person->surname ?? '') . ' ' . ($person->given_name ?? ''));
                     $clientPassport = $person->passport_number ?? null;
                     $clientCnic = $person->cnic ?? null;
                     $clientPhone = $person->phone ?? ($transaction->booking->phone ?? null);
                 } elseif ($transaction->booking->client) {
                     $clientName = $transaction->booking->client->name ?: ($transaction->booking->client->first_name ?? null);
                     $clientPassport = $transaction->booking->client->passport_number ?? null;
                     $clientCnic = $transaction->booking->client->cnic ?? null;
                     $clientPhone = $transaction->booking->client->phone ?? null;
                 }
             }

             $accountClient = null;
             if (!empty($clientName)) {
                 $accountClient = AccountClient::where('agent_id', $agent->id)
                     ->where(function ($q) use ($clientName, $clientPassport, $clientCnic) {
                         $q->where('name', $clientName);
                         if ($clientPassport) {
                             $q->orWhere('passport_no', $clientPassport);
                         }
                         if ($clientCnic) {
                             $cleanCnic = preg_replace('/\D/', '', (string)$clientCnic);
                             $fmtCnic = formatCnic($clientCnic);
                             $q->orWhere(function ($cnicQ) use ($clientCnic, $fmtCnic, $cleanCnic) {
                                 $cnicQ->where('cnic', $clientCnic)
                                       ->orWhere('cnic', $fmtCnic);
                                 if (!empty($cleanCnic)) {
                                     $cnicQ->orWhere('cnic', $cleanCnic);
                                 }
                             });
                         }
                     })->first();

                 if (!$accountClient) {
                     $appNo = 'APP-' . strtoupper(uniqid());
                     $accountClient = AccountClient::create([
                         'agent_id'        => $agent->id,
                         'name'            => $clientName,
                         'application_no'  => $appNo,
                         'passport_no'     => $clientPassport,
                         'cnic'            => $clientCnic,
                         'phone_number'    => $clientPhone,
                         'package_name'    => $transaction->booking->package_name ?? ($transaction->booking->package->name ?? null),
                         'package_amount'  => $transaction->booking->total_amount ?? 0,
                         'payment_plan'    => 'Standard',
                     ]);
                 }
             }

             // Determine Season
             $paymentDate = $transaction->payment_date ? \Carbon\Carbon::parse($transaction->payment_date) : now();
             $season = null;
             $syncBooking = $transaction->booking ?: ($transaction->booking_id ? Booking::find($transaction->booking_id) : null);
             if ($syncBooking) {
                 $bYear = $syncBooking->package_year;
                 if (empty($bYear) && !empty($syncBooking->booking_number) && preg_match('/BK-(\d{4})-/i', $syncBooking->booking_number, $matches)) {
                     $bYear = (int) $matches[1];
                 }
                 if (!empty($bYear)) {
                     $season = HajjSeason::where('year', $bYear)->first() ?? HajjSeason::find($bYear);
                 }
             }

             if (!$season) {
                 $season = HajjSeason::getActiveSeason()
                     ?? HajjSeason::where('year', $paymentDate->year)->first()
                     ?? HajjSeason::first();
             }

             $seasonId = $season ? $season->id : null;

             // Booking details for reason
             $bookingNumber = '';
             if ($transaction->booking) {
                 $bookingNumber = $transaction->booking->booking_number ?? "#{$transaction->booking->id}";
             } elseif ($transaction->booking_id) {
                 $bookingNumber = "#{$transaction->booking_id}";
             }

             $reasonParts = [];
             $reasonParts[] = $bookingNumber ? "ERP Booking Payment ({$bookingNumber})" : "ERP Payment Received";
             if (!empty($clientName)) {
                 $reasonParts[] = "Client: " . $clientName;
             }
             if (!empty($transaction->notes)) {
                 $reasonParts[] = $transaction->notes;
             }
             $reason = implode(' - ', $reasonParts);
             $proofFile = $transaction->proof_of_payment ?: (optional($transaction->booking)->payment_proof ?: null);

             $data = [
                 'user_id'          => $agent->id,
                 'account_id'       => 1, // Munazzam (PKR)
                 'client_id'        => $accountClient ? $accountClient->id : null,
                 'amount'           => (float) $transaction->amount,
                 'currency'         => 'PKR',
                 'roe'              => 1.0,
                 'transaction_type' => 'Debit',
                 'transaction_date' => $paymentDate->format('Y-m-d'),
                 'reason'           => $reason,
                 'reference_no'     => $transaction->reference_number ?: ('ERP-TXN-' . $transaction->id),
                 'hajj_season_id'   => $seasonId,
                 'pop'              => 0,
                 'image'            => $proofFile,
             ];

             if ($proofFile) {
                 try {
                     $agentTxnDir = public_path('assets/agent_transactions');
                     if (!file_exists($agentTxnDir)) {
                         @mkdir($agentTxnDir, 0777, true);
                     }
                     $baseName = basename($proofFile);
                     $destFile = $agentTxnDir . DIRECTORY_SEPARATOR . $baseName;
                     if (!file_exists($destFile)) {
                         $srcTxn = public_path('assets/images/transaction_proofs' . DIRECTORY_SEPARATOR . $proofFile);
                         $srcStorage = public_path('storage' . DIRECTORY_SEPARATOR . $proofFile);
                         $srcStorageApp = storage_path('app/public' . DIRECTORY_SEPARATOR . $proofFile);
                         if (file_exists($srcTxn)) {
                             @copy($srcTxn, $destFile);
                         } elseif (file_exists($srcStorage)) {
                             @copy($srcStorage, $destFile);
                         } elseif (file_exists($srcStorageApp)) {
                             @copy($srcStorageApp, $destFile);
                         }
                     }
                 } catch (\Throwable $fileEx) {
                     // Non-fatal fallback
                 }
             }

             if ($transaction->agent_transaction_id) {
                 $agentTxn = AgentTransaction::find($transaction->agent_transaction_id);
                 if ($agentTxn) {
                     $agentTxn->update($data);
                     return $agentTxn;
                 }
             }

             $agentTxn = AgentTransaction::create($data);
             $transaction->update(['agent_transaction_id' => $agentTxn->id]);

             return $agentTxn;
         } catch (\Throwable $e) {
             Log::error('LedgerSyncService::syncTransactionToLedger failed: ' . $e->getMessage(), [
                 'transaction_id' => $transaction->id,
                 'trace' => $e->getTraceAsString(),
             ]);
             return null;
         }
     }

    /**
     * Delete linked AgentTransaction when ERP Transaction is deleted.
     */
    public static function deleteSyncedLedgerEntry(Transaction $transaction): void
    {
        if ($transaction->agent_transaction_id) {
            $agentTxn = AgentTransaction::find($transaction->agent_transaction_id);
            if ($agentTxn) {
                if ($agentTxn->client_id) {
                    AccountClientPayment::where('client_id', $agentTxn->client_id)
                        ->where(function ($q) use ($agentTxn) {
                            $q->where('deposit_amount', $agentTxn->amount)
                              ->orWhere('deposit_amount', abs($agentTxn->amount));
                        })
                        ->delete();
                }
                AgentTransaction::where('transaction_id', $agentTxn->id)->delete();
                $agentTxn->delete();
            }
            $transaction->update(['agent_transaction_id' => null]);
        }
    }

    /**
     * Delete all synced ledger entries and agent transactions for a Booking.
     */
    public static function deleteSyncedLedgerEntriesForBooking(Booking $booking): void
    {
        $transactions = Transaction::withTrashed()->where('booking_id', $booking->id)->get();
        foreach ($transactions as $txn) {
            self::deleteSyncedLedgerEntry($txn);
        }

        // Clean up any remaining AgentTransaction records referencing this booking number or ID in reason
        if (!empty($booking->booking_number)) {
            $matchingTxns = AgentTransaction::where('reason', 'like', "%({$booking->booking_number})%")
                ->orWhere('reason', 'like', "%{$booking->booking_number}%")
                ->get();
            foreach ($matchingTxns as $mTxn) {
                if ($mTxn->client_id) {
                    AccountClientPayment::where('client_id', $mTxn->client_id)->delete();
                }
                AgentTransaction::where('transaction_id', $mTxn->id)->delete();
                $mTxn->delete();
            }
        }

        $idMatchingTxns = AgentTransaction::where('reason', 'like', "%(#{$booking->id})%")->get();
        foreach ($idMatchingTxns as $mTxn) {
            if ($mTxn->client_id) {
                AccountClientPayment::where('client_id', $mTxn->client_id)->delete();
            }
            AgentTransaction::where('transaction_id', $mTxn->id)->delete();
            $mTxn->delete();
        }
    }

    /**
     * Sync an Account Panel Client (AccountClient) into Main ERP Client (clients).
     */
    public static function syncAccountClientToMainClient(AccountClient $ac): ?\App\Models\Client
    {
        $agent = AccountUser::find($ac->agent_id);
        $company = $agent ? self::findOrCreateCompanyForAccountUser($agent) : null;

        $mainClient = \App\Models\Client::withTrashed()
            ->where('account_client_id', $ac->id)
            ->first();

        $cnic = !empty($ac->cnic) ? formatCnic($ac->cnic) : null;
        if ($cnic) {
            $cnicExists = \App\Models\Client::withTrashed()
                ->where('cnic', $cnic)
                ->when($mainClient, fn($q) => $q->where('id', '!=', $mainClient->id))
                ->exists();
            if ($cnicExists) {
                $cnic = null;
            }
        }

        $passport = !empty($ac->passport_no) ? mb_strtoupper(trim($ac->passport_no)) : null;
        if ($passport) {
            $passportExists = \App\Models\Client::withTrashed()
                ->where('passport_number', $passport)
                ->when($mainClient, fn($q) => $q->where('id', '!=', $mainClient->id))
                ->exists();
            if ($passportExists) {
                $passport = null;
            }
        }

        $payload = [
            'name'              => $ac->name,
            'company_id'        => $company ? $company->id : ($mainClient->company_id ?? null),
            'company_name'      => $company ? $company->company_name : ($mainClient->company_name ?? null),
            'account_client_id' => $ac->id,
            'passport_number'   => $passport,
            'cnic'              => $cnic,
            'phone'             => $ac->phone_number,
            'type'              => 'client',
            'status'            => 'active',
        ];

        if ($mainClient) {
            if ($mainClient->trashed() && !$ac->trashed()) {
                $mainClient->restore();
            }
            $mainClient->update($payload);
            return $mainClient;
        }

        return \App\Models\Client::create($payload);
    }

    /**
     * Sync a Main ERP Client (clients) into Account Panel Client (AccountClient).
     */
    public static function syncMainClientToAccountClient(\App\Models\Client $client): ?AccountClient
    {
        $company = $client->company_id ? Company::find($client->company_id) : null;
        if (!$company) {
            return null;
        }

        $accountUser = self::findOrCreateAccountUserForCompany($company);
        if (!$accountUser) {
            return null;
        }

        $ac = $client->account_client_id
            ? AccountClient::withTrashed()->find($client->account_client_id)
            : null;

        $packageAmount = 0;
        $packageName = null;
        $packageCategory = null;
        if ($client->package_id) {
            $pkg = \App\Models\Package::find($client->package_id);
            if ($pkg) {
                $packageAmount = (float) ($pkg->total_price ?? $pkg->price ?? 0);
                $packageName = $pkg->name ?? null;
                $packageCategory = $pkg->category ?? null;
            }
        }

        if ($ac) {
            if ($ac->trashed() && !$client->trashed()) {
                $ac->restore();
            }
            $ac->update([
                'agent_id'     => $accountUser->id,
                'name'         => $client->name,
                'cnic'         => $client->cnic,
                'passport_no'  => $client->passport_number,
                'phone_number' => $client->phone,
            ]);
            return $ac;
        }

        $moraPercentage = (float) ($accountUser->mora_percentage ?? 5.00);
        $moraGuarantee = round(($packageAmount * $moraPercentage) / 100, 2);

        $ac = AccountClient::create([
            'agent_id'         => $accountUser->id,
            'name'             => $client->name,
            'cnic'             => $client->cnic,
            'application_no'   => 'APP-' . str_pad($client->id, 5, '0', STR_PAD_LEFT),
            'passport_no'      => $client->passport_number ?? '',
            'package_amount'   => $packageAmount,
            'mora_percentage'  => $moraPercentage,
            'mora_guarantee'   => $moraGuarantee,
            'refund_amount'    => 0,
            'balance'          => $packageAmount,
            'phone_number'     => $client->phone,
            'package_name'     => $packageName,
            'package_category' => $packageCategory,
            'payment_plan'     => 'full payment',
        ]);

        $client->account_client_id = $ac->id;
        $client->saveQuietly();

        return $ac;
    }
}
