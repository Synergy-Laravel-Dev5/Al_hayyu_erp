@extends('account.layout.master')
@section('page_title', 'Munazzam Expenses')
@section('main_section')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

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
            $selectedUa = $uniqueAgents->firstWhere('id', (int) request('agent_id')) ?? $uniqueAgents->firstWhere('user_id', (int) request('agent_id'));
            $selectedAgentName = $selectedUa->name ?? $selectedUa->agent->name ?? '';
        }
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h3 class="card-title fs-4 fw-semibold mb-0">Munazzam Expenses</h3>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#referenceModal">
                                Search by Reference No
                            </button>

                            <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#dateFilterModal">
                                Search by Date Range
                            </button>

                            <button class="btn btn-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#agentFilterModal">
                                Search by HGO
                            </button>

                            @if (request('reference_no') || request('from_date') || request('agent_id'))
                                <a href="{{ route('account.munazzam-expenses.index') }}" class="btn btn-outline-danger btn-sm">
                                    Clear Filters
                                </a>
                            @endif

                            <a href="{{ route('account.munazzam-expenses.report') }}" class="btn btn-info btn-sm">
                                Expense Report
                            </a>

                            <a href="{{ route('account.munazzam-expenses.create') }}"
                                class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 waves-effect waves-light shadow-sm">
                                <i class="fa fa-plus-circle me-1"></i> Add Munazzam Expense
                            </a>
                        </div>
                    </div>

                    <hr>

                    <div style="overflow-x:auto;">
                        <table id="transactionTable" class="table table-bordered dt-responsive nowrap w-100">
                            <thead>
                                <tr>
                                    <th>S.No</th>
                                    <th>Date</th>
                                    <th>Munazzam User</th>
                                    <th>Bank</th>
                                    <th>Reference No</th>
                                    <th>Expense Category</th>
                                    <th>Amount</th>
                                    <th>Currency</th>
                                    <th>Hajj Season</th>
                                    <th>Reason</th>
                                    <th>Proof</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($expenses as $exp)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ \Carbon\Carbon::parse($exp->transaction_date)->format('d-m-Y') }}</td>
                                        <td>{{ $exp->user->name ?? 'Munazzam Admin' }}</td>
                                        <td>{{ $exp->bank->name ?? 'General Bank' }}</td>
                                        <td class="reference_no">{{ $exp->reference_no }}</td>
                                        <td>
                                            <span class="badge bg-secondary rounded-pill px-2 py-1">
                                                {{ $exp->expense_type ?? 'Expense' }}
                                            </span>
                                        </td>
                                        <td class="fw-bold text-danger">{{ number_format($exp->amount, 2) }}</td>
                                        <td>{{ $exp->currency }}</td>
                                        <td>
                                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-20 px-2 py-1">
                                                {{ $exp->hajjSeason->name ?? 'Hajj ' . \Carbon\Carbon::parse($exp->transaction_date)->format('Y') }}
                                            </span>
                                        </td>
                                        <td>{{ $exp->reason ?? '-' }}</td>
                                        <td>
                                            @if ($exp->image)
                                                <a href="{{ asset('assets/munazzam_expenses/' . $exp->image) }}" target="_blank">View Proof</a>
                                            @else
                                                <p>No Proof Found</p>
                                            @endif
                                        </td>
                                        <td class="text-center text-nowrap">
                                            @if (Auth::guard('account')->user()->role_id == 1)
                                                <div class="d-flex align-items-center justify-content-center gap-1 text-nowrap">
                                                    <a href="{{ route('account.munazzam-expenses.edit', $exp->id) }}" class="btn btn-sm btn-outline-success py-1 px-2" title="Edit Expense">
                                                        <i class="mdi mdi-pencil"></i>
                                                    </a>
                                                    <form action="{{ route('account.munazzam-expenses.destroy', $exp->id) }}" method="POST" class="d-inline mb-0 delete-form">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2 btn-delete" title="Delete Expense">
                                                            <i class="mdi mdi-delete"></i>
                                                        </button>
                                                    </form>
                                                </div>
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

    <!-- 🔹 Modal for Reference No -->
    <div class="modal fade" id="referenceModal" tabindex="-1" aria-labelledby="referenceModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="referenceModalLabel">Search by Reference No</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.munazzam-expenses.index') }}" method="GET">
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
                <form action="{{ route('account.munazzam-expenses.index') }}" method="GET">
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

    <!-- 🔹 Modal for Agent Filter -->
    <div class="modal fade" id="agentFilterModal" tabindex="-1" aria-labelledby="agentFilterModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="agentFilterModalLabel">Search by HGO</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.munazzam-expenses.index') }}" method="GET">
                    <input type="hidden" name="reference_no" value="{{ request('reference_no') }}">
                    <input type="hidden" name="from_date" value="{{ request('from_date') }}">
                    <input type="hidden" name="to_date" value="{{ request('to_date') }}">
                    <div class="modal-body">
                        <div class="mb-3 position-relative">
                            <label for="agent_search_display" class="form-label">HGO / User</label>
                            <input type="text" class="form-control" id="agent_search_display" autocomplete="off"
                                placeholder="-- Select / search HGO / User --" value="{{ $selectedAgentName }}">
                            <input type="hidden" name="agent_id" id="agent_id_hidden"
                                value="{{ request('agent_id') }}">

                            <div id="agentOptionsList" class="list-group shadow-sm"
                                style="display:none; position:absolute; z-index:2000; width:100%; max-height:220px; overflow-y:auto;">
                                @if(isset($uniqueAgents))
                                    @foreach ($uniqueAgents as $ua)
                                        <a href="#"
                                            class="list-group-item list-group-item-action agent-option text-truncate"
                                            data-value="{{ $ua->id ?? $ua->user_id }}" title="{{ $ua->name ?? $ua->agent->name ?? 'N/A' }}">
                                            {{ $ua->name ?? $ua->agent->name ?? 'N/A' }}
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

    @push('scripts')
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
    @endpush
@endsection
