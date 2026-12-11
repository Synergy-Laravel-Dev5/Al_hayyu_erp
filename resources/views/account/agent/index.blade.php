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

    <style>
        /* ═══ RESPONSIVE FIX ═══ */
        .agent-card, .card {
            overflow: hidden;
            max-width: 100%;
        }
        .table-responsive {
            overflow-x: auto;
            overflow-y: visible;
            max-width: 100%;
            width: 100%;
            display: block;
            -webkit-overflow-scrolling: touch;
        }
        .table-responsive::-webkit-scrollbar { height: 6px; }
        .table-responsive::-webkit-scrollbar-thumb { background: #C9A84C; border-radius: 3px; }
        .table-responsive::-webkit-scrollbar-track { background: #F4F0E8; }

        #datatable thead th {
            font-size: 11.5px;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: .3px;
            padding: 10px 8px;
            white-space: normal;
            vertical-align: middle;
            background: #F8FAF7;
        }
        #datatable tbody td {
            font-size: 12.5px;
            padding: 10px 8px;
            vertical-align: middle;
            white-space: normal;
            word-break: break-word;
        }
        #datatable {
            table-layout: auto;
            width: 100%;
            margin-bottom: 0;
        }
        .progress {
            height: 8px;
            border-radius: 8px;
            background: #F4F0E8;
        }
        .progress-bar {
            font-size: 10px;
            line-height: 8px;
            font-weight: 600;
        }
        .dropdown-menu {
            z-index: 1050;
            font-size: 13px;
        }
        .btn-sm {
            font-size: 11.5px;
            padding: 4px 8px;
        }
        @media (max-width: 768px) {
            #datatable thead th,
            #datatable tbody td {
                font-size: 11px;
                padding: 8px 6px;
            }
        }
    </style>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title fs-4 fw-semibold">HGO</h3>
                        <div>
                            <a href="{{ route('account.agent.trash') }}" class="btn btn-info btn-sm me-2">
                                <i class="fa fa-plus me-2"></i> View Trash
                            </a>
                            <button type="button" class="btn btn-primary btn-sm waves-effect waves-light"
                                data-bs-toggle="modal" data-bs-target="#add-branch">
                                <i class="fa fa-plus-circle me-1"></i> Add HGO
                            </button>
                        </div>
                    </div>
                    <hr>
                    <br>
                    <div class="table-responsive">
                        <table id="datatable" class="table table-bordered table-sm dt-responsive align-middle w-100">
                            <thead>
                                <tr>
                                    <th>S.No</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Account No</th>
                                    <th>Quota</th>
                                    <th>Balance (PKR)</th>
                                    <th>Remaining (PKR)</th>
                                    <th>Progress %</th>
                                    <th class="text-center">Mora % (Guarantee)</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($agents as $agent)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <span class="fw-semibold">{{ $agent->name }}</span>
                                        </td>
                                        <td>{{ $agent->email }}</td>
                                        <td>{{ $agent->account_no }}</td>
                                        <td>
                                            <span class="fw-bold">{{ $agent->quota ?? 0 }}</span>
                                            <small class="text-muted d-block">{{ number_format($agent->total_haji ?? (($agent->quota ?? 0) * ($agent->haji_per_quota ?? 1))) }} Haji ({{ $agent->haji_per_quota ?? 1 }}/Q @ {{ number_format($agent->price_per_haji ?? 2000) }})</small>
                                        </td>
                                        <td>PKR {{ number_format($agent->expected_balance, 2) }}</td>
                                        <td>PKR {{ number_format($agent->remaining_balance, 2) }}</td>
                                        <td style="min-width:140px;">
                                            <div class="progress">
                                                <div class="progress-bar bg-success"
                                                    role="progressbar"
                                                    style="width: {{ $agent->progress_percentage }}%;">
                                                    {{ $agent->progress_percentage }}%
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="dropdown d-inline-block">
                                                @if(($agent->mora_percentage ?? 5) == 0)
                                                    <button class="btn btn-sm btn-outline-danger dropdown-toggle rounded-pill px-2 py-1"
                                                            type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Click to Change Mora %">
                                                        <i class="fas fa-ban me-1"></i> 0% <i class="fa fa-caret-down ms-1"></i>
                                                    </button>
                                                @else
                                                    <button class="btn btn-sm btn-outline-success dropdown-toggle rounded-pill px-2 py-1"
                                                            type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Click to Change Mora %">
                                                        <i class="fas fa-shield-alt me-1"></i> {{ rtrim(rtrim(number_format($agent->mora_percentage ?? 5, 2), '0'), '.') }}% <i class="fa fa-caret-down ms-1"></i>
                                                    </button>
                                                @endif
                                                <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width: 220px;">
                                                    <li><h6 class="dropdown-header text-muted py-1 small">Set Mora % for {{ $agent->name }}</h6></li>
                                                    <li>
                                                        <form action="{{ route('account.agents.update-mora', $agent->id) }}" method="POST" class="d-inline w-100"
                                                              onsubmit="return confirm('Are you sure you want to set {{ $agent->name }}\'s Mora to 0% (Exempt)?');">
                                                            @csrf
                                                            <input type="hidden" name="mora_percentage" value="0">
                                                            <button type="submit" class="dropdown-item py-2 rounded text-danger fw-semibold {{ ($agent->mora_percentage ?? 5) == 0 ? 'bg-danger-subtle' : '' }}">
                                                                <i class="fas fa-ban me-2"></i> 0% (Exempt)
                                                            </button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <form action="{{ route('account.agents.update-mora', $agent->id) }}" method="POST" class="d-inline w-100"
                                                              onsubmit="return confirm('Are you sure you want to set {{ $agent->name }}\'s Mora to 5%?');">
                                                            @csrf
                                                            <input type="hidden" name="mora_percentage" value="5">
                                                            <button type="submit" class="dropdown-item py-2 rounded text-success fw-semibold {{ ($agent->mora_percentage ?? 5) == 5 ? 'bg-success-subtle' : '' }}">
                                                                <i class="fas fa-check-circle me-2"></i> 5% (Standard)
                                                            </button>
                                                        </form>
                                                    </li>
                                                    <li><hr class="dropdown-divider my-1"></li>
                                                    <li>
                                                        <form action="{{ route('account.agents.update-mora', $agent->id) }}" method="POST" class="px-2 py-1"
                                                              onsubmit="return confirm('Are you sure you want to update the Mora for this HGO\'s clients?');">
                                                            @csrf
                                                            <label class="form-label small fw-semibold text-muted mb-1">Custom %:</label>
                                                            <div class="input-group input-group-sm">
                                                                <input type="number" step="0.01" min="0" max="100" name="mora_percentage"
                                                                       class="form-control" value="{{ $agent->mora_percentage ?? 5 }}" placeholder="%">
                                                                <button type="submit" class="btn btn-primary btn-sm">Set</button>
                                                            </div>
                                                        </form>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @if(($agent->status ?? 1) == 1)
                                                <span class="badge bg-success-subtle text-success border border-success px-2 py-1 rounded-pill">
                                                    <i class="fa fa-check-circle me-1"></i> Active
                                                </span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger border border-danger px-2 py-1 rounded-pill">
                                                    <i class="fa fa-times-circle me-1"></i> Inactive
                                                </span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex align-items-center justify-content-center gap-1 flex-wrap">
                                                <form action="{{ route('account.agents.toggle-status', $agent->id) }}" method="POST" class="d-inline mb-0"
                                                      onsubmit="return confirm('Are you sure you want to {{ ($agent->status ?? 1) == 1 ? 'deactivate' : 'activate' }} this HGO?');">
                                                    @csrf
                                                    @if(($agent->status ?? 1) == 1)
                                                        <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill px-2 py-1" title="Mark Inactive">
                                                            <i class="fa fa-ban me-1"></i> Inactive
                                                        </button>
                                                    @else
                                                        <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-2 py-1" title="Mark Active">
                                                            <i class="fa fa-check me-1"></i> Active
                                                        </button>
                                                    @endif
                                                </form>

                                            <a href="{{ route('account.agents.edit', $agent->id) }}"
                                                class="btn btn-primary btn-sm rounded-pill px-2" title="Edit HGO">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                            <form action="{{ route('account.agents.destroy', ['agent' => $agent]) }}" method="post"
                                                class="mb-0 delete-form">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm rounded-pill px-2" title="Delete HGO">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Add HGO Modal --}}
    <div>
        <div id="add-branch" class="modal fade" tabindex="-1" aria-labelledby="myModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="myModalLabel">Add New HGO</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('account.agents.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-body row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" name="name" class="form-control" placeholder="Enter Name"
                                    value="{{ old('name') }}">
                                <div class="text-danger">
                                    @error('name') {{ $message }} @enderror
                                </div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" placeholder="Enter email"
                                    value="{{ old('email') }}">
                                <input type="hidden" name="role_id" value="2">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="" class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" placeholder="Enter password"
                                    value="{{ old('password') }}">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="" class="form-label">Account No</label>
                                <input type="text" name="account_no" class="form-control" placeholder="Enter Account No"
                                    value="{{ old('account_no') }}">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="quota_input" class="form-label">Quota</label>
                                <input type="number" step="any" min="0" name="quota" id="quota_input" class="form-control quota-calc" placeholder="e.g. 1"
                                    value="{{ old('quota') }}">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="haji_per_quota_input" class="form-label">Haji Per Quota</label>
                                <input type="number" min="1" name="haji_per_quota" id="haji_per_quota_input" class="form-control quota-calc" placeholder="Default 1"
                                    value="{{ old('haji_per_quota', 1) }}">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label for="price_per_haji_input" class="form-label">Price Per Haji (PKR)</label>
                                <input type="number" step="any" min="0" name="price_per_haji" id="price_per_haji_input" class="form-control quota-calc" placeholder="Default 2000"
                                    value="{{ old('price_per_haji', 2000) }}">
                            </div>

                            <!-- Live Calculation Banner -->
                            <div class="col-12 mb-3">
                                <div class="p-2 rounded bg-light border d-flex justify-content-between align-items-center">
                                    <div>
                                        <small class="text-muted d-block">Total Haji (Pilgrims):</small>
                                        <strong id="live_total_haji" class="text-primary fs-6">0 Haji</strong>
                                    </div>
                                    <div class="text-end">
                                        <small class="text-muted d-block">Expected Total Balance (PKR):</small>
                                        <strong id="live_expected_balance" class="text-success fs-6">PKR 0.00</strong>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-12 mb-3">
                                <label for="mora_percentage" class="form-label">Mora Guarantee %</label>
                                <select name="mora_percentage" id="mora_percentage" class="form-select">
                                    <option value="5" {{ old('mora_percentage', 5) == 5 ? 'selected' : '' }}>5% (Standard Guarantee)</option>
                                    <option value="0" {{ old('mora_percentage') === '0' || old('mora_percentage') === 0 ? 'selected' : '' }}>0% (Exempt - No Mora)</option>
                                </select>
                            </div>

                            <div class="col-12 mb-3">
                                <label class="form-label">User Validations</label><br>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="user_opap" value="1" id="opap">
                                    <label class="form-check-label" for="opap">Munazzam Remittance</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="wallet_vendor" value="1" id="wallet_vendor">
                                    <label class="form-check-label" for="wallet_vendor">Remittance To Vendor</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="checkbox" name="vendor_payment" value="1" id="vendor_payment">
                                    <label class="form-check-label" for="vendor_payment">Vendor Payment</label>
                                </div>
                            </div>

                            <div class="col-12 mb-3">
                                <label class="form-label">User Roles</label><br>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="user_role" value="0" id="all_access" checked>
                                    <label class="form-check-label" for="all_access">All Access</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="user_role" value="1" id="view_only">
                                    <label class="form-check-label" for="view_only">View Only</label>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary waves-effect" data-bs-dismiss="modal">Close</button>
                            <button class="btn btn-primary waves-effect waves-light" type="submit">Add HGO</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
        function updateQuotaCalc() {
            const q = parseFloat($('#quota_input').val()) || 0;
            const hpq = parseFloat($('#haji_per_quota_input').val()) || 1;
            const pph = parseFloat($('#price_per_haji_input').val()) || 0;
            const totalHaji = q * hpq;
            const totalBalance = totalHaji * pph;
            $('#live_total_haji').text(totalHaji.toLocaleString() + ' Haji');
            $('#live_expected_balance').text('PKR ' + totalBalance.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        }

        $(document).on('input change', '.quota-calc', updateQuotaCalc);
        $(document).ready(updateQuotaCalc);

        $('.edit-btn').click(function(e) {
            e.preventDefault();
            var agentId = $(this).data('id');
            var url = `{{ route('account.agents.edit', ['agent' => ':id']) }}`.replace(':id', agentId);
            $.ajax({
                url: url,
                method: "GET",
                success: function(response) {
                    $('#modal-body').html(response);
                    $('#editModal').modal('show');
                },
                error: function(xhr, status, error) {
                    console.error(xhr.responseText);
                }
            });
        });
    </script>

@endsection