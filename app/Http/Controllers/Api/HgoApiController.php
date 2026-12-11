<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AccountUser;
use App\Models\AgentTransaction;
use App\Models\AccountClient;
use App\Models\AccountClientPayment;
use App\Models\HajjSeason;
use App\Models\HgoHotelRequest;
use App\Models\HgoTransportRequest;
use App\Models\HgoFoodRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class HgoApiController extends Controller
{
    /**
     * Authenticate HGO and return API Token.
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $email = strtolower(trim($request->input('email')));
        $password = $request->input('password');

        $user = AccountUser::where(DB::raw('LOWER(email)'), $email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'The provided credentials do not match our records.'
            ], 401);
        }

        $isValid = Hash::check($password, $user->password);

        if (!$isValid) {
            return response()->json([
                'success' => false,
                'message' => 'The provided password is incorrect.'
            ], 401);
        }

        if (isset($user->status) && (int)$user->status === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Your account has been deactivated. Please contact the administrator.'
            ], 403);
        }

        // Keep password hash updated if matched fallback
        if (!Hash::check($password, $user->password)) {
            $user->password = Hash::make($password);
            $user->save();
        }

        // Generate encrypted Token (valid for 60 days)
        $tokenPayload = [
            'user_id'    => $user->id,
            'role_id'    => $user->role_id,
            'email'      => $user->email,
            'created_at' => time(),
            'expires_at' => time() + (60 * 24 * 60 * 60), // 60 days
        ];
        $token = Crypt::encryptString(json_encode($tokenPayload));

        // Get Active Season
        $activeSeason = HajjSeason::getActiveSeason();

        return response()->json([
            'success'     => true,
            'message'     => 'Login successful',
            'token'       => $token,
            'token_type'  => 'Bearer',
            'expires_in'  => 60 * 24 * 60 * 60,
            'user'        => [
                'id'              => $user->id,
                'name'            => $user->name,
                'email'           => $user->email,
                'account_no'      => $user->account_no,
                'quota'           => (int)($user->quota ?? 0),
                'mora_percentage' => (float)($user->mora_percentage ?? 5.0),
                'role_id'         => (int)$user->role_id,
                'status'          => (int)$user->status,
            ],
            'active_season' => $activeSeason ? [
                'id'        => $activeSeason->id,
                'name'      => $activeSeason->name,
                'year'      => $activeSeason->year,
                'is_active' => (int)$activeSeason->is_active,
            ] : null,
        ]);
    }

    /**
     * Get authenticated HGO profile.
     */
    public function profile(Request $request)
    {
        $user = Auth::guard('account')->user() ?: $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        $activeSeason = HajjSeason::getActiveSeason();

        return response()->json([
            'success' => true,
            'user'    => [
                'id'              => $user->id,
                'name'            => $user->name,
                'email'           => $user->email,
                'account_no'      => $user->account_no,
                'quota'           => (int)($user->quota ?? 0),
                'mora_percentage' => (float)($user->mora_percentage ?? 5.0),
                'role_id'         => (int)$user->role_id,
                'status'          => (int)$user->status,
                'created_at'      => $user->created_at ? $user->created_at->toIso8601String() : null,
            ],
            'active_season' => $activeSeason ? [
                'id'        => $activeSeason->id,
                'name'      => $activeSeason->name,
                'year'      => $activeSeason->year,
            ] : null,
        ]);
    }

    /**
     * Change HGO account password.
     */
    public function changePassword(Request $request)
    {
        $user = Auth::guard('account')->user() ?: $request->user();

        $validator = Validator::make($request->all(), [
            'current_password'          => 'required|string',
            'new_password'              => 'required|string|min:6|confirmed',
            'new_password_confirmation' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password does not match our records.'
            ], 422);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully.'
        ]);
    }

    /**
     * HGO Dashboard metrics & live balances.
     */
    public function dashboard(Request $request)
    {
        $user = Auth::guard('account')->user() ?: $request->user();
        $userId = $user->id;

        // Resolve Hajj Season
        $seasonId = $request->input('season_id');
        $selectedSeason = null;
        if ($seasonId) {
            $selectedSeason = HajjSeason::find($seasonId);
        }
        if (!$selectedSeason) {
            $selectedSeason = HajjSeason::getActiveSeason();
        }

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        // Fetch user's transactions with related entries for balances
        $agent = AccountUser::where('id', $userId)
            ->with(['transactions' => function ($query) use ($selectedSeason) {
                $query->where('pop', 0);
                if ($selectedSeason) {
                    $query->where(function ($q) use ($selectedSeason) {
                        $q->where('hajj_season_id', $selectedSeason->id)
                          ->orWhereHas('hajjSeason', function ($s) use ($selectedSeason) {
                              $s->where('year', '<=', $selectedSeason->year);
                          })->orWhere(function ($sub) use ($selectedSeason) {
                              $sub->whereNull('hajj_season_id')
                                  ->where(DB::raw('year(transaction_date)'), '<=', $selectedSeason->year);
                          });
                    });
                }
            }, 'transactions.relatedTransactions'])
            ->first();

        // 1. Munazzam PKR Balance (account_id = 1, from_account is null)
        $munazzamPkr = 0;
        if ($agent) {
            foreach ($agent->transactions->where('account_id', 1) as $tx) {
                if (!empty($tx->from_account)) {
                    continue;
                }
                $adj = ($tx->amount * ($tx->roe ?: 1));
                if ($tx->transaction_type == 'Debit') {
                    $munazzamPkr += $adj;
                } else {
                    $munazzamPkr -= $adj;
                }

                foreach ($tx->relatedTransactions as $rel) {
                    if ($tx->account_id == 1) {
                        if ($rel->transaction_type == 'Debit') {
                            $munazzamPkr += $rel->amount;
                        } elseif ($rel->transaction_type == 'Credit') {
                            $munazzamPkr -= $rel->amount;
                        }
                    }
                }
            }
        }

        // 2. Munazzam USD Balance (account_id = 2, from_account is null)
        $munazzamUsd = 0;
        if ($agent) {
            foreach ($agent->transactions->where('account_id', 2) as $tx) {
                if (!empty($tx->from_account)) {
                    continue;
                }
                if ($tx->currency == 'PKR') {
                    $adj = ($tx->amount / ($tx->roe ?: 1));
                } elseif ($tx->currency == 'USD') {
                    $adj = ($tx->amount * ($tx->roe ?: 1));
                } else {
                    $adj = $tx->amount;
                }

                if ($tx->transaction_type == 'Debit') {
                    $munazzamUsd += $adj;
                } else {
                    $munazzamUsd -= $adj;
                }

                foreach ($tx->relatedTransactions as $rel) {
                    if ($tx->account_id == 2) {
                        if ($rel->transaction_type == 'Debit') {
                            $munazzamUsd += $rel->amount;
                        } elseif ($rel->transaction_type == 'Credit') {
                            $munazzamUsd -= $rel->amount;
                        }
                    }
                }
            }
        }

        // 3. OPAP SAR Balance (from_account = 3)
        $opapSar = 0;
        if ($agent) {
            foreach ($agent->transactions->where('from_account', 3) as $tx) {
                $adj = $tx->amount;
                if ($tx->transaction_type == 'Debit') {
                    $opapSar += $adj;
                } else {
                    $opapSar -= $adj;
                }

                foreach ($tx->relatedTransactions as $rel) {
                    if ($tx->account_id == 4) {
                        if ($rel->transaction_type == 'Debit') {
                            $opapSar += $rel->amount;
                        } elseif ($rel->transaction_type == 'Credit') {
                            $opapSar -= $rel->amount;
                        }
                    }
                }
            }
        }

        // 4. E-Wallet SAR Balance (from_account = 4)
        $ewalletSar = 0;
        if ($agent) {
            foreach ($agent->transactions->where('from_account', 4) as $tx) {
                $adj = $tx->amount;
                if ($tx->transaction_type == 'Debit') {
                    $ewalletSar += $adj;
                } else {
                    $ewalletSar -= $adj;
                }
            }
        }

        // 5. Quota & Clients Summary
        $clientQuery = AccountClient::where('agent_id', $userId);
        if ($fromDate) {
            $clientQuery->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate) {
            $clientQuery->whereDate('created_at', '<=', $toDate);
        }
        $clients = $clientQuery->with('payments')->get();

        $totalQuota = (int)($user->quota ?? 0);
        $utilizedQuota = $clients->count();
        $verifiedCount = 0;
        $maleVerified = 0;
        $femaleVerified = 0;

        foreach ($clients as $client) {
            $totalPaid = $client->payments->whereNull('deleted_at')->sum('deposit_amount');
            $balance = (float)$client->package_amount - $totalPaid;
            if ($balance <= 0 && ($client->package_amount > 0 || $totalPaid > 0)) {
                $verifiedCount++;
                $gender = strtolower(trim($client->gender ?? ''));
                if ($gender === 'male' || $gender === 'm') {
                    $maleVerified++;
                } elseif ($gender === 'female' || $gender === 'f') {
                    $femaleVerified++;
                }
            }
        }

        $remainingQuota = max(0, $totalQuota - $verifiedCount);

        // 6. Collections Summary
        $paymentQuery = DB::table('account_client_payments')
            ->join('account_clients', 'account_client_payments.client_id', '=', 'account_clients.id')
            ->where('account_clients.agent_id', $userId)
            ->whereNull('account_client_payments.deleted_at');

        if ($fromDate) {
            $paymentQuery->whereDate('account_client_payments.deposit_date', '>=', $fromDate);
        }
        if ($toDate) {
            $paymentQuery->whereDate('account_client_payments.deposit_date', '<=', $toDate);
        }

        $totalCollection = (float)(clone $paymentQuery)->sum('account_client_payments.deposit_amount');
        $oneLinkCollection = (float)(clone $paymentQuery)->whereIn('account_client_payments.payment_method', ['1-link PSID', '1-link PSID Instructions'])->sum('account_client_payments.deposit_amount');
        $cardCollection = (float)(clone $paymentQuery)->where('account_client_payments.payment_method', 'Credit / Debit Card')->sum('account_client_payments.deposit_amount');
        $manualCollection = (float)(clone $paymentQuery)->where('account_client_payments.payment_method', 'Manual Bank Deposit')->sum('account_client_payments.deposit_amount');

        $totalMoraGuarantee = (float)AccountClient::where('agent_id', $userId)
            ->when($fromDate, fn($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn($q) => $q->whereDate('created_at', '<=', $toDate))
            ->sum(DB::raw('COALESCE(mora_guarantee, package_amount * 0.05)'));

        // 7. Recent Transactions (last 5)
        $recentTransactions = AgentTransaction::where('user_id', $userId)
            ->where('pop', 0)
            ->with(['account', 'hajjSeason'])
            ->latest('transaction_date')
            ->take(5)
            ->get()
            ->map(function ($t) {
                return [
                    'id'               => $t->id,
                    'reference_no'     => $t->reference_no,
                    'transaction_type' => $t->transaction_type,
                    'amount'           => (float)$t->amount,
                    'currency'         => $t->currency,
                    'account_name'     => $t->account->name ?? ($t->account_id == 1 ? 'Munazzam PKR' : ($t->account_id == 2 ? 'Munazzam USD' : 'Account')),
                    'transaction_date' => $t->transaction_date,
                    'remarks'          => $t->remarks,
                ];
            });

        // 8. Service Requests Counts
        $hotelReqCount = HgoHotelRequest::where('user_id', $userId)->count();
        $transportReqCount = HgoTransportRequest::where('user_id', $userId)->count();
        $foodReqCount = HgoFoodRequest::where('user_id', $userId)->count();

        return response()->json([
            'success' => true,
            'selected_season' => $selectedSeason ? [
                'id'        => $selectedSeason->id,
                'name'      => $selectedSeason->name,
                'year'      => $selectedSeason->year,
                'is_active' => (int)$selectedSeason->is_active,
            ] : null,
            'balances' => [
                'munazzam_pkr' => round($munazzamPkr, 2),
                'munazzam_usd' => round($munazzamUsd, 2),
                'opap_sar'     => round($opapSar, 2),
                'ewallet_sar'  => round($ewalletSar, 2),
            ],
            'quota_summary' => [
                'total_quota'     => $totalQuota,
                'utilized_quota'  => $utilizedQuota,
                'verified_quota'  => $verifiedCount,
                'remaining_quota' => $remainingQuota,
                'male_verified'   => $maleVerified,
                'female_verified' => $femaleVerified,
            ],
            'collections_summary' => [
                'total_collected'  => $totalCollection,
                'onelink_collected'=> $oneLinkCollection,
                'card_collected'   => $cardCollection,
                'manual_collected' => $manualCollection,
                'mora_guarantee'   => $totalMoraGuarantee,
            ],
            'requests_summary' => [
                'total_requests'    => $hotelReqCount + $transportReqCount + $foodReqCount,
                'hotel_requests'    => $hotelReqCount,
                'transport_requests'=> $transportReqCount,
                'food_requests'     => $foodReqCount,
            ],
            'recent_transactions' => $recentTransactions,
        ]);
    }

    /**
     * List transactions for authenticated HGO.
     */
    public function transactions(Request $request)
    {
        $user = Auth::guard('account')->user() ?: $request->user();
        $userId = $user->id;

        $query = AgentTransaction::where('user_id', $userId)
            ->where('pop', 0)
            ->with(['account', 'hajjSeason', 'client']);

        // Filter by Account Type
        if ($request->filled('account_type')) {
            $type = strtolower($request->input('account_type'));
            if ($type === 'munazzam_pkr') {
                $query->where('account_id', 1)->whereNull('from_account');
            } elseif ($type === 'munazzam_usd') {
                $query->where('account_id', 2)->whereNull('from_account');
            } elseif ($type === 'opap') {
                $query->where('from_account', 3);
            } elseif ($type === 'ewallet') {
                $query->where('from_account', 4);
            }
        } elseif ($request->filled('account_id')) {
            $query->where('account_id', $request->input('account_id'));
        }

        // Filter by Season
        if ($request->filled('season_id') || $request->filled('hajj_season_id')) {
            $query->where('hajj_season_id', $request->input('season_id') ?: $request->input('hajj_season_id'));
        }

        // Filter by Reference No
        if ($request->filled('reference_no')) {
            $query->where('reference_no', 'like', '%' . $request->input('reference_no') . '%');
        }

        // Filter by Transaction Type (Debit / Credit)
        if ($request->filled('transaction_type')) {
            $query->where('transaction_type', $request->input('transaction_type'));
        }

        // Filter by Date Range
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('transaction_date', [$request->input('from_date'), $request->input('to_date')]);
        } elseif ($request->filled('from_date')) {
            $query->whereDate('transaction_date', '>=', $request->input('from_date'));
        } elseif ($request->filled('to_date')) {
            $query->whereDate('transaction_date', '<=', $request->input('to_date'));
        }

        $perPage = min((int)$request->input('per_page', 20), 100);
        $transactions = $query->orderBy('transaction_date', 'desc')->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => $transactions->items(),
            'pagination' => [
                'total'        => $transactions->total(),
                'per_page'     => $transactions->perPage(),
                'current_page' => $transactions->currentPage(),
                'last_page'    => $transactions->lastPage(),
            ]
        ]);
    }

    /**
     * Get single transaction details.
     */
    public function transactionDetail(Request $request, $id)
    {
        $user = Auth::guard('account')->user() ?: $request->user();

        $transaction = AgentTransaction::where('user_id', $user->id)
            ->with(['account', 'hajjSeason', 'client', 'relatedTransactions'])
            ->find($id);

        if (!$transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction not found.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'transaction' => $transaction
        ]);
    }

    /**
     * Get ledger statement with running balance.
     */
    public function ledger(Request $request)
    {
        $user = Auth::guard('account')->user() ?: $request->user();
        $userId = $user->id;

        $accountId = $request->input('account_id', 1); // 1 = PKR, 2 = USD, 3 = OPAP, 4 = E-Wallet
        $seasonId = $request->input('season_id');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = AgentTransaction::where('user_id', $userId)
            ->where('pop', 0);

        if ($accountId == 3) {
            $query->where('from_account', 3);
        } elseif ($accountId == 4) {
            $query->where('from_account', 4);
        } else {
            $query->where('account_id', $accountId)->whereNull('from_account');
        }

        if ($seasonId) {
            $query->where('hajj_season_id', $seasonId);
        }

        // Calculate opening balance before $fromDate
        $openingBalance = 0;
        if ($fromDate) {
            $opQuery = (clone $query)->whereDate('transaction_date', '<', $fromDate);
            $opTransactions = $opQuery->get();
            foreach ($opTransactions as $tx) {
                $amount = (float)$tx->amount;
                if ($accountId == 1 && $tx->roe) {
                    $amount *= $tx->roe;
                }
                if ($tx->transaction_type == 'Debit') {
                    $openingBalance += $amount;
                } else {
                    $openingBalance -= $amount;
                }
            }
            $query->whereDate('transaction_date', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('transaction_date', '<=', $toDate);
        }

        $records = $query->orderBy('transaction_date', 'asc')->orderBy('id', 'asc')->get();

        $runningBalance = $openingBalance;
        $ledgerRows = [];
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($records as $record) {
            $amt = (float)$record->amount;
            if ($accountId == 1 && $record->roe) {
                $amt *= $record->roe;
            }

            $debit = 0;
            $credit = 0;

            if ($record->transaction_type == 'Debit') {
                $debit = $amt;
                $runningBalance += $amt;
                $totalDebit += $amt;
            } else {
                $credit = $amt;
                $runningBalance -= $amt;
                $totalCredit += $amt;
            }

            $ledgerRows[] = [
                'id'               => $record->id,
                'transaction_date' => $record->transaction_date,
                'reference_no'     => $record->reference_no,
                'reason'           => $record->reason,
                'remarks'          => $record->remarks,
                'currency'         => $record->currency,
                'roe'              => $record->roe,
                'debit'            => $debit,
                'credit'           => $credit,
                'balance'          => round($runningBalance, 2),
            ];
        }

        return response()->json([
            'success' => true,
            'account_id'      => (int)$accountId,
            'opening_balance' => round($openingBalance, 2),
            'closing_balance' => round($runningBalance, 2),
            'total_debit'     => round($totalDebit, 2),
            'total_credit'    => round($totalCredit, 2),
            'statement'       => $ledgerRows
        ]);
    }

    /**
     * List pilgrims / clients for authenticated HGO.
     */
    public function clients(Request $request)
    {
        $user = Auth::guard('account')->user() ?: $request->user();
        $userId = $user->id;

        $query = AccountClient::where('agent_id', $userId)
            ->with(['payments' => function ($q) {
                $q->whereNull('deleted_at');
            }]);

        // Filter by Search Query
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('cnic', 'like', "%{$search}%")
                  ->orWhere('passport_no', 'like', "%{$search}%")
                  ->orWhere('application_no', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        // Filter by Date Range
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->input('to_date'));
        }

        $allClients = $query->orderBy('id', 'desc')->get();

        $formatted = [];
        $filterStatus = strtolower(trim($request->input('status', 'all')));

        foreach ($allClients as $client) {
            $packageAmount = (float)($client->package_amount ?? 0);
            $totalPaid = (float)$client->payments->sum('deposit_amount');
            $balance = $packageAmount - $totalPaid;

            $status = 'Pending';
            if ($balance <= 0 && ($packageAmount > 0 || $totalPaid > 0)) {
                $status = 'Verified';
            } elseif ($totalPaid > 0) {
                $status = 'Partially Paid';
            }

            if ($filterStatus !== 'all') {
                if ($filterStatus === 'verified' && $status !== 'Verified') continue;
                if ($filterStatus === 'partially_paid' && $status !== 'Partially Paid') continue;
                if ($filterStatus === 'pending' && $status !== 'Pending') continue;
            }

            $formatted[] = [
                'id'              => $client->id,
                'name'            => $client->name,
                'cnic'            => $client->cnic,
                'passport_no'     => $client->passport_no,
                'application_no'  => $client->application_no,
                'receipt_no'      => $client->receipt_no,
                'gender'          => $client->gender,
                'phone_number'    => $client->phone_number,
                'package_name'    => $client->package_name,
                'package_category'=> $client->package_category,
                'package_amount'  => $packageAmount,
                'mora_guarantee'  => (float)($client->mora_guarantee ?? ($packageAmount * 0.05)),
                'total_paid'      => $totalPaid,
                'balance'         => $balance,
                'status'          => $status,
                'created_at'      => $client->created_at ? $client->created_at->toIso8601String() : null,
            ];
        }

        // Paginate manually from array
        $perPage = min((int)$request->input('per_page', 20), 100);
        $page = (int)$request->input('page', 1);
        $total = count($formatted);
        $offset = ($page - 1) * $perPage;
        $sliced = array_slice($formatted, $offset, $perPage);

        return response()->json([
            'success' => true,
            'data'    => $sliced,
            'pagination' => [
                'total'        => $total,
                'per_page'     => $perPage,
                'current_page' => $page,
                'last_page'    => ceil($total / $perPage),
            ]
        ]);
    }

    /**
     * Get single pilgrim / client details.
     */
    public function clientDetail(Request $request, $id)
    {
        $user = Auth::guard('account')->user() ?: $request->user();

        $client = AccountClient::where('agent_id', $user->id)
            ->with(['payments' => function ($q) {
                $q->whereNull('deleted_at')->latest('deposit_date');
            }])
            ->find($id);

        if (!$client) {
            return response()->json([
                'success' => false,
                'message' => 'Client not found.'
            ], 404);
        }

        $packageAmount = (float)($client->package_amount ?? 0);
        $totalPaid = (float)$client->payments->sum('deposit_amount');
        $balance = $packageAmount - $totalPaid;

        $status = 'Pending';
        if ($balance <= 0 && ($packageAmount > 0 || $totalPaid > 0)) {
            $status = 'Verified';
        } elseif ($totalPaid > 0) {
            $status = 'Partially Paid';
        }

        return response()->json([
            'success' => true,
            'client'  => [
                'id'               => $client->id,
                'name'             => $client->name,
                'cnic'             => $client->cnic,
                'passport_no'      => $client->passport_no,
                'application_no'   => $client->application_no,
                'receipt_no'       => $client->receipt_no,
                'hgomis_app_no'    => $client->hgomis_app_no,
                'gender'           => $client->gender,
                'city'             => $client->city,
                'province'         => $client->province,
                'nationality'      => $client->nationality,
                'phone_number'     => $client->phone_number,
                'whatsapp_number'  => $client->whatsapp_number,
                'package_name'     => $client->package_name,
                'package_category' => $client->package_category,
                'package_duration' => $client->package_duration,
                'package_days'     => $client->package_days,
                'departure_from'   => $client->departure_from,
                'arrival_from'     => $client->arrival_from,
                'package_amount'   => $packageAmount,
                'mora_guarantee'   => (float)($client->mora_guarantee ?? ($packageAmount * 0.05)),
                'total_paid'       => $totalPaid,
                'balance'          => $balance,
                'status'           => $status,
                'remarks'          => $client->remarks,
                'payments'         => $client->payments,
                'created_at'       => $client->created_at ? $client->created_at->toIso8601String() : null,
            ]
        ]);
    }

    /**
     * List all service requests (Hotel, Transport, Food).
     */
    public function requestsIndex(Request $request)
    {
        $user = Auth::guard('account')->user() ?: $request->user();
        $userId = $user->id;

        $type = strtolower($request->input('type', 'all'));
        $status = $request->input('status');

        $hotelQuery = HgoHotelRequest::where('user_id', $userId);
        $transportQuery = HgoTransportRequest::where('user_id', $userId);
        $foodQuery = HgoFoodRequest::where('user_id', $userId);

        if ($status) {
            $hotelQuery->where('status', $status);
            $transportQuery->where('status', $status);
            $foodQuery->where('status', $status);
        }

        $hotelRequests = in_array($type, ['all', 'hotel']) ? $hotelQuery->latest()->get() : collect();
        $transportRequests = in_array($type, ['all', 'transport']) ? $transportQuery->latest()->get() : collect();
        $foodRequests = in_array($type, ['all', 'food']) ? $foodQuery->latest()->get() : collect();

        return response()->json([
            'success' => true,
            'hotel_requests'     => $hotelRequests,
            'transport_requests' => $transportRequests,
            'food_requests'      => $foodRequests,
            'counts' => [
                'hotel'     => $hotelRequests->count(),
                'transport' => $transportRequests->count(),
                'food'      => $foodRequests->count(),
                'total'     => $hotelRequests->count() + $transportRequests->count() + $foodRequests->count(),
            ]
        ]);
    }

    /**
     * Submit a new Hotel booking request.
     */
    public function storeHotelRequest(Request $request)
    {
        $user = Auth::guard('account')->user() ?: $request->user();

        $validator = Validator::make($request->all(), [
            'hotel_name'       => 'required|string|max:255',
            'location'         => 'required|string|max:255',
            'tasree_number'    => 'nullable|string|max:255',
            'level'            => 'nullable|string|max:255',
            'hotel_category'   => 'nullable|string|max:255',
            'owner_name'       => 'nullable|string|max:255',
            'hotel_address'    => 'nullable|string',
            'rate_with_tax'    => 'nullable|numeric',
            'rate_without_tax' => 'nullable|numeric',
            'no_of_hujjaj'     => 'nullable|integer',
            'check_in_date'    => 'nullable|date',
            'check_in_time'    => 'nullable',
            'check_out_date'   => 'nullable|date',
            'check_out_time'   => 'nullable',
            'no_of_rooms'      => 'nullable|string|max:100',
            'room_type'        => 'nullable',
            'no_of_days'       => 'nullable|string|max:100',
            'owner_phone'      => 'nullable|string|max:100',
            'remarks'          => 'nullable|string',
            'attachment'       => 'nullable|file|mimes:jpeg,png,jpg,pdf,doc,docx,xlsx,xls,csv|max:20480',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $path = public_path('assets/uploads/hgo_requests');
            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }
            $file = $request->file('attachment');
            $attachmentName = time() . '_hotel_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($path, $attachmentName);
        }

        $roomType = $request->room_type;
        if (is_array($roomType)) {
            $roomType = implode(', ', $roomType);
        }

        $hotelRequest = HgoHotelRequest::create([
            'user_id'          => $user->id,
            'hotel_name'       => $request->hotel_name,
            'location'         => $request->location,
            'tasree_number'    => $request->tasree_number,
            'level'            => $request->level,
            'hotel_category'   => $request->hotel_category,
            'owner_name'       => $request->owner_name,
            'hotel_address'    => $request->hotel_address,
            'rate_with_tax'    => $request->rate_with_tax,
            'rate_without_tax' => $request->rate_without_tax,
            'no_of_hujjaj'     => $request->no_of_hujjaj,
            'check_in_date'    => $request->check_in_date,
            'check_in_time'    => $request->check_in_time,
            'check_out_date'   => $request->check_out_date,
            'check_out_time'   => $request->check_out_time,
            'no_of_rooms'      => $request->no_of_rooms,
            'room_type'        => $roomType,
            'no_of_days'       => $request->no_of_days,
            'owner_phone'      => $request->owner_phone,
            'remarks'          => $request->remarks,
            'attachment'       => $attachmentName,
            'status'           => 'pending',
        ]);

        return response()->json([
            'success'       => true,
            'message'       => 'Hotel request submitted successfully.',
            'hotel_request' => $hotelRequest
        ], 201);
    }

    /**
     * Submit a new Transport booking request.
     */
    public function storeTransportRequest(Request $request)
    {
        $user = Auth::guard('account')->user() ?: $request->user();

        $validator = Validator::make($request->all(), [
            'transport_type'   => 'required|string|max:255',
            'location'         => 'nullable|string|max:255',
            'company_name'     => 'nullable|string|max:255',
            'license_no'       => 'nullable|string|max:255',
            'owner_name'       => 'nullable|string|max:255',
            'rate_with_tax'    => 'nullable|numeric',
            'rate_without_tax' => 'nullable|numeric',
            'route'            => 'nullable',
            'travel_date'      => 'nullable|date',
            'pickup_location'  => 'nullable|string|max:255',
            'dropoff_location' => 'nullable|string|max:255',
            'no_of_passengers' => 'nullable|string|max:100',
            'shirka_phone'     => 'nullable|string|max:100',
            'remarks'          => 'nullable|string',
            'attachment'       => 'nullable|file|mimes:jpeg,png,jpg,pdf,doc,docx,xlsx,xls,csv|max:20480',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $path = public_path('assets/uploads/hgo_requests');
            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }
            $file = $request->file('attachment');
            $attachmentName = time() . '_transport_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($path, $attachmentName);
        }

        $route = $request->route;
        if (is_array($route)) {
            $route = implode(', ', $route);
        }

        $transportRequest = HgoTransportRequest::create([
            'user_id'          => $user->id,
            'transport_type'   => $request->transport_type,
            'location'         => $request->location,
            'company_name'     => $request->company_name,
            'license_no'       => $request->license_no,
            'owner_name'       => $request->owner_name,
            'rate_with_tax'    => $request->rate_with_tax,
            'rate_without_tax' => $request->rate_without_tax,
            'route'            => $route,
            'travel_date'      => $request->travel_date,
            'pickup_time'      => null,
            'pickup_location'  => $request->pickup_location,
            'dropoff_location' => $request->dropoff_location,
            'no_of_passengers' => $request->no_of_passengers,
            'shirka_phone'     => $request->shirka_phone,
            'remarks'          => $request->remarks,
            'attachment'       => $attachmentName,
            'status'           => 'pending',
        ]);

        return response()->json([
            'success'           => true,
            'message'           => 'Transportation request submitted successfully.',
            'transport_request' => $transportRequest
        ], 201);
    }

    /**
     * Submit a new Food request.
     */
    public function storeFoodRequest(Request $request)
    {
        $user = Auth::guard('account')->user() ?: $request->user();

        $validator = Validator::make($request->all(), [
            'meal_type'           => 'required',
            'location'            => 'nullable|string|max:255',
            'company_name'        => 'nullable|string|max:255',
            'license_no'          => 'nullable|string|max:255',
            'rate_with_tax'       => 'nullable|numeric',
            'rate_without_tax'    => 'nullable|numeric',
            'hotel_name'          => 'nullable|string|max:255',
            'start_date'          => 'nullable|date',
            'end_date'            => 'nullable|date',
            'meal_date'           => 'nullable|date',
            'no_of_persons'       => 'nullable|string|max:100',
            'menu_details'        => 'nullable|string',
            'kitchen_owner_phone' => 'nullable|string|max:100',
            'remarks'             => 'nullable|string',
            'attachment'          => 'nullable|file|mimes:jpeg,png,jpg,pdf,doc,docx,xlsx,xls,csv|max:20480',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors'  => $validator->errors()
            ], 422);
        }

        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $path = public_path('assets/uploads/hgo_requests');
            if (!file_exists($path)) {
                mkdir($path, 0777, true);
            }
            $file = $request->file('attachment');
            $attachmentName = time() . '_food_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move($path, $attachmentName);
        }

        $mealType = $request->meal_type;
        if (is_array($mealType)) {
            $mealType = implode(', ', $mealType);
        }

        $foodRequest = HgoFoodRequest::create([
            'user_id'             => $user->id,
            'meal_type'           => $mealType,
            'location'            => $request->location,
            'company_name'        => $request->company_name,
            'license_no'          => $request->license_no,
            'rate_with_tax'       => $request->rate_with_tax,
            'rate_without_tax'    => $request->rate_without_tax,
            'hotel_name'          => $request->hotel_name,
            'start_date'          => $request->start_date,
            'end_date'            => $request->end_date,
            'meal_date'           => $request->start_date ?? $request->meal_date,
            'no_of_persons'       => $request->no_of_persons,
            'menu_details'        => $request->menu_details,
            'meal_time'           => null,
            'kitchen_owner_phone' => $request->kitchen_owner_phone,
            'remarks'             => $request->remarks,
            'attachment'          => $attachmentName,
            'status'              => 'pending',
        ]);

        return response()->json([
            'success'      => true,
            'message'      => 'Food request submitted successfully.',
            'food_request' => $foodRequest
        ], 201);
    }

    /**
     * Get details of a specific service request.
     */
    public function requestDetail(Request $request, $type, $id)
    {
        $user = Auth::guard('account')->user() ?: $request->user();
        $type = strtolower($type);

        if ($type === 'hotel') {
            $data = HgoHotelRequest::where('user_id', $user->id)->find($id);
        } elseif ($type === 'transport') {
            $data = HgoTransportRequest::where('user_id', $user->id)->find($id);
        } elseif ($type === 'food') {
            $data = HgoFoodRequest::where('user_id', $user->id)->find($id);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Invalid request type.'
            ], 400);
        }

        if (!$data) {
            return response()->json([
                'success' => false,
                'message' => 'Request not found.'
            ], 404);
        }

        return response()->json([
            'success'      => true,
            'type'         => $type,
            'request_data' => $data
        ]);
    }

    /**
     * List all Hajj Seasons.
     */
    public function seasons()
    {
        $seasons = HajjSeason::orderBy('year', 'desc')->get();
        $activeSeason = HajjSeason::getActiveSeason();

        return response()->json([
            'success'       => true,
            'active_season' => $activeSeason,
            'seasons'       => $seasons
        ]);
    }

    /**
     * Logout HGO.
     */
    public function logout(Request $request)
    {
        if (Auth::guard('account')->check()) {
            Auth::guard('account')->logout();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.'
        ]);
    }
}
