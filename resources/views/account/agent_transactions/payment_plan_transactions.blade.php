@extends('account.layout.master')
@section('page_title', 'Payment Plan Transactions')
@section('main_section')
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif

    <div class="row">
        <div class="col-12">
            @php
                $planLabels = [
                    'full_payment' => 'Full Payment',
                    'full payment' => 'Full Payment',
                    'first_half_payment' => '1st Half Payment',
                    '1st_half_payment' => '1st Half Payment',
                    '1st half payment' => '1st Half Payment',
                    'second_half_payment' => '2nd Half Payment',
                    '2nd_half_payment' => '2nd Half Payment',
                    '2nd half payment' => '2nd Half Payment',
                    'first_installment' => '1st Installment',
                    '1st_installment' => '1st Installment',
                    '1st installment' => '1st Installment',
                    'second_installment' => '2nd Installment',
                    '2nd_installment' => '2nd Installment',
                    '2nd installment' => '2nd Installment',
                    'third_installment' => '3rd Installment',
                    '3rd_installment' => '3rd Installment',
                    '3rd installment' => '3rd Installment',
                    'refunded' => 'Refunded Clients',
                ];
                $currentPlanParam = request('payment_plan', '');
                $currentPlanLabel = $planLabels[strtolower($currentPlanParam)] ?? ($currentPlanParam ? ucwords(str_replace('_', ' ', $currentPlanParam)) : '');
                
                $selectedAgentName = '';
                if (request('agent_id')) {
                    $firstTrx = $transactions->first();
                    $selectedAgentName = $firstTrx->agent->name ?? (\App\Models\AccountUser::find(request('agent_id'))->name ?? 'HGO');
                }
            @endphp

            @if(request('payment_plan') || request('agent_id'))
                <div class="alert alert-info d-flex justify-content-between align-items-center mb-3 py-2 px-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-filter text-primary"></i>
                        <span>
                            @if(request('agent_id') && request('payment_plan'))
                                Filtered by HGO: <strong>{{ $selectedAgentName }}</strong> &amp; Payment Plan: <strong>{{ $currentPlanLabel }}</strong>
                            @elseif(request('agent_id'))
                                Filtered by HGO: <strong>{{ $selectedAgentName }}</strong>
                            @else
                                Filtered by Payment Plan: <strong>{{ $currentPlanLabel }}</strong>
                            @endif
                            ({{ count($transactions) }} Transactions found)
                        </span>
                    </div>
                    <a href="{{ route('account.home') }}" class="btn btn-sm btn-outline-dark bg-white">
                        <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                    </a>
                </div>
            @endif

            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <div>
                            <h3 class="card-title fs-4 fw-bold mb-1 text-primary">
                                <i class="fas fa-file-invoice-dollar me-2"></i>
                                @if(request('agent_id'))
                                    {{ $selectedAgentName }} - Client Transactions
                                @elseif(request('payment_plan'))
                                    {{ $currentPlanLabel }} - Client Transactions
                                @else
                                    Client Transactions (Quota Availed)
                                @endif
                            </h3>
                            <p class="text-muted small mb-0">
                                @if(request('agent_id'))
                                    Showing verified booking transactions for {{ $selectedAgentName }}.
                                @elseif(request('payment_plan'))
                                    List of client transactions under {{ $currentPlanLabel }} plan.
                                @else
                                    List of all verified client transactions.
                                @endif
                            </p>
                        </div>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#referenceModal">
                                Search by Reference No
                            </button>

                            <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#dateFilterModal">
                                Search by Date Range
                            </button>

                            <button class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#agentFilterModal">
                                Search by HGO
                            </button>

                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bankFilterModal">
                                Search by Bank
                            </button>

                            @if (request('reference_no') || request('from_date') || request('to_date') || (request('agent_id') && !request('is_quota_click')) || request('bank_id'))
                                <a href="{{ route('account.payment-plan-transactions.index', array_filter(['payment_plan' => request('payment_plan'), 'agent_id' => request('is_quota_click') ? request('agent_id') : null])) }}" class="btn btn-outline-danger">
                                    Clear Filters
                                </a>
                            @endif

                            <a href="{{ route('account.home') }}" class="btn btn-outline-primary btn-sm fw-semibold">
                                <i class="fas fa-home me-1"></i> Back to Dashboard
                            </a>
                        </div>
                    </div>

                    <hr>

                    <div class="table-responsive">
                    <table id="datatable" class="table table-bordered dt-responsive nowrap w-100 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>S.No</th>
                                <th>Client Name</th>
                                <th>Passport No</th>
                                <th>Application No</th>
                                <th>Payment Plan</th>
                                <th>HGO</th>
                                <th>Account</th>
                                <th>Bank</th>
                                <th>Reference No</th>
                                <th>Amount</th>
                                <th>Currency</th>
                                <th>Transaction Type</th>
                                <th>Transaction Date</th>
                                <th>Hajj Season</th>
                                <th>Proof of Payment</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $allClientIds = $transactions->pluck('client_id')->unique()->filter();
                                $allClientPaymentsMap = \App\Models\AccountClientPayment::whereIn('client_id', $allClientIds)
                                    ->whereNull('deleted_at')
                                    ->where('pop', 0)
                                    ->orderBy('id', 'asc')
                                    ->get()
                                    ->groupBy('client_id');
                                $allClientTrxsMap = \App\Models\AgentTransaction::whereIn('client_id', $allClientIds)
                                    ->where('pop', 0)
                                    ->orderBy('id', 'asc')
                                    ->get()
                                    ->groupBy('client_id');
                            @endphp
                            @foreach ($transactions as $transaction)
                                @php
                                    if ($transaction->transaction_type == 'Credit') {
                                        if ($transaction->currency == 'PKR') {
                                            $amounts =
                                                $transaction->amount / $transaction->roe -
                                                (float) ($transaction->tax ?? 0) -
                                                (float) ($transaction->remittance_tax ?? 0) -
                                                (float) ($transaction->third_party ?? 0);
                                        } else {
                                            $amounts =
                                                $transaction->amount * $transaction->roe -
                                                (float) ($transaction->tax ?? 0) -
                                                (float) ($transaction->remittance_tax ?? 0) -
                                                (float) ($transaction->third_party ?? 0);
                                        }
                                    } elseif ($transaction->transaction_type == 'Debit') {
                                        $amounts = $transaction->amount * $transaction->roe;
                                    }

                                    $isRefundedTrx = ($transaction->is_refunded == 1 && $transaction->transaction_type == 'Credit') || (!empty($transaction->client->is_refunded));
                                    if ($isRefundedTrx) {
                                        $planName = 'Refunded';
                                    } else {
                                        $cPayments = ($allClientPaymentsMap[$transaction->client_id] ?? collect())->values();
                                        $cTrxs = ($allClientTrxsMap[$transaction->client_id] ?? collect())->values();
                                        $tIndex = $cTrxs->search(function($t) use ($transaction) { return $t->id == $transaction->id; });
                                        $trxPayment = false !== $tIndex ? $cPayments->get($tIndex) : null;
                                        if (!$trxPayment) {
                                            $trxPayment = $cPayments->where('deposit_date', $transaction->transaction_date)->sortByDesc('id')->first();
                                        }
                                        $planName = $trxPayment->payment_plan ?? $transaction->client->payment_plan ?? '-';
                                    }

                                    $filePath = null;
                                    if ($transaction->image) {
                                        $filePath = asset('assets/agent_transactions/' . $transaction->image);
                                    } elseif (isset($trxPayment) && $trxPayment->file) {
                                        if (file_exists(public_path('assets/client_detail/' . $trxPayment->file))) {
                                            $filePath = asset('assets/client_detail/' . $trxPayment->file);
                                        } else {
                                            $filePath = asset('assets/agent_transactions/' . $trxPayment->file);
                                        }
                                    }
                                @endphp

                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <span class="fw-bold text-primary d-inline-block text-truncate" style="max-width: 140px;"
                                            title="{{ $transaction->client->name ?? '-' }}">
                                            {{ $transaction->client->name ?? '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            {{ $transaction->client->passport_no ?? '-' }}
                                        </span>
                                    </td>
                                    <td>{{ $transaction->client->application_no ?? '-' }}</td>
                                    <td>
                                        @if($planName && $planName !== '-')
                                            @php
                                                $planLower = strtolower(trim($planName));
                                                $badgeClass = 'bg-secondary';
                                                if (str_contains($planLower, 'refund')) {
                                                    $badgeClass = 'bg-danger text-white';
                                                } elseif (str_contains($planLower, 'full')) {
                                                    $badgeClass = 'bg-success';
                                                } elseif (str_contains($planLower, '1st') || str_contains($planLower, 'first')) {
                                                    $badgeClass = 'bg-primary';
                                                } elseif (str_contains($planLower, '2nd') || str_contains($planLower, 'second')) {
                                                    $badgeClass = 'bg-warning text-dark';
                                                } elseif (str_contains($planLower, '3rd') || str_contains($planLower, 'third')) {
                                                    $badgeClass = 'bg-purple text-white';
                                                }
                                            @endphp
                                            <span class="badge {{ $badgeClass }}" style="{{ $badgeClass === 'bg-purple text-white' ? 'background-color: #6f42c1 !important;' : '' }}">{{ $planName }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="d-inline-block text-truncate" style="max-width: 120px;"
                                            title="{{ $transaction->agent->name ?? 'Bank Account' }}">
                                            {{ $transaction->agent->name ?? 'Bank Account' }}
                                        </span>
                                    </td>
                                    <td>{{ $transaction->account->name ?? 'Vendor E Wallet' }}</td>
                                    <td>{{ $transaction->bank->name ?? 'N/A' }}</td>
                                    <td class="reference_no">{{ $transaction->reference_no ?? '-' }}</td>
                                    <td class="fw-semibold">{{ number_format($amounts, 2) }}</td>
                                    <td>{{ $transaction->currency }}</td>
                                    <td>
                                        <span class="badge {{ $transaction->transaction_type == 'Debit' ? 'bg-danger' : 'bg-success' }}">
                                            {{ $transaction->transaction_type }}
                                        </span>
                                    </td>
                                    <td>{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d-m-Y') }}</td>
                                    <td>
                                        <span class="badge bg-info-subtle text-info border border-info-subtle">
                                            {{ $transaction->hajjSeason->name ?? 'N/A' }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($filePath)
                                            <a href="{{ $filePath }}" target="_blank" class="btn btn-sm btn-outline-primary" title="View Proof of Payment">
                                                <i class="fas fa-file-invoice me-1"></i> View POP
                                            </a>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if (Auth::guard('account')->user()->role_id == 1)
                                            <form action="{{ route('account.agent-transactions.destroy', $transaction->id) }}"
                                                method="POST" class="d-inline delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm delete-btn" title="Delete"
                                                    onclick="return confirm('Are you sure you want to delete this transaction?');">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('account.agent-transactions.edit', $transaction->id) }}"
                                            class="btn btn-sm btn-success" title="Edit Transaction">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="{{ route('account.agent-transactions.detail', $transaction->id) }}"
                                            class="btn btn-sm btn-info" title="View Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                        <div class="text-muted small">
                            @if ($transactions->total() > 0)
                                Showing {{ $transactions->firstItem() }} to {{ $transactions->lastItem() }} of {{ $transactions->total() }} entries
                            @else
                                Showing 0 entries
                            @endif
                        </div>
                        <div>{{ $transactions->links('pagination::bootstrap-5') }}</div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- 🔹 Modal for Reference No -->
    <div class="modal fade" id="referenceModal" tabindex="-1" aria-labelledby="referenceModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="referenceModalLabel">Search by Reference No</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.payment-plan-transactions.index') }}" method="GET">
                    <input type="hidden" name="payment_plan" value="{{ request('payment_plan') }}">
                    <input type="hidden" name="from_date" value="{{ request('from_date') }}">
                    <input type="hidden" name="to_date" value="{{ request('to_date') }}">
                    <input type="hidden" name="agent_id" value="{{ request('agent_id') }}">
                    <input type="hidden" name="bank_id" value="{{ request('bank_id') }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="reference_no_input" class="form-label">Reference No</label>
                            <input type="text" class="form-control" id="reference_no_input" name="reference_no"
                                value="{{ request('reference_no') }}" placeholder="Enter Reference No">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 🔹 Modal for Date Range -->
    <div class="modal fade" id="dateFilterModal" tabindex="-1" aria-labelledby="dateFilterModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="dateFilterModalLabel">Search by Date Range</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.payment-plan-transactions.index') }}" method="GET">
                    <input type="hidden" name="payment_plan" value="{{ request('payment_plan') }}">
                    <input type="hidden" name="reference_no" value="{{ request('reference_no') }}">
                    <input type="hidden" name="agent_id" value="{{ request('agent_id') }}">
                    <input type="hidden" name="bank_id" value="{{ request('bank_id') }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="from_date" class="form-label">From Date</label>
                            <input type="date" class="form-control" id="from_date" name="from_date"
                                value="{{ request('from_date') }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="to_date" class="form-label">To Date</label>
                            <input type="date" class="form-control" id="to_date" name="to_date"
                                value="{{ request('to_date') }}" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 🔹 Modal for Agent Filter -->
    <div class="modal fade" id="agentFilterModal" tabindex="-1" aria-labelledby="agentFilterModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="agentFilterModalLabel">Search by HGO</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.payment-plan-transactions.index') }}" method="GET">
                    <input type="hidden" name="payment_plan" value="{{ request('payment_plan') }}">
                    <input type="hidden" name="reference_no" value="{{ request('reference_no') }}">
                    <input type="hidden" name="from_date" value="{{ request('from_date') }}">
                    <input type="hidden" name="to_date" value="{{ request('to_date') }}">
                    <input type="hidden" name="bank_id" value="{{ request('bank_id') }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="agent_id_filter" class="form-label">Select HGO</label>
                            <select name="agent_id" id="agent_id_filter" class="form-select select2">
                                <option value="">Select HGO</option>
                                @foreach ($uniqueAgents as $ua)
                                    @if ($ua->agent)
                                        <option value="{{ $ua->user_id }}" {{ request('agent_id') == $ua->user_id ? 'selected' : '' }}>
                                            {{ $ua->agent->name }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 🔹 Modal for Bank Filter -->
    <div class="modal fade" id="bankFilterModal" tabindex="-1" aria-labelledby="bankFilterModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="bankFilterModalLabel">Search by Bank</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.payment-plan-transactions.index') }}" method="GET">
                    <input type="hidden" name="payment_plan" value="{{ request('payment_plan') }}">
                    <input type="hidden" name="reference_no" value="{{ request('reference_no') }}">
                    <input type="hidden" name="from_date" value="{{ request('from_date') }}">
                    <input type="hidden" name="to_date" value="{{ request('to_date') }}">
                    <input type="hidden" name="agent_id" value="{{ request('agent_id') }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="bank_id_filter" class="form-label">Select Bank</label>
                            <select name="bank_id" id="bank_id_filter" class="form-select select2">
                                <option value="">Select Bank</option>
                                @foreach ($banks as $bank)
                                    <option value="{{ $bank->id }}" {{ request('bank_id') == $bank->id ? 'selected' : '' }}>
                                        {{ $bank->name }} ({{ $bank->account_no }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @include('partials.server_datatable_js', ['perPage' => 50])
@endsection
