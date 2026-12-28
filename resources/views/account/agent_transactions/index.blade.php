@extends('account.layout.master')
@section('page_title', 'HGO Transactions')
@section('main_section')
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif

    @php
        $selectedAgentName = '';
        if (request('agent_id') && isset($uniqueAgents)) {
            $selectedUa = $uniqueAgents->firstWhere('user_id', (int) request('agent_id'));
            $selectedAgentName = $selectedUa->agent->name ?? '';
        }
    @endphp

    <div class="row">
        <div class="col-12">
            {{-- Navigation Tabs between HGO & Client Transactions --}}
            <div class="d-flex align-items-center mb-3 gap-2">
                <a href="{{ route('account.agent-transactions.index') }}" class="btn btn-primary fw-bold shadow-sm">
                    <i class="fas fa-building me-1"></i> HGO To Munazzam
                </a>
                <a href="{{ route('account.client-transactions.index') }}" class="btn btn-outline-secondary fw-semibold shadow-sm">
                    <i class="fas fa-users me-1"></i> HGO To Client
                </a>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="row">
                            <div class="col-lg-10">
                                <h3 class="card-title fs-4 fw-semibold">HGO To Munazzam Transactions</h3>
                            </div>
                        </div>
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

                            @if (request('reference_no') || request('from_date') || request('agent_id') || request('bank_id'))
                                <a href="{{ route('account.agent-transactions.index') }}" class="btn btn-outline-danger">
                                    Clear Filters
                                </a>
                            @endif

                            @if (Auth::guard('account')->user()->user_role == 0)
                                <a href="{{ route('account.agent-transactions.create') }}"
                                    class="btn btn-success waves-effect waves-light fw-semibold">
                                    <i class="fa fa-plus-circle me-1"></i> Add HGO Transaction
                                </a>
                            @endif
                        </div>
                    </div>

                    <hr>

                    <div class="table-responsive">
                    <table id="datatable" class="table table-bordered dt-responsive nowrap w-100">
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>HGO</th>
                                <th>Account</th>
                                <th>Bank</th>
                                <th>Reference No</th>
                                <th>Amount</th>
                                <th>Currency</th>
                                <th>Transaction Type</th>
                                <th>Transaction Date</th>
                                <th>Hajj Season</th>
                                <th>Reason</th>
                                {{-- <th>Remarks</th> --}}
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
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
                                @endphp

                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <span class="d-inline-block text-truncate" style="max-width: 120px;"
                                            title="{{ $transaction->agent->name ?? 'Bank Account' }}">
                                            {{ $transaction->agent->name ?? 'Bank Account' }}
                                        </span>
                                    </td>
                                    <td>{{ $transaction->account->name ?? 'Vendor E Wallet' }}</td>
                                    <td>{{ $transaction->bank->name ?? $transaction->parent?->bank?->name ?? 'N/A' }}</td>
                                    <td class="reference_no">{{ $transaction->reference_no ?? $transaction->parent?->reference_no }}</td>
                                    <td>{{ number_format($amounts, 2) }}</td>
                                    <td>{{ $transaction->currency }}</td>
                                    <td>
                                        {{ $transaction->transaction_type }}
                                        @if ($transaction->parent && $transaction->parent->from_account == 3)
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle ms-1">OPAP</span>
                                        @endif
                                    </td>
                                    <td>{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d-m-Y') }}</td>
                                    <td>
                                        <span class="badge bg-info-subtle text-info border border-info-subtle">
                                            {{ $transaction->hajjSeason->name ?? 'N/A' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="d-inline-block text-truncate" style="max-width: 150px;"
                                            title="{{ $transaction->reason }}">
                                            {{ $transaction->reason }}
                                        </span>
                                    </td>
                                    {{-- <td>{{ $transaction->remarks ?? '-' }}</td> --}}
                                    <td>
                                        @if (Auth::guard('account')->user()->role_id == 1)
                                            @if ($transaction->parent && $transaction->parent->from_account == 3)
                                                <a href="{{ route('account.agent-transactions.detail', $transaction->id) }}"
                                                    class="btn btn-sm btn-info" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            @else
                                                <form action="{{ route('account.agent-transactions.destroy', $transaction->id) }}"
                                                    method="POST" class="d-inline delete-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="button" class="btn btn-danger btn-sm delete-btn">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                                <a href="{{ route('account.agent-transactions.edit', $transaction->id) }}"
                                                    class="btn btn-sm btn-success">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="{{ route('account.agent-transactions.detail', $transaction->id) }}"
                                                    class="btn btn-sm btn-info">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            @endif
                                        @endif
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
                <form action="{{ route('account.agent-transactions.index') }}" method="GET">
                    <input type="hidden" name="from_date" value="{{ request('from_date') }}">
                    <input type="hidden" name="to_date" value="{{ request('to_date') }}">
                    <input type="hidden" name="agent_id" value="{{ request('agent_id') }}">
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
                <form action="{{ route('account.agent-transactions.index') }}" method="GET">
                    <input type="hidden" name="reference_no" value="{{ request('reference_no') }}">
                    <input type="hidden" name="agent_id" value="{{ request('agent_id') }}">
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

    <!-- 🔹 Modal for HGO Filter -->
    <div class="modal fade" id="agentFilterModal" tabindex="-1" aria-labelledby="agentFilterModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="agentFilterModalLabel">Search by HGO</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.agent-transactions.index') }}" method="GET">
                    <input type="hidden" name="reference_no" value="{{ request('reference_no') }}">
                    <input type="hidden" name="from_date" value="{{ request('from_date') }}">
                    <input type="hidden" name="to_date" value="{{ request('to_date') }}">
                    <div class="modal-body">
                        <div class="mb-3 position-relative">
                            <label for="agent_search_display" class="form-label">HGO</label>
                            <input type="text" class="form-control" id="agent_search_display" autocomplete="off"
                                placeholder="-- Select / search HGO --" value="{{ $selectedAgentName }}">
                            <input type="hidden" name="agent_id" id="agent_id_hidden"
                                value="{{ request('agent_id') }}">

                            <div id="agentOptionsList" class="list-group shadow-sm"
                                style="display:none; position:absolute; z-index:2000; width:100%; max-height:220px; overflow-y:auto;">
                                @if(isset($uniqueAgents))
                                    @foreach ($uniqueAgents as $ua)
                                        <a href="#"
                                            class="list-group-item list-group-item-action agent-option text-truncate"
                                            data-value="{{ $ua->user_id }}" title="{{ $ua->agent->name ?? 'N/A' }}">
                                            {{ $ua->agent->name ?? 'N/A' }}
                                        </a>
                                    @endforeach
                                @endif
                            </div>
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
                <form action="{{ route('account.agent-transactions.index') }}" method="GET">
                    <input type="hidden" name="reference_no" value="{{ request('reference_no') }}">
                    <input type="hidden" name="from_date" value="{{ request('from_date') }}">
                    <input type="hidden" name="to_date" value="{{ request('to_date') }}">
                    <input type="hidden" name="agent_id" value="{{ request('agent_id') }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="bank_id_filter" class="form-label">Bank</label>
                            <select name="bank_id" class="form-select" id="bank_id_filter">
                                <option value="">Select Bank</option>
                                @foreach (\App\Models\Bank::all() as $bank)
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

    <script>
        document.querySelectorAll('.delete-btn').forEach(button => {
            button.addEventListener('click', function() {
                let form = this.closest('form');
                if (confirm("Are you sure you want to delete this?")) {
                    form.submit();
                }
            });
        });

        // Searchable HGO picker
        (function() {
            const input = document.getElementById('agent_search_display');
            const hidden = document.getElementById('agent_id_hidden');
            const list = document.getElementById('agentOptionsList');

            if (!input || !hidden || !list) return;

            function openList() {
                list.style.display = 'block';
            }

            function closeList() {
                list.style.display = 'none';
            }

            input.addEventListener('click', function(e) {
                e.stopPropagation();
                openList();
            });

            input.addEventListener('input', function() {
                const q = input.value.trim().toLowerCase();
                list.querySelectorAll('.agent-option').forEach(function(item) {
                    item.style.display = item.textContent.trim().toLowerCase().includes(q) ? 'block' : 'none';
                });
                hidden.value = '';
                openList();
            });

            list.querySelectorAll('.agent-option').forEach(function(item) {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    hidden.value = this.dataset.value;
                    input.value = this.textContent.trim();
                    closeList();
                });
            });

            document.addEventListener('click', function(e) {
                if (!list.contains(e.target) && e.target !== input) {
                    closeList();
                }
            });
        })();
    </script>

    @include('partials.server_datatable_js', ['perPage' => 50])
@endsection
