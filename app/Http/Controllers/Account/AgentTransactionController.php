<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\AccountUserActivity;

use App\Models\Account;
use App\Models\AdditionalFacility;
use App\Models\AgentTransaction;
use App\Models\HajjSeason;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AgentTransactionController extends Controller
{
    /**
     * Display a listing of client transactions.
     */
    public function clientIndex(Request $request)
    {
        $user = Auth::guard('account')->user();
        $userId = $user->id;
        $roleId = $user->role_id;

        $uniqueAgents = AgentTransaction::with('agent')
            ->whereNotNull('user_id')
            ->whereNotNull('client_id')
            ->select('user_id')
            ->distinct()
            ->get();

        $isRefundTab = $request->query('tab') === 'refunded';

        $query = AgentTransaction::whereNotNull('user_id')
            ->whereNotNull('client_id')
            ->where('pop', 0)
            ->with(['agent', 'account', 'hajjSeason', 'client', 'bank'])
            ->orderBy('transaction_date', 'desc');

        if ($roleId == 2) {
            $query->where('user_id', $userId);
        }

        if ($isRefundTab) {
            $query->where('is_refunded', 1)->where('transaction_type', 'Credit');
        } else {
            $query->where(function ($q) {
                $q->where('is_refunded', 0)->orWhereNull('is_refunded');
            });
        }

        if ($selectedSeasonId = session('selected_hajj_season_id')) {
            $query->where('hajj_season_id', $selectedSeasonId);
        }

        if ($request->filled('reference_no')) {
            $ref = trim($request->reference_no);
            $query->where(function ($q) use ($ref) {
                $q->where('reference_no', 'like', '%' . $ref . '%')
                    ->orWhereHas('client.payments', function ($pq) use ($ref) {
                        $pq->whereNull('deleted_at')->where('pop', 0)->where('order_id', 'like', '%' . $ref . '%');
                    });
            });
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('transaction_date', [$request->from_date, $request->to_date]);
        }

        if ($request->filled('agent_id')) {
            $query->where('user_id', $request->agent_id);
        }

        if ($request->filled('bank_id')) {
            $query->where('bank_id', $request->bank_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', '%' . $search . '%')
                    ->orWhere('reason', 'like', '%' . $search . '%')
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('name', 'like', '%' . $search . '%')
                            ->orWhere('cnic', 'like', '%' . $search . '%')
                            ->orWhere('passport_no', 'like', '%' . $search . '%')
                            ->orWhere('application_no', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('agent', function ($aq) use ($search) {
                        $aq->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', '%' . $search . '%')
                    ->orWhere('reason', 'like', '%' . $search . '%')
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('name', 'like', '%' . $search . '%')
                            ->orWhere('cnic', 'like', '%' . $search . '%')
                            ->orWhere('passport_no', 'like', '%' . $search . '%')
                            ->orWhere('application_no', 'like', '%' . $search . '%')
                            ->orWhereHas('payments', function ($pq) use ($search) {
                                $pq->whereNull('deleted_at')->where('pop', 0)->where('order_id', 'like', '%' . $search . '%');
                            });
                    })
                    ->orWhereHas('agent', function ($aq) use ($search) {
                        $aq->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $perPage = (int) $request->input('per_page', 50);
        if (!in_array($perPage, [25, 50, 100, 200], true)) {
            $perPage = 50;
        }

        if ($request->filled('payment_plan') && strtolower(trim($request->payment_plan)) !== 'refunded') {
            $transactions = $query->get();
            $planFilter = strtolower(trim($request->payment_plan));

            $clientIds = $transactions->pluck('client_id')->unique()->filter();
            $allClientPayments = AccountClientPayment::whereIn('client_id', $clientIds)
                ->whereNull('deleted_at')
                ->where('pop', 0)
                ->orderBy('id', 'asc')
                ->get()
                ->groupBy('client_id');

            $allTrxsPerClient = AgentTransaction::whereIn('client_id', $clientIds)
                ->where('pop', 0)
                ->orderBy('id', 'asc')
                ->get()
                ->groupBy('client_id');

            $filtered = $transactions->filter(function ($trx) use ($planFilter, $allClientPayments, $allTrxsPerClient) {
                $client = $trx->client;
                if (!$client) return false;

                $clientPayments = ($allClientPayments[$trx->client_id] ?? collect())->values();
                $clientTrxs = ($allTrxsPerClient[$trx->client_id] ?? collect())->values();

                $trxIndex = $clientTrxs->search(function ($t) use ($trx) {
                    return $t->id == $trx->id;
                });

                $payment = false !== $trxIndex ? $clientPayments->get($trxIndex) : null;
                if (!$payment) {
                    $payment = $clientPayments->where('deposit_date', $trx->transaction_date)->sortByDesc('id')->first();
                }

                $plan = strtolower(trim($payment->payment_plan ?? $client->payment_plan ?? ''));

                if (in_array($planFilter, ['full_payment', 'full payment', 'full'])) {
                    return $plan === 'full payment' || $plan === 'full';
                } elseif (in_array($planFilter, ['first_half_payment', '1st_half_payment', '1st half payment', '1st half', 'first half payment', 'first half'])) {
                    return $plan === '1st half payment' || $plan === '1st half' || $plan === 'first half payment';
                } elseif (in_array($planFilter, ['second_half_payment', '2nd_half_payment', '2nd half payment', '2nd half', 'second half payment', 'second half'])) {
                    return $plan === '2nd half payment' || $plan === '2nd half' || $plan === 'second half payment';
                } elseif (in_array($planFilter, ['first_installment', '1st_installment', '1st installment', 'first installment', '1st'])) {
                    return $plan === 'first installment' || $plan === '1st installment';
                } elseif (in_array($planFilter, ['second_installment', '2nd_installment', '2nd installment', 'second installment', '2nd'])) {
                    return $plan === 'second installment' || $plan === '2nd installment';
                } elseif (in_array($planFilter, ['third_installment', '3rd_installment', '3rd installment', 'third installment', '3rd'])) {
                    return $plan === 'third installment' || $plan === '3rd installment';
                }

                return $plan === $planFilter;
            })->values();

            $currentPage = LengthAwarePaginator::resolveCurrentPage();
            $transactions = new LengthAwarePaginator(
                $filtered->forPage($currentPage, $perPage)->values(),
                $filtered->count(),
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $transactions = $query->paginate($perPage)->withQueryString();
        }

        $regularCount = AgentTransaction::whereNotNull('user_id')
            ->whereNotNull('client_id')
            ->where('pop', 0)
            ->when($roleId == 2, fn($q) => $q->where('user_id', $userId))
            ->when(session('selected_hajj_season_id'), fn($q, $s) => $q->where('hajj_season_id', $s))
            ->where(function ($q) {
                $q->where('is_refunded', 0)->orWhereNull('is_refunded');
            })
            ->count();

        $refundedCount = AgentTransaction::whereNotNull('user_id')
            ->whereNotNull('client_id')
            ->where('pop', 0)
            ->where('transaction_type', 'Credit')
            ->where('is_refunded', 1)
            ->when($roleId == 2, fn($q) => $q->where('user_id', $userId))
            ->when(session('selected_hajj_season_id'), fn($q, $s) => $q->where('hajj_season_id', $s))
            ->count();

        return view('account.agent_transactions.client_index', compact('transactions', 'uniqueAgents', 'isRefundTab', 'regularCount', 'refundedCount'));
    }

    public function paymentPlanTransactions(Request $request)
    {
        $user = Auth::guard('account')->user();
        $userId = $user->id;
        $roleId = $user->role_id;

        $uniqueAgents = AgentTransaction::with('agent')
            ->whereNotNull('user_id')
            ->whereNotNull('client_id')
            ->select('user_id')
            ->distinct()
            ->get();

        $query = AgentTransaction::whereNotNull('user_id')
            ->whereNotNull('client_id')
            ->where('pop', 0)
            ->with(['agent', 'account', 'hajjSeason', 'client', 'bank'])
            ->orderBy('transaction_date', 'desc');

        if ($roleId == 2) {
            $query->where('user_id', $userId);
        }

        if ($selectedSeasonId = session('selected_hajj_season_id')) {
            $query->where('hajj_season_id', $selectedSeasonId);
        }

        if ($request->query('payment_plan') === 'refunded') {
            $query->where('is_refunded', 1)->where('transaction_type', 'Credit');
        } else {
            $query->where(function ($q) {
                $q->where('is_refunded', 0)->orWhereNull('is_refunded');
            });
        }

        if ($request->filled('reference_no')) {
            $ref = trim($request->reference_no);
            $query->where(function ($q) use ($ref) {
                $q->where('reference_no', 'like', '%' . $ref . '%')
                    ->orWhereHas('client.payments', function ($pq) use ($ref) {
                        $pq->whereNull('deleted_at')->where('pop', 0)->where('order_id', 'like', '%' . $ref . '%');
                    });
            });
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('transaction_date', [$request->from_date, $request->to_date]);
        }

        if ($request->filled('agent_id')) {
            $query->where('user_id', $request->agent_id);
        }

        if ($request->filled('bank_id')) {
            $query->where('bank_id', $request->bank_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', '%' . $search . '%')
                    ->orWhere('reason', 'like', '%' . $search . '%')
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('name', 'like', '%' . $search . '%')
                            ->orWhere('cnic', 'like', '%' . $search . '%')
                            ->orWhere('passport_no', 'like', '%' . $search . '%')
                            ->orWhere('application_no', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('agent', function ($aq) use ($search) {
                        $aq->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $perPage = (int) $request->input('per_page', 50);
        if (!in_array($perPage, [25, 50, 100, 200], true)) {
            $perPage = 50;
        }

        if ($request->filled('payment_plan') && strtolower(trim($request->payment_plan)) !== 'refunded') {
            $transactions = $query->get();
            $planFilter = strtolower(trim($request->payment_plan));

            $clientIds = $transactions->pluck('client_id')->unique()->filter();
            $allClientPayments = AccountClientPayment::whereIn('client_id', $clientIds)
                ->whereNull('deleted_at')
                ->where('pop', 0)
                ->orderBy('id', 'asc')
                ->get()
                ->groupBy('client_id');

            $allTrxsPerClient = AgentTransaction::whereIn('client_id', $clientIds)
                ->where('pop', 0)
                ->orderBy('id', 'asc')
                ->get()
                ->groupBy('client_id');

            $transactions = $transactions->filter(function ($trx) use ($planFilter, $allClientPayments, $allTrxsPerClient) {
                $client = $trx->client;
                if (!$client) return false;

                $clientPayments = ($allClientPayments[$trx->client_id] ?? collect())->values();
                $clientTrxs = ($allTrxsPerClient[$trx->client_id] ?? collect())->values();

                $trxIndex = $clientTrxs->search(function ($t) use ($trx) {
                    return $t->id == $trx->id;
                });

                $payment = false !== $trxIndex ? $clientPayments->get($trxIndex) : null;
                if (!$payment) {
                    $payment = $clientPayments->where('deposit_date', $trx->transaction_date)->sortByDesc('id')->first();
                }

                $plan = strtolower(trim($payment->payment_plan ?? $client->payment_plan ?? ''));

                if (in_array($planFilter, ['full_payment', 'full payment', 'full'])) {
                    return $plan === 'full payment' || $plan === 'full';
                } elseif (in_array($planFilter, ['first_half_payment', '1st_half_payment', '1st half payment', '1st half', 'first half payment', 'first half'])) {
                    return $plan === '1st half payment' || $plan === '1st half' || $plan === 'first half payment';
                } elseif (in_array($planFilter, ['second_half_payment', '2nd_half_payment', '2nd half payment', '2nd half', 'second half payment', 'second half'])) {
                    return $plan === '2nd half payment' || $plan === '2nd half' || $plan === 'second half payment';
                } elseif (in_array($planFilter, ['first_installment', '1st_installment', '1st installment', 'first installment', '1st'])) {
                    return $plan === 'first installment' || $plan === '1st installment';
                } elseif (in_array($planFilter, ['second_installment', '2nd_installment', '2nd installment', 'second installment', '2nd'])) {
                    return $plan === 'second installment' || $plan === '2nd installment';
                } elseif (in_array($planFilter, ['third_installment', '3rd_installment', '3rd installment', 'third installment', '3rd'])) {
                    return $plan === 'third installment' || $plan === '3rd installment';
                }

                return $plan === $planFilter;
            })->values();

            $currentPage = LengthAwarePaginator::resolveCurrentPage();
            $transactions = new LengthAwarePaginator(
                $filtered->forPage($currentPage, $perPage)->values(),
                $filtered->count(),
                $perPage,
                $currentPage,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $transactions = $query->paginate($perPage)->withQueryString();
        }

        $banks = \App\Models\Bank::all();

        return view('account.agent_transactions.payment_plan_transactions', compact('transactions', 'uniqueAgents', 'banks'));
    }

    public function clientCreate()
    {
        if (Auth::guard('account')->user()->role_id == 1) {
            $agents = AccountUser::where('role_id', 2)->get();
        } else {
            $agents = AccountUser::where('id', Auth::guard('account')->id())->get();
        }

        $accounts = Account::whereIn('id', [1, 2])->get();
        $seasons = HajjSeason::where('id', session('selected_hajj_season_id'))->get();
        if ($seasons->isEmpty()) {
            $seasons = HajjSeason::where('is_active', true)->get();
        }
        $selectedSeasonId = session('selected_hajj_season_id');
        return view('account.agent_transactions.client_create', compact('agents', 'accounts', 'seasons', 'selectedSeasonId'));
    }

    public function clientRefundCreate()
    {
        if (Auth::guard('account')->user()->role_id == 1) {
            $agents = AccountUser::where('role_id', 2)->get();
        } else {
            $agents = AccountUser::where('id', Auth::guard('account')->id())->get();
        }

        $accounts = Account::whereIn('id', [1, 2])->get();
        $seasons = HajjSeason::where('id', session('selected_hajj_season_id'))->get();
        if ($seasons->isEmpty()) {
            $seasons = HajjSeason::where('is_active', true)->get();
        }
        $selectedSeasonId = session('selected_hajj_season_id');
        return view('account.agent_transactions.client_refund', compact('agents', 'accounts', 'seasons', 'selectedSeasonId'));
    }

    public function clientRefundStore(Request $request)
    {
        $request->validate([
            'transaction_date' => 'required|date',
            'hajj_season_id' => 'nullable|exists:hajj_seasons,id',
            'agent_id' => 'required|exists:account_users,id',
            'client_id' => 'required|exists:account_clients,id',
            'account_id' => 'required|exists:accounts,id',
            'bank_id' => 'required|integer|exists:banks,id',
            'currency' => 'required|in:PKR,USD',
            'amount' => 'required|numeric|min:0.01',
            'roe' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric',
            'remittence_tax' => 'nullable|numeric',
            'third_tax' => 'nullable|numeric',
            'reason' => 'nullable|string|max:1000',
            'refrence' => 'nullable|string|unique:agent_transactions,reference_no|max:255',
            'file' => 'nullable|file|mimes:jpg,png,pdf,jpeg|max:5120',
        ]);

        $client = AccountClient::findOrFail($request->client_id);

        if ((int)$client->is_refunded === 1) {
            return back()->withInput()->with('error', 'This client has already been refunded.');
        }

        $existingRefundRequest = AgentTransaction::where('client_id', $client->id)
            ->where('is_refunded', 1)
            ->where('transaction_type', 'Credit')
            ->where('pop', 1)
            ->where(function ($q) {
                $q->whereNull('remarks')->orWhere('remarks', 'not like', '%❌ Rejected%');
            })
            ->first();

        if ($existingRefundRequest) {
            return back()->withInput()->with('error', 'A refund request for this client is already ' . ($existingRefundRequest->refund_status ?? 'Pending') . ' approval.');
        }

        $totalDeposits = (float) (AgentTransaction::where('client_id', $client->id)
            ->whereNull('deleted_at')
            ->where('pop', 0)
            ->where('transaction_type', 'Debit')
            ->sum(DB::raw('amount * roe')) ?? 0);

        if ($totalDeposits <= 0) {
            return back()->withInput()->with('error', 'Cannot process refund: this client has no paid deposits.');
        }

        $refundAmount = abs((float) $request->amount);
        $roe = (float) ($request->roe ?? 1);
        $refundInPkr = $request->currency === 'USD' ? ($refundAmount * $roe) : $refundAmount;

        if ($refundInPkr > $totalDeposits) {
            return back()->withInput()->with('error', 'Refund amount (PKR ' . number_format($refundInPkr, 2) . ') cannot exceed the total deposits paid (PKR ' . number_format($totalDeposits, 2) . ').');
        }

        DB::beginTransaction();
        try {
            $seasonId = $request->hajj_season_id ?? session('selected_hajj_season_id');
            if (!$seasonId) {
                $activeSeason = HajjSeason::getActiveSeason();
                $seasonId = $activeSeason ? $activeSeason->id : null;
            }

            $trx = new AgentTransaction();
            $trx->user_id = $request->agent_id;
            $trx->client_id = $client->id;
            $trx->account_id = $request->account_id;
            $trx->bank_id = $request->bank_id;
            $trx->currency = $request->currency;
            $trx->amount = $refundAmount;
            $trx->roe = $roe;
            $trx->transaction_type = 'Credit';
            $trx->transaction_date = $request->transaction_date;
            $trx->reference_no = $request->refrence ?? ('REF-' . strtoupper(uniqid()));
            $trx->tax = $request->tax ?? 0;
            $trx->remittance_tax = $request->remittence_tax ?? 0;
            $trx->third_party = $request->third_tax ?? 0;
            $trx->reason = $request->reason ?? ("Refund for Client: " . $client->name);
            $isHgo = Auth::guard('account')->user()->role_id == 2;
            $trx->pop = $isHgo ? 1 : 0;
            $trx->hajj_season_id = $seasonId;
            $trx->is_refunded = 1;
            $trx->refund_status = $isHgo ? 'Pending' : 'Approved';

            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('assets/agent_transactions'), $fileName);
                $trx->image = $fileName;
            }

            $trx->save();

            if (!$isHgo) {
                AccountClientPayment::where('client_id', $client->id)
                    ->whereNull('deleted_at')
                    ->where('pop', 0)
                    ->update(['is_refunded' => 1]);

                AgentTransaction::where('client_id', $client->id)
                    ->whereNull('deleted_at')
                    ->where('pop', 0)
                    ->where('transaction_type', 'Debit')
                    ->update(['is_refunded' => 1]);

                $currentRefund = (float) ($client->refund_amount ?? 0);
                $newRefundTotal = $currentRefund + $refundInPkr;

                $packageAmount = (float) ($client->package_amount ?? 0);
                $facility = AdditionalFacility::where('client_id', $client->id)->orderBy('id', 'desc')->first();
                $facilityAmount = $facility ? (float) $facility->amount : 0.0;
                $totalPackageAmount = $packageAmount + $facilityAmount;

                $remainingDeposits = max(0, $totalDeposits - $refundInPkr);
                $newBalance = max(0, $totalPackageAmount - $remainingDeposits);

                $client->update([
                    'refund_amount' => $newRefundTotal,
                    'balance' => $newBalance,
                    'payment_plan' => 'Refunded',
                    'is_refunded' => 1,
                ]);

                UserActivityController::log('Refund', "Processed refund for client '{$client->name}' (ID: {$client->id}) | Amount: {$refundAmount} {$request->currency} | Reference: {$trx->reference_no}");
            } else {
                UserActivityController::log('Refund Request', "Submitted refund request for client '{$client->name}' (ID: {$client->id}) | Amount: {$refundAmount} {$request->currency} | Reference: {$trx->reference_no}");
            }

            DB::commit();

            if (Auth::guard('account')->user()->role_id == 2) {
                return to_route('account.agent-transactions.request')->with('success', 'Client refund submitted successfully (Pending approval)!');
            }
            return to_route('account.client-transactions.index')->with('success', "Refund of {$request->currency} " . number_format($refundAmount, 2) . " processed successfully for {$client->name}!");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Refund failed: ' . $e->getMessage());
        }
    }

    /**
     * Display a listing of the transactions.
     */
    public function index(Request $request)
    {
        $user = Auth::guard('account')->user();
        $userId = $user->id;
        $roleId = $user->role_id;

        $baseQuery = AgentTransaction::whereNotNull('user_id')
            ->whereNull('client_id')
            ->where('pop', 0)
            ->whereIn('account_id', [1, 2])
            ->whereIn('currency', ['PKR', 'USD'])
            ->whereNull('from_account')
            ->where(function ($q) {
                $q->whereNull('transaction_id')
                    ->orWhereHas('parent', function ($parentQuery) {
                        $parentQuery->where('from_account', 3);
                    });
            })
            ->whereNull('munazzam_usd')
            ->whereNull('expense_id')
            ->whereNull('vendor_id')
            ->where(function ($q) {
                $q->where('is_journal', 0)->orWhereNull('is_journal');
            });

        $uniqueAgents = (clone $baseQuery)
            ->with('agent')
            ->select('user_id')
            ->distinct()
            ->get();

        $banks = \App\Models\Bank::select('id', 'name', 'account_no')->orderBy('name')->get();

        $query = (clone $baseQuery)
            ->with(['agent', 'account', 'hajjSeason', 'client', 'bank', 'parent.bank'])
            ->orderBy('transaction_date', 'desc');

        if ($roleId == 2) {
            $query->where('user_id', $userId);
        }

        if ($selectedSeasonId = session('selected_hajj_season_id')) {
            $query->where('hajj_season_id', $selectedSeasonId);
        }

        if ($request->filled('reference_no')) {
            $referenceNo = $request->reference_no;
            $query->where(function ($q) use ($referenceNo) {
                $q->where('reference_no', 'like', '%' . $referenceNo . '%')
                    ->orWhereHas('parent', function ($parentQuery) use ($referenceNo) {
                        $parentQuery->where('reference_no', 'like', '%' . $referenceNo . '%');
                    });
            });
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('transaction_date', [$request->from_date, $request->to_date]);
        }

        if ($request->filled('agent_id')) {
            $query->where('user_id', $request->agent_id);
        }

        if ($request->filled('bank_id')) {
            $bankId = $request->bank_id;
            $query->where(function ($q) use ($bankId) {
                $q->where('bank_id', $bankId)
                    ->orWhere(function ($sub) use ($bankId) {
                        $sub->whereNull('bank_id')
                            ->whereHas('parent', function ($parentQuery) use ($bankId) {
                                $parentQuery->where('bank_id', $bankId);
                            });
                    });
            });
        }

        if ($roleId != 2 && $request->filled('user')) {
            $query->where('user_id', $request->input('user'));
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', '%' . $search . '%')
                    ->orWhere('reason', 'like', '%' . $search . '%')
                    ->orWhereHas('agent', function ($aq) use ($search) {
                        $aq->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $perPage = (int) $request->input('per_page', 50);
        if (!in_array($perPage, [25, 50, 100, 200], true)) {
            $perPage = 50;
        }

        $transactions = $query->paginate($perPage)->withQueryString();

        return view('account.agent_transactions.index', compact('transactions', 'uniqueAgents', 'banks'));
    }

    public function create()
    {
        if (Auth::guard('account')->user()->role_id == 1) {
            // admin
            $agents = AccountUser::where('role_id', 2)->get();
        } else {
            // agent
            $agents = AccountUser::where('id', Auth::guard('account')->id())->get();
        }

        $accounts = Account::whereIn('id', [1, 2])->orderBy('name')->get();
        $seasons = \App\Models\HajjSeason::where('id', session('selected_hajj_season_id'))->get();
        if ($seasons->isEmpty()) {
            $seasons = \App\Models\HajjSeason::where('is_active', true)->get();
        }
        $selectedSeasonId = session('selected_hajj_season_id');
        return view('account.agent_transactions.create', compact('agents', 'accounts', 'seasons', 'selectedSeasonId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'agent_id' => 'nullable|exists:account_users,id',
            'refrence' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('agent_transactions', 'reference_no')->whereNull('deleted_at'),
            ],
            'amount' => 'required|numeric|min:0',
            'roe' => 'required|numeric|min:0',
            'currency' => 'required|in:PKR,USD,SAR',
            'transaction_type' => 'required|in:Credit,Debit',
            'reason' => 'nullable|string|max:1000',
            'tax' => 'nullable|numeric|min:0',
            'remittence_tax' => 'nullable|numeric|min:0',
            'third_tax' => 'nullable|numeric|min:0',
            'client_id' => 'nullable|integer|exists:account_clients,id',
            'hajj_season_id' => 'nullable|integer|exists:hajj_seasons,id',
            'transaction_date' => 'nullable|date',
            'file' => 'nullable|file|mimes:jpg,jpeg,png,webp,jfif,pdf,doc,docx|max:204800',
            'bank_statement' => 'nullable|file|mimes:jpg,jpeg,png,webp,jfif,pdf,doc,docx|max:204800',
            'bank_id' => 'required|integer|exists:banks,id',
            'account_id' => 'required|integer|exists:accounts,id',
        ]);

        DB::beginTransaction();
        try {
            $seasonId = $request->hajj_season_id ?? session('selected_hajj_season_id');
            if (!$seasonId) {
                $activeSeason = \App\Models\HajjSeason::getActiveSeason();
                $seasonId = $activeSeason ? $activeSeason->id : null;
            }

            $agentId = $request->agent_id ?? $request->user_id ?? Auth::guard('account')->id();
            $agent = AccountUser::find($agentId);
            if (!$agent) {
                $agentId = Auth::guard('account')->id();
            }

            $agentTransaction = new AgentTransaction();
            $agentTransaction->user_id = $agentId;
            $agentTransaction->account_id = $request->account_id;
            $agentTransaction->bank_id = $request->bank_id;
            $agentTransaction->currency = $validated['currency'];
            $agentTransaction->tax = $validated['tax'] ?? 0;
            $agentTransaction->amount = $validated['amount'];
            $agentTransaction->reference_no = $validated['refrence'] ?? $request->input('order_id') ?? ('REF-' . strtoupper(uniqid()));
            $agentTransaction->remittance_tax = $validated['remittence_tax'] ?? 0;
            $agentTransaction->third_party = $validated['third_tax'] ?? 0;
            $agentTransaction->transaction_type = $validated['transaction_type'];
            $agentTransaction->transaction_date = $validated['transaction_date'] ?? now()->format('Y-m-d');
            $agentTransaction->reason = $validated['reason'] ?? $request->input('description');
            $agentTransaction->roe = $validated['roe'] ?? 1;
            $agentTransaction->pop = Auth::guard('account')->user()->role_id == 2 ? 1 : 0;
            $agentTransaction->hajj_season_id = $seasonId;

            $targetDir = public_path('assets/agent_transactions');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }

            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
                $fileName = time() . '_' . uniqid() . '.' . $ext;
                $file->move($targetDir, $fileName);
                $agentTransaction->image = $fileName;
            }

            if ($request->hasFile('bank_statement')) {
                $file = $request->file('bank_statement');
                $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
                $fileName = time() . '_' . uniqid() . '.' . $ext;
                $file->move($targetDir, $fileName);
                $agentTransaction->statements = $fileName;
            }

            if ($request->filled('client_id')) {
                $agentTransaction->client_id = $request->client_id;
            }

            $agentTransaction->save();

            if ($request->filled('client_id')) {
                $client = AccountClient::find($request->client_id);
                if ($client) {
                    $depositAmt = (float) str_replace(',', '', $request->input('deposit_amount', $agentTransaction->amount));
                    $balanceAmt = (float) str_replace(',', '', $request->input('balance', 0));
                    $pkgAmt = (float) str_replace(',', '', $request->input('total_package_amount', $client->package_amount ?? 0));

                    \App\Models\AccountClientPayment::create([
                        'account_id'         => $agentTransaction->account_id,
                        'client_id'          => $client->id,
                        'hajj_season_id'     => $seasonId,
                        'application_no'     => $request->input('client_application_no', $client->application_no),
                        'package_amount'     => $pkgAmt,
                        'deposit_amount'     => $depositAmt,
                        'balance'            => $balanceAmt,
                        'balance_percentage' => $request->input('balance_percentage'),
                        'deposit_date'       => $agentTransaction->transaction_date,
                        'cnic'               => $request->input('client_cnic', $client->cnic),
                        'passport_no'        => $request->input('client_passport', $client->passport_no),
                        'order_id'           => $request->input('order_id'),
                        'payment_method'     => $request->input('payment_method'),
                        'payment_plan'       => $request->input('payment_plan'),
                        'pop'                => $agentTransaction->pop,
                        'file'               => $agentTransaction->image,
                    ]);

                    $client->balance = $balanceAmt;
                    if ($request->filled('payment_plan')) {
                        $client->payment_plan = $request->input('payment_plan');
                    }
                    $client->save();
                }
            }

            UserActivityController::log('Create', "Created new agent transaction | Reference: {$agentTransaction->reference_no}, Type: {$agentTransaction->transaction_type}, Amount: {$agentTransaction->amount} {$agentTransaction->currency}, Agent ID: {$agentTransaction->user_id}");

            DB::commit();
            if ($request->filled('client_id')) {
                return to_route('account.client-transactions.index')->with('success', 'Client transaction created successfully!');
            }
            return to_route('account.agent-transactions.index')->with('success', 'Transaction created successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Transaction creation failed: ' . $e->getMessage(), ['exception' => $e]);
            return back()->with('error', 'Failed to create transaction: ' . $e->getMessage());
        }
    }

    public function agentrequest(Request $request)
    {
        $user = Auth::guard('account')->user();
        $userId = $user->id;
        $roleId = $user->role_id;

        $uniqueAgents = AgentTransaction::with('agent')->whereNotNull('user_id')->distinct()->get();

        $transactions = [];

        if ($roleId == 2) {
            $transactions = AgentTransaction::where('user_id', $userId)
                ->whereNotNull('user_id')
                ->where('pop', 1)
                ->whereIn('account_id', [1, 2, 3, 4, 5, 6])
                ->with(['agent', 'account', 'client'])
                ->get();
        } else {
            return 'land';
        }

        return view('account.agent_transactions.view_request', compact('transactions', 'uniqueAgents'));
    }

    public function edit($id)
    {
        $transaction = AgentTransaction::findOrFail($id);

        if ($transaction->client_id) {
            return $this->clientEdit($id);
        }

        if (Auth::guard('account')->user()->role_id == 1) {
            $agents = AccountUser::where('role_id', 2)->get();
        } else {
            $agents = AccountUser::where('id', Auth::guard('account')->id())->get();
        }

        $accounts = Account::whereIn('id', [1, 2])->orderBy('name')->get();
        $seasons = \App\Models\HajjSeason::orderBy('year', 'desc')->get();
        $selectedSeasonId = $transaction->hajj_season_id ?? session('selected_hajj_season_id');

        return view('account.agent_transactions.edit', compact(
            'transaction', 'agents', 'accounts',
            'seasons', 'selectedSeasonId'
        ));
    }

    public function clientEdit($id)
    {
        $transaction = AgentTransaction::with(['agent', 'account', 'hajjSeason', 'client', 'bank'])->findOrFail($id);

        if (Auth::guard('account')->user()->role_id == 1) {
            $agents = AccountUser::where('role_id', 2)->orderBy('name')->get();
        } else {
            $agents = AccountUser::where('id', Auth::guard('account')->id())->get();
        }

        $accounts = Account::whereIn('id', [1, 2])->orderBy('name')->get();
        $banks = \App\Models\Bank::orderBy('name')->get();
        $seasons = HajjSeason::orderBy('year', 'desc')->get();
        $selectedSeasonId = $transaction->hajj_season_id ?? session('selected_hajj_season_id');

        $client = $transaction->client;
        $clientsForAgent = $transaction->user_id
            ? AccountClient::where('agent_id', $transaction->user_id)->orderBy('name')->get()
            : collect();

        $matchedPayment = null;
        $facility = null;
        $otherDeposits = 0;
        $totalPackageAmount = 0;

        if ($client) {
            $clientPayments = AccountClientPayment::where('client_id', $client->id)
                ->whereNull('deleted_at')
                ->where('pop', 0)
                ->orderBy('id', 'asc')
                ->get();

            $clientTrxs = AgentTransaction::where('client_id', $client->id)
                ->where('pop', 0)
                ->orderBy('id', 'asc')
                ->get();

            $trxIndex = $clientTrxs->search(fn($t) => $t->id == $transaction->id);
            if ($transaction->reference_no) {
                $matchedPayment = $clientPayments->firstWhere('order_id', $transaction->reference_no);
            }
            if (!$matchedPayment) {
                $txAmtPkr = $transaction->currency === 'USD' ? (float)$transaction->amount * (float)($transaction->roe ?: 1) : (float)$transaction->amount;
                $txDate = substr((string) $transaction->transaction_date, 0, 10);
                $matchedPayment = $clientPayments->first(function ($p) use ($txDate, $txAmtPkr) {
                    return substr((string) $p->deposit_date, 0, 10) === $txDate && abs((float) $p->deposit_amount - $txAmtPkr) < 1;
                });
            }
            if (!$matchedPayment && $trxIndex !== false) {
                $matchedPayment = $clientPayments->get($trxIndex);
            }

            $facility = AdditionalFacility::where('client_id', $client->id)->first();
            $facilityAmount = (float) ($facility->amount ?? 0);
            $totalPackageAmount = (float) ($client->package_amount ?? 0) + $facilityAmount;

            $totalAllDeposits = (float) $clientPayments->sum('deposit_amount');
            $currentDepositVal = (float) ($matchedPayment->deposit_amount ?? ($transaction->currency === 'USD' ? $transaction->amount * ($transaction->roe ?: 1) : $transaction->amount));
            $otherDeposits = max(0, $totalAllDeposits - $currentDepositVal);
        }

        return view('account.agent_transactions.client_edit', compact(
            'transaction',
            'agents',
            'accounts',
            'banks',
            'seasons',
            'selectedSeasonId',
            'client',
            'clientsForAgent',
            'matchedPayment',
            'facility',
            'otherDeposits',
            'totalPackageAmount'
        ));
    }

    public function clientUpdate(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $transaction = AgentTransaction::findOrFail($id);

            $request->validate([
                'transaction_date' => 'required|date',
                'agent_id' => 'required|exists:account_users,id',
                'client_id' => 'required|exists:account_clients,id',
                'account_id' => 'required|integer|exists:accounts,id',
                'bank_id' => 'nullable|integer|exists:banks,id',
                'currency' => 'required|in:PKR,USD,SAR',
                'amount' => 'required|string',
                'transaction_type' => 'required|in:Debit,Credit',
                'payment_plan' => 'required|string|max:100',
                'order_id' => 'nullable|string|max:255',
                'payment_method' => 'nullable|string|max:100',
                'file' => 'nullable|file|mimes:jpg,jpeg,png,webp,jfif,pdf,doc,docx|max:204800',
            ]);

            $sanitizedAmount = (float) str_replace(',', '', $request->amount);
            $roe = (float) str_replace(',', '', $request->input('roe', $transaction->roe ?? 1));
            if ($roe <= 0) $roe = 1;
            $sanitizedTax = (float) str_replace(',', '', $request->input('tax', 0));
            $sanitizedRemittanceTax = (float) str_replace(',', '', $request->input('remittence_tax', 0));
            $sanitizedThirdTax = (float) str_replace(',', '', $request->input('third_tax', 0));
            $seasonId = $request->hajj_season_id ?? $transaction->hajj_season_id ?? session('selected_hajj_season_id');

            $oldRef = $transaction->reference_no;
            $oldDate = $transaction->transaction_date;
            $oldClientId = $transaction->client_id;

            $transaction->update([
                'user_id' => $request->agent_id,
                'client_id' => $request->client_id,
                'account_id' => $request->account_id,
                'bank_id' => $request->bank_id,
                'hajj_season_id' => $seasonId,
                'transaction_date' => $request->transaction_date,
                'currency' => $request->currency,
                'amount' => $sanitizedAmount,
                'roe' => $roe,
                'tax' => $sanitizedTax,
                'remittance_tax' => $sanitizedRemittanceTax,
                'third_party' => $sanitizedThirdTax,
                'transaction_type' => $request->transaction_type,
                'reference_no' => $request->order_id,
                'reason' => $request->reason,
            ]);

            if ($request->hasFile('file')) {
                $targetDir = public_path('assets/agent_transactions');
                if (!file_exists($targetDir)) {
                    @mkdir($targetDir, 0777, true);
                }
                if ($transaction->image && file_exists($targetDir . '/' . $transaction->image)) {
                    @unlink($targetDir . '/' . $transaction->image);
                }
                $file = $request->file('file');
                $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
                $fileName = time() . '_' . uniqid() . '.' . $ext;
                $file->move($targetDir, $fileName);
                $transaction->image = $fileName;
                $transaction->save();
            }

            // Update linked AccountClientPayment if found
            $clientPayments = AccountClientPayment::where('client_id', $oldClientId ?: $request->client_id)
                ->whereNull('deleted_at')
                ->where('pop', 0)
                ->orderBy('id', 'asc')
                ->get();

            $clientTrxs = AgentTransaction::where('client_id', $oldClientId ?: $request->client_id)
                ->where('pop', 0)
                ->orderBy('id', 'asc')
                ->get();

            $trxIndex = $clientTrxs->search(fn($t) => $t->id == $transaction->id);
            $matchedPayment = null;
            if ($oldRef) {
                $matchedPayment = $clientPayments->firstWhere('order_id', $oldRef);
            }
            if (!$matchedPayment && $oldDate) {
                $oldDateStr = substr((string) $oldDate, 0, 10);
                $matchedPayment = $clientPayments->first(function ($p) use ($oldDateStr) {
                    return substr((string) $p->deposit_date, 0, 10) === $oldDateStr;
                });
            }
            if (!$matchedPayment && $trxIndex !== false) {
                $matchedPayment = $clientPayments->get($trxIndex);
            }

            $depositPkr = (float) ($request->currency === 'USD' ? ($sanitizedAmount * $roe) : $sanitizedAmount);
            $rawBalance = $request->filled('balance') ? $request->input('balance') : ($matchedPayment ? $matchedPayment->getRawOriginal('balance') : 0);
            $rawBalancePct = $request->filled('balance_percentage') ? $request->input('balance_percentage') : ($matchedPayment ? $matchedPayment->getRawOriginal('balance_percentage') : 0);
            $balance = max(0, (float) str_replace([',', '%', ' '], '', (string) ($rawBalance ?? 0)));
            $balancePct = max(0, (float) str_replace([',', '%', ' '], '', (string) ($rawBalancePct ?? 0)));

            $depositFormatted = number_format($depositPkr, 2, '.', '');
            $balanceFormatted = number_format($balance, 2, '.', '');
            $balancePctFormatted = number_format($balancePct, 2, '.', '');

            if ($matchedPayment) {
                DB::table('account_client_payments')
                    ->where('id', $matchedPayment->id)
                    ->update([
                        'client_id' => $request->client_id,
                        'account_id' => $request->account_id,
                        'hajj_season_id' => $seasonId,
                        'payment_plan' => $request->payment_plan,
                        'payment_method' => $request->payment_method,
                        'order_id' => $request->order_id,
                        'deposit_amount' => $depositFormatted,
                        'deposit_date' => $request->transaction_date,
                        'balance' => $balanceFormatted,
                        'balance_percentage' => $balancePctFormatted,
                        'updated_at' => now(),
                    ]);
            } else {
                $clientObj = AccountClient::find($request->client_id);
                AccountClientPayment::create([
                    'client_id' => $request->client_id,
                    'account_id' => $request->account_id,
                    'hajj_season_id' => $seasonId,
                    'payment_plan' => $request->payment_plan,
                    'payment_method' => $request->payment_method,
                    'order_id' => $request->order_id,
                    'package_amount' => number_format((float) ($clientObj->package_amount ?? 0), 2, '.', ''),
                    'deposit_amount' => $depositFormatted,
                    'deposit_date' => $request->transaction_date,
                    'balance' => $balanceFormatted,
                    'balance_percentage' => $balancePctFormatted,
                    'pop' => 0,
                ]);
            }

            $latestClientTxId = AgentTransaction::where('client_id', $request->client_id)
                ->where('pop', 0)
                ->orderBy('transaction_date', 'desc')
                ->orderBy('id', 'desc')
                ->value('id');
            if ($latestClientTxId == $transaction->id) {
                AccountClient::where('id', $request->client_id)->update([
                    'payment_plan' => $request->payment_plan,
                ]);
            }

            UserActivityController::log('Update', "Updated Client Transaction #{$transaction->id} (Ref No: {$transaction->reference_no}) for client ID: {$transaction->client_id}");

            DB::commit();
            return redirect()->route('account.client-transactions.index')->with('success', 'Client transaction updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Client transaction update failed for ID {$id}: {$e->getMessage()}");
            return back()->withInput()->with('error', 'Failed to update client transaction: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $validated = $request->validate([
                'transaction_date' => 'required|date',
                'agent_id' => 'required|exists:account_users,id',
                'account_id' => 'required|integer|exists:accounts,id',
                'currency' => 'required|in:PKR,USD,SAR',
                'amount' => 'required|numeric|min:0',
                'roe' => 'required|numeric|min:0',
                'tax' => 'nullable|numeric|min:0',
                'remittence_tax' => 'nullable|numeric|min:0',
                'third_tax' => 'nullable|numeric|min:0',
                'transaction_type' => 'required|in:Debit,Credit',
                'refrence' => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('agent_transactions', 'reference_no')->ignore($id)->whereNull('deleted_at'),
                ],
                'reason' => 'nullable|string',
                'file' => 'nullable|file|mimes:jpg,jpeg,png,webp,jfif,pdf,doc,docx|max:204800',
                'bank_statement' => 'nullable|file|mimes:jpg,jpeg,png,webp,jfif,pdf,doc,docx|max:204800',
                'bank_id' => 'required|integer|exists:banks,id',
            ]);

            $transaction = AgentTransaction::findOrFail($id);

            $sanitizedAmount = str_replace(',', '', $request->amount);
            $sanitizedTax = str_replace(',', '', $request->tax);
            $sanitizedRemittanceTax = str_replace(',', '', $request->remittence_tax);
            $sanitizedThirdTax = str_replace(',', '', $request->third_tax);

            $seasonId = $request->hajj_season_id ?? $transaction->hajj_season_id ?? session('selected_hajj_season_id');

            $transaction->update([
                'amount' => $sanitizedAmount,
                'remittance_tax' => $sanitizedRemittanceTax ?: 0,
                'third_party' => $sanitizedThirdTax ?: 0,
                'tax' => $sanitizedTax ?: 0,
                'user_id' => $request->agent_id,
                'account_id' => $request->account_id,
                'bank_id' => $request->bank_id,
                'transaction_type' => $request->transaction_type,
                'transaction_date' => $request->transaction_date,
                'hajj_season_id' => $seasonId,
                'reason' => $request->reason,
                'reference_no' => $request->refrence,
                'roe' => $request->roe,
                'currency' => $request->currency,
            ]);

            $targetDir = public_path('assets/agent_transactions');
            if (!file_exists($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }

            if ($request->hasFile('file')) {
                if ($transaction->image && file_exists($targetDir . '/' . $transaction->image)) {
                    @unlink($targetDir . '/' . $transaction->image);
                }
                $file = $request->file('file');
                $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
                $fileName = time() . '_' . uniqid() . '.' . $ext;
                $file->move($targetDir, $fileName);
                $transaction->image = $fileName;
                $transaction->save();
            }

            if ($request->hasFile('bank_statement')) {
                if ($transaction->statements && file_exists($targetDir . '/' . $transaction->statements)) {
                    @unlink($targetDir . '/' . $transaction->statements);
                }
                $file = $request->file('bank_statement');
                $ext = $file->getClientOriginalExtension() ?: $file->extension() ?: 'bin';
                $fileName = time() . '_' . uniqid() . '.' . $ext;
                $file->move($targetDir, $fileName);
                $transaction->statements = $fileName;
                $transaction->save();
            }

            $accountReasons = [
                1 => ['tax' => 'Munazzam (PKR) - Bank Charges', 'remittance' => 'Munazzam (PKR) - Remittence Tax', 'third_party' => 'Munazzam (PKR) - Third Party'],
                2 => ['tax' => 'Munazzam (USD) - Bank Charges', 'remittance' => 'Munazzam (USD) - Remittence Tax', 'third_party' => 'Munazzam (USD) - Third Party'],
                5 => ['tax' => 'Al-Azeem (PKR) - Bank Charges', 'remittance' => 'Al-Azeem (PKR) - Remittance Tax', 'third_party' => 'Al-Azeem (PKR) - Third Party'],
                6 => ['tax' => 'Al-Azeem (USD) - Bank Charges', 'remittance' => 'Al-Azeem (USD) - Remittance Tax', 'third_party' => 'Al-Azeem (USD) - Third Party'],
            ];

            foreach (['tax', 'remittence_tax', 'third_tax'] as $field) {
                $dbField = $field === 'remittence_tax' ? 'remittance_tax' : ($field === 'third_tax' ? 'third_party' : $field);
                $reasonKey = $field === 'remittence_tax' ? 'remittance' : ($field === 'third_tax' ? 'third_party' : 'tax');
                $amount = (float) str_replace(',', '', $request->$field ?: 0);

                $reason = $accountReasons[$request->account_id][$reasonKey] ?? 'Unknown Account - ' . ucfirst($reasonKey);
                $relatedTransaction = AgentTransaction::where('transaction_id', $id)->where('reason', $reason)->first();

                if ($amount > 0) {
                    if ($relatedTransaction) {
                        $relatedTransaction->update([
                            'amount' => $amount,
                            'user_id' => $request->agent_id,
                            'roe' => 1,
                            'transaction_type' => 'Credit',
                            'transaction_date' => $request->transaction_date,
                            'reference_no' => $request->refrence,
                            'currency' => $request->currency,
                            'bank_id' => $request->bank_id,
                        ]);
                    } else {
                        AgentTransaction::create([
                            'amount' => $amount,
                            'user_id' => $request->agent_id,
                            'transaction_id' => $transaction->id,
                            'roe' => 1,
                            'transaction_type' => 'Credit',
                            'reason' => $reason,
                            'transaction_date' => $request->transaction_date,
                            'currency' => $request->currency,
                            'reference_no' => $request->refrence,
                            'account_id' => null,
                            'bank_id' => $request->bank_id,
                        ]);
                    }
                } elseif ($relatedTransaction) {
                    $relatedTransaction->delete();
                }
            }

            UserActivityController::log('Update', "Updated transaction (Ref No: {$transaction->reference_no}) for agent ID: {$transaction->user_id}");

            DB::commit();
            return redirect()->route('account.agent-transactions.index')->with('success', 'Transaction updated successfully!');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Transaction update failed for ID {$id}: {$e->getMessage()}");
            return back()->with('error', 'Transaction update failed! ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $transaction = AgentTransaction::findOrFail($id);

            AgentTransaction::where('transaction_id', $transaction->id)->delete();

            if ($transaction->client_id) {
                $amountInPKR = $transaction->currency === 'USD' ? ($transaction->amount * $transaction->roe) : $transaction->amount;

                // Delete ONLY the single specific matching client payment record
                $payment = AccountClientPayment::where('client_id', $transaction->client_id)
                    ->where(function ($q) use ($transaction, $amountInPKR) {
                        $q->where('deposit_amount', $transaction->amount)
                          ->orWhere('deposit_amount', $amountInPKR)
                          ->orWhere('deposit_amount', abs($transaction->amount));
                    })
                    ->whereBetween('created_at', [
                        $transaction->created_at->copy()->subMinutes(15),
                        $transaction->created_at->copy()->addMinutes(15)
                    ])
                    ->first();

                if (!$payment) {
                    $payment = AccountClientPayment::where('client_id', $transaction->client_id)
                        ->whereDate('deposit_date', $transaction->transaction_date)
                        ->latest()
                        ->first();
                }

                if ($payment) {
                    $payment->delete();
                }
            }

            $transaction->delete();

            UserActivityController::log('Delete', 'Deleted agent transaction #' . $transaction->id . ' and related client payments (smart match).');

            DB::commit();

            return redirect()->route('account.agent-transactions.index')->with('success', 'Transaction & related client payments deleted successfully!');
        } catch (\Throwable $th) {
            DB::rollback();
            Log::error('Transaction deletion failed: ' . $th->getMessage(), ['exception' => $th]);

            UserActivityController::log('Error', 'Failed to delete agent transaction: ' . $id . ' | ' . $th->getMessage());

            return back()->with('error', 'An error occurred while deleting the transaction: ' . $th->getMessage());
        }
    }
    public function trash()
    {
        $trashedTransactions = AgentTransaction::onlyTrashed()->with('agent', 'account')->latest()->get();
        return view('account.agent_transactions.trash', compact('trashedTransactions'));
    }

    //  public function restore($id)
    // {
    //     $transaction = AgentTransaction::onlyTrashed()->findOrFail($id);
    //     $transaction->restore();

    //     return redirect()->route('account.agent-transactions.index')->with('success', 'Transaction restored successfully.');
    // }

    public function restore($id)
    {
        try {
            DB::beginTransaction();

            $transaction = AgentTransaction::onlyTrashed()->findOrFail($id);

            AgentTransaction::onlyTrashed()->where('transaction_id', $transaction->id)->restore();

            $transaction->restore();

            if ($transaction->client_id) {
                $amountInPKR = $transaction->currency === 'USD' ? ($transaction->amount * $transaction->roe) : $transaction->amount;

                $payment = AccountClientPayment::onlyTrashed()
                    ->where('client_id', $transaction->client_id)
                    ->where(function ($q) use ($transaction, $amountInPKR) {
                        $q->where('deposit_amount', $transaction->amount)
                          ->orWhere('deposit_amount', $amountInPKR)
                          ->orWhere('deposit_amount', abs($transaction->amount));
                    })
                    ->whereBetween('created_at', [
                        $transaction->created_at->copy()->subMinutes(15),
                        $transaction->created_at->copy()->addMinutes(15)
                    ])
                    ->first();

                if (!$payment) {
                    $payment = AccountClientPayment::onlyTrashed()
                        ->where('client_id', $transaction->client_id)
                        ->whereDate('deposit_date', $transaction->transaction_date)
                        ->latest()
                        ->first();
                }

                if ($payment) {
                    $payment->restore();
                }
            }

            // Activity log
            UserActivityController::log('Restore', 'Restored agent transaction #' . $transaction->id . ' and its related client payment.');

            DB::commit();

            return redirect()->route('agent-transactions.trash')->with('success', 'Transaction restored successfully');
        } catch (\Throwable $th) {
            DB::rollback();

            Log::error('Transaction restore failed: ' . $th->getMessage(), ['exception' => $th]);

            return back()->with('error', 'An error occurred while restoring the transaction: ' . $th->getMessage());
        }
    }

    public function agentTransactions(Request $request)
    {
        $userId = $request->input('user');
        if (is_array($userId)) {
            $userId = $userId[0] ?? 0;
        }
        $userId = (int) $userId;

        if (Auth::guard('account')->user()->role_id == 2) {
            $userId = Auth::guard('account')->id();
        }

        $account_id = $request->input('account_id', 1);
        $bank_id = $request->input('bank_id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $seasonId = $request->input('hajj_season_id') ?? session('selected_hajj_season_id');
        $selectedSeason = $seasonId ? HajjSeason::find($seasonId) : HajjSeason::getActiveSeason();

        $transactionsQuery = AgentTransaction::where('account_id', $account_id)
            ->whereNull('from_account')
            ->where('pop', 0)
            ->with(['agent', 'account', 'relatedTransactions', 'hajjSeason', 'bank'])
            ->orderBy('transaction_date', 'asc');

        if ($bank_id) {
            $transactionsQuery->where('bank_id', $bank_id);
        }

        if ($userId != 0) {
            $transactionsQuery->where('user_id', $userId);
        }

        if ($selectedSeason) {
            $transactionsQuery->where(function($q) use ($selectedSeason) {
                $q->where('hajj_season_id', $selectedSeason->id)
                  ->orWhere(function($sub) use ($selectedSeason) {
                      $sub->whereNull('hajj_season_id')
                          ->whereYear('transaction_date', $selectedSeason->year);
                  });
            });
        }

        if ($startDate && $endDate) {
            $transactionsQuery->whereBetween('transaction_date', [$startDate, $endDate]);
        } elseif ($startDate) {
            $transactionsQuery->whereDate('transaction_date', '>=', $startDate);
        } elseif ($endDate) {
            $transactionsQuery->whereDate('transaction_date', '<=', $endDate);
        }

        $transactions = $transactionsQuery->get();


        // Calculate Opening Balance from prior seasons
        $openBalance = 0;

        $openBalanceQuery = AgentTransaction::where('account_id', $account_id)
            ->whereNull('from_account')
            ->where('pop', 0)
            ->with('relatedTransactions');

        if ($bank_id) {
            $openBalanceQuery->where('bank_id', $bank_id);
        }

        if ($userId != 0) {
            $openBalanceQuery->where('user_id', $userId);
        }

        if ($selectedSeason) {
            $openBalanceQuery->where(function($q) use ($selectedSeason) {
                $q->whereHas('hajjSeason', function($s) use ($selectedSeason) {
                    $s->where('year', '<', $selectedSeason->year);
                })->orWhere(function($sub) use ($selectedSeason) {
                    $sub->whereNull('hajj_season_id')
                        ->where(DB::raw('year(transaction_date)'), '<', $selectedSeason->year);
                });
            });
        } elseif ($startDate) {
            $openBalanceQuery->where('transaction_date', '<', $startDate);
        }

        $openBalanceTransactions = $openBalanceQuery->get();
        foreach ($openBalanceTransactions as $transaction) {
            $roe = ($transaction->roe > 0) ? (float)$transaction->roe : 1.0;
            if (in_array($transaction->account_id, [2, 6])) {
                if ($transaction->currency == 'PKR') {
                    $adjustedAmount = $transaction->amount / $roe;
                } else {
                    $adjustedAmount = $transaction->amount;
                }
            } else {
                $adjustedAmount = $transaction->amount * $roe;
            }

            if ($transaction->transaction_type == 'Debit') {
                $openBalance += $adjustedAmount;
            } else {
                $openBalance -= $adjustedAmount;
            }

            foreach ($transaction->relatedTransactions as $r) {
                if ($r->account_id == $account_id || empty($r->account_id)) {
                    $rRoe = ($r->roe > 0) ? (float)$r->roe : 1.0;
                    if (in_array($account_id, [2, 6])) {
                        $rAmt = $r->amount;
                    } else {
                        $rAmt = $r->amount * $rRoe;
                    }
                    $openBalance += ($r->transaction_type == 'Debit') ? $rAmt : -$rAmt;
                }
            }
        }

        $accountCurrencycf = in_array($account_id, [1, 5]) ? 'PKR' : (in_array($account_id, [2, 6]) ? 'USD' : 'Unknown');

        $totalCreditTransactions = $transactions->where('transaction_type', 'Credit')->count();
        $totalDebitTransactions  = $transactions->where('transaction_type', 'Debit')->count();
        $totalCreditAmount = 0;
        $totalDebitAmount = 0;

        foreach ($transactions as $transaction) {
            $roe = ($transaction->roe > 0) ? (float)$transaction->roe : 1.0;
            if (in_array($transaction->account_id, [2, 6])) {
                if ($transaction->currency == 'PKR') {
                    $amount = $transaction->amount / $roe;
                } else {
                    $amount = $transaction->amount * $roe;
                }
            } else {
                $amount = $transaction->amount * $roe;
            }

            if ($transaction->transaction_type == 'Credit') {
                $totalCreditAmount += $amount;
            } else {
                $totalDebitAmount += $amount;
            }

            // Also count related transactions (as done in the table)
            foreach ($transaction->relatedTransactions as $relatedTransaction) {
                $relRoe = ($relatedTransaction->roe > 0) ? (float) $relatedTransaction->roe : 1.0;
                $relAmount = $relatedTransaction->amount * $relRoe;
                if ($relatedTransaction->transaction_type == 'Credit') {
                    $totalCreditAmount += $relAmount;
                } elseif ($relatedTransaction->transaction_type == 'Debit') {
                    $totalDebitAmount += $relAmount;
                }
            }
        }

        $closingBalance = $openBalance + $totalDebitAmount - $totalCreditAmount;


        if ($userId == 0) {
            $agentName = 'All Agents';
            $accountNo = 'All Accounts';
        } else {
            $agentObj = AccountUser::find($userId) ?? \App\Models\Agent::find($userId);
            $agentName = $agentObj ? $agentObj->name : ($transactions->isNotEmpty() && $transactions->first()->agent ? $transactions->first()->agent->name : 'N/A');
            $accountNo = $agentObj ? ($agentObj->account_no ?? 'N/A') : ($transactions->isNotEmpty() && $transactions->first()->agent ? $transactions->first()->agent->account_no : 'N/A');
        }

        $accountCurrency = $transactions->isNotEmpty() && $transactions->first()->account ? $transactions->first()->account->currency : 'N/A';

        // Fetch agent name for account ID 3 and 4
        $fromAccounts = [];
        if ($account_id == 3) {
            $accountCondition = function($q) {
                $q->where('from_account', 3)
                  ->orWhere(function($sub) {
                      $sub->where('account_id', 3)->whereNull('from_account');
                  });
            };

            $openBalanceQuery = AgentTransaction::where($accountCondition)
                ->where('pop', 0)
                ->with('relatedTransactions');

            if ($bank_id) {
                $openBalanceQuery->where('bank_id', $bank_id);
            }

            if ($userId != 0) {
                $openBalanceQuery->where('user_id', $userId);
            }

            if ($startDate) {
                $openBalanceQuery->where('transaction_date', '<', $startDate);
            } elseif ($selectedSeason) {
                $openBalanceQuery->where(function($q) use ($selectedSeason) {
                    $q->whereHas('hajjSeason', function($s) use ($selectedSeason) {
                        $s->where('year', '<', $selectedSeason->year);
                    })->orWhere(function($sub) use ($selectedSeason) {
                        $sub->whereNull('hajj_season_id')
                            ->where(DB::raw('year(transaction_date)'), '<', $selectedSeason->year);
                    });
                });
            }

            $priorTransactions = $openBalanceQuery->get();
            $priorIds = $priorTransactions->pluck('id')->flip();
            $balance_cf = 0;
            foreach ($priorTransactions as $tx) {
                if ($tx->transaction_type == 'Debit') {
                    $balance_cf += $tx->amount;
                } elseif ($tx->transaction_type == 'Credit') {
                    $balance_cf -= $tx->amount;
                }
                if ((int) $tx->account_id === 4) {
                    foreach ($tx->relatedTransactions as $relatedTx) {
                        if ($priorIds->has($relatedTx->id)) {
                            continue;
                        }
                        if ($relatedTx->transaction_type == 'Debit') {
                            $balance_cf += $relatedTx->amount;
                        } elseif ($relatedTx->transaction_type == 'Credit') {
                            $balance_cf -= $relatedTx->amount;
                        }
                    }
                }
            }

            $fromAccountsQuery = AgentTransaction::where($accountCondition)
                ->where('pop', 0)
                ->with(['agent', 'hajjSeason', 'relatedTransactions', 'bank'])
                ->orderBy('transaction_date', 'asc');

            if ($bank_id) {
                $fromAccountsQuery->where('bank_id', $bank_id);
            }

            if ($userId != 0) {
                $fromAccountsQuery->where('user_id', $userId);
            }

            if ($startDate && $endDate) {
                $fromAccountsQuery->whereBetween('transaction_date', [$startDate, $endDate]);
            } elseif ($startDate) {
                $fromAccountsQuery->whereDate('transaction_date', '>=', $startDate);
            } elseif ($endDate) {
                $fromAccountsQuery->whereDate('transaction_date', '<=', $endDate);
            } elseif ($selectedSeason) {
                $fromAccountsQuery->where(function($q) use ($selectedSeason) {
                    $q->where('hajj_season_id', $selectedSeason->id)
                      ->orWhere(function($sub) use ($selectedSeason) {
                          $sub->whereNull('hajj_season_id')
                              ->where(DB::raw('year(transaction_date)'), $selectedSeason->year);
                      });
                });
            }

            $fromAccounts = $fromAccountsQuery->get();

            if ($userId == 0) {
                $agentName = 'All Agents';
                $accountNo = 'All Accounts';
            } else {
                $agentObj = AccountUser::find($userId) ?? \App\Models\Agent::find($userId);
                $agentName = $agentObj ? $agentObj->name : ($fromAccounts->isNotEmpty() && $fromAccounts->first()->agent ? $fromAccounts->first()->agent->name : 'N/A');
                $accountNo = $agentObj ? ($agentObj->account_no ?? 'N/A') : ($fromAccounts->isNotEmpty() && $fromAccounts->first()->agent ? $fromAccounts->first()->agent->account_no : 'N/A');
            }

            $totalCreditTransactions = 0;
            $totalDebitTransactions = 0;
            $totalCreditAmount = 0;
            $totalDebitAmount = 0;
            $runningBal = $balance_cf;

            $mainOpapIds = $fromAccounts->pluck('id')->flip();

            foreach ($fromAccounts as $transaction) {
                if ($transaction->transaction_type == 'Debit') {
                    $runningBal += $transaction->amount;
                    $totalDebitAmount += $transaction->amount;
                    $totalDebitTransactions++;
                } elseif ($transaction->transaction_type == 'Credit') {
                    $runningBal -= $transaction->amount;
                    $totalCreditAmount += $transaction->amount;
                    $totalCreditTransactions++;
                }
                if ((int) $transaction->account_id === 4) {
                    foreach ($transaction->relatedTransactions as $relatedTx) {
                        if ($mainOpapIds->has($relatedTx->id)) {
                            continue;
                        }
                        if ($relatedTx->transaction_type == 'Debit') {
                            $runningBal += $relatedTx->amount;
                            $totalDebitAmount += $relatedTx->amount;
                            $totalDebitTransactions++;
                        } elseif ($relatedTx->transaction_type == 'Credit') {
                            $runningBal -= $relatedTx->amount;
                            $totalCreditAmount += $relatedTx->amount;
                            $totalCreditTransactions++;
                        }
                    }
                }
            }
            $closingBalance = $runningBal;
            $openBalance = $balance_cf;
        }
        if ($account_id == 4) {
            $accountCondition = function($q) {
                $q->where('from_account', 4)
                  ->orWhere(function($sub) {
                      $sub->where('account_id', 4)->whereNull('from_account')->whereNull('transaction_id');
                  });
            };

            $openBalanceQuery = AgentTransaction::where($accountCondition)
                ->where('pop', 0)
                ->with('relatedTransactions');

            if ($bank_id) {
                $openBalanceQuery->where('bank_id', $bank_id);
            }

            if ($userId != 0) {
                $openBalanceQuery->where('user_id', $userId);
            }

            if ($startDate) {
                $openBalanceQuery->where('transaction_date', '<', $startDate);
            } elseif ($selectedSeason) {
                $openBalanceQuery->where(function($q) use ($selectedSeason) {
                    $q->whereHas('hajjSeason', function($s) use ($selectedSeason) {
                        $s->where('year', '<', $selectedSeason->year);
                    })->orWhere(function($sub) use ($selectedSeason) {
                        $sub->whereNull('hajj_season_id')
                            ->where(DB::raw('year(transaction_date)'), '<', $selectedSeason->year);
                    });
                });
            }

            $priorTransactions = $openBalanceQuery->get();
            $balance_cfs = 0;
            foreach ($priorTransactions as $tx) {
                if ($tx->transaction_type == 'Debit') {
                    $balance_cfs += $tx->amount;
                } elseif ($tx->transaction_type == 'Credit') {
                    $balance_cfs -= $tx->amount;
                }
            }

            $fromAccountsQuery = AgentTransaction::where($accountCondition)
                ->where('pop', 0)
                ->with(['agent', 'hajjSeason', 'relatedTransactions', 'bank'])
                ->orderBy('transaction_date', 'asc');

            if ($bank_id) {
                $fromAccountsQuery->where('bank_id', $bank_id);
            }

            if ($userId != 0) {
                $fromAccountsQuery->where('user_id', $userId);
            }

            if ($startDate && $endDate) {
                $fromAccountsQuery->whereBetween('transaction_date', [$startDate, $endDate]);
            } elseif ($startDate) {
                $fromAccountsQuery->whereDate('transaction_date', '>=', $startDate);
            } elseif ($endDate) {
                $fromAccountsQuery->whereDate('transaction_date', '<=', $endDate);
            } elseif ($selectedSeason) {
                $fromAccountsQuery->where(function($q) use ($selectedSeason) {
                    $q->where('hajj_season_id', $selectedSeason->id)
                      ->orWhere(function($sub) use ($selectedSeason) {
                          $sub->whereNull('hajj_season_id')
                              ->where(DB::raw('year(transaction_date)'), $selectedSeason->year);
                      });
                });
            }

            $fromAccounts = $fromAccountsQuery->get();

            if ($userId == 0) {
                $agentName = 'All Agents';
                $accountNo = 'All Accounts';
            } else {
                $agentObj = AccountUser::find($userId) ?? \App\Models\Agent::find($userId);
                $agentName = $agentObj ? $agentObj->name : ($fromAccounts->isNotEmpty() && $fromAccounts->first()->agent ? $fromAccounts->first()->agent->name : 'N/A');
                $accountNo = $agentObj ? ($agentObj->account_no ?? 'N/A') : ($fromAccounts->isNotEmpty() && $fromAccounts->first()->agent ? $fromAccounts->first()->agent->account_no : 'N/A');
            }

            $totalCreditTransactions = 0;
            $totalDebitTransactions = 0;
            $totalCreditAmount = 0;
            $totalDebitAmount = 0;
            $runningBal = $balance_cfs;

            foreach ($fromAccounts as $transaction) {
                if ($transaction->transaction_type == 'Debit') {
                    $runningBal += $transaction->amount;
                    $totalDebitAmount += $transaction->amount;
                    $totalDebitTransactions++;
                } elseif ($transaction->transaction_type == 'Credit') {
                    $runningBal -= $transaction->amount;
                    $totalCreditAmount += $transaction->amount;
                    $totalCreditTransactions++;
                }
            }
            $closingBalance = $runningBal;
            $openBalance = $balance_cfs;
        }
        if ($account_id == 3) {
            return view('account.agent_transactions.view_opap', compact('transactions', 'startDate', 'endDate', 'agentName', 'accountNo', 'openBalance', 'accountCurrency', 'account_id', 'fromAccounts', 'balance_cf', 'totalCreditTransactions', 'totalDebitTransactions', 'totalCreditAmount', 'totalDebitAmount', 'closingBalance'));
        } elseif ($account_id == 4) {
            return view('account.agent_transactions.view_wallet', compact('transactions', 'startDate', 'endDate', 'agentName', 'accountNo', 'openBalance', 'accountCurrency', 'account_id', 'fromAccounts', 'balance_cfs', 'totalCreditTransactions', 'totalDebitTransactions', 'totalCreditAmount', 'totalDebitAmount', 'closingBalance'));
        } else {
            return view('account.agent_transactions.view_transaction', compact('transactions', 'startDate', 'endDate', 'agentName', 'accountNo', 'openBalance', 'accountCurrency', 'account_id', 'accountCurrencycf','totalCreditTransactions','totalDebitTransactions','totalCreditAmount','totalDebitAmount','closingBalance'));
        }
    }


    public function getClientDetails($clientId)
    {
        $client = AccountClient::find($clientId);
        if (!$client) {
            return response()->json(['error' => 'Client not found'], 404);
        }

        $payments = \App\Models\AccountClientPayment::where('client_id', $clientId)
            ->whereNull('deleted_at')
            ->where('pop', 0)
            ->orderBy('id', 'desc')
            ->get();
        $clientPayment = $payments->first();

        $debitTxs = AgentTransaction::where('client_id', $clientId)
            ->whereNull('deleted_at')
            ->where('pop', 0)
            ->where('transaction_type', 'Debit')
            ->get();

        $creditRefundTxs = AgentTransaction::where('client_id', $clientId)
            ->whereNull('deleted_at')
            ->where('pop', 0)
            ->where('transaction_type', 'Credit')
            ->where('is_refunded', 1)
            ->get();

        $debitPaid = (float) $debitTxs->sum(function ($t) {
            return $t->currency === 'USD' ? ((float) $t->amount * (float) ($t->roe ?: 1)) : (float) $t->amount;
        });
        $refundedAmount = (float) $creditRefundTxs->sum(function ($t) {
            return $t->currency === 'USD' ? ((float) $t->amount * (float) ($t->roe ?: 1)) : (float) $t->amount;
        });

        $totalDeposits = $debitTxs->isNotEmpty()
            ? max(0, $debitPaid - $refundedAmount)
            : (float) $payments->sum('deposit_amount');

        $facility = \App\Models\AdditionalFacility::where('client_id', $clientId)
            ->orderByDesc('id')
            ->first();
        $facilityAmount = $facility ? (float) $facility->amount : 0.0;
        $facilityTitle = $facility ? ($facility->title ?? '') : '';

        $packageAmount = (float) ($client->package_amount ?? 0);
        $totalPackageAmount = $packageAmount + $facilityAmount;
        $remainingBalance = max(0, $totalPackageAmount - $totalDeposits);
        $isFullyPaid = $totalPackageAmount > 0 && $remainingBalance <= 0;

        $existingPlans = $payments
            ->pluck('payment_plan')
            ->filter()
            ->map(fn($p) => strtolower(trim($p)))
            ->unique()
            ->values()
            ->toArray();

        $data = [
            'cnic' => $client->cnic ?? '',
            'hgomis_app_no' => $client->hgomis_app_no ?? '',
            'passport_no' => $client->passport_no ?? '',
            'package_amount' => $packageAmount,
            'facility_amount' => $facilityAmount,
            'facility_title' => $facilityTitle,
            'total_package_amount' => $totalPackageAmount,
            'total_deposits' => round($totalDeposits, 2),
            'balance' => number_format($remainingBalance, 2, '.', ''),
            'is_fully_paid' => $isFullyPaid,
            'existing_plans' => $existingPlans,
            'application_no' => $client->application_no ?? '',
            'receipt_no' => $clientPayment->receipt_no ?? $client->receipt_no ?? '',
            'order_id' => $clientPayment->order_id ?? '',
            'id_card' => $clientPayment->id_card ?? '',
            'psid' => $clientPayment->psid ?? '',
            'payment_method' => $clientPayment->payment_method ?? '',
            'payment_plan' => $clientPayment->payment_plan ?? $client->payment_plan ?? '',
            'gender' => $client->gender ?? '',
            'city' => $client->city ?? '',
            'province' => $client->province ?? '',
            'nationality' => $client->nationality ?? '',
            'phone_number' => $client->phone_number ?? '',
            'whatsapp_number' => $client->whatsapp_number ?? '',
            'package_category' => $client->package_category ?? '',
            'package_duration' => $client->package_duration ?? '',
            'package_days' => $client->package_days ?? '',
            'package_name' => $client->package_name ?? '',
            'departure_from' => $client->departure_from ?? '',
            'arrival_from' => $client->arrival_from ?? '',
            'client_remarks' => $client->remarks ?? '',
        ];

        return response()->json($data);
    }


    public function getAgentBalance($userId, $accountId)
    {
        try {
            $selectedSeasonId = session('selected_hajj_season_id');
            $selectedSeason = $selectedSeasonId ? HajjSeason::find($selectedSeasonId) : HajjSeason::getActiveSeason();

            if ($accountId == 3 || $accountId == 4) {
                $accountCondition = function($q) use ($accountId) {
                    $q->where('from_account', $accountId)
                      ->orWhere(function($sub) use ($accountId) {
                          $sub->where('account_id', $accountId)->whereNull('from_account');
                      });
                };

                $openBalanceQuery = AgentTransaction::where($accountCondition)
                    ->where('pop', 0)
                    ->where('user_id', $userId);

                if ($selectedSeason) {
                    $openBalanceQuery->where(function($q) use ($selectedSeason) {
                        $q->whereHas('hajjSeason', function($s) use ($selectedSeason) {
                            $s->where('year', '<', $selectedSeason->year);
                        })->orWhere(function($sub) use ($selectedSeason) {
                            $sub->whereNull('hajj_season_id')
                                ->where(DB::raw('year(transaction_date)'), '<', $selectedSeason->year);
                        });
                    });
                }

                $openBalance = 0;
                foreach ($openBalanceQuery->get() as $tx) {
                    $openBalance += ($tx->transaction_type == 'Debit') ? $tx->amount : -$tx->amount;
                }

                $txQuery = AgentTransaction::where($accountCondition)
                    ->where('pop', 0)
                    ->where('user_id', $userId);

                if ($selectedSeason) {
                    $txQuery->where(function($q) use ($selectedSeason) {
                        $q->where('hajj_season_id', $selectedSeason->id)
                          ->orWhere(function($sub) use ($selectedSeason) {
                              $sub->whereNull('hajj_season_id')
                                  ->whereYear('transaction_date', $selectedSeason->year);
                          });
                    });
                }

                $totalDebit = 0;
                $totalCredit = 0;

                foreach ($txQuery->get() as $tx) {
                    if ($tx->transaction_type == 'Debit') {
                        $totalDebit += $tx->amount;
                    } else {
                        $totalCredit += $tx->amount;
                    }
                }

                $closingBalance = $openBalance + $totalDebit - $totalCredit;

                return response()->json([
                    'status' => 'success',
                    'data' => [
                        'open_balance' => round($openBalance, 2),
                        'total_credit' => round($totalCredit, 2),
                        'total_debit' => round($totalDebit, 2),
                        'balance' => round($closingBalance, 2),
                    ],
                ], 200);
            }

            // 1. Opening balance from prior seasons
            $openBalanceQuery = AgentTransaction::where('account_id', $accountId)
                ->where('pop', 0)
                ->with('relatedTransactions')
                ->where('user_id', $userId);

            if ($accountId == 1 || $accountId == 2) {
                $openBalanceQuery->whereNull('from_account');
            }

            if ($selectedSeason) {
                $openBalanceQuery->where(function($q) use ($selectedSeason) {
                    $q->whereHas('hajjSeason', function($s) use ($selectedSeason) {
                        $s->where('year', '<', $selectedSeason->year);
                    })->orWhere(function($sub) use ($selectedSeason) {
                        $sub->whereNull('hajj_season_id')
                            ->where(DB::raw('year(transaction_date)'), '<', $selectedSeason->year);
                    });
                });
            }

            $openBalance = 0;
            foreach ($openBalanceQuery->get() as $tx) {
                $roe = ($tx->roe > 0) ? (float)$tx->roe : 1.0;
                if (in_array($accountId, [2, 6])) {
                    $adj = ($tx->currency == 'PKR') ? ($tx->amount / $roe) : (float)$tx->amount;
                } else {
                    $adj = $tx->amount * $roe;
                }
                $openBalance += ($tx->transaction_type == 'Debit') ? $adj : -$adj;

                foreach ($tx->relatedTransactions as $r) {
                    if ($r->account_id == $accountId || empty($r->account_id)) {
                        $rRoe = ($r->roe > 0) ? (float)$r->roe : 1.0;
                        $rAmt = in_array($accountId, [2, 6]) ? (float)$r->amount : ($r->amount * $rRoe);
                        $openBalance += ($r->transaction_type == 'Debit') ? $rAmt : -$rAmt;
                    }
                }
            }

            // 2. Current season transactions
            $txQuery = AgentTransaction::where('account_id', $accountId)
                ->where('pop', 0)
                ->with('relatedTransactions')
                ->where('user_id', $userId);

            if ($accountId == 1 || $accountId == 2) {
                $txQuery->whereNull('from_account');
            }

            if ($selectedSeason) {
                $txQuery->where(function($q) use ($selectedSeason) {
                    $q->where('hajj_season_id', $selectedSeason->id)
                      ->orWhere(function($sub) use ($selectedSeason) {
                          $sub->whereNull('hajj_season_id')
                              ->whereYear('transaction_date', $selectedSeason->year);
                      });
                });
            }

            $totalDebit = 0;
            $totalCredit = 0;

            foreach ($txQuery->get() as $tx) {
                $roe = ($tx->roe > 0) ? (float)$tx->roe : 1.0;
                if (in_array($accountId, [2, 6])) {
                    $adj = ($tx->currency == 'PKR') ? ($tx->amount / $roe) : (float)$tx->amount;
                } else {
                    $adj = $tx->amount * $roe;
                }
                if ($tx->transaction_type == 'Debit') {
                    $totalDebit += $adj;
                } else {
                    $totalCredit += $adj;
                }

                foreach ($tx->relatedTransactions as $r) {
                    if ($r->account_id == $accountId || empty($r->account_id)) {
                        $rRoe = ($r->roe > 0) ? (float)$r->roe : 1.0;
                        $rAmt = in_array($accountId, [2, 6]) ? (float)$r->amount : ($r->amount * $rRoe);
                        if ($r->transaction_type == 'Debit') {
                            $totalDebit += $rAmt;
                        } else {
                            $totalCredit += $rAmt;
                        }
                    }
                }
            }

            $closingBalance = $openBalance + $totalDebit - $totalCredit;

            return response()->json([
                'status' => 'success',
                'data' => [
                    'open_balance' => round($openBalance, 2),
                    'total_credit' => round($totalCredit, 2),
                    'total_debit' => round($totalDebit, 2),
                    'balance' => round($closingBalance, 2),
                ],
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Error in getAgentBalance: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Something went wrong while fetching the balance: ' . $e->getMessage(),
            ], 500);
        }
    }

  public function detail($id)
    {
        $transaction = AgentTransaction::with(['agent', 'account', 'bank', 'hajjSeason', 'client'])->findOrFail($id);

        $transactions = collect();
        if ($transaction->reference_no || $transaction->transaction_id) {
            $transactions = AgentTransaction::with(['agent', 'account', 'bank', 'hajjSeason', 'client'])
                ->where(function ($query) use ($transaction) {
                    if ($transaction->reference_no) {
                        $query->where('reference_no', $transaction->reference_no);
                    }
                    if ($transaction->transaction_id) {
                        $query->orWhere('id', $transaction->transaction_id)
                              ->orWhere('transaction_id', $transaction->transaction_id)
                              ->orWhere('transaction_id', $transaction->id);
                    }
                })
                ->where('id', '!=', $transaction->id)
                ->get();
        }

        return view('account.agent_transactions.show', compact('transaction', 'transactions'));
    }



    }
