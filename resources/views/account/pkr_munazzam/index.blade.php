@extends('account.layout.master')
@section('page_title', 'HGO To HGO PKR')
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
            $selectedUa = $uniqueAgents->firstWhere('id', (int) request('agent_id')) ?? $uniqueAgents->firstWhere('user_id', (int) request('agent_id'));
            $selectedAgentName = $selectedUa->name ?? ($selectedUa->agent->name ?? '');
        }
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h3 class="card-title fs-4 fw-semibold text-dark mb-0">HGO to HGO (PKR) Transactions</h3>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#referenceModal">
                                <i class="bx bx-search me-1"></i> Search by Ref
                            </button>

                            <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#dateFilterModal">
                                <i class="bx bx-calendar me-1"></i> Date Range
                            </button>

                            <button class="btn btn-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#agentFilterModal">
                                <i class="bx bx-user me-1"></i> Search by HGO
                            </button>

                            @if (request('reference_no') || request('from_date') || request('agent_id'))
                                <a href="{{ route('account.pkr_munazzam.show') }}" class="btn btn-danger btn-sm">
                                    <i class="bx bx-reset me-1"></i> Reset
                                </a>
                            @endif

                            <a href="{{ route('account.pkr_munazzam.create') }}" class="btn btn-primary btn-sm waves-effect waves-light">
                                <i class="bx bx-plus-circle me-1"></i> Add Transaction
                            </a>
                        </div>
                    </div>

                    <div class="row d-flex justify-content-end align-items-end mb-3">
                        <div class="col-md-4">
                            <label for="hgoFilter" class="form-label fw-semibold">Quick Filter by HGO</label>
                            <select id="hgoFilter" class="form-select form-select-sm">
                                <option value="">All HGOs</option>
                                @foreach ($hgoNames as $hgoName)
                                    <option value="{{ $hgoName }}">{{ $hgoName }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="datatable" class="table table-bordered table-hover align-middle dt-responsive nowrap w-100">
                            <thead class="table-light">
                                <tr>
                                    <th>S.No</th>
                                    <th>HGO</th>
                                    <th>Account</th>
                                    <th>Amount</th>
                                    <th>Currency</th>
                                    <th>Transaction Date</th>
                                    <th>Type</th>
                                    <th>Proof of Payment</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($transactions as $transaction)
                                    @php
                                        if ($transaction->transaction_type == 'Credit') {
                                            if ($transaction->currency == 'PKR') {
                                                $amounts = $transaction->amount / ($transaction->roe > 0 ? $transaction->roe : 1) - (float)($transaction->tax ?? 0) - (float)($transaction->remittance_tax ?? 0) - (float)($transaction->third_party ?? 0);
                                            } else {
                                                $amounts = $transaction->amount * ($transaction->roe > 0 ? $transaction->roe : 1) - (float)($transaction->tax ?? 0) - (float)($transaction->remittance_tax ?? 0) - (float)($transaction->third_party ?? 0);
                                            }
                                        } else {
                                            $amounts = $transaction->amount * ($transaction->roe > 0 ? $transaction->roe : 1);
                                        }
                                    @endphp

                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="fw-semibold">{{ $transaction->agent->name ?? 'N/A' }}</td>
                                        <td>{{ $transaction->account->name ?? 'Collection Account (PKR)' }}</td>
                                        <td class="fw-bold">{{ number_format($amounts, 2) }}</td>
                                        <td><span class="badge bg-soft-info text-info">{{ $transaction->currency }}</span></td>
                                        <td>{{ \Carbon\Carbon::parse($transaction->transaction_date)->format('d-M-Y') }}</td>
                                        <td>
                                            @if ($transaction->transaction_type == 'Debit')
                                                <span class="badge bg-success">Debit (In)</span>
                                            @else
                                                <span class="badge bg-danger">Credit (Out)</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($transaction->image)
                                                <a href="{{ asset('assets/agent_transactions/' . $transaction->image) }}"
                                                    target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">
                                                    <i class="bx bx-image me-1"></i> View
                                                </a>
                                            @else
                                                <span class="text-muted small">No Proof</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <a href="{{ route('account.pkr_munazzam.edit', $transaction->id) }}" class="btn btn-primary btn-sm py-0 px-2">
                                                    <i class="bx bx-edit"></i>
                                                </a>
                                                <form action="{{ route('account.pkr_munazzam.destroy', $transaction->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm py-0 px-2 btn-delete">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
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

    <!-- Modals for Searching -->
    <!-- Reference Filter Modal -->
    <div class="modal fade" id="referenceModal" tabindex="-1" aria-labelledby="referenceModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('account.pkr_munazzam.show') }}" method="GET">
                    <div class="modal-header">
                        <h5 class="modal-title" id="referenceModalLabel">Search by Reference No</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="reference_no" class="form-label">Reference No</label>
                            <input type="text" class="form-control" name="reference_no" id="reference_no"
                                value="{{ request('reference_no') }}" placeholder="Enter reference number">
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

    <!-- Date Filter Modal -->
    <div class="modal fade" id="dateFilterModal" tabindex="-1" aria-labelledby="dateFilterModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('account.pkr_munazzam.show') }}" method="GET">
                    <div class="modal-header">
                        <h5 class="modal-title" id="dateFilterModalLabel">Filter by Date Range</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="from_date" class="form-label">From Date</label>
                            <input type="date" class="form-control" name="from_date" id="from_date"
                                value="{{ request('from_date') }}">
                        </div>
                        <div class="mb-3">
                            <label for="to_date" class="form-label">To Date</label>
                            <input type="date" class="form-control" name="to_date" id="to_date"
                                value="{{ request('to_date') }}">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Filter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Agent Filter Modal -->
    <div class="modal fade" id="agentFilterModal" tabindex="-1" aria-labelledby="agentFilterModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('account.pkr_munazzam.show') }}" method="GET">
                    <div class="modal-header">
                        <h5 class="modal-title" id="agentFilterModalLabel">Filter by HGO</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3 position-relative">
                            <label for="agent_search_display" class="form-label">HGO</label>
                            <input type="text" class="form-control" id="agent_search_display" autocomplete="off"
                                placeholder="-- Select / Search HGO --" value="{{ $selectedAgentName }}">
                            <input type="hidden" name="agent_id" id="agent_id_hidden" value="{{ request('agent_id') }}">

                            <div id="agentOptionsList" class="list-group shadow-sm"
                                style="display:none; position:absolute; z-index:2000; width:100%; max-height:220px; overflow-y:auto;">
                                @if(isset($uniqueAgents))
                                    @foreach ($uniqueAgents as $ua)
                                        @php
                                            $optId = $ua->id ?? ($ua->user_id ?? '');
                                            $optName = $ua->name ?? ($ua->agent->name ?? 'N/A');
                                        @endphp
                                        <a href="#" class="list-group-item list-group-item-action agent-option text-truncate"
                                            data-value="{{ $optId }}" title="{{ $optName }}">
                                            {{ $optName }}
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
        document.addEventListener('DOMContentLoaded', function() {
            const hgoFilter = document.getElementById('hgoFilter');
            if (hgoFilter) {
                hgoFilter.addEventListener('change', function() {
                    const selected = this.value.toLowerCase();
                    const rows = document.querySelectorAll('#datatable tbody tr');
                    rows.forEach(row => {
                        const hgoName = row.cells[1]?.innerText.toLowerCase();
                        row.style.display = (!selected || hgoName.includes(selected)) ? '' : 'none';
                    });
                });
            }

            // Searchable HGO modal input
            const input = document.getElementById('agent_search_display');
            const hidden = document.getElementById('agent_id_hidden');
            const list = document.getElementById('agentOptionsList');

            if (input && hidden && list) {
                function openList() { list.style.display = 'block'; }
                function closeList() { list.style.display = 'none'; }

                input.addEventListener('focus', openList);
                input.addEventListener('input', function() {
                    openList();
                    const q = this.value.trim().toLowerCase();
                    list.querySelectorAll('.agent-option').forEach(function(item) {
                        const txt = item.textContent.trim().toLowerCase();
                        item.style.display = txt.includes(q) ? '' : 'none';
                    });
                });

                list.addEventListener('click', function(e) {
                    const target = e.target.closest('.agent-option');
                    if (!target) return;
                    e.preventDefault();
                    hidden.value = target.getAttribute('data-value');
                    input.value = target.textContent.trim();
                    closeList();
                });

                document.addEventListener('click', function(e) {
                    if (!e.target.closest('#agentFilterModal .position-relative')) {
                        closeList();
                    }
                });
            }
        });
    </script>
    @endpush
    @include('partials.server_datatable_js', ['perPage' => 50])
@endsection
