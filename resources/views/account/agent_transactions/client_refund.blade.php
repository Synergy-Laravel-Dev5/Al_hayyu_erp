@extends('account.layout.master')
@section('page_title', 'Client Refund Transaction')
@section('main_section')
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h4 class="card-title mb-0 fw-bold text-danger">
                <i class="fas fa-undo me-2"></i>New Client Refund (Credit Entry)
            </h4>
            <a href="{{ route('account.client-transactions.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to Client Transactions
            </a>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('account.client-transactions.refund.store') }}" method="POST" id="refundForm"
                enctype="multipart/form-data">
                @csrf

                {{-- Section 1: Transaction & Banking Details --}}
                <div class="p-3 mb-4 rounded-3 border bg-light">
                    <h5 class="fw-bold text-dark mb-3">
                        <i class="fas fa-file-invoice-dollar me-2 text-danger"></i>Transaction & Banking Details
                    </h5>
                    <div class="row">
                        <!-- Transaction Date -->
                        <div class="col-md-4 mb-3">
                            <label for="transaction_date" class="form-label fw-semibold">Transaction Date <span
                                    class="text-danger">*</span></label>
                            <input type="date" name="transaction_date" class="form-control" id="transaction_date"
                                value="{{ old('transaction_date', date('Y-m-d')) }}" required />
                        </div>

                        <!-- Hajj Season Selection -->
                        <div class="col-md-4 mb-3">
                            <label for="hajj_season_id" class="form-label fw-semibold">Hajj Season</label>
                            <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                                @if (isset($seasons) && count($seasons) > 0)
                                    @foreach ($seasons as $season)
                                        <option value="{{ $season->id }}"
                                            {{ (isset($selectedSeasonId) && $selectedSeasonId == $season->id) || ($season->is_active && !isset($selectedSeasonId)) ? 'selected' : '' }}>
                                            {{ $season->name }} ({{ $season->year }})
                                        </option>
                                    @endforeach
                                @else
                                    <option value="">Default Season</option>
                                @endif
                            </select>
                        </div>

                        <!-- Agent Selection -->
                        <div class="col-md-4 mb-3">
                            <label for="agent_id" class="form-label fw-semibold">HGO (Agent) <span
                                    class="text-danger">*</span></label>
                            <select name="agent_id" id="agent_id" class="form-select" required>
                                <option value="">Select HGO</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}"
                                        {{ Auth::guard('account')->user()->role_id == 2 && Auth::guard('account')->id() == $agent->id ? 'selected' : (old('agent_id') == $agent->id ? 'selected' : '') }}>
                                        {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Client Selection (Searchable) -->
                        <div class="col-md-4 mb-3">
                            <label for="client_id" class="form-label fw-semibold text-danger">Select Client to Refund <span
                                    class="text-danger">*</span></label>
                            <select name="client_id" id="client_id" class="form-select client_id" required>
                                <option value="">Select Client</option>
                            </select>
                        </div>

                        <!-- Account Selection -->
                        <div class="col-md-4 mb-3">
                            <label for="account_id" class="form-label fw-semibold">Account <span
                                    class="text-danger">*</span></label>
                            <select name="account_id" class="form-select" id="account_id" required>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}" data-currency="{{ $account->name }}"
                                        {{ old('account_id') == $account->id ? 'selected' : '' }}>
                                        {{ $account->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Bank Selection -->
                        <div class="col-md-4 mb-3">
                            <label for="bank_id" class="form-label fw-semibold">Bank <span
                                    class="text-danger">*</span></label>
                            <select name="bank_id" class="form-select" id="bank_id" required>
                                @if (Auth::guard('account')->user()->role_id != 2)
                                    <option value="">Select Bank</option>
                                @endif
                                @foreach (\App\Models\Bank::all() as $bank)
                                    @php
                                        $isHbl =
                                            str_contains(strtolower($bank->name), 'hbl') ||
                                            str_contains(strtolower($bank->name), 'habib bank');
                                    @endphp
                                    @if (Auth::guard('account')->user()->role_id != 2 || $isHbl)
                                        <option value="{{ $bank->id }}"
                                            {{ old('bank_id') == $bank->id || (Auth::guard('account')->user()->role_id == 2 && $isHbl) ? 'selected' : '' }}>
                                            {{ $bank->name }} ({{ $bank->account_no }})
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <!-- Currency -->
                        <div class="col-md-4 mb-3">
                            <label for="currency" class="form-label fw-semibold">Currency <span
                                    class="text-danger">*</span></label>
                            <select name="currency" class="form-select" id="currency" required>
                                <option value="PKR" {{ old('currency', 'PKR') == 'PKR' ? 'selected' : '' }}>PKR</option>
                                @if (Auth::guard('account')->user()->role_id != 2)
                                    <option value="USD" {{ old('currency') == 'USD' ? 'selected' : '' }}>USD</option>
                                @endif
                            </select>
                        </div>

                        <!-- Refund Amount (Credit) -->
                        <div class="col-md-4 mb-3">
                            <label for="amount" class="form-label fw-semibold text-danger">Refund Amount (Credit) <span
                                    class="text-danger">*</span></label>
                            <input type="text" id="amount" name="amount" readonly disabled
                                class="form-control fw-bold fs-6 text-danger" placeholder="Enter Refund Amount"
                                value="{{ old('amount') }}" required>
                            <div id="amount_warning" class="text-danger small fw-semibold mt-1" style="display: none;">
                            </div>
                        </div>

                        <!-- Transaction Type (Only Credit for Refund) -->
                        <div class="col-md-4 mb-3">
                            <label for="transaction_type" class="form-label fw-semibold">Transaction Type</label>
                            <input type="text" class="form-control bg-light fw-bold text-success" value="Credit"
                                readonly>
                            <input type="hidden" name="transaction_type" value="Credit">
                        </div>

                        <!-- USD Only Fields Wrapper -->
                        <div id="usd_fields_wrapper" class="row col-12 p-0 m-0" style="display: none;">
                            <div class="col-md-3 mb-3">
                                <label for="roe" class="form-label fw-semibold">Rate of Exchange (ROE)</label>
                                <input type="text" name="roe" id="roe" class="form-control"
                                    placeholder="Enter ROE" value="{{ old('roe', 1) }}">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label for="tax" class="form-label fw-semibold">Tax/Bank Charges (PKR)</label>
                                <input type="text" id="tax" name="tax" class="form-control"
                                    placeholder="Tax/Bank Charges" value="{{ old('tax', 0) }}">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label for="remittence_tax" class="form-label fw-semibold">Remittance Charges</label>
                                <input type="text" id="remittence_tax" name="remittence_tax" class="form-control"
                                    placeholder="Remittance Tax" value="{{ old('remittence_tax', 0) }}">
                            </div>

                            <div class="col-md-3 mb-3">
                                <label for="third_tax" class="form-label fw-semibold">Third Party Charges</label>
                                <input type="text" id="third_tax" name="third_tax" class="form-control"
                                    placeholder="Third Party" value="{{ old('third_tax', 0) }}">
                            </div>
                        </div>

                        <!-- Reference No -->
                        <div class="col-md-4 mb-3">
                            <label for="refrence" class="form-label fw-semibold">Reference Number</label>
                            <input type="text" id="refrence" name="refrence" class="form-control"
                                placeholder="Enter Reference #" value="{{ old('refrence') }}">
                        </div>

                        <!-- Attachment / Receipt -->
                        <div class="col-md-4 mb-3">
                            <label for="file" class="form-label fw-semibold">Refund Voucher / POP Receipt</label>
                            <input type="file" name="file" id="file" class="form-control"
                                accept="image/*,.pdf">
                        </div>

                        <!-- Refund Reason / Notes -->
                        <div class="col-md-4 mb-3">
                            <label for="reason" class="form-label fw-semibold">Refund Reason</label>
                            <input type="text" name="reason" id="reason" class="form-control"
                                placeholder="Reason for refund..." value="{{ old('reason') }}">
                        </div>
                    </div>
                </div>

                {{-- Section 2: Client Details & Deposit History (Auto Prefilled) --}}
                <div class="p-3 mb-4 rounded-3 border bg-white shadow-sm">
                    <h5 class="fw-bold text-dark mb-3">
                        <i class="fas fa-user-circle me-2 text-danger"></i>Client Details & Refund Computation
                    </h5>
                    <div id="client_status_alert" style="display: none;" class="alert mb-3"></div>
                    <div class="row">
                        <!-- Passport # -->
                        <div class="col-md-4 mb-3">
                            <label for="client_passport" class="form-label fw-semibold">Passport no</label>
                            <input type="text" id="client_passport" name="client_passport"
                                class="form-control bg-light" placeholder="Passport #" readonly>
                        </div>

                        <!-- CNIC -->
                        <div class="col-md-4 mb-3">
                            <label for="client_cnic" class="form-label fw-semibold">CNIC #</label>
                            <input type="text" id="client_cnic" name="client_cnic" class="form-control bg-light"
                                placeholder="CNIC" readonly>
                        </div>

                        <!-- Hajj Application Number -->
                        <div class="col-md-4 mb-3">
                            <label for="client_application_no" class="form-label fw-semibold">Hajj Application
                                Number</label>
                            <input type="text" id="client_application_no" name="client_application_no"
                                class="form-control bg-light" placeholder="Application Number" readonly>
                        </div>

                        <!-- Phone Number -->
                        <div class="col-md-4 mb-3">
                            <label for="client_phone_number" class="form-label fw-semibold">Phone Number</label>
                            <input type="text" id="client_phone_number" class="form-control bg-light"
                                placeholder="Phone Number" readonly>
                        </div>

                        <!-- WhatsApp Number -->
                        <div class="col-md-4 mb-3">
                            <label for="client_whatsapp_number" class="form-label fw-semibold">WhatsApp Number</label>
                            <input type="text" id="client_whatsapp_number" class="form-control bg-light"
                                placeholder="WhatsApp Number" readonly>
                        </div>

                        <!-- Package Name -->
                        <div class="col-md-4 mb-3">
                            <label for="client_package_name" class="form-label fw-semibold">Package Name</label>
                            <input type="text" id="client_package_name" class="form-control bg-light"
                                placeholder="Package Name" readonly>
                        </div>

                        <!-- Package Amount -->
                        <div class="col-md-4 mb-3">
                            <label for="package_amount" class="form-label fw-semibold">Package Amount</label>
                            <input type="text" id="package_amount" name="package_amount"
                                class="form-control bg-light" placeholder="Package Amount" readonly>
                        </div>

                        <!-- Additional Facilities -->
                        <div class="col-md-4 mb-3">
                            <label for="additional_facility_display" class="form-label fw-semibold">Additional
                                Facilities</label>
                            <input type="text" id="additional_facility_display" class="form-control bg-light"
                                placeholder="Title (0.00)" readonly>
                            <input type="hidden" id="facility_amount" value="0">
                        </div>

                        <!-- Total Package Amount -->
                        <div class="col-md-4 mb-3">
                            <label for="total_package_amount" class="form-label fw-semibold text-primary">Total Package
                                Amount</label>
                            <input type="text" id="total_package_amount"
                                class="form-control bg-light fw-bold text-primary" placeholder="0.00" readonly>
                        </div>

                        <!-- Total Deposits Paid -->
                        <div class="col-md-4 mb-3">
                            <label for="total_deposits_paid" class="form-label fw-semibold text-success">Total Amount Paid
                                by Client</label>
                            <input type="text" id="total_deposits_paid"
                                class="form-control bg-light fw-bold text-success fs-6" placeholder="0.00" readonly>
                        </div>

                        <!-- Remaining Deposit After Refund -->
                        <div class="col-md-4 mb-3">
                            <label for="remaining_deposit_after_refund"
                                class="form-label fw-semibold text-danger">Remaining Net Paid After Refund</label>
                            <input type="text" id="remaining_deposit_after_refund"
                                class="form-control bg-light fw-bold text-danger fs-6" placeholder="0.00" readonly>
                        </div>

                        <!-- Remaining Package Balance After Refund -->
                        <div class="col-md-4 mb-3">
                            <label for="new_balance" class="form-label fw-semibold text-dark">Updated Client
                                Balance</label>
                            <input type="text" id="new_balance" class="form-control bg-light fw-bold fs-6"
                                placeholder="0.00" readonly>
                        </div>

                        <!-- Package Category -->
                        <div class="col-md-4 mb-3">
                            <label for="client_package_category" class="form-label fw-semibold">Package Category</label>
                            <input type="text" id="client_package_category" class="form-control bg-light"
                                placeholder="Package Category" readonly>
                        </div>

                        <!-- City -->
                        <div class="col-md-4 mb-3">
                            <label for="client_city" class="form-label fw-semibold">City</label>
                            <input type="text" id="client_city" class="form-control bg-light" placeholder="City"
                                readonly>
                        </div>

                        <!-- Province -->
                        <div class="col-md-4 mb-3">
                            <label for="client_province" class="form-label fw-semibold">Province (Suba)</label>
                            <input type="text" id="client_province" class="form-control bg-light"
                                placeholder="Province" readonly>
                        </div>
                    </div>

                    {{-- Itemized Installments & Payment Plans Table --}}
                    <div id="installments_section" class="mt-4" style="display: none;">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="fas fa-layer-group text-danger me-2"></i>Paid Installments & Payment Plans to be
                            Refunded
                        </h6>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle mb-0" id="installments_table">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 5%;">#</th>
                                        <th>Payment Plan / Installment</th>
                                        <th>Date</th>
                                        <th>Payment Method</th>
                                        <th>Reference #</th>
                                        <th class="text-end">Paid Amount</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="installments_tbody">
                                </tbody>
                                <tfoot class="table-light fw-bold">
                                    <tr>
                                        <th colspan="5" class="text-end">Total Refundable Amount:</th>
                                        <th class="text-end text-danger fs-6" id="installments_total_display">0.00</th>
                                        <th class="text-center text-muted">All Plans Included</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        {{-- <div class="form-text text-muted small mt-2">
                            <i class="fas fa-info-circle text-primary me-1"></i> Submitting this refund will automatically
                            credit the full amount and set <code>is_refunded = 1</code> across all the above payment plans
                            and transactions.
                        </div> --}}
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('account.client-transactions.index') }}" class="btn btn-secondary px-4">Cancel</a>
                    <button type="submit" id="submitBtn" class="btn btn-danger px-4 fw-bold">
                        <i class="fas fa-undo me-1"></i> Process Refund
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            // Currency Toggle
            function toggleCurrencyFields() {
                if ($('#currency').val() === 'USD') {
                    $('#usd_fields_wrapper').slideDown();
                } else {
                    $('#usd_fields_wrapper').slideUp();
                }
            }
            $('#currency').change(toggleCurrencyFields);
            toggleCurrencyFields();

            document.getElementById('refundForm').addEventListener('submit', function(e) {
                let amountInput = document.getElementById('amount');
                let taxInput = document.getElementById('tax');
                if (amountInput) amountInput.value = amountInput.value.replace(/,/g, '');
                if (taxInput) taxInput.value = taxInput.value.replace(/,/g, '');
            });

            var clientTotalDeposits = 0;
            var clientTotalPackageAmount = 0;
            var clientIsAlreadyRefunded = false;

            function updateRefundCalculation() {
                let inputRefund = parseFloat($('#amount').val().toString().replace(/,/g, '')) || 0;
                let roe = parseFloat($('#roe').val().toString().replace(/,/g, '')) || 1;
                let refundInPkr = ($('#currency').val() === 'USD') ? (inputRefund * roe) : inputRefund;

                let remainingDeposit = Math.max(0, clientTotalDeposits - refundInPkr);
                let updatedBalance = Math.max(0, clientTotalPackageAmount - remainingDeposit);

                $('#remaining_deposit_after_refund').val(remainingDeposit.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }));
                $('#new_balance').val(updatedBalance.toLocaleString('en-US', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }));

                if ($('.client_id').val() && clientTotalDeposits > 0) {
                    if (refundInPkr > clientTotalDeposits) {
                        $('#amount_warning').show().text('Refund exceeds available deposits of PKR ' +
                            clientTotalDeposits.toLocaleString('en-US', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }));
                        $('#submitBtn').prop('disabled', true).addClass('disabled');
                    } else if (refundInPkr <= 0) {
                        $('#amount_warning').hide().text('');
                        $('#submitBtn').prop('disabled', true).addClass('disabled');
                    } else {
                        $('#amount_warning').hide().text('');
                        if (!clientIsAlreadyRefunded) {
                            $('#submitBtn').prop('disabled', false).removeClass('disabled');
                        }
                    }
                } else {
                    $('#amount_warning').hide().text('');
                }
            }

            $('#amount, #roe, #currency').on('input change', updateRefundCalculation);

            // Select2
            $('.client_id').select2({
                placeholder: "Search / Select Client to Refund",
                allowClear: true,
                width: '100%'
            });

            // Agent Change -> Load Clients
            $('#agent_id').change(function() {
                let agentId = $(this).val();
                if (agentId) {
                    $.get("{{ url('/account/get-clients-by-agent') }}/" + agentId, function(data) {
                        $('.client_id').empty().append('<option value="">Select Client</option>');
                        $.each(data, function(key, client) {
                            let $opt = $('<option></option>')
                                .attr('value', client.id)
                                .text(client.name);
                            $('.client_id').append($opt);
                        });
                        $('.client_id').trigger('change.select2');
                    });
                } else {
                    $('.client_id').empty().append('<option value="">Select Client</option>');
                    $('.client_id').trigger('change.select2');
                }
            });

            if ($('#agent_id').val()) {
                $('#agent_id').trigger('change');
            }

            // Client Change -> Autofill Details
            $('.client_id').change(function() {
                let clientId = $(this).val();

                // Reset state immediately on change
                clientTotalDeposits = 0;
                clientTotalPackageAmount = 0;
                clientIsAlreadyRefunded = false;
                $('#client_status_alert')
                    .removeClass(
                        'alert-danger alert-warning alert-info alert-success d-flex align-items-center')
                    .attr('style', 'display: none !important;')
                    .empty();
                $('#amount_warning').hide().text('');
                $('#installments_section').hide();
                $('#installments_tbody').empty();
                $('#submitBtn').prop('disabled', true).addClass('disabled');

                if (clientId) {
                    $.get("{{ url('/account/get-client-details') }}/" + clientId, function(data) {
                        clientTotalDeposits = parseFloat(data.total_deposits) || 0;
                        let pkgAmt = parseFloat(data.package_amount) || 0;
                        let facilityAmt = parseFloat(data.facility_amount) || 0;
                        clientTotalPackageAmount = parseFloat(data.total_package_amount) || (
                            pkgAmt + facilityAmt);
                        clientIsAlreadyRefunded = (parseInt(data.is_refunded) === 1);

                        $('#client_cnic').val(data.cnic || '');
                        $('#client_application_no').val(data.application_no || '');
                        $('#client_passport').val(data.passport_no || '');
                        $('#package_amount').val(pkgAmt > 0 ? pkgAmt.toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        }) : '');
                        $('#facility_amount').val(facilityAmt);
                        if (data.facility_title) {
                            $('#additional_facility_display').val(data.facility_title + ' (' +
                                facilityAmt.toLocaleString('en-US', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                }) + ')');
                        } else {
                            $('#additional_facility_display').val('');
                        }
                        $('#total_package_amount').val(clientTotalPackageAmount > 0 ?
                            clientTotalPackageAmount.toLocaleString('en-US', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }) : '');
                        $('#total_deposits_paid').val(clientTotalDeposits.toLocaleString('en-US', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        }));
                        $('#client_city').val(data.city || '');
                        $('#client_province').val(data.province || '');
                        $('#client_phone_number').val(data.phone_number || '');
                        $('#client_whatsapp_number').val(data.whatsapp_number || '');
                        $('#client_package_category').val(data.package_category || '');
                        $('#client_package_name').val(data.package_name || '');

                        // Render installments breakdown
                        let installments = data.installments || [];
                        let $tbody = $('#installments_tbody');
                        $tbody.empty();

                        if (installments.length > 0) {
                            let totAmt = 0;
                            $.each(installments, function(idx, item) {
                                totAmt += parseFloat(item.amount) || 0;
                                let statusBadge = item.is_refunded === 1 ?
                                    '<span class="badge bg-danger">Refunded</span>' :
                                    '<span class="badge bg-success">Active Paid</span>';

                                let row = '<tr>' +
                                    '<td class="text-center">' + (idx + 1) + '</td>' +
                                    '<td class="fw-bold text-dark"><i class="fas fa-money-check-alt text-primary me-1"></i>' +
                                    item.plan_name + '</td>' +
                                    '<td>' + item.date + '</td>' +
                                    '<td><span class="badge bg-light text-dark border">' +
                                    item.method + '</span></td>' +
                                    '<td><code>' + item.reference_no + '</code></td>' +
                                    '<td class="text-end fw-bold text-success">' + item
                                    .currency + ' ' + (parseFloat(item.amount) || 0)
                                    .toLocaleString('en-US', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    }) + '</td>' +
                                    '<td class="text-center">' + statusBadge + '</td>' +
                                    '</tr>';
                                $tbody.append(row);
                            });

                            $('#installments_total_display').text('PKR ' + totAmt.toLocaleString(
                                'en-US', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                }));
                            $('#installments_section').slideDown();
                        } else {
                            $('#installments_section').slideUp();
                            $tbody.empty();
                        }

                        if (clientIsAlreadyRefunded) {
                            $('#client_status_alert')
                                .removeClass('alert-info alert-success alert-warning')
                                .addClass('alert-danger d-flex align-items-center')
                                .html(
                                    '<i class="fas fa-exclamation-triangle fs-4 me-2"></i><div><strong>Already Refunded:</strong> A refund has already been approved and completed for this client.</div>'
                                )
                                .attr('style', 'display: flex !important;');
                            $('#amount').prop('disabled', true).val('');
                            $('#submitBtn').prop('disabled', true).addClass('disabled');
                        } else if (data.has_pending_refund) {
                            let statusText = data.pending_refund_status || 'Pending';
                            $('#client_status_alert')
                                .removeClass('alert-info alert-success alert-danger')
                                .addClass('alert-warning d-flex align-items-center')
                                .html('<i class="fas fa-clock fs-4 me-2"></i><div><strong>Refund ' +
                                    statusText +
                                    ':</strong> A refund request for this client is currently ' +
                                    statusText.toLowerCase() + ' with the Admin.</div>')
                                .attr('style', 'display: flex !important;');
                            $('#amount').prop('disabled', true).val('');
                            $('#submitBtn').prop('disabled', true).addClass('disabled');
                        } else if (clientTotalDeposits <= 0) {
                            $('#client_status_alert')
                                .removeClass('alert-info alert-success alert-danger')
                                .addClass('alert-warning d-flex align-items-center')
                                .html(
                                    '<i class="fas fa-info-circle fs-4 me-2"></i><div><strong>No Deposits Found:</strong> This client has 0 paid deposits to refund.</div>'
                                )
                                .attr('style', 'display: flex !important;');
                            $('#amount').prop('disabled', true).val('');
                            $('#submitBtn').prop('disabled', true).addClass('disabled');
                        } else {
                            $('#client_status_alert')
                                .removeClass(
                                    'alert-danger alert-warning alert-info alert-success d-flex align-items-center'
                                )
                                .attr('style', 'display: none !important;')
                                .empty();
                            $('#amount').prop('disabled', false);
                            // Pre-fill full refundable deposit as default amount
                            $('#amount').val(clientTotalDeposits.toLocaleString('en-US', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            }));
                            $('#submitBtn').prop('disabled', false).removeClass('disabled');
                        }

                        updateRefundCalculation();
                    }).fail(function() {
                        clientTotalDeposits = 0;
                        clientTotalPackageAmount = 0;
                        clientIsAlreadyRefunded = false;
                        $('#installments_section').hide();
                        $('#installments_tbody').empty();
                        $('#client_status_alert')
                            .removeClass(
                                'alert-danger alert-warning alert-info alert-success d-flex align-items-center'
                            )
                            .attr('style', 'display: none !important;')
                            .empty();
                        $('#amount').val('').prop('disabled', false);
                        $('#submitBtn').prop('disabled', true).addClass('disabled');
                        $('#client_cnic, #client_application_no, #client_passport, #package_amount, #additional_facility_display, #total_package_amount, #total_deposits_paid, #remaining_deposit_after_refund, #new_balance, #client_city, #client_province, #client_phone_number, #client_whatsapp_number, #client_package_category, #client_package_name')
                            .val('');
                    });
                } else {
                    clientTotalDeposits = 0;
                    clientTotalPackageAmount = 0;
                    clientIsAlreadyRefunded = false;
                    $('#installments_section').hide();
                    $('#installments_tbody').empty();
                    $('#client_status_alert')
                        .removeClass(
                            'alert-danger alert-warning alert-info alert-success d-flex align-items-center')
                        .attr('style', 'display: none !important;')
                        .empty();
                    $('#amount').val('').prop('disabled', false);
                    $('#submitBtn').prop('disabled', true).addClass('disabled');
                    $('#client_cnic, #client_application_no, #client_passport, #package_amount, #additional_facility_display, #total_package_amount, #total_deposits_paid, #remaining_deposit_after_refund, #new_balance, #client_city, #client_province, #client_phone_number, #client_whatsapp_number, #client_package_category, #client_package_name')
                        .val('');
                }
            });

            $('#amount').on('input', function() {
                let val = $(this).val().replace(/[^0-9.]/g, '');
                let parts = val.split('.');
                let integerPart = parts[0];
                let decimalPart = parts[1] ? '.' + parts[1] : '';
                integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                $(this).val(integerPart + decimalPart);
                updateRefundCalculation();
            });
        });
    </script>
@endsection
