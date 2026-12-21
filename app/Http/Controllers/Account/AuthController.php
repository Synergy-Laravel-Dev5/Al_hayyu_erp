<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AgentTransaction;
use App\Models\HajjSeason;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AdditionalFacility;
use Barryvdh\DomPDF\Facade\Pdf;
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
                'user_role' => 0,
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
        $eligibleSeasonIds = $selectedSeason
            ? HajjSeason::where('year', '<=', $selectedSeason->year)->pluck('id')->toArray()
            : [];

        // Single bulk query for all non-POP transactions (eliminates 10,000+ N+1 queries)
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

        if ($roleId == 2) {
            $txQuery->where('user_id', $userId);
        }

        $allTransactions = $txQuery->select([
            'id', 'user_id', 'account_id', 'from_account', 'transaction_type',
            'amount', 'roe', 'currency', 'transaction_id'
        ])->get();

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
                ->where('status', 1)
                ->whereNull('deleted_at')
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

            foreach ($txs as $transaction) {
                $relList = $relatedMap[$transaction->id] ?? [];
                $txAmount = (float) ($transaction->amount ?? 0);
                $txRoe = (float) ($transaction->roe ?? 0);

                // 1. Munazzam (PKR)
                if ($transaction->account_id == 1 && empty($transaction->from_account)) {
                    $adjustedAmount = $txAmount * $txRoe;
                    if ($transaction->transaction_type == 'Debit') {
                        $pkrBal += $adjustedAmount;
                    } else {
                        $pkrBal -= $adjustedAmount;
                    }
                    foreach ($relList as $relatedTransaction) {
                        $relAmount = (float) ($relatedTransaction->amount ?? 0);
                        if ($relatedTransaction->transaction_type == 'Debit') {
                            $pkrBal += $relAmount;
                        } elseif ($relatedTransaction->transaction_type == 'Credit') {
                            $pkrBal -= $relAmount;
                        }
                    }
                }

                // 2. Munazzam (USD)
                if ($transaction->account_id == 2 && empty($transaction->from_account)) {
                    if ($transaction->currency == 'PKR') {
                        $adjustedAmount = $txRoe > 0 ? ($txAmount / $txRoe) : 0;
                    } elseif ($transaction->currency == 'USD') {
                        $adjustedAmount = $txAmount * $txRoe;
                    } else {
                        $adjustedAmount = 0;
                    }

                    if ($transaction->transaction_type == 'Debit') {
                        $usdBal += $adjustedAmount;
                    } elseif ($transaction->transaction_type == 'Credit') {
                        $usdBal -= $adjustedAmount;
                    }

                    foreach ($relList as $relatedTransaction) {
                        $relAmount = (float) ($relatedTransaction->amount ?? 0);
                        if ($relatedTransaction->transaction_type == 'Debit') {
                            $usdBal += $relAmount;
                        } elseif ($relatedTransaction->transaction_type == 'Credit') {
                            $usdBal -= $relAmount;
                        }
                    }
                }

                // 3. OPAP (SAR)
                if ($transaction->from_account == 3) {
                    $adjustedAmount = $txAmount;
                    if ($transaction->transaction_type == 'Debit') {
                        $opapBal += $adjustedAmount;
                    } elseif ($transaction->transaction_type == 'Credit') {
                        $opapBal -= $adjustedAmount;
                    }
                }

                // 4. E Wallet (SAR)
                if ($transaction->from_account == 4) {
                    $adjustedAmount = $txAmount;
                    if ($transaction->transaction_type == 'Debit') {
                        $ewalletBal += $adjustedAmount;
                    } elseif ($transaction->transaction_type == 'Credit') {
                        $ewalletBal -= $adjustedAmount;
                    }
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

        // Date Filters
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $selectedSeasonId = session('selected_hajj_season_id');
        if (!$selectedSeasonId) {
            $activeSeason = HajjSeason::where('is_active', 1)->first();
            $selectedSeasonId = $activeSeason ? $activeSeason->id : null;
        }

        // 1. Total Registered Clients
        if ($roleId == 2) {
            $totalRegistered = AccountClient::where('agent_id', $userId)->count();
        } else {
            $totalRegistered = AccountClient::count();
        }

        // 2. Active Client Transactions (Unique Active Hujjaj, excluding refunded clients/transactions)
        $trxQuery = $this->activeClientTransactionsQuery($selectedSeasonId, $fromDate, $toDate);

        if ($roleId == 2) {
            $trxQuery->where('user_id', $userId);
        }

        $activePackages = $trxQuery->distinct('client_id')->count('client_id');

        // 3. Quota calculations
        if ($roleId == 2) {
            $linkedCompany = \App\Services\LedgerSyncService::findOrCreateCompanyForAccountUser($user);
            $totalQuota = ($user->quota ?? 0) ?: ($linkedCompany ? ($linkedCompany->allocated_quota ?: ($linkedCompany->quota ?? 0)) : 0);
        } else {
            $totalQuota = AccountUser::where('role_id', 2)
                ->where('status', 1)
                ->whereNull('deleted_at')
                ->sum('quota');
        }

        $utilizedQuota = $activePackages;
        $remainingQuota = max(0, $totalQuota - $activePackages);

        // 4. Clients Eager Loaded for Verified Quota and Client Table
        $clientQuery = AccountClient::query()
            ->with([
                'additionalFacilities',
                'transactions' => function ($q) use ($fromDate, $toDate, $selectedSeasonId) {
                    $q->whereNull('deleted_at')
                      ->where('pop', 0)
                      ->where('transaction_type', 'Debit');
                    if ($selectedSeasonId) {
                        $q->where('hajj_season_id', $selectedSeasonId);
                    }
                    if ($fromDate) {
                        $q->whereDate('transaction_date', '>=', $fromDate);
                    }
                    if ($toDate) {
                        $q->whereDate('transaction_date', '<=', $toDate);
                    }
                },
                'payments' => function ($q) use ($fromDate, $toDate, $selectedSeasonId) {
                    $q->whereNull('deleted_at')
                      ->where('pop', 0);
                    if ($selectedSeasonId) {
                        $q->where('hajj_season_id', $selectedSeasonId);
                    }
                    if ($fromDate) {
                        $q->whereDate('deposit_date', '>=', $fromDate);
                    }
                    if ($toDate) {
                        $q->whereDate('deposit_date', '<=', $toDate);
                    }
                }
            ]);

        if ($roleId == 2) {
            $clientQuery->where('agent_id', $userId);
        }
        if ($fromDate) {
            $clientQuery->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $clientQuery->whereDate('created_at', '<=', $toDate);
        }
        $clients = $clientQuery->get();

        $verifiedCount = 0;
        $maleVerified = 0;
        $femaleVerified = 0;

        foreach ($clients as $client) {
            $approvedTxs = $client->transactions ?? collect();
            $totalPaid = (float) $approvedTxs->sum(function ($t) {
                return $t->currency === 'USD' ? ($t->amount * $t->roe) : $t->amount;
            });
            $balance = max(0, $client->package_amount - $totalPaid);

            if ($balance <= 0 && ($client->package_amount > 0 || $totalPaid > 0)) {
                $verifiedCount++;
            }

            // Count all male and female clients from clients table
            $g = strtolower(trim($client->gender ?? ''));
            if ($g == 'male' || $g == 'm') {
                $maleVerified++;
            } elseif ($g == 'female' || $g == 'f') {
                $femaleVerified++;
            }
        }

        // 5. Collections Calculations
        $paymentQuery = DB::table('account_client_payments')
            ->join('account_clients', 'account_client_payments.client_id', '=', 'account_clients.id')
            ->whereNull('account_client_payments.deleted_at')
            ->where('account_client_payments.pop', 0);

        if ($selectedSeasonId) {
            $paymentQuery->where('account_client_payments.hajj_season_id', $selectedSeasonId);
        }

        $paymentQuery->whereExists(function ($sub) use ($selectedSeasonId) {
            $sub->select(DB::raw(1))
                ->from('agent_transactions')
                ->whereColumn('agent_transactions.client_id', 'account_client_payments.client_id')
                ->whereNull('agent_transactions.deleted_at')
                ->where('agent_transactions.pop', 0);
            if ($selectedSeasonId) {
                $sub->where('agent_transactions.hajj_season_id', $selectedSeasonId);
            }
        });

        if ($roleId == 2) {
            $paymentQuery->where('account_clients.agent_id', $userId);
        }
        if ($fromDate) {
            $paymentQuery->whereDate('account_client_payments.deposit_date', '>=', $fromDate);
        }
        if ($toDate) {
            $paymentQuery->whereDate('account_client_payments.deposit_date', '<=', $toDate);
        }

        $totalCollection = (clone $paymentQuery)->sum('account_client_payments.deposit_amount');
        $oneLinkCollection = (clone $paymentQuery)->whereIn('account_client_payments.payment_method', ['1-link PSID', '1-link PSID Instructions'])->sum('account_client_payments.deposit_amount');
        $cardCollection = (clone $paymentQuery)->where('account_client_payments.payment_method', 'Credit / Debit Card')->sum('account_client_payments.deposit_amount');
        $manualCollection = (clone $paymentQuery)->where('account_client_payments.payment_method', 'Manual Bank Deposit')->sum('account_client_payments.deposit_amount');

        // Mora 5% Guarantee Calculation
        $moraGuaranteeQuery = AccountClient::query();
        if ($roleId == 2) {
            $moraGuaranteeQuery->where('agent_id', $userId);
        }
        if ($fromDate) {
            $moraGuaranteeQuery->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $moraGuaranteeQuery->whereDate('created_at', '<=', $toDate);
        }
        $totalMoraGuarantee = (float) (clone $moraGuaranteeQuery)->sum(DB::raw('COALESCE(mora_guarantee, package_amount * 0.05)'));

        // 6. Line Chart Trends Data (Last 9 Days) - Optimized Aggregated Queries
        $dates = [];
        $paymentTrendData = [];
        $memberTrendData = [];
        $startDateStr = now()->subDays(8)->format('Y-m-d');
        $endDateStr = now()->format('Y-m-d');

        $trendPayments = DB::table('account_client_payments')
            ->join('account_clients', 'account_client_payments.client_id', '=', 'account_clients.id')
            ->whereNull('account_client_payments.deleted_at')
            ->where('account_client_payments.pop', 0);

        if ($selectedSeasonId) {
            $trendPayments->where('account_client_payments.hajj_season_id', $selectedSeasonId);
        }

        $trendPayments = $trendPayments->whereExists(function ($sub) use ($selectedSeasonId) {
                $sub->select(DB::raw(1))
                    ->from('agent_transactions')
                    ->whereColumn('agent_transactions.client_id', 'account_client_payments.client_id')
                    ->whereNull('agent_transactions.deleted_at')
                    ->where('agent_transactions.pop', 0);
                if ($selectedSeasonId) {
                    $sub->where('agent_transactions.hajj_season_id', $selectedSeasonId);
                }
            })
            ->whereBetween('account_client_payments.deposit_date', [$startDateStr, $endDateStr])
            ->when($roleId == 2, function ($q) use ($userId) {
                $q->where('account_clients.agent_id', $userId);
            })
            ->selectRaw('DATE(account_client_payments.deposit_date) as date, SUM(account_client_payments.deposit_amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date')
            ->toArray();

        $trendMembers = DB::table('account_clients')
            ->whereNull('deleted_at')
            ->whereBetween('created_at', [$startDateStr . ' 00:00:00', $endDateStr . ' 23:59:59'])
            ->when($roleId == 2, function ($q) use ($userId) {
                $q->where('agent_id', $userId);
            })
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->pluck('count', 'date')
            ->toArray();

        for ($i = 8; $i >= 0; $i--) {
            $dateStr = now()->subDays($i)->format('Y-m-d');
            $displayDate = now()->subDays($i)->format('d M');
            $dates[] = $displayDate;
            $paymentTrendData[] = (float) ($trendPayments[$dateStr] ?? 0);
            $memberTrendData[] = (int) ($trendMembers[$dateStr] ?? 0);
        }

        // 7. Munazzam Organizers Summary Table Data (Role 1) / Clients Data (Role 2)
        $organizersData = [];
        $clientsData = [];
        $clientTab = $request->input('client_tab', 'regular');

        $regularClientsCount = 0;
        $refundedClientsCount = 0;

        if ($roleId == 2) {
            $regularClientsCount = AccountClient::where('agent_id', $userId)
                ->where(function ($q) {
                    $q->where('is_refunded', 0)->orWhereNull('is_refunded');
                })
                ->when($fromDate, fn($q) => $q->whereDate('created_at', '>=', $fromDate))
                ->when($toDate, fn($q) => $q->whereDate('created_at', '<=', $toDate))
                ->count();

            $refundedClientsCount = AccountClient::where('agent_id', $userId)
                ->where('is_refunded', 1)
                ->when($fromDate, fn($q) => $q->whereDate('created_at', '>=', $fromDate))
                ->when($toDate, fn($q) => $q->whereDate('created_at', '<=', $toDate))
                ->count();

            $clientsData = $this->getClientsData($userId, $fromDate, $toDate, $selectedSeasonId, $clientTab);
        } else {
            $organizersData = $this->getOrganizersData($fromDate, $toDate, $selectedSeasonId);
        }

        // 8. Packages by Category distribution
        $packagesByCategory = [
            'economy' => AccountClient::where(function ($q) use ($roleId, $userId) {
                if ($roleId == 2) $q->where('agent_id', $userId);
            })->whereRaw('LOWER(package_category) = ?', ['economy'])
              ->whereNotNull('package_amount')
              ->where('package_amount', '>', 0)
              ->when($fromDate, function ($q) use ($fromDate) { $q->whereDate('created_at', '>=', $fromDate); })
              ->when($toDate, function ($q) use ($toDate) { $q->whereDate('created_at', '<=', $toDate); })
              ->count(DB::raw('DISTINCT package_amount')),

            'standard' => AccountClient::where(function ($q) use ($roleId, $userId) {
                if ($roleId == 2) $q->where('agent_id', $userId);
            })->whereRaw('LOWER(package_category) = ?', ['standard'])
              ->whereNotNull('package_amount')
              ->where('package_amount', '>', 0)
              ->when($fromDate, function ($q) use ($fromDate) { $q->whereDate('created_at', '>=', $fromDate); })
              ->when($toDate, function ($q) use ($toDate) { $q->whereDate('created_at', '<=', $toDate); })
              ->count(DB::raw('DISTINCT package_amount')),

            'premium' => AccountClient::where(function ($q) use ($roleId, $userId) {
                if ($roleId == 2) $q->where('agent_id', $userId);
            })->whereRaw('LOWER(package_category) = ?', ['premium'])
              ->whereNotNull('package_amount')
              ->where('package_amount', '>', 0)
              ->when($fromDate, function ($q) use ($fromDate) { $q->whereDate('created_at', '>=', $fromDate); })
              ->when($toDate, function ($q) use ($toDate) { $q->whereDate('created_at', '<=', $toDate); })
              ->count(DB::raw('DISTINCT package_amount')),

            'luxury' => AccountClient::where(function ($q) use ($roleId, $userId) {
                if ($roleId == 2) $q->where('agent_id', $userId);
            })->whereRaw('LOWER(package_category) = ?', ['luxury'])
              ->whereNotNull('package_amount')
              ->where('package_amount', '>', 0)
              ->when($fromDate, function ($q) use ($fromDate) { $q->whereDate('created_at', '>=', $fromDate); })
              ->when($toDate, function ($q) use ($toDate) { $q->whereDate('created_at', '<=', $toDate); })
              ->count(DB::raw('DISTINCT package_amount')),
        ];

        // 9. Nationality Distribution (Pakistani vs Overseas)
        $pakistaniCount = AccountClient::where(function ($q) use ($roleId, $userId) {
            if ($roleId == 2) $q->where('agent_id', $userId);
        })->where(function ($q) {
            $q->whereRaw('LOWER(nationality) = ?', ['pakistani'])
              ->orWhereRaw('LOWER(nationality) = ?', ['pakistan'])
              ->orWhereRaw('LOWER(nationality) = ?', ['pk']);
        })
        ->when($fromDate, function ($q) use ($fromDate) { $q->whereDate('created_at', '>=', $fromDate); })
        ->when($toDate, function ($q) use ($toDate) { $q->whereDate('created_at', '<=', $toDate); })
        ->count();

        $overseasCount = AccountClient::where(function ($q) use ($roleId, $userId) {
            if ($roleId == 2) $q->where('agent_id', $userId);
        })->where(function ($q) {
            $q->whereRaw('LOWER(nationality) = ?', ['overseas'])
              ->orWhereRaw('LOWER(nationality) = ?', ['overseas pakistani'])
              ->orWhereRaw('LOWER(nationality) = ?', ['foreign']);
        })
        ->when($fromDate, function ($q) use ($fromDate) { $q->whereDate('created_at', '>=', $fromDate); })
        ->when($toDate, function ($q) use ($toDate) { $q->whereDate('created_at', '<=', $toDate); })
        ->count();

        // 10. Payment Plan Distribution (Counts per payment plan matching Client Transactions exactly)
        $planCounts = [
            'full_payment' => 0,
            'first_half_payment' => 0,
            'second_half_payment' => 0,
            'first_installment' => 0,
            'second_installment' => 0,
            'third_installment' => 0,
            'refunded' => 0,
        ];

        $trxPlanQuery = AgentTransaction::whereNotNull('client_id')
            ->where('pop', 0)
            ->where(function ($q) {
                $q->where('is_refunded', 0)->orWhereNull('is_refunded');
            })
            ->with(['client']);

        if ($roleId == 2) {
            $trxPlanQuery->where('user_id', $userId);
        }
        if ($fromDate) {
            $trxPlanQuery->whereDate('transaction_date', '>=', $fromDate);
        }
        if ($toDate) {
            $trxPlanQuery->whereDate('transaction_date', '<=', $toDate);
        }

        $allClientTrx = $trxPlanQuery->orderBy('id', 'asc')->get();
        $trxClientIds = $allClientTrx->pluck('client_id')->unique();
        $allPayments = AccountClientPayment::whereIn('client_id', $trxClientIds)
            ->whereNull('deleted_at')
            ->where('pop', 0)
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('client_id');

        $allTrxsPerClient = AgentTransaction::whereIn('client_id', $trxClientIds)
            ->where('pop', 0)
            ->orderBy('id', 'asc')
            ->get()
            ->groupBy('client_id');

        foreach ($allClientTrx as $trx) {
            $client = $trx->client;
            if (!$client) continue;

            $clientPayments = ($allPayments[$trx->client_id] ?? collect())->values();
            $clientTrxs = ($allTrxsPerClient[$trx->client_id] ?? collect())->values();

            $trxIndex = $clientTrxs->search(function ($t) use ($trx) {
                return $t->id == $trx->id;
            });

            $payment = false !== $trxIndex ? $clientPayments->get($trxIndex) : null;
            if (!$payment) {
                $payment = $clientPayments->where('deposit_date', $trx->transaction_date)->sortByDesc('id')->first();
            }

            $plan = strtolower(trim($payment->payment_plan ?? $client->payment_plan ?? ''));

            if (str_contains($plan, 'full')) {
                $planCounts['full_payment']++;
            } elseif (str_contains($plan, '1st half') || str_contains($plan, 'first half')) {
                $planCounts['first_half_payment']++;
            } elseif (str_contains($plan, '2nd half') || str_contains($plan, 'second half')) {
                $planCounts['second_half_payment']++;
            } elseif (str_contains($plan, '1st') || str_contains($plan, 'first')) {
                $planCounts['first_installment']++;
            } elseif (str_contains($plan, '2nd') || str_contains($plan, 'second')) {
                $planCounts['second_installment']++;
            } elseif (str_contains($plan, '3rd') || str_contains($plan, 'third')) {
                $planCounts['third_installment']++;
            }
        }

        // Count of Refunded Transactions / Clients
        $refundedQuery = AgentTransaction::whereNotNull('client_id')
            ->where('pop', 0)
            ->where('transaction_type', 'Credit')
            ->where('is_refunded', 1);

        if ($roleId == 2) {
            $refundedQuery->where('user_id', $userId);
        }
        if ($fromDate) {
            $refundedQuery->whereDate('transaction_date', '>=', $fromDate);
        }
        if ($toDate) {
            $refundedQuery->whereDate('transaction_date', '<=', $toDate);
        }
        $planCounts['refunded'] = $refundedQuery->count();

        // Additional Facilities Count & Total Amount
        $facilityQuery = AdditionalFacility::query();
        if ($roleId == 2) {
            $facilityQuery->whereHas('client', function ($q) use ($userId) {
                $q->where('agent_id', $userId);
            });
        }
        if ($fromDate) {
            $facilityQuery->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $facilityQuery->whereDate('created_at', '<=', $toDate);
        }
        $additionalFacilitiesCount = (clone $facilityQuery)->count();
        $additionalFacilitiesTotal = (float) (clone $facilityQuery)->sum('amount');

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
            'clientTab',
            'regularClientsCount',
            'refundedClientsCount',
            'additionalFacilitiesCount',
            'additionalFacilitiesTotal',
            'user'
        ));
    }

    public function getOrganizersData($fromDate = null, $toDate = null, $selectedSeasonId = null)
    {
        $agentPaymentTotals = DB::table('account_client_payments')
            ->join('account_clients', 'account_client_payments.client_id', '=', 'account_clients.id')
            ->whereNull('account_client_payments.deleted_at')
            ->where('account_client_payments.pop', 0)
            ->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('agent_transactions')
                    ->whereColumn('agent_transactions.client_id', 'account_client_payments.client_id')
                    ->whereNull('agent_transactions.deleted_at')
                    ->where('agent_transactions.pop', 0);
            })
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->whereDate('account_client_payments.deposit_date', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->whereDate('account_client_payments.deposit_date', '<=', $toDate);
            })
            ->select(
                'account_clients.agent_id',
                DB::raw('SUM(account_client_payments.deposit_amount) as total_payments'),
                DB::raw('SUM(CASE WHEN account_client_payments.payment_method IN ("1-link PSID", "1-link PSID Instructions") THEN account_client_payments.deposit_amount ELSE 0 END) as onelink'),
                DB::raw('SUM(CASE WHEN account_client_payments.payment_method = "Credit / Debit Card" THEN account_client_payments.deposit_amount ELSE 0 END) as card'),
                DB::raw('SUM(CASE WHEN account_client_payments.payment_method = "Manual Bank Deposit" THEN account_client_payments.deposit_amount ELSE 0 END) as manual')
            )
            ->groupBy('account_clients.agent_id')
            ->get()
            ->keyBy('agent_id');

        $agentPackagesCounts = AccountClient::whereNotNull('package_amount')
            ->where('package_amount', '>', 0)
            ->select('agent_id', DB::raw('COUNT(DISTINCT package_amount) as packages_count'))
            ->groupBy('agent_id')
            ->pluck('packages_count', 'agent_id');

        $agentMoraTotals = AccountClient::query()
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->whereDate('created_at', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->whereDate('created_at', '<=', $toDate);
            })
            ->select('agent_id', DB::raw('SUM(COALESCE(mora_guarantee, package_amount * 0.05)) as mora_total'))
            ->groupBy('agent_id')
            ->pluck('mora_total', 'agent_id');

        $agentTransactionsCounts = $this->activeClientTransactionsQuery($selectedSeasonId, $fromDate, $toDate)
            ->select('user_id', DB::raw('COUNT(DISTINCT client_id) as total_trx'))
            ->groupBy('user_id')
            ->pluck('total_trx', 'user_id');

        $agentsForTable = AccountUser::where('role_id', 2)
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get();

        $organizersData = [];
        foreach ($agentsForTable as $agent) {
            $agentQuota = ($agent->quota ?? 0);
            $agentPackages = $agentPackagesCounts[$agent->id] ?? 0;
            $agentVerifiedCount = (int) ($agentTransactionsCounts[$agent->id] ?? 0);

            $utilizationPercentage = $agentQuota > 0 ? round(($agentVerifiedCount / $agentQuota) * 100, 2) : 0;
            $payTotals = $agentPaymentTotals[$agent->id] ?? null;

            $organizersData[] = [
                'munazzam_no' => $agent->account_no,
                'company_name' => $agent->name,
                'quota_allotted' => $agentQuota,
                'packages' => $agentPackages,
                'verified_quota' => $agentVerifiedCount,
                'utilization_percentage' => $utilizationPercentage,
                'total_payments' => $payTotals ? (float) $payTotals->total_payments : 0,
                'mora_guarantee' => (float) ($agentMoraTotals[$agent->id] ?? 0),
                'onelink' => $payTotals ? (float) $payTotals->onelink : 0,
                'card' => $payTotals ? (float) $payTotals->card : 0,
                'manual' => $payTotals ? (float) $payTotals->manual : 0,
                'status' => $agent->status == 1 ? 'Active' : 'Inactive',
                'id' => $agent->id,
            ];
        }

        return $organizersData;
    }

    public function downloadOrganizersSummaryPdf(Request $request)
    {
        if (!Auth::guard('account')->check()) {
            return redirect()->route('account.login');
        }

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $selectedSeasonId = session('selected_hajj_season_id');
        if (!$selectedSeasonId) {
            $activeSeason = HajjSeason::where('is_active', 1)->first();
            $selectedSeasonId = $activeSeason ? $activeSeason->id : null;
        }
        $selectedSeason = $selectedSeasonId ? HajjSeason::find($selectedSeasonId) : null;

        $organizersData = $this->getOrganizersData($fromDate, $toDate, $selectedSeasonId);

        $logoPath = public_path('assets/images/al_hayyu.png');
        if (!file_exists($logoPath)) {
            $logoPath = base_path('assets/images/logo/hayyu.jpeg');
        }
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/' . pathinfo($logoPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('account.pdf.organizers_summary', [
            'organizersData' => $organizersData,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'selectedSeason' => $selectedSeason,
            'logoBase64' => $logoBase64,
            'companyName' => 'AL-Hayyu Munnazzam PVT LTD',
        ])->setPaper('a4', 'landscape');

        $fileName = 'Munazzam_Organizers_Summary_' . now()->format('Ymd_His') . '.pdf';
        return $pdf->download($fileName);
    }

    public function getClientsData($userId, $fromDate = null, $toDate = null, $selectedSeasonId = null, $clientTab = 'all')
    {
        $clientQuery = AccountClient::query()
            ->with([
                'additionalFacilities',
                'transactions' => function ($q) use ($fromDate, $toDate, $selectedSeasonId) {
                    $q->whereNull('deleted_at')
                      ->where('pop', 0);
                    if ($selectedSeasonId) {
                        $q->where('hajj_season_id', $selectedSeasonId);
                    }
                    if ($fromDate) {
                        $q->whereDate('transaction_date', '>=', $fromDate);
                    }
                    if ($toDate) {
                        $q->whereDate('transaction_date', '<=', $toDate);
                    }
                },
                'payments' => function ($q) use ($fromDate, $toDate, $selectedSeasonId) {
                    $q->whereNull('deleted_at')
                      ->where('pop', 0);
                    if ($selectedSeasonId) {
                        $q->where('hajj_season_id', $selectedSeasonId);
                    }
                    if ($fromDate) {
                        $q->whereDate('deposit_date', '>=', $fromDate);
                    }
                    if ($toDate) {
                        $q->whereDate('deposit_date', '<=', $toDate);
                    }
                }
            ])
            ->where('agent_id', $userId);

        if ($clientTab === 'refunded') {
            $clientQuery->where('is_refunded', 1);
        } elseif ($clientTab === 'regular') {
            $clientQuery->where(function ($q) {
                $q->where('is_refunded', 0)->orWhereNull('is_refunded');
            });
        }

        if ($fromDate) {
            $clientQuery->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $clientQuery->whereDate('created_at', '<=', $toDate);
        }

        $clients = $clientQuery->get();
        $clientsData = [];

        foreach ($clients as $client) {
            $allTxs = $client->transactions ?? collect();
            $debitTxs = $allTxs->where('transaction_type', 'Debit');
            $creditRefundTxs = $allTxs->where('transaction_type', 'Credit')->where('is_refunded', 1);

            $debitPaid = (float) $debitTxs->sum(function ($t) {
                return $t->currency === 'USD' ? ($t->amount * $t->roe) : $t->amount;
            });
            $refundedAmount = (float) $creditRefundTxs->sum(function ($t) {
                return $t->currency === 'USD' ? ($t->amount * $t->roe) : $t->amount;
            });
            if ($refundedAmount <= 0 && $client->is_refunded == 1 && $client->refund_amount > 0) {
                $refundedAmount = (float) $client->refund_amount;
            }

            $activeTxCount = $debitTxs->count();
            $totalPaid = max(0, $debitPaid - $refundedAmount);

            $validPayments = ($client->payments ?? collect())->take($activeTxCount);
            $oneLink = $validPayments->whereIn('payment_method', ['1-link PSID', '1-link PSID Instructions'])->sum('deposit_amount');
            $card = $validPayments->where('payment_method', 'Credit / Debit Card')->sum('deposit_amount');
            $manual = $validPayments->where('payment_method', 'Manual Bank Deposit')->sum('deposit_amount');

            $otherPayments = $debitPaid - ($oneLink + $card + $manual);
            if ($otherPayments > 0 && $manual == 0) {
                $manual += $otherPayments;
            }

            $packageAmount = (float) ($client->package_amount ?? 0);
            $facility = $client->additionalFacilities ? $client->additionalFacilities->sortByDesc('id')->first() : null;
            $facilityTitle = $facility ? $facility->title : '';
            $facilityAmount = $facility ? (float) $facility->amount : 0.0;
            $totalPackageAmount = $packageAmount + $facilityAmount;

            $moraGuaranteeAmount = (float) ($client->mora_guarantee ?? ($packageAmount * 0.05));
            $balance = max(0, $totalPackageAmount - $totalPaid);

            $status = 'Pending';
            if ($client->is_refunded == 1) {
                $status = 'Refunded';
            } elseif ($balance <= 0 && ($totalPackageAmount > 0 || $totalPaid > 0)) {
                $status = 'Verified';
            } elseif ($totalPaid > 0) {
                $status = 'Partially Paid';
            }

            $latestPayment = $validPayments->sortByDesc('id')->first();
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
                'facility_title' => $facilityTitle,
                'facility_amount' => $facilityAmount,
                'total_package_amount' => $totalPackageAmount,
                'mora_guarantee' => $moraGuaranteeAmount,
                'total_paid' => $totalPaid,
                'balance' => $balance,
                'onelink' => $oneLink,
                'card' => $card,
                'manual' => $manual,
                'status' => $status,
                'is_refunded' => (int) ($client->is_refunded ?? 0),
                'refund_amount' => $refundedAmount,
            ];
        }

        return $clientsData;
    }

    public function downloadClientsSummaryPdf(Request $request)
    {
        if (!Auth::guard('account')->check()) {
            return redirect()->route('account.login');
        }

        $user = Auth::guard('account')->user();
        $userId = $request->input('agent_id', $user->id);
        $hgoUser = AccountUser::find($userId) ?? $user;

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $selectedSeasonId = session('selected_hajj_season_id');
        if (!$selectedSeasonId) {
            $activeSeason = HajjSeason::where('is_active', 1)->first();
            $selectedSeasonId = $activeSeason ? $activeSeason->id : null;
        }
        $selectedSeason = $selectedSeasonId ? HajjSeason::find($selectedSeasonId) : null;

        $clientTab = $request->input('client_tab', 'all');

        $clientsData = $this->getClientsData($userId, $fromDate, $toDate, $selectedSeasonId, $clientTab);

        $logoPath = public_path('assets/images/al_hayyu.png');
        if (!file_exists($logoPath)) {
            $logoPath = base_path('assets/images/logo/hayyu.jpeg');
        }
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/' . pathinfo($logoPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('account.pdf.clients_summary', [
            'clientsData' => $clientsData,
            'hgoUser' => $hgoUser,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'selectedSeason' => $selectedSeason,
            'logoBase64' => $logoBase64,
            'companyName' => 'AL-Hayyu Munnazzam PVT LTD',
        ])->setPaper('a4', 'landscape');

        $cleanHgoName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $hgoUser->name);
        $fileName = 'Munazzam_Clients_' . $cleanHgoName . '_' . now()->format('Ymd_His') . '.pdf';
        return $pdf->download($fileName);
    }

    /**
     * Base query for active (non-refunded) approved client transactions.
     */
    private function activeClientTransactionsQuery($selectedSeasonId = null, $fromDate = null, $toDate = null)
    {
        return AgentTransaction::whereNotNull('client_id')
            ->where('pop', 0)
            ->where(function ($q) {
                $q->where('is_refunded', 0)->orWhereNull('is_refunded');
            })
            ->whereHas('client', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('is_refunded', 0)->orWhereNull('is_refunded');
                })->where(function ($sub) {
                    $sub->whereNull('payment_plan')->orWhere('payment_plan', '!=', 'Refunded');
                });
            })
            ->when($selectedSeasonId, function ($q) use ($selectedSeasonId) {
                $q->where('hajj_season_id', $selectedSeasonId);
            })
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->whereDate('transaction_date', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->whereDate('transaction_date', '<=', $toDate);
            });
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
