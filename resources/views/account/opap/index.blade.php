@extends('account.layout.master')
@section('page_title', 'Munazzam To Remittance')
@section('main_section')
    @if (isset($errors) && $errors->any())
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
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="card-title fs-4 fw-semibold">Munazzam To Remittance</h3>
                        <div>
                            <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#referenceModal">
                                Search by Reference No
                            </button>
                            <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#dateFilterModal">
                                Search by Date Range
                            </button>
                            <button class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#agentFilterModal">
                                Search by HGO
                            </button>

                            @if (request('reference_no') || request('from_date') || request('agent_id'))
                                <a href="{{ route('account.opap.index') }}" class="btn btn-outline-danger">
                                    Clear Filters
                                </a>
                            @endif

                            <a href="{{ route('account.opap.create') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 waves-effect waves-light shadow-sm ms-2">
                                <i class="fa fa-plus-circle me-1"></i> Add Transaction
                            </a>
                        </div>
                    </div>
                    <script>
                        $(window).on('load', function() {
                            if ($.fn.DataTable.isDataTable('#datatable')) {
                                var table = $('#datatable').DataTable();
                                $('#hgoFilter').on('change', function() {
                                    var selected = $(this).val();
                                    table.column(2).search(selected ? selected : '').draw();
                                });
                            }
                        });
                    </script>

                    <hr>

                    <table id="datatable" class="table table-bordered dt-responsive nowrap w-100">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Account</th>
                                <th>Bank</th>
                                <th>HGO</th>
                                <th>Reference</th>
                                <th>Amount</th>
                                <th>Remittance Tax</th>
                                <th>Currency</th>
                                <th>Reason</th>
                                <th>Hajj Season</th>
                                {{-- <th>Approve / Reject Remarks</th> --}}
                                @if (!(Auth::guard('account')->user()->role_id == 1 && Auth::guard('account')->user()->view_only == 1))
                                     <th>Action</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($opaps as $opap)
                                <tr>
                                    <td>{{ $opap->transaction_date }}</td>
                                    <td>
                                        {{ $opap->account->name ?? ($opap->account_id == 1 ? 'Collection Account (PKR)' : ($opap->account_id == 2 ? 'Munazzam (USD)' : 'N/A')) }}
                                    </td>
                                    <td>{{ $opap->bank->name ?? 'N/A' }}</td>
                                    <td>{{ $opap->agent->name ?? 'N/A' }}</td>
                                    <td>{{ $opap->reference_no }}</td>
                                    <td>{{ number_format($opap->total_amount, 2) }}</td>
                                    <td>{{ number_format($opap->total_tax, 2) }}</td>
                                    <td>{{ $opap->currency }}</td>
                                    <td>{{ $opap->reason }}</td>
                                    <td>
                                        <span class="badge bg-info-subtle text-info border border-info-subtle">
                                            {{ $opap->hajjSeason->name ?? 'N/A' }}
                                        </span>
                                    </td>
                                    {{-- <td>{{ $opap->remarks ?? 'N/A' }}</td> --}}
                                    @if (!(Auth::guard('account')->user()->role_id == 1 && Auth::guard('account')->user()->view_only == 1))
                                        <td class="text-center text-nowrap">
                                            @if (Auth::guard('account')->user()->role_id == 1)
                                                <div class="d-flex align-items-center justify-content-center gap-1 text-nowrap">
                                                    <!-- View Button -->
                                                    <a href="{{ route('account.opap.show', $opap->id) }}" class="btn btn-sm btn-outline-info py-1 px-2" title="View Transaction">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>

                                                    <!-- Edit / Search Button -->
                                                    <form action="{{ route('account.opap.search') }}" method="GET" class="d-inline mb-0">
                                                        <input type="hidden" name="reference_no" value="{{ $opap->reference_no }}">
                                                        <button type="submit" class="btn btn-sm btn-outline-success py-1 px-2" title="Edit Transaction">
                                                            <i class="mdi mdi-pencil"></i>
                                                        </button>
                                                    </form>

                                                    <!-- Delete Button -->
                                                    <form action="{{ route('account.opap.destroy', $opap->id) }}" method="POST" class="d-inline mb-0 delete-form">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2 btn-delete" title="Delete Transaction">
                                                            <i class="mdi mdi-delete"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                        </td>
                                    @endif

                                </tr>
                            @endforeach

                        </tbody>
                    </table>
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
                <form action="{{ route('account.opap.index') }}" method="GET">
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
                <form action="{{ route('account.opap.index') }}" method="GET">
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
    <div class="modal fade" id="agentFilterModal" tabindex="-1" aria-labelledby="agentFilterModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="agentFilterModalLabel">Search by HGO</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.opap.index') }}" method="GET">
                    <input type="hidden" name="reference_no" value="{{ request('reference_no') }}">
                    <input type="hidden" name="from_date" value="{{ request('from_date') }}">
                    <input type="hidden" name="to_date" value="{{ request('to_date') }}">
                    <div class="modal-body">
                        <div class="mb-3 position-relative">
                            <label for="agent_search_display" class="form-label">HGO</label>
                            <input type="text" class="form-control" id="agent_search_display" autocomplete="off"
                                placeholder="-- Select / Search HGO --" value="{{ $selectedAgentName }}">
                            <input type="hidden" name="agent_id" id="agent_id_hidden"
                                value="{{ request('agent_id') }}">

                            <div id="agentOptionsList" class="list-group shadow-sm"
                                style="display:none; position:absolute; z-index:2000; width:100%; max-height:220px; overflow-y:auto;">
                                @if(isset($uniqueAgents))
                                    @foreach ($uniqueAgents as $ua)
                                        @php
                                            $optId = $ua->id ?? ($ua->user_id ?? '');
                                            $optName = $ua->name ?? ($ua->agent->name ?? 'N/A');
                                        @endphp
                                        <a href="#"
                                            class="list-group-item list-group-item-action agent-option text-truncate"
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

    <!-- SweetAlert2 CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.addEventListener('click', function(e) {
                const button = e.target.closest('.btn-delete');
                if (!button) return;

                e.preventDefault();
                const form = button.closest('.delete-form');

                Swal.fire({
                    title: 'Are you sure?',
                    text: "This transaction will be permanently deleted!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });

        // 🔹 Custom confined, searchable agent picker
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
                    item.style.display = item.textContent.trim().toLowerCase().includes(q) ? 'block' :
                        'none';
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
@endsection
