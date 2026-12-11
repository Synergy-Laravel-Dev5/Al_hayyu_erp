<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AgentTransaction;
use App\Models\HajjSeason;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login()
    {
        if (Auth::guard('account')->check()) {
            return redirect()->route('account.dashboard');
        }
        return view('account.auth.login');
    }

    public function Submitlogin(Request $request)
    {
        $request->validate([
            'email' => ['required'],
            'password' => ['required'],
        ]);

        $input = trim($request->input('email'));
        $email = strtolower($input);
        $password = $request->input('password');

        // Look for account user (case-insensitive email or account_no)
        $user = AccountUser::where(DB::raw('LOWER(email)'), $email)
            ->orWhere('account_no', $input)
            ->first();

        // If not found in account_users, check if a company exists with this login email
        if (!$user) {
            $companyLogin = \App\Models\CompanyLogin::where(DB::raw('LOWER(email)'), $email)->first();
            if ($companyLogin && $companyLogin->company) {
                $user = \App\Services\LedgerSyncService::findOrCreateAccountUserForCompany($companyLogin->company, $email, $password);
            }
        }

        // Auto-provision admin if logging in with recognized admin email
        if (!$user && in_array($email, ['admin@gmail.com', 'admin@alafuw.com', 'admin@al-afuw.com'])) {
            $user = AccountUser::create([
                'name' => 'Admin User',
                'email' => $email,
                'password' => Hash::make($password),
                'role_id' => 1,
                'status' => 1,
                'user_role' => 1,
            ]);
        }

        if ($user) {
            $isValid = Hash::check($password, $user->password);

            // If not matched, check if CompanyLogin has this password and sync
            if (!$isValid) {
                $compLogin = \App\Models\CompanyLogin::where(DB::raw('LOWER(email)'), strtolower($user->email))->first();
                if ($compLogin && Hash::check($password, $compLogin->password)) {
                    $isValid = true;
                    $user->password = Hash::make($password);
                    $user->save();
                }
            }

            // If not matched and is admin, check web User password and sync
            if (!$isValid && (int)$user->role_id === 1) {
                $webUser = \App\Models\User::where(DB::raw('LOWER(email)'), strtolower($user->email))->first();
                if ($webUser && Hash::check($password, $webUser->password)) {
                    $isValid = true;
                    $user->password = Hash::make($password);
                    $user->save();
                }
            }

            if ($isValid) {
                // Keep password hash updated
                if (!Hash::check($password, $user->password)) {
                    $user->password = Hash::make($password);
                    $user->save();
                }

                // Check if user/HGO is deactivated
                if (isset($user->status) && (int)$user->status === 0) {
                    return back()->withErrors([
                        'email' => 'Your account has been deactivated. Please contact the system administrator.',
                    ])->onlyInput('email');
                }

                // Cross-guard synchronization to guarantee company isolation in Main ERP
                if ((int)$user->role_id === 2) {
                    // Logging in as Company/Agent:
                    // 1. Purge any previous Admin web session
                    if (Auth::guard('web')->check()) {
                        Auth::guard('web')->logout();
                    }
                    // 2. Automatically log into company guard for Main ERP
                    $compLogin = \App\Services\LedgerSyncService::findOrCreateCompanyLoginForAccountUser($user);
                    if ($compLogin) {
                        Auth::guard('company')->login($compLogin, $request->boolean('remember'));
                    }
                } elseif ((int)$user->role_id === 1) {
                    // Logging in as Admin:
                    // 1. Purge any previous Company guard session
                    if (Auth::guard('company')->check()) {
                        Auth::guard('company')->logout();
                    }
                    // 2. Automatically log into web guard for Main ERP
                    $webUser = \App\Models\User::where(DB::raw('LOWER(email)'), strtolower(trim($user->email)))->first();
                    if ($webUser) {
                        Auth::guard('web')->login($webUser, $request->boolean('remember'));
                    }
                }

                Auth::guard('account')->login($user, $request->boolean('remember'));
                $request->session()->regenerate();

                return redirect()->route('account.select-season')->with('success', 'Login Successfully!');
            }
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        if (Auth::guard('account')->check()) {
            Auth::guard('account')->logout();
        }
        if (Auth::guard('company')->check()) {
            Auth::guard('company')->logout();
        }
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }
        if (Auth::guard('app_user')->check()) {
            Auth::guard('app_user')->logout();
        }
        if (Auth::guard('tsl')->check()) {
            Auth::guard('tsl')->logout();
        }

        session()->forget(['selected_hajj_season_id', 'selected_hajj_season_name', 'selected_hajj_season_year']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('account.login')->with('success', 'Logged out successfully!');
    }

    public function dashboard()
    {
        $user = Auth::guard('account')->user();

        if (!$user) {
            return redirect()->route('account.login');
        }

        $userId = $user->id;
        $roleId = $user->role_id;

        // Resolve active or selected Hajj Season
        $selectedSeasonId = session('selected_hajj_season_id');
        $selectedSeason = null;
        if ($selectedSeasonId) {
            $selectedSeason = HajjSeason::find($selectedSeasonId);
        }
        if (!$selectedSeason) {
            $selectedSeason = HajjSeason::getActiveSeason();
            if ($selectedSeason) {
                session([
                    'selected_hajj_season_id' => $selectedSeason->id,
                    'selected_hajj_season_name' => $selectedSeason->name,
                    'selected_hajj_season_year' => $selectedSeason->year,
                ]);
            }
        }

        $seasons = HajjSeason::orderBy('year', 'desc')->get();
        $eligibleSeasonIds = $selectedSeason ? HajjSeason::where('year', '<=', $selectedSeason->year)->pluck('id')->toArray() : [];

        // Fetch transactions matching season filter with lean select
        $txQuery = DB::table('agent_transactions')
            ->where('pop', 0)
            ->whereNull('deleted_at');

        if ($selectedSeason) {
            $txQuery->where(function ($q) use ($selectedSeason, $eligibleSeasonIds) {
                $q->whereIn('hajj_season_id', $eligibleSeasonIds)
                  ->orWhere(function ($sub) use ($selectedSeason) {
                      $sub->whereNull('hajj_season_id')
                          ->whereYear('transaction_date', '<=', $selectedSeason->year);
                  });
            });
        }

        $allTransactions = $txQuery->select([
            'id', 'user_id', 'account_id', 'from_account', 'transaction_type', 
            'amount', 'roe', 'currency', 'transaction_id'
        ])->get();

        // Index transactions by user_id and related by transaction_id
        $userTxMap = [];
        $relatedMap = [];

        foreach ($allTransactions as $tx) {
            if ($tx->transaction_id) {
                $relatedMap[$tx->transaction_id][] = $tx;
            }
            if ($tx->user_id) {
                $userTxMap[$tx->user_id][] = $tx;
            }
        }

        if ($roleId == 2) {
            $agents = AccountUser::where('id', $userId)
                ->select('id', 'name', 'email', 'account_no')
                ->orderBy('name')
                ->get();
        } else {
            $agents = AccountUser::where('role_id', 2)
                ->select('id', 'name', 'email', 'account_no')
                ->orderBy('name')
                ->get();
        }

        $totalPKR = 0;
        $totalUSD = 0;
        $totalOPAP = 0;
        $totalEWallet = 0;

        foreach ($agents as $agent) {
            $txs = $userTxMap[$agent->id] ?? [];
            
            $pkrBal = 0;
            $usdBal = 0;
            $opapBal = 0;
            $ewalletBal = 0;

            foreach ($txs as $t) {
                $rel = $relatedMap[$t->id] ?? [];
                
                // 1. PKR (Collection Account)
                if ($t->account_id == 1 && empty($t->from_account)) {
                    $roe = ($t->roe > 0) ? (float)$t->roe : 1.0;
                    $adj = $t->amount * $roe;
                    $pkrBal += ($t->transaction_type == 'Debit') ? $adj : -$adj;
                    foreach ($rel as $r) {
                        if ($r->account_id == 1 || empty($r->account_id)) {
                            $rRoe = ($r->roe > 0) ? (float)$r->roe : 1.0;
                            $pkrBal += ($r->transaction_type == 'Debit') ? ($r->amount * $rRoe) : -($r->amount * $rRoe);
                        }
                    }
                }

                // 2. USD (Munazzam)
                if ($t->account_id == 2 && empty($t->from_account)) {
                    if ($t->currency == 'PKR') {
                        $roe = ($t->roe > 0) ? (float)$t->roe : 1.0;
                        $adj = $t->amount / $roe;
                    } elseif ($t->currency == 'USD') {
                        $adj = $t->amount;
                    } else {
                        $adj = 0;
                    }
                    $usdBal += ($t->transaction_type == 'Debit') ? $adj : -$adj;
                    foreach ($rel as $r) {
                        if ($r->account_id == 2) {
                            $usdBal += ($r->transaction_type == 'Debit') ? $r->amount : -$r->amount;
                        }
                    }
                }

                // 3. Remittance (PKR) (from_account == 3 || (account_id == 3 && empty(from_account)))
                if ($t->from_account == 3 || ($t->account_id == 3 && empty($t->from_account))) {
                    $adj = (float) $t->amount;
                    $opapBal += ($t->transaction_type == 'Debit') ? $adj : -$adj;
                }

                // 4. E-Wallet (SAR) (from_account == 4 || (account_id == 4 && empty(from_account)))
                if ($t->from_account == 4 || ($t->account_id == 4 && empty($t->from_account))) {
                    $adj = (float) $t->amount;
                    $ewalletBal += ($t->transaction_type == 'Debit') ? $adj : -$adj;
                }
            }

            $agent->pkr_balance = $pkrBal;
            $agent->usd_balance = $usdBal;
            $agent->opap_balance = $opapBal;
            $agent->ewallet_balance = $ewalletBal;

            $totalPKR += $pkrBal;
            $totalUSD += $usdBal;
            $totalOPAP += $opapBal;
            $totalEWallet += $ewalletBal;
        }

        return view('account.dashboard', compact(
            'agents', 'seasons', 'selectedSeason',
            'totalPKR', 'totalUSD', 'totalOPAP', 'totalEWallet'
        ));
    }

    public function home(Request $request)
    {
        if (!Auth::guard('account')->check()) {
            return redirect()->route('account.login');
        }

        $user = Auth::guard('account')->user();
        $userId = $user->id;
        $roleId = $user->role_id;
        $isAdmin = ($roleId == 1);

        // Date Filters
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        // Base Client query
        $clientQuery = AccountClient::query()->whereNull('deleted_at');
        if (!$isAdmin) {
            $clientQuery->where('agent_id', $userId);
        }
        if ($fromDate) {
            $clientQuery->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $clientQuery->whereDate('created_at', '<=', $toDate);
        }
        $clients = $clientQuery->get();
        $clientIds = $clients->pluck('id')->toArray();

        // 1. Quota calculations
        if (!$isAdmin) {
            $linkedCompany = \App\Services\LedgerSyncService::findOrCreateCompanyForAccountUser($user);
            $totalQuota = (int) ($linkedCompany ? ($linkedCompany->allocated_quota ?: ($linkedCompany->quota ?? $user->quota)) : ($user->quota ?? 0));
        } else {
            $totalQuota = (int) AccountUser::where('role_id', 2)->sum('quota');
        }

        // Single Bulk query for client payments to avoid N+1 queries
        $clientPaymentSums = DB::table('account_client_payments')
            ->whereNull('deleted_at')
            ->when(!$isAdmin, function ($q) use ($clientIds) {
                $q->whereIn('client_id', $clientIds);
            })
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->whereDate('deposit_date', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->whereDate('deposit_date', '<=', $toDate);
            })
            ->groupBy('client_id')
            ->select('client_id', DB::raw('SUM(deposit_amount) as total_paid'))
            ->pluck('total_paid', 'client_id');

        // Verified Quota = clients whose balance is 0 or less (fully paid)
        $verifiedCount = 0;
        $maleVerified = 0;
        $femaleVerified = 0;

        foreach ($clients as $client) {
            $pkgAmt = (float)($client->package_amount ?? 0);
            $totalPaid = (float)($clientPaymentSums[$client->id] ?? 0);
            $balance = $pkgAmt - $totalPaid;

            $isVerified = ($pkgAmt > 0 && $balance <= 0) || ($totalPaid > 0 && $balance <= 0);

            if ($isVerified) {
                $verifiedCount++;
                $gender = strtolower(trim($client->gender ?? ''));
                if ($gender == 'male' || $gender == 'm') {
                    $maleVerified++;
                } elseif ($gender == 'female' || $gender == 'f') {
                    $femaleVerified++;
                }
            }
        }

        $utilizedQuota = $verifiedCount;
        $remainingQuota = max(0, $totalQuota - $verifiedCount);

        // 2. Active Hajj Packages & Total Registered
        $activePackagesQuery = AccountClient::whereNull('deleted_at')
            ->whereHas('payments', function ($q) use ($fromDate, $toDate) {
                $q->whereNull('deleted_at');
                if ($fromDate) {
                    $q->whereDate('deposit_date', '>=', $fromDate);
                }
                if ($toDate) {
                    $q->whereDate('deposit_date', '<=', $toDate);
                }
            });

        if (!$isAdmin) {
            $activePackagesQuery->where('agent_id', $userId);
            $totalRegistered = AccountClient::whereNull('deleted_at')->where('agent_id', $userId)->count();
        } else {
            $totalRegistered = AccountClient::whereNull('deleted_at')->count();
        }

        $activePackages = $activePackagesQuery->count();

        // 3. Collections Calculations (Single Bulk Query)
        $collectionsQuery = DB::table('account_client_payments')
            ->join('account_clients', 'account_client_payments.client_id', '=', 'account_clients.id')
            ->whereNull('account_client_payments.deleted_at')
            ->whereNull('account_clients.deleted_at')
            ->when(!$isAdmin, function ($q) use ($userId) {
                $q->where('account_clients.agent_id', $userId);
            })
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->whereDate('account_client_payments.deposit_date', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->whereDate('account_client_payments.deposit_date', '<=', $toDate);
            });

        $collectionsSummary = (clone $collectionsQuery)
            ->selectRaw("
                SUM(account_client_payments.deposit_amount) as total_collection,
                SUM(CASE WHEN account_client_payments.payment_method IN ('1-link PSID', '1-link PSID Instructions') THEN account_client_payments.deposit_amount ELSE 0 END) as onelink_collection,
                SUM(CASE WHEN account_client_payments.payment_method = 'Credit / Debit Card' THEN account_client_payments.deposit_amount ELSE 0 END) as card_collection,
                SUM(CASE WHEN account_client_payments.payment_method = 'Manual Bank Deposit' THEN account_client_payments.deposit_amount ELSE 0 END) as manual_collection
            ")
            ->first();

        $totalCollection = (float)($collectionsSummary->total_collection ?? 0);
        $oneLinkCollection = (float)($collectionsSummary->onelink_collection ?? 0);
        $cardCollection = (float)($collectionsSummary->card_collection ?? 0);
        $manualCollection = (float)($collectionsSummary->manual_collection ?? 0);

        // Mora 5% Guarantee Calculation
        $moraGuaranteeQuery = AccountClient::query()->whereNull('deleted_at');
        if (!$isAdmin) {
            $moraGuaranteeQuery->where('agent_id', $userId);
        }
        if ($fromDate) {
            $moraGuaranteeQuery->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $moraGuaranteeQuery->whereDate('created_at', '<=', $toDate);
        }
        $totalMoraGuarantee = (float) (clone $moraGuaranteeQuery)->sum(DB::raw('COALESCE(mora_guarantee, package_amount * 0.05)'));

        // 4. Line Chart Trends Data (Last 9 Days) - 2 Bulk Queries
        $trendStartDate = now()->subDays(8)->format('Y-m-d');
        
        $paymentTrends = DB::table('account_client_payments')
            ->join('account_clients', 'account_client_payments.client_id', '=', 'account_clients.id')
            ->whereNull('account_client_payments.deleted_at')
            ->whereNull('account_clients.deleted_at')
            ->whereDate('account_client_payments.deposit_date', '>=', $trendStartDate)
            ->when(!$isAdmin, function ($q) use ($userId) {
                $q->where('account_clients.agent_id', $userId);
            })
            ->groupBy(DB::raw('DATE(account_client_payments.deposit_date)'))
            ->select(DB::raw('DATE(account_client_payments.deposit_date) as date_val'), DB::raw('SUM(account_client_payments.deposit_amount) as total_amount'))
            ->pluck('total_amount', 'date_val');

        $memberTrends = DB::table('account_clients')
            ->whereNull('deleted_at')
            ->whereDate('created_at', '>=', $trendStartDate)
            ->when(!$isAdmin, function ($q) use ($userId) {
                $q->where('agent_id', $userId);
            })
            ->groupBy(DB::raw('DATE(created_at)'))
            ->select(DB::raw('DATE(created_at) as date_val'), DB::raw('COUNT(*) as total_count'))
            ->pluck('total_count', 'date_val');

        $dates = [];
        $paymentTrendData = [];
        $memberTrendData = [];
        for ($i = 8; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $dateStr = $d->format('Y-m-d');
            $dates[] = $d->format('d M');
            $paymentTrendData[] = (float)($paymentTrends[$dateStr] ?? 0);
            $memberTrendData[] = (int)($memberTrends[$dateStr] ?? 0);
        }

        // 5. Munazzam Organizers Summary Table Data (Role 1) / Clients Data (Role 2)
        $organizersData = [];
        $clientsData = [];

        if (!$isAdmin) {
            $myClients = AccountClient::whereNull('deleted_at')
                ->where('agent_id', $userId)
                ->when($fromDate, function ($q) use ($fromDate) {
                    $q->whereDate('created_at', '>=', $fromDate);
                })
                ->when($toDate, function ($q) use ($toDate) {
                    $q->whereDate('created_at', '<=', $toDate);
                })
                ->with(['payments' => function ($q) use ($fromDate, $toDate) {
                    $q->whereNull('deleted_at');
                    if ($fromDate) {
                        $q->whereDate('deposit_date', '>=', $fromDate);
                    }
                    if ($toDate) {
                        $q->whereDate('deposit_date', '<=', $toDate);
                    }
                }])
                ->orderBy('package_amount', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            foreach ($myClients as $client) {
                $totalPaid = $client->payments->sum('deposit_amount');
                $oneLink = $client->payments->whereIn('payment_method', ['1-link PSID', '1-link PSID Instructions'])->sum('deposit_amount');
                $card = $client->payments->where('payment_method', 'Credit / Debit Card')->sum('deposit_amount');
                $manual = $client->payments->where('payment_method', 'Manual Bank Deposit')->sum('deposit_amount');

                $otherPayments = $totalPaid - ($oneLink + $card + $manual);
                if ($otherPayments > 0 && $manual == 0) {
                    $manual += $otherPayments;
                }

                $packageAmount = (float) ($client->package_amount ?? 0);
                $moraGuaranteeAmount = (float) ($client->mora_guarantee ?? ($packageAmount * 0.05));
                $balance = $packageAmount - $totalPaid;

                $status = 'Pending';
                if ($balance <= 0 && ($packageAmount > 0 || $totalPaid > 0)) {
                    $status = 'Verified';
                } elseif ($totalPaid > 0) {
                    $status = 'Partially Paid';
                }

                $latestPayment = $client->payments->sortByDesc('id')->first();
                $paymentPlan = $latestPayment->payment_plan ?? $client->payment_plan ?? '-';

                $clientsData[] = [
                    'id' => $client->id,
                    'name' => $client->name,
                    'cnic' => $client->cnic ?? '-',
                    'application_no' => $client->application_no ?? '-',
                    'passport_no' => $client->passport_no ?? '-',
                    'receipt_no' => $client->receipt_no ?? '-',
                    'payment_plan' => $paymentPlan,
                    'package_amount' => $packageAmount,
                    'mora_guarantee' => $moraGuaranteeAmount,
                    'total_paid' => $totalPaid,
                    'balance' => $balance,
                    'onelink' => $oneLink,
                    'card' => $card,
                    'manual' => $manual,
                    'status' => $status,
                ];
            }
        } else {
            $agentsForTable = AccountUser::where('role_id', 2)->orderBy('name')->get();

            // Bulk pre-calculations for all agents
            $agentPackagesMap = DB::table('account_clients')
                ->whereNull('deleted_at')
                ->whereNotNull('package_amount')
                ->where('package_amount', '>', 0)
                ->groupBy('agent_id')
                ->select('agent_id', DB::raw('COUNT(DISTINCT package_amount) as package_count'))
                ->pluck('package_count', 'agent_id');

            $agentMoraMap = DB::table('account_clients')
                ->whereNull('deleted_at')
                ->when($fromDate, function ($q) use ($fromDate) {
                    $q->whereDate('created_at', '>=', $fromDate);
                })
                ->when($toDate, function ($q) use ($toDate) {
                    $q->whereDate('created_at', '<=', $toDate);
                })
                ->groupBy('agent_id')
                ->select('agent_id', DB::raw('SUM(COALESCE(mora_guarantee, package_amount * 0.05)) as total_mora'))
                ->pluck('total_mora', 'agent_id');

            $agentPaymentsMap = DB::table('account_client_payments')
                ->join('account_clients', 'account_client_payments.client_id', '=', 'account_clients.id')
                ->whereNull('account_client_payments.deleted_at')
                ->whereNull('account_clients.deleted_at')
                ->when($fromDate, function ($q) use ($fromDate) {
                    $q->whereDate('account_client_payments.deposit_date', '>=', $fromDate);
                })
                ->when($toDate, function ($q) use ($toDate) {
                    $q->whereDate('account_client_payments.deposit_date', '<=', $toDate);
                })
                ->groupBy('account_clients.agent_id')
                ->select(
                    'account_clients.agent_id',
                    DB::raw('SUM(account_client_payments.deposit_amount) as total_payments'),
                    DB::raw("SUM(CASE WHEN account_client_payments.payment_method IN ('1-link PSID', '1-link PSID Instructions') THEN account_client_payments.deposit_amount ELSE 0 END) as onelink"),
                    DB::raw("SUM(CASE WHEN account_client_payments.payment_method = 'Credit / Debit Card' THEN account_client_payments.deposit_amount ELSE 0 END) as card"),
                    DB::raw("SUM(CASE WHEN account_client_payments.payment_method = 'Manual Bank Deposit' THEN account_client_payments.deposit_amount ELSE 0 END) as manual")
                )
                ->get()
                ->keyBy('agent_id');

            $agentVerifiedMap = [];
            $allClientsForAgents = AccountClient::whereNull('deleted_at')->select('id', 'agent_id', 'package_amount')->get();
            foreach ($allClientsForAgents as $cl) {
                $paidAmt = (float)($clientPaymentSums[$cl->id] ?? 0);
                $pkgAmt = (float)($cl->package_amount ?? 0);
                if (($pkgAmt > 0 && ($pkgAmt - $paidAmt) <= 0) || ($paidAmt > 0 && ($pkgAmt - $paidAmt) <= 0)) {
                    $agentVerifiedMap[$cl->agent_id] = ($agentVerifiedMap[$cl->agent_id] ?? 0) + 1;
                }
            }

            foreach ($agentsForTable as $agent) {
                $agentQuota = ($agent->quota ?? 0);
                $agentPackages = (int)($agentPackagesMap[$agent->id] ?? 0);
                $agentVerifiedCount = (int)($agentVerifiedMap[$agent->id] ?? 0);
                $utilizationPercentage = $agentQuota > 0 ? round(($agentVerifiedCount / $agentQuota) * 100, 2) : 0;
                $payData = $agentPaymentsMap[$agent->id] ?? null;
                $agentMoraGuarantee = (float)($agentMoraMap[$agent->id] ?? 0);

                $organizersData[] = [
                    'munazzam_no' => $agent->account_no,
                    'company_name' => $agent->name,
                    'quota_allotted' => $agentQuota,
                    'packages' => $agentPackages,
                    'verified_quota' => $agentVerifiedCount,
                    'utilization_percentage' => $utilizationPercentage,
                    'total_payments' => (float)($payData->total_payments ?? 0),
                    'mora_guarantee' => $agentMoraGuarantee,
                    'onelink' => (float)($payData->onelink ?? 0),
                    'card' => (float)($payData->card ?? 0),
                    'manual' => (float)($payData->manual ?? 0),
                    'id' => $agent->id,
                ];
            }
        }

        // 6. Packages by Category distribution (Single Bulk Query)
        $categoryCounts = AccountClient::query()
            ->whereNull('deleted_at')
            ->when(!$isAdmin, function ($q) use ($userId) {
                $q->where('agent_id', $userId);
            })
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->whereDate('created_at', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->whereDate('created_at', '<=', $toDate);
            })
            ->whereNotNull('package_category')
            ->groupBy(DB::raw('LOWER(package_category)'))
            ->select(DB::raw('LOWER(package_category) as category'), DB::raw('COUNT(*) as count'))
            ->pluck('count', 'category');

        $packagesByCategory = [
            'economy' => (int)($categoryCounts['economy'] ?? 0),
            'standard' => (int)($categoryCounts['standard'] ?? 0),
            'premium' => (int)($categoryCounts['premium'] ?? 0),
            'luxury' => (int)($categoryCounts['luxury'] ?? 0),
        ];

        // 7. Nationality Distribution (Single Bulk Query)
        $nationalityCounts = AccountClient::query()
            ->whereNull('deleted_at')
            ->when(!$isAdmin, function ($q) use ($userId) {
                $q->where('agent_id', $userId);
            })
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->whereDate('created_at', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->whereDate('created_at', '<=', $toDate);
            })
            ->whereNotNull('nationality')
            ->groupBy(DB::raw('LOWER(nationality)'))
            ->select(DB::raw('LOWER(nationality) as nat'), DB::raw('COUNT(*) as count'))
            ->pluck('count', 'nat');

        $pakistaniCount = 0;
        $overseasCount = 0;
        foreach ($nationalityCounts as $nat => $cnt) {
            if (in_array($nat, ['pakistani', 'pakistan', 'pk'])) {
                $pakistaniCount += $cnt;
            } elseif (in_array($nat, ['overseas', 'overseas pakistani', 'foreign'])) {
                $overseasCount += $cnt;
            }
        }

        // 8. Payment Plan Distribution (Bulk Query)
        $planCounts = [
            'full_payment' => 0,
            'first_installment' => 0,
            'second_installment' => 0,
            'third_installment' => 0,
        ];

        $latestPaymentPlans = DB::table('account_client_payments as p1')
            ->join(DB::raw('(SELECT client_id, MAX(id) as max_id FROM account_client_payments WHERE deleted_at IS NULL GROUP BY client_id) as p2'), 'p1.id', '=', 'p2.max_id')
            ->whereNull('p1.deleted_at')
            ->when(!$isAdmin, function ($q) use ($clientIds) {
                $q->whereIn('p1.client_id', $clientIds);
            })
            ->pluck('p1.payment_plan', 'p1.client_id');

        foreach ($clients as $client) {
            $totalPaid = (float)($clientPaymentSums[$client->id] ?? 0);
            $pkgAmt = (float)($client->package_amount ?? 0);
            $balance = $pkgAmt - $totalPaid;

            // Strictly ONLY count clients who have made actual payments!
            if ($totalPaid <= 0) {
                continue;
            }

            $isFullyPaid = ($pkgAmt > 0 && $balance <= 0) || ($totalPaid > 0 && $balance <= 0);
            $latestPlan = strtolower(trim($latestPaymentPlans[$client->id] ?? ''));
            $clientPlan = strtolower(trim($client->payment_plan ?? ''));

            if ($isFullyPaid || in_array($latestPlan, ['full payment', 'full']) || in_array($clientPlan, ['full payment', 'full'])) {
                $planCounts['full_payment']++;
            } elseif (in_array($latestPlan, ['1st installment', 'first installment', '1st', 'first'])) {
                $planCounts['first_installment']++;
            } elseif (in_array($latestPlan, ['2nd installment', 'second installment', '2nd', 'second'])) {
                $planCounts['second_installment']++;
            } elseif (in_array($latestPlan, ['3rd installment', 'third installment', '3rd', 'third'])) {
                $planCounts['third_installment']++;
            } else {
                if (in_array($clientPlan, ['1st installment', 'first installment', '1st', 'first'])) {
                    $planCounts['first_installment']++;
                } elseif (in_array($clientPlan, ['2nd installment', 'second installment', '2nd', 'second'])) {
                    $planCounts['second_installment']++;
                } elseif (in_array($clientPlan, ['3rd installment', 'third installment', '3rd', 'third'])) {
                    $planCounts['third_installment']++;
                } elseif ($pkgAmt > 0) {
                    $ratio = $totalPaid / $pkgAmt;
                    if ($ratio <= 0.40) {
                        $planCounts['first_installment']++;
                    } elseif ($ratio <= 0.75) {
                        $planCounts['second_installment']++;
                    } else {
                        $planCounts['third_installment']++;
                    }
                } else {
                    $planCounts['first_installment']++;
                }
            }
        }

        $paymentPlanCounts = $planCounts;

        return view('account.home', compact(
            'totalQuota',
            'utilizedQuota',
            'verifiedCount',
            'remainingQuota',
            'activePackages',
            'totalRegistered',
            'totalCollection',
            'oneLinkCollection',
            'cardCollection',
            'manualCollection',
            'dates',
            'paymentTrendData',
            'memberTrendData',
            'maleVerified',
            'femaleVerified',
            'pakistaniCount',
            'overseasCount',
            'organizersData',
            'clientsData',
            'packagesByCategory',
            'paymentPlanCounts',
            'totalMoraGuarantee',
            'user'
        ));
    }

    public function changepassword()
    {
        return view('account.admin.changepassword');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password'     => 'required|min:4|confirmed',
        ]);

        $user = Auth::guard('account')->user();
        if (!$user) {
            return redirect()->route('account.login');
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $newHash = Hash::make($request->new_password);
        $user->password = $newHash;
        $user->save();

        $email = strtolower(trim($user->email));

        // Sync admin password to web guard User table
        if ((int)$user->role_id === 1) {
            \App\Models\User::where(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $email)->update(['password' => $newHash]);
        }

        // Sync company password to CompanyLogin table
        if ((int)$user->role_id === 2) {
            \App\Models\CompanyLogin::where(\Illuminate\Support\Facades\DB::raw('LOWER(email)'), $email)->update(['password' => $newHash]);
        }

        return back()->with('success', 'Password updated successfully!');
    }
}
