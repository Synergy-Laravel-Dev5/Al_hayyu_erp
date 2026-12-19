<?php

namespace App\Http\Controllers;

use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUser;
use App\Models\AdditionalFacility;
use App\Models\AgentTransaction;
use App\Models\HajjSeason;
use App\Services\LedgerSyncService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $isCompany = isCompanyUser();
        $authCompany = $isCompany ? getAuthCompany() : null;
        $user = Auth::guard('company')->user() ?? Auth::guard('web')->user();

        $accountUser = null;
        if ($isCompany && $authCompany) {
            $accountUser = $authCompany->accountUser ?? LedgerSyncService::findMatchingAccountUser($authCompany);
            $roleId = 2;
            $userId = $accountUser ? $accountUser->id : -1;
        } else {
            $accountUser = Auth::guard('account')->user();
            $roleId = 1;
            $userId = $accountUser ? $accountUser->id : null;
        }

        // Date Filters
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $selectedSeasonId = session('selected_hajj_season_id');
        $activeSeason = null;
        if (!$selectedSeasonId) {
            $activeSeason = HajjSeason::where('is_active', 1)->first();
            $selectedSeasonId = $activeSeason ? $activeSeason->id : null;
        } else {
            $activeSeason = HajjSeason::find($selectedSeasonId);
        }

        $year = $request->filled('year') ? (int) $request->get('year') : ($activeSeason->year ?? 2027);
        $totalActiveHgos = AccountUser::where('role_id', 2)
            ->where('status', 1)
            ->whereNull('deleted_at')
            ->count();
        $totalCompanies = $totalActiveHgos;

        // 1. Total Registered Clients
        if ($roleId == 2) {
            $totalRegistered = $userId > 0 ? AccountClient::where('agent_id', $userId)->count() : 0;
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
            if ($accountUser) {
                $totalQuota = (int) (($accountUser->quota ?? 0) ?: ($authCompany ? ($authCompany->allocated_quota ?: ($authCompany->quota ?? 0)) : 0));
            } else {
                $totalQuota = (int) ($authCompany ? ($authCompany->allocated_quota ?: ($authCompany->quota ?? 0)) : 0);
            }
        } else {
            $totalQuota = (int) AccountUser::where('role_id', 2)
                ->where('status', 1)
                ->whereNull('deleted_at')
                ->sum('quota');
        }

        $utilizedQuota = $activePackages;
        $remainingQuota = max(0, $totalQuota - $activePackages);

        // 4. Clients Eager Loaded for Verified Quota and Gender counts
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

        // 6. Line Chart Trends Data (Last 9 Days)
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

        // 7. Munazzam Organizers Summary Table Data (Admin) / Clients Data (Company)
        $organizersData = [];
        $clientsData = [];
        $clientTab = $request->input('client_tab', 'regular');
        $regularClientsCount = 0;
        $refundedClientsCount = 0;

        if ($roleId == 2) {
            if ($userId > 0) {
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
            }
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
                ->when($fromDate, fn($q) => $q->whereDate('created_at', '>=', $fromDate))
                ->when($toDate, fn($q) => $q->whereDate('created_at', '<=', $toDate))
                ->count(DB::raw('DISTINCT package_amount')),

            'standard' => AccountClient::where(function ($q) use ($roleId, $userId) {
                if ($roleId == 2) $q->where('agent_id', $userId);
            })->whereRaw('LOWER(package_category) = ?', ['standard'])
                ->whereNotNull('package_amount')
                ->where('package_amount', '>', 0)
                ->when($fromDate, fn($q) => $q->whereDate('created_at', '>=', $fromDate))
                ->when($toDate, fn($q) => $q->whereDate('created_at', '<=', $toDate))
                ->count(DB::raw('DISTINCT package_amount')),

            'premium' => AccountClient::where(function ($q) use ($roleId, $userId) {
                if ($roleId == 2) $q->where('agent_id', $userId);
            })->whereRaw('LOWER(package_category) = ?', ['premium'])
                ->whereNotNull('package_amount')
                ->where('package_amount', '>', 0)
                ->when($fromDate, fn($q) => $q->whereDate('created_at', '>=', $fromDate))
                ->when($toDate, fn($q) => $q->whereDate('created_at', '<=', $toDate))
                ->count(DB::raw('DISTINCT package_amount')),

            'luxury' => AccountClient::where(function ($q) use ($roleId, $userId) {
                if ($roleId == 2) $q->where('agent_id', $userId);
            })->whereRaw('LOWER(package_category) = ?', ['luxury'])
                ->whereNotNull('package_amount')
                ->where('package_amount', '>', 0)
                ->when($fromDate, fn($q) => $q->whereDate('created_at', '>=', $fromDate))
                ->when($toDate, fn($q) => $q->whereDate('created_at', '<=', $toDate))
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
            ->when($fromDate, fn($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn($q) => $q->whereDate('created_at', '<=', $toDate))
            ->count();

        $overseasCount = AccountClient::where(function ($q) use ($roleId, $userId) {
            if ($roleId == 2) $q->where('agent_id', $userId);
        })->where(function ($q) {
            $q->whereRaw('LOWER(nationality) = ?', ['overseas'])
                ->orWhereRaw('LOWER(nationality) = ?', ['overseas pakistani'])
                ->orWhereRaw('LOWER(nationality) = ?', ['foreign']);
        })
            ->when($fromDate, fn($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn($q) => $q->whereDate('created_at', '<=', $toDate))
            ->count();

        // 10. Payment Plan Distribution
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

        // Count of Refunded Transactions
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

        return view('dashboard', compact(
            'isCompany',
            'authCompany',
            'accountUser',
            'roleId',
            'user',
            'year',
            'totalActiveHgos',
            'totalCompanies',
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
            'additionalFacilitiesTotal'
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
            ->when($fromDate, fn($q) => $q->whereDate('account_client_payments.deposit_date', '>=', $fromDate))
            ->when($toDate, fn($q) => $q->whereDate('account_client_payments.deposit_date', '<=', $toDate))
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
            ->when($fromDate, fn($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn($q) => $q->whereDate('created_at', '<=', $toDate))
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

    public function downloadOrganizersSummaryPdf(Request $request)
    {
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

    public function downloadClientsSummaryPdf(Request $request)
    {
        $isCompany = isCompanyUser();
        $authCompany = $isCompany ? getAuthCompany() : null;
        $accountUser = ($isCompany && $authCompany)
            ? ($authCompany->accountUser ?? LedgerSyncService::findMatchingAccountUser($authCompany))
            : Auth::guard('account')->user();

        $userId = $request->input('agent_id', $accountUser ? $accountUser->id : null);
        $hgoUser = $userId ? (AccountUser::find($userId) ?? $accountUser) : $accountUser;

        if (!$hgoUser) {
            return back()->with('error', 'HGO account not found.');
        }

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $selectedSeasonId = session('selected_hajj_season_id');
        if (!$selectedSeasonId) {
            $activeSeason = HajjSeason::where('is_active', 1)->first();
            $selectedSeasonId = $activeSeason ? $activeSeason->id : null;
        }
        $selectedSeason = $selectedSeasonId ? HajjSeason::find($selectedSeasonId) : null;

        $clientTab = $request->input('client_tab', 'all');
        $clientsData = $this->getClientsData($hgoUser->id, $fromDate, $toDate, $selectedSeasonId, $clientTab);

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
}
