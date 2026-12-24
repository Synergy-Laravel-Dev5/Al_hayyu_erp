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

        $mapClient = function ($client) use ($request) {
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
        };

        $perPage = 50;
        if ($request->account_id || $request->start_date || $request->end_date || $request->hajj_season_id) {
            $filteredClients = $query->get()->map($mapClient)->filter(function ($client) {
                return $client->report_entries->isNotEmpty();
            })->values();
            $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
            $clients = new \Illuminate\Pagination\LengthAwarePaginator(
                $filteredClients->forPage($currentPage, $perPage)->values(),
                $filteredClients->count(),
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $clients = $query->paginate($perPage)->withQueryString();
            $clients->getCollection()->transform($mapClient);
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

        $aggregates = (clone $query)
            ->selectRaw('agent_id, COUNT(*) as clients_count, COALESCE(SUM(package_amount), 0) as total_pkg, COALESCE(SUM(COALESCE(mora_guarantee, package_amount * 0.05)), 0) as total_mora')
            ->groupBy('agent_id')
            ->get();

        $totalClients = (int) $aggregates->sum('clients_count');
        $totalPackageAmount = (float) $aggregates->sum('total_pkg');
        $totalMoraGuarantee = (float) $aggregates->sum('total_mora');

        // HGO wise summary when all HGOs are viewed
        $hgoSummary = [];
        if ($restrictedAgentId === null && ($selectedAgentId === 'all' || empty($selectedAgentId))) {
            foreach ($aggregates as $agg) {
                $agent = $agents->firstWhere('id', $agg->agent_id);
                $hgoSummary[] = [
                    'agent_id' => $agg->agent_id,
                    'agent_name' => $agent ? $agent->name : 'Unknown HGO',
                    'agent_account_no' => $agent ? $agent->account_no : '-',
                    'clients_count' => (int) $agg->clients_count,
                    'total_package_amount' => (float) $agg->total_pkg,
                    'total_mora_guarantee' => (float) $agg->total_mora,
                ];
            }
        }

        $clients = $query->orderBy('agent_id')->orderBy('id', 'desc')->paginate(50)->withQueryString();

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

    /**
     * Build shared data for Active Client Report (web & PDF).
     */
    private function getActiveClientReportData(Request $request): array
    {
        $user = Auth::guard('account')->user();
        $roleId = $user->role_id;

        if ($roleId == 2) {
            $agents = AccountUser::where('id', $user->id)->get();
            $selectedAgentId = $user->id;
        } else {
            $agents = AccountUser::where('role_id', 2)->orderBy('name')->get();
            $selectedAgentId = $request->input('agent_id', 'all');
        }

        $seasonId = session('selected_hajj_season_id');
        if (!$seasonId) {
            $activeSeason = \App\Models\HajjSeason::where('is_active', 1)->first();
            $seasonId = $activeSeason ? $activeSeason->id : null;
        }

        $query = AccountClient::with(['agent', 'payments' => function ($q) use ($seasonId) {
            $q->whereNull('deleted_at')
              ->where('pop', 0);
            if ($seasonId) {
                $q->where('hajj_season_id', $seasonId);
            }
        }])
        ->where(function ($q) {
            $q->where('is_refunded', 0)->orWhereNull('is_refunded');
        })
        ->where(function ($q) {
            $q->whereNull('payment_plan')->orWhere('payment_plan', '!=', 'Refunded');
        })
        ->whereHas('transactions', function ($q) use ($seasonId) {
            $q->whereNull('deleted_at')
              ->where('pop', 0)
              ->where(function ($sub) {
                  $sub->where('is_refunded', 0)->orWhereNull('is_refunded');
              });
            if ($seasonId) {
                $q->where('hajj_season_id', $seasonId);
            }
        });

        if ($roleId == 2) {
            $query->where('agent_id', $user->id);
        } elseif ($selectedAgentId && $selectedAgentId !== 'all' && $selectedAgentId != 0) {
            $query->where('agent_id', $selectedAgentId);
        }

        $clients = $query->orderBy('agent_id')->orderBy('id', 'desc')->get()->map(function ($client) {
            $receivedAmount = (float) $client->payments->sum('deposit_amount');
            $packageAmount = (float) ($client->package_amount ?? 0);
            $client->received_amount = $receivedAmount;
            $client->balance_amount = max(0, $packageAmount - $receivedAmount);
            return $client;
        })->values();

        $totalClients = $clients->count();
        $totalPackageAmount = $clients->sum(fn($c) => (float) ($c->package_amount ?? 0));
        $totalReceivedAmount = $clients->sum('received_amount');
        $totalBalanceAmount = $clients->sum('balance_amount');

        $selectedAgentName = ($selectedAgentId && $selectedAgentId !== 'all')
            ? optional(AccountUser::find($selectedAgentId))->name
            : 'All HGOs';

        return compact(
            'agents',
            'clients',
            'selectedAgentId',
            'selectedAgentName',
            'totalClients',
            'totalPackageAmount',
            'totalReceivedAmount',
            'totalBalanceAmount'
        );
    }

    public function activeClientReport(Request $request)
    {
        $data = $this->getActiveClientReportData($request);
        return view('account.client_reports.active_client_report', $data);
    }

    public function activeClientReportPdf(Request $request)
    {
        ini_set('memory_limit', '2048M');
        set_time_limit(300);

        $data = $this->getActiveClientReportData($request);

        $logoPath = public_path('assets/images/al_hayyu.png');
        if (!file_exists($logoPath)) {
            $logoPath = base_path('assets/images/logo/hayyu.jpeg');
        }
        $data['logoBase64'] = file_exists($logoPath)
            ? 'data:image/' . pathinfo($logoPath, PATHINFO_EXTENSION) . ';base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('account.client_reports.active_client_report_pdf', $data)
            ->setPaper('a4', 'landscape');
        return $pdf->download('active-client-report-' . now()->format('Y-m-d') . '.pdf');
    }

    public function activeClientReportExcel(Request $request)
    {
        $data = $this->getActiveClientReportData($request);
        $filename = 'active-client-report-' . now()->format('Y-m-d') . '.xls';

        return response()->streamDownload(function () use ($data) {
            echo "\xEF\xBB\xBF";
            echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"></head><body>';
            echo '<table border="1" cellspacing="0" cellpadding="5" style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:10pt;">';
            echo '<thead><tr style="background-color:#005087;color:#ffffff;font-weight:bold;">';
            echo '<th>#</th><th>HGO Name</th><th>Client Name</th><th>Passport No.</th><th>CNIC</th>';
            echo '<th>Package Amount</th><th>Received Amount</th><th>Balance</th>';
            echo '</tr></thead><tbody>';

            foreach ($data['clients'] as $index => $client) {
                $bg = $index % 2 === 1 ? 'background-color:#f8fafc;' : '';
                echo '<tr style="' . $bg . '">';
                echo '<td>' . ($index + 1) . '</td>';
                echo '<td>' . e($client->agent->name ?? 'N/A') . '</td>';
                echo '<td>' . e($client->name) . '</td>';
                echo '<td style="mso-number-format:\'\@\';">' . e($client->passport_no ?? '-') . '</td>';
                echo '<td style="mso-number-format:\'\@\';">' . e($client->cnic ?? '-') . '</td>';
                echo '<td style="text-align:right;mso-number-format:\'#,##0.00\';">' . number_format((float) ($client->package_amount ?? 0), 2, '.', '') . '</td>';
                echo '<td style="text-align:right;color:#15803d;mso-number-format:\'#,##0.00\';">' . number_format((float) $client->received_amount, 2, '.', '') . '</td>';
                echo '<td style="text-align:right;color:#b91c1c;mso-number-format:\'#,##0.00\';">' . number_format((float) $client->balance_amount, 2, '.', '') . '</td>';
                echo '</tr>';
            }

            echo '<tr style="background-color:#e2e8f0;font-weight:bold;">';
            echo '<td colspan="5" style="text-align:right;">Total:</td>';
            echo '<td style="text-align:right;mso-number-format:\'#,##0.00\';">' . number_format((float) $data['totalPackageAmount'], 2, '.', '') . '</td>';
            echo '<td style="text-align:right;color:#15803d;mso-number-format:\'#,##0.00\';">' . number_format((float) $data['totalReceivedAmount'], 2, '.', '') . '</td>';
            echo '<td style="text-align:right;color:#b91c1c;mso-number-format:\'#,##0.00\';">' . number_format((float) $data['totalBalanceAmount'], 2, '.', '') . '</td>';
            echo '</tr></tbody></table></body></html>';
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }
}
