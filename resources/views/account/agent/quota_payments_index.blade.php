@extends('account.layout.master')
@section('page_title', 'Revenue Payments')

@section('main_section')

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="mdi mdi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="mdi mdi-alert-circle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="mdi mdi-alert-circle me-1"></i> {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif

    <!-- Main Card -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <!-- CARD HEADER (Main ERP Standard) -->
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h4 class="mb-0 fs-16 fw-bold text-dark">
                            <i class="mdi mdi-cash-multiple text-primary me-1"></i> Revenue Payments
                        </h4>
                        @if($selectedSeasonId)
                            @php
                                $currentSeasonObj = $seasons->firstWhere('id', $selectedSeasonId);
                            @endphp
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-12 px-2 py-1">
                                Season: {{ $currentSeasonObj->name ?? 'Selected' }}
                            </span>
                        @else
                            <span class="badge bg-success-subtle text-success border border-success-subtle fs-12 px-2 py-1">
                                Active Season
                            </span>
                        @endif
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <!-- Season Filter Form -->
                        <form action="{{ route('account.quota-payments.index') }}" method="GET" class="d-flex align-items-center me-2">
                            <label for="hajj_season_id" class="me-2 fw-semibold text-muted mb-0 fs-13">Filter Season:</label>
                            <select name="hajj_season_id" id="hajj_season_id" class="form-select form-select-sm" style="width: 170px;" onchange="this.form.submit()">
                                <option value="">Active Season</option>
                                @foreach($seasons as $season)
                                    <option value="{{ $season->id }}" {{ $selectedSeasonId == $season->id ? 'selected' : '' }}>
                                        {{ $season->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>

                        <!-- Record Payment Button (Main ERP Primary Action) -->
                        <button type="button" class="btn btn-primary btn-sm d-flex align-items-center gap-1 waves-effect waves-light shadow-sm" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
                            <i class="mdi mdi-plus-circle font-size-14"></i> Record Quota Payment
                        </button>
                    </div>
                </div>

                <!-- CARD BODY -->
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="datatable" class="table table-bordered table-striped dt-responsive nowrap align-middle w-100">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>HGO / Agent</th>
                                    <th>Hajj Season</th>
                                    <th>Reference No</th>
                                    <th class="text-end">Amount (PKR)</th>
                                    <th>Remarks</th>
                                    <th class="text-center">Proof File</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($quotaPayments as $payment)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $payment->payment_date ? \Carbon\Carbon::parse($payment->payment_date)->format('d-M-Y') : '-' }}</td>
                                        <td>
                                            <span class="fw-semibold text-dark">{{ $payment->agent->name ?? 'N/A' }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border px-2 py-1">
                                                {{ $payment->hajjSeason->name ?? 'Default' }}
                                            </span>
                                        </td>
                                        <td><code class="text-primary">{{ $payment->reference_no ?? '-' }}</code></td>
                                        <td class="text-end fw-bold text-success">
                                            PKR {{ number_format($payment->amount, 2) }}
                                        </td>
                                        <td>{{ $payment->remarks ?? '-' }}</td>
                                        <td class="text-center">
                                            @if($payment->image)
                                                <a href="{{ asset('assets/agent_transactions/' . $payment->image) }}" target="_blank" class="btn btn-xs btn-outline-info rounded-pill px-2 py-1" title="View Document">
                                                    <i class="mdi mdi-file-document-outline"></i> Proof
                                                </a>
                                            @else
                                                <span class="text-muted fs-12">No File</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center align-items-center gap-1">
                                                <!-- Edit Button -->
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-primary edit-btn py-1 px-2" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editPaymentModal"
                                                        data-id="{{ $payment->id }}"
                                                        data-user-id="{{ $payment->user_id }}"
                                                        data-amount="{{ $payment->amount }}"
                                                        data-date="{{ $payment->payment_date ? \Carbon\Carbon::parse($payment->payment_date)->format('Y-m-d') : '' }}"
                                                        data-ref="{{ $payment->reference_no }}"
                                                        data-remarks="{{ $payment->remarks }}"
                                                        data-season-id="{{ $payment->hajj_season_id }}"
                                                        title="Edit Payment">
                                                    <i class="mdi mdi-pencil"></i>
                                                </button>

                                                <!-- Delete Button -->
                                                <form action="{{ route('account.revenue.delete-payment', $payment->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this payment record?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2" title="Delete Payment">
                                                        <i class="mdi mdi-trash-can"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-4 text-muted">
                                            <i class="mdi mdi-alert-circle-outline fs-24 d-block mb-1"></i>
                                            No quota revenue payments recorded for this season.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- RECORD PAYMENT MODAL (Main ERP Form Design) -->
    <!-- ========================================== -->
    <div class="modal fade" id="recordPaymentModal" tabindex="-1" aria-labelledby="recordPaymentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title text-white" id="recordPaymentModalLabel">
                        <i class="mdi mdi-plus-circle me-1"></i> Record Quota Revenue Payment
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.revenue.store-payment') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <!-- Select HGO -->
                            <div class="col-md-6">
                                <label for="user_id" class="form-label fw-semibold">HGO / Agent <span class="text-danger">*</span></label>
                                <select name="user_id" id="user_id" class="form-select select2" required>
                                    <option value="">-- Select HGO Agent --</option>
                                    @foreach($agents as $agent)
                                        <option value="{{ $agent->id }}">{{ $agent->name }} (Quota: {{ $agent->quota ?? 0 }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Select Season -->
                            <div class="col-md-6">
                                <label for="hajj_season_id_modal" class="form-label fw-semibold">Hajj Season</label>
                                <select name="hajj_season_id" id="hajj_season_id_modal" class="form-select">
                                    <option value="">Use Active Season</option>
                                    @foreach($seasons as $season)
                                        <option value="{{ $season->id }}" {{ $selectedSeasonId == $season->id ? 'selected' : '' }}>{{ $season->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Amount -->
                            <div class="col-md-6">
                                <label for="amount" class="form-label fw-semibold">Amount (PKR) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold">PKR</span>
                                    <input type="number" name="amount" id="amount" class="form-control" placeholder="0.00" step="0.01" min="0.01" required>
                                </div>
                            </div>

                            <!-- Payment Date -->
                            <div class="col-md-6">
                                <label for="payment_date" class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" id="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>

                            <!-- Reference No -->
                            <div class="col-md-6">
                                <label for="reference_no" class="form-label fw-semibold">Reference / Deposit Slip No</label>
                                <input type="text" name="reference_no" id="reference_no" class="form-control" placeholder="e.g. SLIP-2026-001">
                            </div>

                            <!-- Upload Proof -->
                            <div class="col-md-6">
                                <label for="file" class="form-label fw-semibold">Payment Proof (Slip / Cheque Image)</label>
                                <input type="file" name="file" id="file" class="form-control" accept="image/*,.pdf">
                            </div>

                            <!-- Remarks -->
                            <div class="col-12">
                                <label for="remarks" class="form-label fw-semibold">Remarks / Description</label>
                                <textarea name="remarks" id="remarks" class="form-control" rows="2" placeholder="Enter remarks or payment details..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="mdi mdi-content-save me-1"></i> Save Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- EDIT PAYMENT MODAL -->
    <!-- ========================================== -->
    <div class="modal fade" id="editPaymentModal" tabindex="-1" aria-labelledby="editPaymentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title text-white" id="editPaymentModalLabel">
                        <i class="mdi mdi-pencil me-1"></i> Edit Quota Revenue Payment
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <!-- Select HGO -->
                            <div class="col-md-6">
                                <label for="edit_user_id" class="form-label fw-semibold">HGO / Agent <span class="text-danger">*</span></label>
                                <select name="user_id" id="edit_user_id" class="form-select" required>
                                    <option value="">-- Select HGO Agent --</option>
                                    @foreach($agents as $agent)
                                        <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Select Season -->
                            <div class="col-md-6">
                                <label for="edit_hajj_season_id" class="form-label fw-semibold">Hajj Season</label>
                                <select name="hajj_season_id" id="edit_hajj_season_id" class="form-select">
                                    <option value="">Select Season</option>
                                    @foreach($seasons as $season)
                                        <option value="{{ $season->id }}">{{ $season->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Amount -->
                            <div class="col-md-6">
                                <label for="edit_amount" class="form-label fw-semibold">Amount (PKR) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold">PKR</span>
                                    <input type="number" name="amount" id="edit_amount" class="form-control" step="0.01" min="0.01" required>
                                </div>
                            </div>

                            <!-- Payment Date -->
                            <div class="col-md-6">
                                <label for="edit_payment_date" class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" id="edit_payment_date" class="form-control" required>
                            </div>

                            <!-- Reference No -->
                            <div class="col-md-6">
                                <label for="edit_reference_no" class="form-label fw-semibold">Reference / Deposit Slip No</label>
                                <input type="text" name="reference_no" id="edit_reference_no" class="form-control">
                            </div>

                            <!-- Upload Proof -->
                            <div class="col-md-6">
                                <label for="edit_file" class="form-label fw-semibold">Replace Payment Proof (Optional)</label>
                                <input type="file" name="file" id="edit_file" class="form-control" accept="image/*,.pdf">
                            </div>

                            <!-- Remarks -->
                            <div class="col-12">
                                <label for="edit_remarks" class="form-label fw-semibold">Remarks / Description</label>
                                <textarea name="remarks" id="edit_remarks" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-info text-white px-4">
                            <i class="mdi mdi-content-save me-1"></i> Update Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        if (!$.fn.DataTable.isDataTable('#datatable')) {
            $('#datatable').DataTable({
                responsive: true,
                pageLength: 25,
                order: [[1, 'desc']],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search payments..."
                }
            });
        }

        $('.edit-btn').on('click', function() {
            let id = $(this).data('id');
            let userId = $(this).data('user-id');
            let amount = $(this).data('amount');
            let date = $(this).data('date');
            let ref = $(this).data('ref');
            let remarks = $(this).data('remarks');
            let seasonId = $(this).data('season-id');

            let actionUrl = "{{ url('quota-payments/update') }}/" + id;
            $('#editForm').attr('action', actionUrl);
            
            $('#edit_user_id').val(userId);
            $('#edit_amount').val(amount);
            $('#edit_payment_date').val(date);
            $('#edit_reference_no').val(ref);
            $('#edit_remarks').val(remarks);
            $('#edit_hajj_season_id').val(seasonId);
        });
    });
</script>
@endpush
