@extends('account.layout.master')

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
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h3 class="card-title fs-4 fw-semibold mb-0">Request Transactions</h3>
                    <div class="d-flex flex-wrap gap-2">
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

                        @if (request('reference_no') || request('from_date') || request('to_date') || request('agent_id') || request('bank_id'))
                            <a href="{{ route('account.transactions.request') }}" class="btn btn-outline-danger">
                                Clear Filters
                            </a>
                        @endif
                    </div>
                </div>


                <hr>

                @php
                    $isRefundTrx = function($t) {
                        return (int)$t->is_refunded === 1 && $t->transaction_type === 'Credit';
                    };
                    $pendingRequests = $request->filter(function($t) use ($isRefundTrx) {
                        return empty($t->remarks) && !$isRefundTrx($t);
                    });
                    $refundRequests = $request->filter(function($t) use ($isRefundTrx) {
                        return empty($t->remarks) && $isRefundTrx($t);
                    });
                    $rejectedRequests = $request->filter(function($t) {
                        return !empty($t->remarks);
                    });
                @endphp

                <!-- ðŸ”¹ Navigation Tabs -->
                <ul class="nav nav-pills mb-3" id="requestTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold" id="pending-tab" data-bs-toggle="pill"
                            data-bs-target="#pending-tab-pane" type="button" role="tab"
                            aria-controls="pending-tab-pane" aria-selected="true">
                            <i class="fas fa-clock text-warning me-1"></i> Pending Requests
                            <span class="badge bg-warning text-dark ms-1 rounded-pill">{{ $pendingRequests->count() }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" id="refund-tab" data-bs-toggle="pill"
                            data-bs-target="#refund-tab-pane" type="button" role="tab"
                            aria-controls="refund-tab-pane" aria-selected="false">
                            <i class="fas fa-undo text-danger me-1"></i> Refund Requests
                            <span class="badge bg-danger ms-1 rounded-pill">{{ $refundRequests->count() }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold" id="rejected-tab" data-bs-toggle="pill"
                            data-bs-target="#rejected-tab-pane" type="button" role="tab"
                            aria-controls="rejected-tab-pane" aria-selected="false">
                            <i class="fas fa-times-circle text-danger me-1"></i> Rejected Requests
                            <span class="badge bg-danger ms-1 rounded-pill">{{ $rejectedRequests->count() }}</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="requestTabsContent">
                    <!-- ðŸ”¸ 1. PENDING REQUESTS TAB (Active) -->
                    <div class="tab-pane fade show active" id="pending-tab-pane" role="tabpanel" aria-labelledby="pending-tab" tabindex="0">
                        <table id="datatable1" class="table table-bordered dt-responsive nowrap w-100 align-middle">
                            <thead>
                                <tr>
                                    <th>S.No</th>
                                    <th>HGO</th>
                                    <th>Client Name</th>
                                    <th>Passport No</th>
                                    <th>Account</th>
                                    <th>Amount</th>
                                    <th>Currency</th>
                                    <th>Transaction Type</th>
                                    <th>Transaction Date</th>
                                    <th>Reason</th>
                                    <th>Remarks</th>
                                    <th>Proof of Payment</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pendingRequests as $transaction)
                                @php
                                if ($transaction->account_id == 2) {
                                    if ($transaction->currency == 'PKR') {
                                        $adjustedAmount = ($transaction->amount / $transaction->roe)- (float)($transaction->tax ?? 0);
                                    } elseif ($transaction->currency == 'USD') {
                                        $adjustedAmount = ($transaction->amount * $transaction->roe)- (float)($transaction->tax ?? 0);
                                    }
                                } else {
                                    $adjustedAmount = ($transaction->amount * $transaction->roe) - (float)($transaction->tax ?? 0) - (float)($transaction->third_party ?? 0) - (float)($transaction->remittance_tax ?? 0);
                                }
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $transaction->agent->name ?? 'Bank Account' }}</td>
                                    <td>
                                        @if ($transaction->client)
                                            <span class="fw-semibold text-primary" title="{{ $transaction->client->name }}">
                                                {{ $transaction->client->name }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($transaction->client && $transaction->client->passport_no)
                                            <span class="badge bg-light text-dark border">
                                                {{ $transaction->client->passport_no }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $transaction->account->name ?? 'Vendor E Wallet'}}</td>
                                    <td class="fw-bold">{{ number_format($adjustedAmount, 2) }}</td>
                                    <td>{{ $transaction->currency }}</td>
                                    <td>
                                        <span class="badge {{ $transaction->transaction_type == 'Debit' ? 'bg-danger' : 'bg-success' }}">
                                            {{ $transaction->transaction_type }}
                                        </span>
                                    </td>
                                    <td data-order="{{ Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d') }}">
                                        @include('account.vendor_ledger.partials.transaction_date_form', ['transaction' => $transaction])
                                    </td>
                                    <td>{{ $transaction->reason }}</td>
                                    <td>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Pending</span>
                                    </td>
                                    <td>
                                        @if($transaction->image)
                                            <a href="{{ url('public/assets/agent_transactions/' . $transaction->image) }}" target="_blank" class="btn btn-sm btn-outline-info">View Proof</a>
                                        @else
                                            <span class="text-muted">No Proof</span>
                                        @endif
                                    </td>
                                    <td>
                                        <!-- Reject Button (opens modal) -->
                                        <button type="button" class="btn btn-danger btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#remarkModal"
                                            data-action="{{ route('account.transactions.reject', $transaction->id) }}"
                                            data-type="reject"
                                            title="Reject Transaction">
                                            <i class="fas fa-times"></i> Reject
                                        </button>

                                        <!-- Accept Button (opens modal) -->
                                        <button type="button" class="btn btn-success btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#remarkModal"
                                            data-action="{{ route('account.transactions.accept', $transaction->id) }}"
                                            data-type="accept"
                                            data-agent="{{ $transaction->user_id }}"
                                            data-account="{{ $transaction->account_id }}"
                                            data-amount="{{ $transaction->amount }}"
                                            data-currency="{{ $transaction->currency }}"
                                            data-transaction_type="{{ $transaction->transaction_type }}"
                                            data-reason="{{ $transaction->reason }}"
                                            data-roe="{{ $transaction->roe }}"
                                            data-tax="{{ $transaction->tax ?? 0 }}"
                                            title="Accept Transaction">
                                            <i class="fas fa-check"></i> Accept
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- ðŸ”¸ 2. REFUND REQUESTS TAB -->
                    <div class="tab-pane fade" id="refund-tab-pane" role="tabpanel" aria-labelledby="refund-tab" tabindex="0">
                        <table id="datatable_refund" class="table table-bordered dt-responsive nowrap w-100 align-middle">
                            <thead>
                                <tr>
                                    <th>S.No</th>
                                    <th>HGO</th>
                                    <th>Client Name</th>
                                    <th>Passport No</th>
                                    <th>Account</th>
                                    <th>Refund Amount</th>
                                    <th>Currency</th>
                                    <th>Transaction Date</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                    <th>Proof / Slip</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($refundRequests as $transaction)
                                @php
                                if ($transaction->account_id == 2) {
                                    if ($transaction->currency == 'PKR') {
                                        $adjustedAmount = ($transaction->amount / $transaction->roe)- (float)($transaction->tax ?? 0);
                                    } elseif ($transaction->currency == 'USD') {
                                        $adjustedAmount = ($transaction->amount * $transaction->roe)- (float)($transaction->tax ?? 0);
                                    }
                                } else {
                                    $adjustedAmount = ($transaction->amount * $transaction->roe) - (float)($transaction->tax ?? 0) - (float)($transaction->third_party ?? 0) - (float)($transaction->remittance_tax ?? 0);
                                }
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $transaction->agent->name ?? 'Bank Account' }}</td>
                                    <td>
                                        @if ($transaction->client)
                                            <span class="fw-semibold text-primary" title="{{ $transaction->client->name }}">
                                                {{ $transaction->client->name }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($transaction->client && $transaction->client->passport_no)
                                            <span class="badge bg-light text-dark border">
                                                {{ $transaction->client->passport_no }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $transaction->account->name ?? 'Vendor E Wallet'}}</td>
                                    <td class="fw-bold text-danger">{{ number_format($adjustedAmount, 2) }}</td>
                                    <td>{{ $transaction->currency }}</td>
                                    <td data-order="{{ Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d') }}">
                                        @include('account.vendor_ledger.partials.transaction_date_form', ['transaction' => $transaction])
                                    </td>
                                    <td>{{ $transaction->reason }}</td>
                                    <td>
                                        @if(($transaction->refund_status ?? 'Pending') == 'Processing')
                                            <span class="badge bg-info-subtle text-info border border-info-subtle">
                                                <i class="fas fa-spinner fa-spin me-1"></i>Processing
                                            </span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                                <i class="fas fa-clock me-1"></i>Pending
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($transaction->image)
                                            <a href="{{ url('public/assets/agent_transactions/' . $transaction->image) }}" target="_blank" class="btn btn-sm btn-outline-info">View Slip</a>
                                        @else
                                            <span class="text-muted">No Slip</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            @if(($transaction->refund_status ?? 'Pending') != 'Processing')
                                                <!-- Stage 1: Display only Process button -->
                                                <form action="{{ route('account.transactions.processing', $transaction->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Change status to Processing?');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-info btn-sm text-white" title="Mark as Processing">
                                                        <i class="fas fa-spinner"></i> Process
                                                    </button>
                                                </form>
                                            @else
                                                <!-- Stage 2: Display Approve button only after Processing -->
                                                <button type="button" class="btn btn-success btn-sm"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#refundApproveModal"
                                                    data-action="{{ route('account.transactions.approveRefund', $transaction->id) }}"
                                                    data-client="{{ $transaction->client->name ?? 'Client' }}"
                                                    data-amount="{{ number_format($adjustedAmount, 2) }} {{ $transaction->currency }}"
                                                    data-reason="{{ $transaction->reason }}"
                                                    title="Approve Refund">
                                                    <i class="fas fa-check-circle"></i> Approve
                                                </button>
                                            @endif

                                            <!-- Reject Button -->
                                            <button type="button" class="btn btn-danger btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#remarkModal"
                                                data-action="{{ route('account.transactions.reject', $transaction->id) }}"
                                                data-type="reject"
                                                title="Reject Refund Request">
                                                <i class="fas fa-times"></i> Reject
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- ðŸ”¸ 3. REJECTED REQUESTS TAB -->
                    <div class="tab-pane fade" id="rejected-tab-pane" role="tabpanel" aria-labelledby="rejected-tab" tabindex="0">
                        <table id="datatable2" class="table table-bordered dt-responsive nowrap w-100 align-middle">
                            <thead>
                                <tr>
                                    <th>S.No</th>
                                    <th>HGO</th>
                                    <th>Client Name</th>
                                    <th>Passport No</th>
                                    <th>Account</th>
                                    <th>Amount</th>
                                    <th>Currency</th>
                                    <th>Transaction Type</th>
                                    <th>Transaction Date</th>
                                    <th>Reason</th>
                                    <th>Rejection Remarks</th>
                                    <th>Proof of Payment</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rejectedRequests as $transaction)
                                @php
                                if ($transaction->account_id == 2) {
                                    if ($transaction->currency == 'PKR') {
                                        $adjustedAmount = ($transaction->amount / $transaction->roe)- (float)($transaction->tax ?? 0);
                                    } elseif ($transaction->currency == 'USD') {
                                        $adjustedAmount = ($transaction->amount * $transaction->roe)- (float)($transaction->tax ?? 0);
                                    }
                                } else {
                                    $adjustedAmount = ($transaction->amount * $transaction->roe) - (float)($transaction->tax ?? 0) - (float)($transaction->third_party ?? 0) - (float)($transaction->remittance_tax ?? 0);
                                }
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $transaction->agent->name ?? 'Bank Account' }}</td>
                                    <td>
                                        @if ($transaction->client)
                                            <span class="fw-semibold text-primary" title="{{ $transaction->client->name }}">
                                                {{ $transaction->client->name }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($transaction->client && $transaction->client->passport_no)
                                            <span class="badge bg-light text-dark border">
                                                {{ $transaction->client->passport_no }}
                                            </span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $transaction->account->name ?? 'Vendor E Wallet'}}</td>
                                    <td class="fw-bold">{{ number_format($adjustedAmount, 2) }}</td>
                                    <td>{{ $transaction->currency }}</td>
                                    <td>
                                        <span class="badge {{ $transaction->transaction_type == 'Debit' ? 'bg-danger' : 'bg-success' }}">
                                            {{ $transaction->transaction_type }}
                                        </span>
                                        @if($transaction->is_refunded == 1 && $transaction->transaction_type == 'Credit')
                                            <span class="badge bg-danger ms-1">Refund</span>
                                        @endif
                                    </td>
                                    <td>{{ Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d') }}</td>
                                    <td>{{ $transaction->reason }}</td>
                                    <td>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle text-wrap" style="max-width: 250px;">
                                            {{ $transaction->remarks }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($transaction->image)
                                            <a href="{{ url('public/assets/agent_transactions/' . $transaction->image) }}" target="_blank" class="btn btn-sm btn-outline-info">View Proof</a>
                                        @else
                                            <span class="text-muted">No Proof</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-danger">
                                            <i class="fas fa-times-circle me-1"></i> Rejected
                                        </span>
                                        @if($transaction->is_refunded == 1 && $transaction->transaction_type == 'Credit')
                                            <div class="small text-muted mt-1">Refund Rejected</div>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>


<!-- ðŸ”¹ Modal for Reference No -->
<div class="modal fade" id="referenceModal" tabindex="-1" aria-labelledby="referenceModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="referenceModalLabel">Search by Reference No</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('account.transactions.request') }}" method="GET">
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

<!-- ðŸ”¹ Modal for Date Range -->
<div class="modal fade" id="dateFilterModal" tabindex="-1" aria-labelledby="dateFilterModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="dateFilterModalLabel">Search by Date Range</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('account.transactions.request') }}" method="GET">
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

<!-- ðŸ”¹ Modal for Agent Filter -->
<div class="modal fade" id="agentFilterModal" tabindex="-1" aria-labelledby="agentFilterModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="agentFilterModalLabel">Search by HGO</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('account.transactions.request') }}" method="GET">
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

<!-- ðŸ”¹ Modal for Bank Filter -->
<div class="modal fade" id="bankFilterModal" tabindex="-1" aria-labelledby="bankFilterModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bankFilterModalLabel">Search by Bank</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('account.transactions.request') }}" method="GET">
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

<!-- Remarks Modal -->
<div class="modal fade" id="remarkModal" tabindex="-1" aria-labelledby="remarkModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="remarkForm" method="POST">
                @csrf
                @method('POST')

                <div class="modal-header">
                    <h5 class="modal-title" id="remarkModalLabel">Add Remarks</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="3" placeholder="Enter remarks..." required></textarea>
                    </div>

                    <!-- Hidden Inputs for Accept Form -->
                    <input type="hidden" name="agent_id" id="agent_id">
                    <input type="hidden" name="account_id" id="account_id">
                    <input type="hidden" name="amount" id="amount">
                    <input type="hidden" name="currency" id="currency">
                    <input type="hidden" name="transaction_type" id="transaction_type">
                    <input type="hidden" name="reason" id="reason">
                    <input type="hidden" name="roe" id="roe">
                    <input type="hidden" name="tax" id="tax">
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="submitBtn" class="btn btn-primary">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ðŸ”¹ Refund Approval Modal (Requires Slip/Proof File + Reason) -->
<div class="modal fade" id="refundApproveModal" tabindex="-1" aria-labelledby="refundApproveModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="refundApproveForm" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title text-white" id="refundApproveModalLabel">
                        <i class="fas fa-check-circle me-1"></i> Approve Client Refund
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-light border mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Client:</span>
                            <strong id="modal_refund_client">-</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Refund Amount:</span>
                            <strong class="text-danger fs-6" id="modal_refund_amount">-</strong>
                        </div>
                    </div>

                    <!-- Reason (Required) -->
                    <div class="mb-3">
                        <label for="refund_reason" class="form-label fw-bold">Approval Reason / Notes <span class="text-danger">*</span></label>
                        <input type="text" name="reason" id="refund_reason" class="form-control" placeholder="Reason for approving refund..." required>
                    </div>

                    <!-- Upload Slip / Proof (Required) -->
                    <div class="mb-3">
                        <label for="refund_file" class="form-label fw-bold">Refund Slip / Proof <span class="text-danger">*</span></label>
                        <input type="file" name="file" id="refund_file" class="form-control" accept="image/*,.pdf" required>
                        <div class="form-text">Attach the bank slip or transaction proof (PDF, JPG, PNG).</div>
                    </div>

                    <!-- Additional Remarks (Optional) -->
                    <div class="mb-3">
                        <label for="refund_remarks" class="form-label fw-bold">Admin Remarks (Optional)</label>
                        <textarea class="form-control" id="refund_remarks" name="remarks" rows="2" placeholder="Optional remarks for audit history..."></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-bold">
                        <i class="fas fa-check me-1"></i> Confirm & Approve Refund
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var remarkModal = document.getElementById('remarkModal');
        var remarkForm = document.getElementById('remarkForm');
        var submitBtn = document.getElementById('submitBtn');

        if (remarkModal) {
            remarkModal.addEventListener('show.bs.modal', function(event) {
                var button = event.relatedTarget; // Button that triggered the modal
                var actionUrl = button.getAttribute('data-action');
                var type = button.getAttribute('data-type');

                // Set form action dynamically
                remarkForm.action = actionUrl;

                // Update button text and color
                submitBtn.textContent = (type === 'accept') ? 'Accept Transaction' : 'Reject Transaction';
                submitBtn.className = (type === 'accept') ? 'btn btn-success' : 'btn btn-danger';

                // Fill hidden inputs (only for accept)
                document.getElementById('agent_id').value = button.getAttribute('data-agent') || '';
                document.getElementById('account_id').value = button.getAttribute('data-account') || '';
                document.getElementById('amount').value = button.getAttribute('data-amount') || '';
                document.getElementById('currency').value = button.getAttribute('data-currency') || '';
                document.getElementById('transaction_type').value = button.getAttribute('data-transaction_type') || '';
                document.getElementById('reason').value = button.getAttribute('data-reason') || '';
                document.getElementById('roe').value = button.getAttribute('data-roe') || '';
                document.getElementById('tax').value = button.getAttribute('data-tax') || '';
            });
        }

        var refundApproveModal = document.getElementById('refundApproveModal');
        var refundApproveForm = document.getElementById('refundApproveForm');
        if (refundApproveModal) {
            refundApproveModal.addEventListener('show.bs.modal', function(event) {
                var button = event.relatedTarget;
                var actionUrl = button.getAttribute('data-action');
                var client = button.getAttribute('data-client') || '-';
                var amount = button.getAttribute('data-amount') || '-';
                var reason = button.getAttribute('data-reason') || '';

                refundApproveForm.action = actionUrl;
                document.getElementById('modal_refund_client').textContent = client;
                document.getElementById('modal_refund_amount').textContent = amount;
                document.getElementById('refund_reason').value = reason;
                document.getElementById('refund_file').value = '';
                document.getElementById('refund_remarks').value = '';
            });
        }

        document.addEventListener('submit', async function(event) {
            var form = event.target;
            if (!form || !form.classList.contains('update-transaction-date-form')) {
                return;
            }
            event.preventDefault();

            var submitButton = form.querySelector('button[type="submit"]');
            var originalHtml = submitButton ? submitButton.innerHTML : '';
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            }

            try {
                var response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: new FormData(form)
                });
                var data = await response.json().catch(function() { return null; });

                if (response.ok && data && data.success) {
                    var cell = form.closest('td');
                    if (cell && data.transaction_date) {
                        cell.setAttribute('data-order', data.transaction_date);
                    }
                    if (typeof toastr !== 'undefined') {
                        toastr.success(data.message || 'Transaction date updated successfully.');
                    }
                } else {
                    var errMsg = (data && data.message) ? data.message : 'Failed to update transaction date.';
                    if (typeof toastr !== 'undefined') {
                        toastr.error(errMsg);
                    } else {
                        alert(errMsg);
                    }
                }
            } catch (error) {
                if (typeof toastr !== 'undefined') {
                    toastr.error('Network error while updating transaction date.');
                } else {
                    alert('Network error while updating transaction date.');
                }
            } finally {
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.innerHTML = originalHtml;
                }
            }
        });
    });
</script>

@endsection

