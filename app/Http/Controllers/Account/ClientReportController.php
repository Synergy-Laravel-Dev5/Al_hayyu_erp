<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;
use App\Models\Company;

use App\Models\Account;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class ClientReportController extends Controller
{
    /**
     * Resolve the enforced agent ID for company users or agent logins.
     * Returns null for unrestricted admins.
     */
    private function resolveRestrictedAgentId(): ?int
    {
        if (isCompanyUser()) {
            $company = getAuthCompany();
            if ($company) {
                if ($company->account_user_id) {
                    return (int) $company->account_user_id;
                }
                // Fallback: match by company_name or email
                $matchedUser = AccountUser::where('name', $company->company_name)
                    ->orWhere('email', $company->email)
                    ->first();
                if ($matchedUser) {
                    return (int) $matchedUser->id;
                }
            }
            return -1;
        }

        if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 2) {
            return (int) Auth::guard('account')->user()->id;
        }

        return null;
    }

    public function index()
    {
        $restrictedAgentId = $this->resolveRestrictedAgentId();
        if ($restrictedAgentId !== null) {
            $agents = AccountUser::where('id', $restrictedAgentId)->get();
        } else {
            $agents = AccountUser::where('role_id', 2)->orderBy('name')->get();
        }

        $accounts = Account::orderBy('name')->get();
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
        return view('account.client_reports.index', compact('agents', 'accounts', 'seasons', 'restrictedAgentId'));
    }

    public function search(Request $request)
    {
        $request->validate([
            'agent_id'       => 'nullable|integer',
            'client_id'      => 'nullable|integer',
            'account_id'     => 'nullable|integer',
            'hajj_season_id' => 'nullable|integer',
            'start_date'     => 'nullable|date',
            'end_date'       => 'nullable|date',
        ]);

        $restrictedAgentId = $this->resolveRestrictedAgentId();
        $targetAgentId = $restrictedAgentId !== null ? $restrictedAgentId : $request->agent_id;

        $query = AccountClient::withoutTrashed()
            ->with([
                'payments' => function ($q) {
                    $q->withoutTrashed();
                },
                'transactions' => function ($q) {
                    $q->withoutTrashed()->where('pop', 0); // ONLY APPROVED TRANSACTIONS
                },
                'agent'
            ]);

        // Enforce Agent / Company filter
        if ($restrictedAgentId !== null) {
            $query->where('agent_id', $restrictedAgentId);
        } elseif ($request->agent_id) {
            $query->where('agent_id', $request->agent_id);
        }

        // Client filter
        if ($request->client_id && $request->client_id != 0) {
            $query->where('id', $request->client_id);
        }

        $clients = $query->get()->map(function ($client) use ($request) {
            // 1. Non-deleted payments
            $paymentEntries = $client->payments->map(function ($p) use ($client) {
                return (object) [
                    'unique_key'     => 'acp_' . $p->id,
                    'deposit_date'   => $p->deposit_date ? Carbon::parse($p->deposit_date)->format('Y-m-d') : $p->created_at->format('Y-m-d'),
                    'deposit_amount' => (float) $p->deposit_amount,
                    'receipt_no'     => $p->receipt_no ?? $client->receipt_no ?? '-',
                    'account_id'     => $p->account_id,
                    'hajj_season_id' => $p->hajj_season_id ?? null,
                    'file'           => $p->file ?? null,
                    'file_url'       => $p->file ? asset('assets/client_detail/' . $p->file) : null,
                    'remarks'        => $p->payment_method ?? $p->payment_plan ?? '-',
                    'source'         => 'payment',
                ];
            });

            // 2. Approved (pop == 0) and non-deleted transactions
            $txEntries = $client->transactions->map(function ($t) use ($client) {
                $amountInPKR = ($t->currency === 'USD' && (float)$t->roe > 0) ? ((float)$t->amount * (float)$t->roe) : (float)$t->amount;
                return (object) [
                    'unique_key'     => 'at_' . $t->id,
                    'deposit_date'   => $t->transaction_date ? Carbon::parse($t->transaction_date)->format('Y-m-d') : $t->created_at->format('Y-m-d'),
                    'deposit_amount' => $amountInPKR,
                    'receipt_no'     => $t->reference_no ?? $client->receipt_no ?? '-',
                    'account_id'     => $t->account_id,
                    'hajj_season_id' => $t->hajj_season_id ?? null,
                    'file'           => $t->image ?? null,
                    'file_url'       => $t->proof_url ?? ($t->image ? asset('assets/agent_transactions/' . $t->image) : null),
                    'remarks'        => $t->reason ?? '-',
                    'source'         => 'transaction',
                ];
            });

            // De-duplicate
            $merged = collect();
            $seenKeys = [];

            foreach ($txEntries as $tx) {
                $dedupKey = $tx->deposit_date . '_' . round($tx->deposit_amount, 2) . '_' . trim($tx->receipt_no ?: '');
                $seenKeys[$dedupKey] = true;
                $merged->push($tx);
            }

            foreach ($paymentEntries as $pe) {
                $dedupKey = $pe->deposit_date . '_' . round($pe->deposit_amount, 2) . '_' . trim($pe->receipt_no ?: '');
                if (!isset($seenKeys[$dedupKey])) {
                    $merged->push($pe);
                }
            }

            // Sort by deposit date
            $sortedEntries = $merged->sortBy('deposit_date')->values();

            // Calculate running balance
            $runningBalance = (float) $client->package_amount;
            $processedEntries = $sortedEntries->map(function ($entry) use ($client, &$runningBalance) {
                $runningBalance -= (float) $entry->deposit_amount;
                $entry->balance = max(0, $runningBalance);
                $entry->balance_percent = $client->package_amount > 0
                    ? ($entry->balance / $client->package_amount) * 100
                    : 0;
                return $entry;
            });

            // Filter entries by criteria
            $filteredEntries = $processedEntries->filter(function ($entry) use ($request) {
                if ($request->start_date && $entry->deposit_date < $request->start_date) {
                    return false;
                }
                if ($request->end_date && $entry->deposit_date > $request->end_date) {
                    return false;
                }
                if ($request->account_id && $entry->account_id != $request->account_id) {
                    return false;
                }
                if ($request->hajj_season_id && $entry->hajj_season_id && $entry->hajj_season_id != $request->hajj_season_id) {
                    return false;
                }
                return true;
            })->values();

            $client->report_entries = $filteredEntries;
            $client->total_paid = $processedEntries->sum('deposit_amount');
            $client->current_balance = max(0, (float)$client->package_amount - $client->total_paid);

            return $client;
        });

        if ($request->account_id || $request->start_date || $request->end_date || $request->hajj_season_id) {
            $clients = $clients->filter(function ($client) {
                return $client->report_entries->isNotEmpty();
            })->values();
        }

        $agentName = $targetAgentId ? optional(AccountUser::find($targetAgentId))->name : null;
        $clientName = ($request->client_id && $request->client_id != 0)
            ? optional(AccountClient::find($request->client_id))->name
            : 'All Clients';

        $accountName = null;
        if ($request->account_id) {
            switch ($request->account_id) {
                case 3:
                    $accountName = 'OPAP';
                    break;
                case 4:
                    $accountName = 'E Wallet';
                    break;
                case 5:
                    $accountName = config('app.al_azeem.pkr');
                    break;
                case 6:
                    $accountName = config('app.al_azeem.usd');
                    break;
                default:
                    $accountName = optional(Account::find($request->account_id))->name;
                    break;
            }
        }

        $startDate = $request->start_date;
        $endDate = $request->end_date;

        return view('account.client_reports.report_results', compact(
            'clients',
            'agentName',
            'clientName',
            'startDate',
            'endDate',
            'accountName',
            'request'
        ));
    }

    public function detail($id)
    {
        $restrictedAgentId = $this->resolveRestrictedAgentId();

        $client = AccountClient::withoutTrashed()
            ->with([
                'payments' => function ($q) {
                    $q->withoutTrashed();
                },
                'transactions' => function ($q) {
                    $q->withoutTrashed()->where('pop', 0)->with('account', 'bank');
                },
                'agent'
            ])
            ->findOrFail($id);
        
        if ($restrictedAgentId !== null && $client->agent_id != $restrictedAgentId) {
            abort(403, 'Unauthorized access to this client report.');
        }

        $paymentEntries = $client->payments->map(function ($p) use ($client) {
            return (object) [
                'date'           => $p->deposit_date ? Carbon::parse($p->deposit_date) : $p->created_at,
                'payment_plan'   => $p->payment_plan ?? '-',
                'payment_method' => $p->payment_method ?? '-',
                'deposit_amount' => (float) $p->deposit_amount,
                'receipt_no'     => $p->receipt_no ?? $client->receipt_no ?? '-',
                'proof_url'      => $p->file ? asset('assets/client_detail/' . $p->file) : null,
            ];
        });

        $txEntries = $client->transactions->map(function ($t) use ($client) {
            $amountInPKR = ($t->currency === 'USD' && (float)$t->roe > 0) ? ((float)$t->amount * (float)$t->roe) : (float)$t->amount;
            return (object) [
                'date'           => $t->transaction_date ? Carbon::parse($t->transaction_date) : $t->created_at,
                'payment_plan'   => 'Standard',
                'payment_method' => $t->account->name ?? ($t->bank->name ?? 'Bank / Ledger'),
                'deposit_amount' => $amountInPKR,
                'receipt_no'     => $t->reference_no ?? $client->receipt_no ?? '-',
                'proof_url'      => $t->proof_url ?? ($t->image ? asset('assets/agent_transactions/' . $t->image) : null),
            ];
        });

        $merged = collect();
        $seenKeys = [];

        foreach ($txEntries as $tx) {
            $dedupKey = $tx->date->format('Y-m-d') . '_' . round($tx->deposit_amount, 2) . '_' . trim($tx->receipt_no ?: '');
            $seenKeys[$dedupKey] = true;
            $merged->push($tx);
        }

        foreach ($paymentEntries as $pe) {
            $dedupKey = $pe->date->format('Y-m-d') . '_' . round($pe->deposit_amount, 2) . '_' . trim($pe->receipt_no ?: '');
            if (!isset($seenKeys[$dedupKey])) {
                $merged->push($pe);
            }
        }

        $history = $merged->sortBy('date')->values();
        $totalDeposit = $history->sum('deposit_amount');
        $remainingBalance = max(0, (float)$client->package_amount - $totalDeposit);

        return view('account.client_reports.detail', compact('client', 'history', 'totalDeposit', 'remainingBalance'));
    }

    public function getClientsByAgent($agentId = 0)
    {
        $fields = ['id', 'name', 'cnic', 'application_no', 'passport_no', 'receipt_no', 'hgomis_app_no', 'agent_id'];
        
        $restrictedAgentId = $this->resolveRestrictedAgentId();
        if ($restrictedAgentId !== null) {
            $clients = AccountClient::withoutTrashed()->where('agent_id', $restrictedAgentId)->select($fields)->orderBy('name')->get();
            return response()->json($clients);
        }

        if (empty($agentId) || $agentId == 0 || $agentId === '0' || $agentId === 'all') {
            return response()->json(AccountClient::withoutTrashed()->select($fields)->orderBy('name')->get());
        }

        $clients = AccountClient::withoutTrashed()->where('agent_id', $agentId)->select($fields)->orderBy('name')->get();
        return response()->json($clients);
    }

    public function packageWise()
    {
        $restrictedAgentId = $this->resolveRestrictedAgentId();
        if ($restrictedAgentId !== null) {
            $agents = AccountUser::where('id', $restrictedAgentId)->get();
        } else {
            $agents = AccountUser::where('role_id', 2)->orderBy('name')->get();
        }

        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
        return view('account.client_reports.index_package_wise', compact('agents', 'seasons'));
    }

    public function getPackagesByAgent($agentId)
    {
        $restrictedAgentId = $this->resolveRestrictedAgentId();
        if ($restrictedAgentId !== null) {
            $packages = AccountClient::withoutTrashed()->where('agent_id', $restrictedAgentId)->whereNotNull('package_amount')->distinct()->pluck('package_amount');
            return response()->json($packages);
        }

        if ($agentId == 0 || $agentId === 'all') {
            $packages = AccountClient::withoutTrashed()->whereNotNull('package_amount')->distinct()->pluck('package_amount');
        } else {
            $packages = AccountClient::withoutTrashed()->where('agent_id', $agentId)->whereNotNull('package_amount')->distinct()->pluck('package_amount');
        }
        return response()->json($packages);
    }

    public function packageWiseSearch(Request $request)
    {
        $restrictedAgentId = $this->resolveRestrictedAgentId();
        
        if ($restrictedAgentId === null) {
            $request->validate([
                'agent_id'       => 'required|integer',
                'package_amount' => 'required|string',
                'hajj_season_id' => 'nullable|integer',
            ]);
        } else {
            $request->validate([
                'package_amount' => 'required|string',
                'hajj_season_id' => 'nullable|integer',
            ]);
        }

        $targetAgentId = $restrictedAgentId !== null ? $restrictedAgentId : $request->agent_id;

        $query = AccountClient::withoutTrashed();

        if ($restrictedAgentId !== null) {
            $query->where('agent_id', $restrictedAgentId);
        } elseif ($request->agent_id) {
            $query->where('agent_id', $request->agent_id);
        }

        if ($request->package_amount && $request->package_amount !== 'all') {
            $query->where('package_amount', $request->package_amount);
        }

        if ($request->hajj_season_id) {
            $query->where(function ($sq) use ($request) {
                $sq->whereHas('payments', function ($q) use ($request) {
                    $q->withoutTrashed()->where('hajj_season_id', $request->hajj_season_id);
                })->orWhereHas('transactions', function ($q) use ($request) {
                    $q->withoutTrashed()->where('pop', 0)->where('hajj_season_id', $request->hajj_season_id);
                });
            });
        }

        $query->with(['agent', 'payments' => function ($q) {
            $q->withoutTrashed();
        }, 'transactions' => function ($q) {
            $q->withoutTrashed()->where('pop', 0);
        }]);
        $clients = $query->get();

        // Calculate counts grouped by package_amount
        $packageCounts = [];
        $grouped = $clients->groupBy('package_amount');
        foreach ($grouped as $pkgAmt => $group) {
            $packageCounts[(string)$pkgAmt] = $group->count();
        }

        $agentName = optional(AccountUser::find($targetAgentId))->name;
        $seasonName = $request->hajj_season_id ? optional(\App\Models\HajjSeason::find($request->hajj_season_id))->name : 'All Seasons';
        $selectedPackage = $request->package_amount;

        return view('account.client_reports.report_results_package_wise', compact(
            'clients',
            'packageCounts',
            'agentName',
            'seasonName',
            'selectedPackage'
        ));
    }

    /**
     * Display Mora 5% Guarantee Report with HGO selection and totals.
     */
    public function moraGuaranteeReport(Request $request)
    {
        $restrictedAgentId = $this->resolveRestrictedAgentId();

        if ($restrictedAgentId !== null) {
            $agents = AccountUser::where('id', $restrictedAgentId)->get();
            $selectedAgentId = $restrictedAgentId;
        } else {
            $agents = AccountUser::where('role_id', 2)->orderBy('name')->get();
            $selectedAgentId = $request->input('agent_id', 'all');
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = AccountClient::withoutTrashed()->with('agent');

        if ($restrictedAgentId !== null) {
            $query->where('agent_id', $restrictedAgentId);
        } elseif ($selectedAgentId && $selectedAgentId !== 'all' && $selectedAgentId != 0) {
            $query->where('agent_id', $selectedAgentId);
        }

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $clients = $query->orderBy('agent_id')->orderBy('id', 'desc')->get();

        $totalClients = $clients->count();
        $totalPackageAmount = $clients->sum('package_amount');
        $totalMoraGuarantee = $clients->sum(function ($c) {
            return $c->mora_guarantee ?? ($c->package_amount * 0.05);
        });

        // HGO wise summary when all HGOs are viewed
        $hgoSummary = [];
        if ($restrictedAgentId === null && ($selectedAgentId === 'all' || empty($selectedAgentId))) {
            $groupedByAgent = $clients->groupBy('agent_id');
            foreach ($groupedByAgent as $agentId => $agentClients) {
                $agent = $agents->firstWhere('id', $agentId);
                $hgoSummary[] = [
                    'agent_id' => $agentId,
                    'agent_name' => $agent ? $agent->name : 'Unknown HGO',
                    'agent_account_no' => $agent ? $agent->account_no : '-',
                    'clients_count' => $agentClients->count(),
                    'total_package_amount' => $agentClients->sum('package_amount'),
                    'total_mora_guarantee' => $agentClients->sum(function ($c) {
                        return $c->mora_guarantee ?? ($c->package_amount * 0.05);
                    }),
                ];
            }
        }

        $selectedAgentName = ($selectedAgentId && $selectedAgentId !== 'all') 
            ? optional(AccountUser::find($selectedAgentId))->name 
            : 'All HGOs';

        return view('account.client_reports.mora_guarantee_report', compact(
            'agents',
            'clients',
            'selectedAgentId',
            'selectedAgentName',
            'startDate',
            'endDate',
            'totalClients',
            'totalPackageAmount',
            'totalMoraGuarantee',
            'hgoSummary'
        ));
    }
}
