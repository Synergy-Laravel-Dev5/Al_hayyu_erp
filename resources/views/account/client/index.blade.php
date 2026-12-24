@extends('account.layout.master')
@section('page_title', 'Clients')
@section('main_section')
    <style>
        tr.refunded-client-row,
        tr.refunded-client-row > td,
        tr.refunded-client-row > th {
            background-color: #ffe5e5 !important;
            border-color: #f5c2c7 !important;
            color: #721c24 !important;
        }
        tr.refunded-client-row:hover,
        tr.refunded-client-row:hover > td,
        tr.refunded-client-row:hover > th {
            background-color: #ffd4d4 !important;
        }
        .badge-refunded {
            background-color: #dc3545 !important;
            color: #ffffff !important;
            font-weight: 600;
            font-size: 0.72rem;
            letter-spacing: 0.5px;
        }
    </style>

    @if ($errors->any())
        <div class="mb-3">
            @foreach ($errors->all() as $error)
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fa fa-exclamation-circle me-2"></i> {{ $error }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endforeach
        </div>
    @endif

    @php
        $selectedAgentName = '';
        if (request('agent_id') && isset($agents)) {
            $selectedUa = $agents->firstWhere('id', (int) request('agent_id'));
            $selectedAgentName = $selectedUa->name ?? '';
        }
    @endphp

    <div class="row">
        <div class="col-12">
            @if(request('status'))
                <div class="alert {{ request('status') === 'refunded' ? 'alert-danger' : 'alert-success' }} d-flex justify-content-between align-items-center mb-3 py-2 px-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas {{ request('status') === 'refunded' ? 'fa-undo' : 'fa-check-circle' }}"></i>
                        <span>Filtered by Status: <strong>{{ ucfirst(request('status')) }} Clients</strong> ({{ $clients->total() }} found)</span>
                    </div>
                    <a href="{{ route('account.clients.index') }}" class="btn btn-sm btn-outline-dark bg-white">
                        <i class="fas fa-times me-1"></i> Clear Filter
                    </a>
                </div>
            @endif

            @if(request('has_facility') == 1)
                <div class="alert alert-primary d-flex justify-content-between align-items-center mb-3 py-2 px-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-concierge-bell text-primary"></i>
                        <span>Filtered by <strong>Extra Facilities</strong> ({{ $clients->total() }} Clients found)</span>
                    </div>
                    <a href="{{ route('account.clients.index') }}" class="btn btn-sm btn-outline-dark bg-white">
                        <i class="fas fa-times me-1"></i> Clear Filter
                    </a>
                </div>
            @endif

            <div class="card shadow-sm rounded-3">
                <div class="card-body">
                    {{-- Header --}}
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                        <div>
                            <h3 class="card-title fs-4 fw-semibold mb-0">
                                <i class="fa fa-users me-2 text-primary"></i> Clients
                            </h3>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#agentFilterModal">
                                Search by HGO
                            </button>

                            <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#packageAmountFilterModal">
                                Search by Package amount
                            </button>

                            <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#passportFilterModal">
                                Search by Passport Number
                            </button>

                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#packageNameFilterModal">
                                Search by Package Name
                            </button>

                            @if (request('agent_id') || request('package_amount') || request('passport_no') || request('package_name') || request('has_facility') || request('status') || request('search'))
                                <a href="{{ route('account.clients.index') }}" class="btn btn-outline-danger btn-sm">
                                    Clear Filters
                                </a>
                            @endif

                            <a href="{{ route('account.clients.trash') }}" class="btn btn-outline-info btn-sm d-flex align-items-center">
                                <i class="fa fa-trash me-1"></i> View Trash
                            </a>
                            <a href="{{ route('account.clients.create') }}" class="btn btn-primary btn-sm d-flex align-items-center">
                                <i class="fa fa-plus-circle me-1"></i> Add Client
                            </a>
                        </div>
                    </div>
                    <hr>

                    {{-- Quick Status Filter Tabs --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div class="btn-group" role="group" aria-label="Client Status Filter">
                            <a href="{{ route('account.clients.index', request()->except(['status', 'page'])) }}"
                               class="btn btn-sm {{ !request('status') ? 'btn-primary' : 'btn-outline-primary' }}">
                                <i class="fas fa-list me-1"></i> All Clients ({{ ($activeClientsCount ?? 0) + ($refundedClientsCount ?? 0) }})
                            </a>
                            <a href="{{ route('account.clients.index', array_merge(request()->except(['status', 'page']), ['status' => 'active'])) }}"
                               class="btn btn-sm {{ request('status') === 'active' ? 'btn-success' : 'btn-outline-success' }}">
                                <i class="fas fa-check-circle me-1"></i> Active ({{ $activeClientsCount ?? 0 }})
                            </a>
                            <a href="{{ route('account.clients.index', array_merge(request()->except(['status', 'page']), ['status' => 'refunded'])) }}"
                               class="btn btn-sm {{ request('status') === 'refunded' ? 'btn-danger' : 'btn-outline-danger' }}">
                                <i class="fas fa-undo me-1"></i> Refunded ({{ $refundedClientsCount ?? 0 }})
                            </a>
                        </div>

                        @if(($refundedClientsCount ?? 0) > 0)
                            <div class="text-muted small">
                                <span class="d-inline-block rounded-circle me-1" style="width: 10px; height: 10px; background-color: #dc3545;"></span>
                                Red highlighted rows indicate refunded clients
                            </div>
                        @endif
                    </div>

                    {{-- Entries + Search Bar --}}
                    <form method="GET" action="{{ route('account.clients.index') }}" class="row g-2 align-items-center justify-content-between mb-3">
                        @foreach (request()->except(['search', 'per_page', 'page']) as $key => $val)
                            @if (!is_array($val))
                                <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                            @endif
                        @endforeach
                        <div class="col-auto d-flex align-items-center gap-2">
                            <label for="per_page" class="mb-0 text-muted small">Show</label>
                            <select name="per_page" id="per_page" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                                @foreach ([25, 50, 100, 200] as $size)
                                    <option value="{{ $size }}" {{ (int) request('per_page', 50) === $size ? 'selected' : '' }}>{{ $size }}</option>
                                @endforeach
                            </select>
                            <span class="text-muted small">entries</span>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <div class="input-group input-group-sm">
                                <input type="text" name="search" class="form-control"
                                    placeholder="Search name, CNIC, passport, app #, package, HGO..."
                                    value="{{ request('search') }}">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i> Search
                                </button>
                                @if (request('search'))
                                    <a href="{{ route('account.clients.index', request()->except(['search', 'page'])) }}" class="btn btn-outline-secondary" title="Clear Search">
                                        <i class="fas fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>

                    {{-- Table --}}
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover nowrap w-100 no-datatable">
                            <thead class="table-light">
                                <tr>
                                    <th>S.No</th>
                                    <th>Name</th>
                                    <th>CNIC</th>
                                    <th>Phone #</th>
                                    <th>WhatsApp #</th>
                                    <th>Package Name</th>
                                    <th>Category</th>
                                    <th>Hajj Application Number</th>
                                    <th>Passport #</th>
                                    <th>Package Amount</th>
                                    <th>Additional Facilities</th>
                                    <th>Mora 5% Guarantee</th>
                                    <th>HGO/Operator</th>
                                    <th>Total Amount</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($clients as $client)
                                    @php
                                        $facility = $client->additionalFacilities->sortByDesc('id')->first();
                                        $facilityAmount = $facility ? (float) $facility->amount : 0;
                                        $totalAmount = (float) $client->package_amount + $facilityAmount;
                                        $isRefunded = ((int) ($client->is_refunded ?? 0) === 1) || (strtolower(trim($client->payment_plan ?? '')) === 'refunded');
                                    @endphp
                                    <tr class="{{ $isRefunded ? 'table-danger refunded-client-row' : '' }}" @if($isRefunded) style="background-color: #ffe5e5 !important;" @endif>
                                        <td>{{ ($clients->firstItem() ?? 1) + $loop->index }}</td>
                                        <td>
                                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-1">
                                                <span class="fw-semibold">{{ $client->name }}</span>
                                                @if($isRefunded)
                                                    <span class="badge badge-refunded px-2 py-1 shadow-sm" title="This client has been refunded">
                                                        <i class="fas fa-undo me-1"></i> REFUNDED
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>{{ $client->cnic ?? '-' }}</td>
                                        <td>{{ $client->phone_number ?? '-' }}</td>
                                        <td>{{ $client->whatsapp_number ?? '-' }}</td>
                                        <td>
                                            @if($client->package_name)
                                                <span class="badge bg-primary text-wrap">{{ $client->package_name }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>
                                            @if($client->package_category)
                                                <span class="badge bg-info">{{ $client->package_category }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $client->application_no }}</td>
                                        <td>{{ $client->passport_no }}</td>
                                        <td>
                                            <span class="badge bg-primary">
                                                {{ number_format($client->package_amount, 2) }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($facility && !empty($facility->title))
                                                <div class="d-flex flex-column">
                                                    <span class="fw-bold text-dark fs-6">
                                                        {{ number_format($facility->amount, 2) }}
                                                    </span>
                                                    <span class="text-muted small">
                                                        {{ $facility->title }}
                                                    </span>
                                                </div>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-success">
                                                {{ number_format($client->mora_guarantee ?? ($client->package_amount * 0.05), 2) }}
                                            </span>
                                        </td>
                                        <td>{{ $client->agent->name ?? '-' }}</td>
                                        <td>
                                            <span class="badge bg-dark fs-6">
                                                {{ number_format($totalAmount, 2) }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <button type="button"
                                                class="btn btn-info btn-sm me-1 btn-additional-facility"
                                                title="Additional Facilities"
                                                data-bs-toggle="modal"
                                                data-bs-target="#additionalFacilityModal"
                                                data-client-id="{{ $client->id }}"
                                                data-client-name="{{ $client->name }}"
                                                data-title="{{ $facility->title ?? '' }}"
                                                data-amount="{{ $facility->amount ?? '' }}"
                                                data-description="{{ $facility->description ?? '' }}"
                                                data-action-url="{{ route('account.clients.additional-facility.store', $client->id) }}">
                                                <i class="fa fa-plus"></i>
                                            </button>
                                            <a href="{{ route('account.clients.edit', $client->id) }}"
                                                class="btn btn-warning btn-sm me-1" title="Edit Client">
                                                <i class="fa fa-edit"></i> Edit
                                            </a>
                                            @if (Auth::guard('account')->user()->role_id == 1 && Auth::guard('account')->user()->email != 'ahad@alazeem.com')
                                                <form action="{{ route('account.clients.destroy', $client->id) }}" method="POST"
                                                    style="display:inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm"
                                                        onclick="return confirm('Are you sure?')" title="Delete">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                        <div class="text-muted small">
                            @if ($clients->total() > 0)
                                Showing {{ $clients->firstItem() }} to {{ $clients->lastItem() }} of {{ $clients->total() }} entries
                            @else
                                Showing 0 entries
                            @endif
                        </div>
                        <div>{{ $clients->links('pagination::bootstrap-5') }}</div>
                    </div>
                </div>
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
                <form action="{{ route('account.clients.index') }}" method="GET">
                    <input type="hidden" name="package_amount" value="{{ request('package_amount') }}">
                    <input type="hidden" name="passport_no" value="{{ request('passport_no') }}">
                    <input type="hidden" name="package_name" value="{{ request('package_name') }}">
                    <div class="modal-body">
                        <div class="mb-3 position-relative">
                            <label for="agent_search_display" class="form-label">HGO</label>
                            <input type="text" class="form-control" id="agent_search_display" autocomplete="off"
                                placeholder="-- Select / search HGO --" value="{{ $selectedAgentName }}">
                            <input type="hidden" name="agent_id" id="agent_id_hidden" value="{{ request('agent_id') }}">

                            <div id="agentOptionsList" class="list-group shadow-sm"
                                style="display:none; position:absolute; z-index:2000; width:100%; max-height:220px; overflow-y:auto;">
                                @foreach ($agents as $agent)
                                    <a href="#" class="list-group-item list-group-item-action agent-option text-truncate"
                                        data-value="{{ $agent->id }}" title="{{ $agent->name }}">
                                        {{ $agent->name }}
                                    </a>
                                @endforeach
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

    <!-- 🔹 Modal for Package Amount Filter -->
    <div class="modal fade" id="packageAmountFilterModal" tabindex="-1" aria-labelledby="packageAmountFilterModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="packageAmountFilterModalLabel">Search by Package Amount</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.clients.index') }}" method="GET">
                    <input type="hidden" name="agent_id" value="{{ request('agent_id') }}">
                    <input type="hidden" name="passport_no" value="{{ request('passport_no') }}">
                    <input type="hidden" name="package_name" value="{{ request('package_name') }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="package_amount_input" class="form-label">Package Amount</label>
                            <input type="number" step="any" class="form-control" id="package_amount_input" name="package_amount"
                                value="{{ request('package_amount') }}" placeholder="Enter Package Amount">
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

    <!-- 🔹 Modal for Passport Number Filter -->
    <div class="modal fade" id="passportFilterModal" tabindex="-1" aria-labelledby="passportFilterModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="passportFilterModalLabel">Search by Passport Number</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.clients.index') }}" method="GET">
                    <input type="hidden" name="agent_id" value="{{ request('agent_id') }}">
                    <input type="hidden" name="package_amount" value="{{ request('package_amount') }}">
                    <input type="hidden" name="package_name" value="{{ request('package_name') }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="passport_no_input" class="form-label">Passport Number</label>
                            <input type="text" class="form-control" id="passport_no_input" name="passport_no"
                                value="{{ request('passport_no') }}" placeholder="Enter Passport Number">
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

    <!-- 🔹 Modal for Package Name Filter -->
    <div class="modal fade" id="packageNameFilterModal" tabindex="-1" aria-labelledby="packageNameFilterModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="packageNameFilterModalLabel">Search by Package Name</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.clients.index') }}" method="GET">
                    <input type="hidden" name="agent_id" value="{{ request('agent_id') }}">
                    <input type="hidden" name="package_amount" value="{{ request('package_amount') }}">
                    <input type="hidden" name="passport_no" value="{{ request('passport_no') }}">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="package_name_input" class="form-label">Package Name</label>
                            <input type="text" class="form-control" id="package_name_input" name="package_name"
                                value="{{ request('package_name') }}" placeholder="Enter Package Name">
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

    <!-- 🔹 Modal for Additional Facilities -->
    <div class="modal fade" id="additionalFacilityModal" tabindex="-1" aria-labelledby="additionalFacilityModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="additionalFacilityModalLabel">
                        <i class="fa fa-concierge-bell me-2 text-primary"></i>Additional Facilities - <span id="modalClientName"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="additionalFacilityForm" method="POST" action="">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="facility_title" class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="facility_title" name="title" required placeholder="e.g. VIP Tent, Special Transport, Wheelchair">
                        </div>
                        <div class="mb-3">
                            <label for="facility_amount" class="form-label fw-semibold">Amount <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="facility_amount" name="amount" required placeholder="0.00">
                        </div>
                        <div class="mb-3">
                            <label for="facility_description" class="form-label fw-semibold">Description <span class="text-muted small">(optional)</span></label>
                            <textarea class="form-control" id="facility_description" name="description" rows="3" placeholder="Enter details or notes regarding this facility..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-save me-1"></i> Save Facility
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('additionalFacilityModal');
            if (modal) {
                modal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    if (!button) return;
                    document.getElementById('modalClientName').textContent = button.getAttribute('data-client-name') || '';
                    document.getElementById('facility_title').value = button.getAttribute('data-title') || '';
                    document.getElementById('facility_amount').value = button.getAttribute('data-amount') || '';
                    document.getElementById('facility_description').value = button.getAttribute('data-description') || '';
                    document.getElementById('additionalFacilityForm').action = button.getAttribute('data-action-url') || '';
                });
            }
        });

        (function() {
            const input = document.getElementById('agent_search_display');
            const hidden = document.getElementById('agent_id_hidden');
            const list = document.getElementById('agentOptionsList');
            if (!input || !hidden || !list) return;

            input.addEventListener('click', function(e) { e.stopPropagation(); list.style.display = 'block'; });
            input.addEventListener('input', function() {
                const q = input.value.trim().toLowerCase();
                list.querySelectorAll('.agent-option').forEach(function(item) {
                    item.style.display = item.textContent.trim().toLowerCase().includes(q) ? 'block' : 'none';
                });
                hidden.value = '';
                list.style.display = 'block';
            });
            list.querySelectorAll('.agent-option').forEach(function(item) {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    hidden.value = this.dataset.value;
                    input.value = this.textContent.trim();
                    list.style.display = 'none';
                });
            });
            document.addEventListener('click', function(e) {
                if (!list.contains(e.target) && e.target !== input) list.style.display = 'none';
            });
        })();
    </script>
@endsection
