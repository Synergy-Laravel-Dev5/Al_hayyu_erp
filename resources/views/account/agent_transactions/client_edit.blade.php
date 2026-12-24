@extends('account.layout.master')
@section('page_title', 'Edit Client Transaction')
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
        $currentDepositPkr = $transaction->currency === 'USD'
            ? (float) $transaction->amount * (float) ($transaction->roe ?: 1)
            : (float) $transaction->amount;
        $pkgAmt = (float) ($client->package_amount ?? 0);
        $facAmt = (float) ($facility->amount ?? 0);
        $totPkgAmt = $pkgAmt + $facAmt;
        $remBalance = max(0, $totPkgAmt - ($otherDeposits + $currentDepositPkr));
        $balPct = $totPkgAmt > 0 ? ($remBalance / $totPkgAmt) * 100 : 0;
        $currentPlan = strtolower(trim($matchedPayment->payment_plan ?? $client->payment_plan ?? ''));
        $currentMethod = $matchedPayment->payment_method ?? '';
        $currentOrderId = $matchedPayment->order_id ?? $transaction->reference_no ?? '';
    @endphp

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h4 class="card-title mb-0 fw-bold text-dark">
                <i class="fas fa-user-edit me-2 text-primary"></i>Edit Client Transaction (HGO To Client) #{{ $transaction->id }}
            </h4>
            <a href="{{ route('account.client-transactions.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to Client Transactions
            </a>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('account.client-transactions.update', $transaction->id) }}" method="POST" id="transactionForm" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                {{-- Section 1: Transaction & Banking Details --}}
                <div class="p-3 mb-4 rounded-3 border bg-light">
                    <h5 class="fw-bold text-dark mb-3">
                        <i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Transaction & Banking Details
                    </h5>
                    <div class="row">
                        <!-- Transaction Date -->
                        <div class="col-md-4 mb-3">
                            <label for="transaction_date" class="form-label fw-semibold">Transaction Date <span class="text-danger">*</span></label>
                            <input type="date" name="transaction_date" class="form-control" id="transaction_date"
                                value="{{ old('transaction_date', $transaction->transaction_date) }}" required />
                        </div>

                        <!-- Hajj Season -->
                        <div class="col-md-4 mb-3">
                            <label for="hajj_season_id" class="form-label fw-semibold">Hajj Season</label>
                            <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                                @if(isset($seasons) && count($seasons) > 0)
                                    @foreach ($seasons as $season)
                                        <option value="{{ $season->id }}" {{ old('hajj_season_id', $selectedSeasonId) == $season->id ? 'selected' : '' }}>
                                            {{ $season->name }} ({{ $season->year }})
                                        </option>
                                    @endforeach
                                @else
                                    <option value="">Default Season</option>
                                @endif
                            </select>
                        </div>

                        <!-- HGO (Agent) -->
                        <div class="col-md-4 mb-3">
                            <label for="agent_id" class="form-label fw-semibold">HGO (Agent) <span class="text-danger">*</span></label>
                            <select name="agent_id" id="agent_id" class="form-select" required>
                                <option value="">Select HGO</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}" {{ old('agent_id', $transaction->user_id) == $agent->id ? 'selected' : '' }}>
                                        {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Select Client -->
                        <div class="col-md-4 mb-3">
                            <label for="client_id" class="form-label fw-semibold text-primary">Select Client <span class="text-danger">*</span></label>
                            <select name="client_id" id="client_id" class="form-select client_id" required>
                                <option value="">Select Client</option>
                                @foreach ($clientsForAgent as $c)
                                    <option value="{{ $c->id }}"
                                        data-search="{{ trim(($c->name ?? '') . ' ' . ($c->application_no ?? '') . ' ' . ($c->cnic ?? '') . ' ' . ($c->passport_no ?? '')) }}"
                                        {{ old('client_id', $transaction->client_id) == $c->id ? 'selected' : '' }}>
                                        {{ $c->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Account -->
                        <div class="col-md-4 mb-3">
                            <label for="account_id" class="form-label fw-semibold">Account <span class="text-danger">*</span></label>
                            <select name="account_id" class="form-select" id="account_id" required>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}" data-currency="{{ $account->name }}"
                                        {{ old('account_id', $transaction->account_id) == $account->id ? 'selected' : '' }}>
                                        {{ $account->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Bank -->
                        <div class="col-md-4 mb-3">
                            <label for="bank_id" class="form-label fw-semibold">Bank <span class="text-danger">*</span></label>
                            <select name="bank_id" class="form-select" id="bank_id" required>
                                <option value="">Select Bank</option>
                                @foreach ($banks as $bank)
                                    <option value="{{ $bank->id }}" {{ old('bank_id', $transaction->bank_id) == $bank->id ? 'selected' : '' }}>
                                        {{ $bank->name }} ({{ $bank->account_no }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Currency -->
                        <div class="col-md-4 mb-3">
                            <label for="currency" class="form-label fw-semibold">Currency <span class="text-danger">*</span></label>
                            <select name="currency" class="form-select" id="currency" required>
                                <option value="PKR" {{ old('currency', $transaction->currency) == 'PKR' ? 'selected' : '' }}>PKR</option>
                                @if(Auth::guard('account')->user()->role_id != 2)
                                    <option value="USD" {{ old('currency', $transaction->currency) == 'USD' ? 'selected' : '' }}>USD</option>
                                @endif
                            </select>
                        </div>

                        <!-- Payment Amount -->
                        <div class="col-md-4 mb-3">
                            <label for="amount" class="form-label fw-semibold text-success">Payment Amount <span class="text-danger">*</span></label>
                            <input type="text" id="amount" name="amount" class="form-control fw-bold fs-6" placeholder="Enter Amount"
                                value="{{ old('amount', number_format((float) $transaction->amount, 2, '.', '')) }}" required>
                        </div>

                        <!-- Transaction Type -->
                        <div class="col-md-4 mb-3">
                            <label for="transaction_type" class="form-label fw-semibold">Transaction Type <span class="text-danger">*</span></label>
                            <select name="transaction_type" class="form-select" id="transaction_type" required>
                                <option value="Debit" {{ old('transaction_type', $transaction->transaction_type) == 'Debit' ? 'selected' : '' }}>Debit</option>
                                @if (Auth::guard('account')->user()->role_id == 1)
                                    <option value="Credit" {{ old('transaction_type', $transaction->transaction_type) == 'Credit' ? 'selected' : '' }}>Credit</option>
                                @endif
                            </select>
                        </div>

                        <!-- USD Only Fields Wrapper -->
                        <div id="usd_fields_wrapper" class="row col-12 p-0 m-0" style="{{ old('currency', $transaction->currency) == 'USD' ? '' : 'display: none;' }}">
                            <div class="col-md-3 mb-3">
                                <label for="roe" class="form-label fw-semibold">Rate of Exchange (ROE)</label>
                                <input type="text" name="roe" id="roe" class="form-control" value="{{ old('roe', $transaction->roe ?? 1) }}">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="tax" class="form-label fw-semibold">Tax/Bank Charges (PKR)</label>
                                <input type="text" id="tax" name="tax" class="form-control" value="{{ old('tax', $transaction->tax ?? 0) }}">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="remittence_tax" class="form-label fw-semibold">Remittance Charges</label>
                                <input type="text" id="remittence_tax" name="remittence_tax" class="form-control" value="{{ old('remittence_tax', $transaction->remittance_tax ?? 0) }}">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="third_tax" class="form-label fw-semibold">Third Party Charges</label>
                                <input type="text" id="third_tax" name="third_tax" class="form-control" value="{{ old('third_tax', $transaction->third_party ?? 0) }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section 2: Client Details & Payment Allocation --}}
                <div class="p-3 mb-4 rounded-3 border bg-white shadow-sm">
                    <h5 class="fw-bold text-dark mb-3">
                        <i class="fas fa-user-circle me-2 text-primary"></i>Client Details & Payment Allocation
                    </h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="client_passport" class="form-label fw-semibold">Passport no <span class="text-danger">*</span></label>
                            <input type="text" id="client_passport" class="form-control bg-light" value="{{ $client->passport_no ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_cnic" class="form-label fw-semibold">CNIC #</label>
                            <input type="text" id="client_cnic" class="form-control bg-light" value="{{ $client->cnic ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_application_no" class="form-label fw-semibold">Hajj Application Number <span class="text-danger">*</span></label>
                            <input type="text" id="client_application_no" class="form-control bg-light" value="{{ $client->application_no ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_phone_number" class="form-label fw-semibold">Phone Number</label>
                            <input type="text" id="client_phone_number" class="form-control bg-light" value="{{ $client->phone_number ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_whatsapp_number" class="form-label fw-semibold">WhatsApp Number</label>
                            <input type="text" id="client_whatsapp_number" class="form-control bg-light" value="{{ $client->whatsapp_number ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_package_name" class="form-label fw-semibold">Package Name</label>
                            <input type="text" id="client_package_name" class="form-control bg-light" value="{{ $client->package_name ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="package_amount" class="form-label fw-semibold">Package Amount</label>
                            <input type="text" id="package_amount" class="form-control bg-light" value="{{ $pkgAmt > 0 ? number_format($pkgAmt, 2, '.', '') : '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="additional_facility_display" class="form-label fw-semibold">Additional Facilities</label>
                            <input type="text" id="additional_facility_display" class="form-control bg-light"
                                value="{{ $facility ? $facility->title . ' (' . number_format($facAmt, 2) . ')' : '' }}" readonly>
                            <input type="hidden" id="facility_amount" value="{{ $facAmt }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="total_package_amount" class="form-label fw-semibold text-primary">Total Package Amount (Package + Additional)</label>
                            <input type="text" id="total_package_amount" class="form-control bg-light fw-bold text-primary"
                                value="{{ $totPkgAmt > 0 ? number_format($totPkgAmt, 2, '.', '') : '0.00' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_package_category" class="form-label fw-semibold">Package Category</label>
                            <input type="text" id="client_package_category" class="form-control bg-light" value="{{ $client->package_category ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_package_days" class="form-label fw-semibold">Package Days</label>
                            <input type="text" id="client_package_days" class="form-control bg-light" value="{{ $client->package_days ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_package_duration" class="form-label fw-semibold">Package Duration</label>
                            <input type="text" id="client_package_duration" class="form-control bg-light" value="{{ $client->package_duration ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_departure_from" class="form-label fw-semibold">Departure From</label>
                            <input type="text" id="client_departure_from" class="form-control bg-light" value="{{ $client->departure_from ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_arrival_from" class="form-label fw-semibold">Arrival From</label>
                            <input type="text" id="client_arrival_from" class="form-control bg-light" value="{{ $client->arrival_from ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_gender" class="form-label fw-semibold">Gender</label>
                            <input type="text" id="client_gender" class="form-control text-capitalize bg-light" value="{{ $client->gender ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_city" class="form-label fw-semibold">City</label>
                            <input type="text" id="client_city" class="form-control bg-light" value="{{ $client->city ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_province" class="form-label fw-semibold">Province (Suba)</label>
                            <input type="text" id="client_province" class="form-control bg-light" value="{{ $client->province ?? '' }}" readonly>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="client_nationality" class="form-label fw-semibold">Nationality</label>
                            <input type="text" id="client_nationality" class="form-control text-capitalize bg-light" value="{{ $client->nationality ?? '' }}" readonly>
                        </div>

                        <!-- Credit Amount (Current Deposit) -->
                        <div class="col-md-4 mb-3">
                            <label for="deposit_amount" class="form-label fw-semibold text-info">Credit Amount (Current Deposit)</label>
                            <input type="text" id="deposit_amount" name="deposit_amount" class="form-control fw-bold bg-light"
                                value="{{ number_format($currentDepositPkr, 2, '.', '') }}" readonly>
                        </div>

                        <!-- Remaining Balance -->
                        <div class="col-md-4 mb-3">
                            <label for="balance" class="form-label fw-semibold text-danger">Remaining Balance</label>
                            <input type="text" id="balance" name="balance" class="form-control fw-bold bg-light text-danger fs-6"
                                value="{{ number_format($remBalance, 2, '.', '') }}" readonly>
                        </div>

                        <!-- Balance Percentage -->
                        <div class="col-md-4 mb-3">
                            <label for="balance_percentage" class="form-label fw-semibold text-danger">Balance Percentage</label>
                            <input type="text" id="balance_percentage" name="balance_percentage"
                                class="form-control fw-bold bg-light text-danger"
                                value="{{ number_format($balPct, 2, '.', '') }}%" readonly>
                        </div>

                        <!-- Payment Plan -->
                        <div class="col-md-4 mb-3">
                            <label for="payment_plan" class="form-label fw-semibold text-primary">Payment Plan <span class="text-danger">*</span></label>
                            <select name="payment_plan" id="payment_plan" class="form-select fw-semibold text-capitalize" required>
                                <option value="">-- Select Payment Plan --</option>
                                <option value="full payment" {{ old('payment_plan', $currentPlan) == 'full payment' ? 'selected' : '' }}>Full Payment</option>
                                <option value="1st half payment" {{ old('payment_plan', $currentPlan) == '1st half payment' ? 'selected' : '' }}>1st Half Payment</option>
                                <option value="2nd half payment" {{ old('payment_plan', $currentPlan) == '2nd half payment' ? 'selected' : '' }}>2nd Half Payment</option>
                                <option value="first installment" {{ in_array(old('payment_plan', $currentPlan), ['first installment', '1st installment']) ? 'selected' : '' }}>1st Installment</option>
                                <option value="2nd installment" {{ in_array(old('payment_plan', $currentPlan), ['2nd installment', 'second installment']) ? 'selected' : '' }}>2nd Installment</option>
                                <option value="3rd installment" {{ in_array(old('payment_plan', $currentPlan), ['3rd installment', 'third installment']) ? 'selected' : '' }}>3rd Installment</option>
                            </select>
                        </div>

                        <!-- Order ID / PSID / Chalan -->
                        <div class="col-md-4 mb-3">
                            <label for="order_id" class="form-label fw-semibold">PSID Number / Order Number / Chalan Number <span class="text-danger">*</span></label>
                            <input type="text" id="order_id" name="order_id" class="form-control"
                                value="{{ old('order_id', $currentOrderId) }}" required>
                        </div>

                        <!-- Payment Method -->
                        <div class="col-md-4 mb-3">
                            <label for="payment_method" class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" id="payment_method" class="form-select" required>
                                <option value="">Select Payment Method</option>
                                <option value="1-link PSID" {{ old('payment_method', $currentMethod) == '1-link PSID' ? 'selected' : '' }}>1-link PSID</option>
                                <option value="Credit / Debit Card" {{ old('payment_method', $currentMethod) == 'Credit / Debit Card' ? 'selected' : '' }}>Credit / Debit Card</option>
                                <option value="Manual Bank Deposit" {{ old('payment_method', $currentMethod) == 'Manual Bank Deposit' ? 'selected' : '' }}>Manual Bank Deposit</option>
                            </select>
                        </div>

                        <!-- Proof of Payment -->
                        <div class="col-md-4 mb-3">
                            <label for="payment" class="form-label fw-semibold">Proof of Payment <small class="text-muted">(Leave empty to keep existing)</small></label>
                            <input type="file" id="payment" name="file" class="form-control">
                            @if ($transaction->image)
                                <small class="d-block mt-1">
                                    Current: <a href="{{ asset('assets/agent_transactions/' . $transaction->image) }}" target="_blank">{{ $transaction->image }}</a>
                                </small>
                            @endif
                        </div>

                        <!-- Description -->
                        <div class="col-md-8 mb-3">
                            <label for="description" class="form-label fw-semibold">Description</label>
                            <textarea id="description" name="reason" rows="1" placeholder="Description / Reason for Payment" class="form-control">{{ old('reason', $transaction->reason) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="col-12 mt-3">
                    <button type="submit" id="submitBtn" class="btn btn-primary px-5 py-2 fw-bold waves-effect waves-light">
                        <i class="fas fa-save me-2"></i> Update Client Transaction
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            let otherDeposits = {{ (float) $otherDeposits }};
            let totalPackageAmount = {{ (float) $totPkgAmt }};

            function toggleCurrencyFields() {
                if ($('#currency').val() === 'USD') {
                    $('#usd_fields_wrapper').slideDown();
                    $('#roe').prop('readonly', false);
                } else {
                    $('#usd_fields_wrapper').slideUp();
                    $('#roe').val(1).prop('readonly', true);
                }
                recalcBalance();
            }

            function recalcBalance() {
                let rawAmt = parseFloat(($('#amount').val() || '0').replace(/,/g, '')) || 0;
                let roe = ($('#currency').val() === 'USD') ? (parseFloat(($('#roe').val() || '1').replace(/,/g, '')) || 1) : 1;
                let depositPkr = rawAmt * roe;
                $('#deposit_amount').val(depositPkr.toFixed(2));
                let rem = Math.max(0, totalPackageAmount - (otherDeposits + depositPkr));
                $('#balance').val(rem.toFixed(2));
                let pct = totalPackageAmount > 0 ? (rem / totalPackageAmount) * 100 : 0;
                $('#balance_percentage').val(pct.toFixed(2) + '%');
            }

            $('#currency, #account_id').on('change', function() {
                let accName = $('#account_id').find(':selected').data('currency') || '';
                if ($(this).is('#account_id')) {
                    if (accName.includes('USD')) $('#currency').val('USD');
                    else if (accName.includes('PKR')) $('#currency').val('PKR');
                }
                toggleCurrencyFields();
            });

            $('#amount, #roe').on('input', recalcBalance);

            if ($.fn.select2) {
                $('.client_id').select2({ width: '100%', placeholder: 'Select Client', allowClear: true });
            }

            $('#agent_id').change(function() {
                let agentId = $(this).val();
                if (!agentId) return;
                $.get("{{ url('/account/get-clients-by-agent') }}/" + agentId, function(data) {
                    $('.client_id').empty().append('<option value="">Select Client</option>');
                    $.each(data, function(key, c) {
                        $('.client_id').append($('<option></option>').attr('value', c.id).text(c.name));
                    });
                    $('.client_id').trigger('change.select2');
                });
            });

            $('.client_id').change(function() {
                let clientId = $(this).val();
                if (!clientId) return;
                $.get("{{ url('/account/get-client-details') }}/" + clientId, function(data) {
                    otherDeposits = parseFloat(data.total_deposits) || 0;
                    let pkgAmt = parseFloat(data.package_amount) || 0;
                    let facAmt = parseFloat(data.facility_amount) || 0;
                    totalPackageAmount = parseFloat(data.total_package_amount) || (pkgAmt + facAmt);

                    $('#client_cnic').val(data.cnic || '');
                    $('#client_application_no').val(data.application_no || '');
                    $('#client_passport').val(data.passport_no || '');
                    $('#package_amount').val(pkgAmt > 0 ? pkgAmt.toFixed(2) : '');
                    $('#facility_amount').val(facAmt);
                    $('#additional_facility_display').val(data.facility_title ? (data.facility_title + ' (' + facAmt.toFixed(2) + ')') : '');
                    $('#total_package_amount').val(totalPackageAmount > 0 ? totalPackageAmount.toFixed(2) : '0.00');
                    $('#client_gender').val(data.gender || '');
                    $('#client_city').val(data.city || '');
                    $('#client_province').val(data.province || '');
                    $('#client_nationality').val(data.nationality || '');
                    $('#client_phone_number').val(data.phone_number || '');
                    $('#client_whatsapp_number').val(data.whatsapp_number || '');
                    $('#client_package_category').val(data.package_category || '');
                    $('#client_package_duration').val(data.package_duration || '');
                    $('#client_package_days').val(data.package_days || '');
                    $('#client_package_name').val(data.package_name || '');
                    $('#client_departure_from').val(data.departure_from || '');
                    $('#client_arrival_from').val(data.arrival_from || '');
                    recalcBalance();
                });
            });
        });
    </script>
@endsection
