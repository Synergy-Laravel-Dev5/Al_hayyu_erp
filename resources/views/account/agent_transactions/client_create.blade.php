@extends('account.layout.master')
@section('page_title', 'Add Client Transaction')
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
            <h4 class="card-title mb-0 fw-bold text-dark">
                <i class="fas fa-user-plus me-2 text-primary"></i>New Client Transaction (HGO To Client)
            </h4>
            <a href="{{ route('account.client-transactions.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to Client Transactions
            </a>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('account.agent-transactions.store') }}" method="POST" id="transactionForm" enctype="multipart/form-data">
                @csrf

                {{-- Section 1: Transaction & Account Info --}}
                <div class="p-3 mb-4 rounded-3 border bg-light">
                    <h5 class="fw-bold text-dark mb-3">
                        <i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Transaction & Banking Details
                    </h5>
                    <div class="row">
                        <!-- Transaction Date -->
                        <div class="col-md-4 mb-3">
                            <label for="transaction_date" class="form-label fw-semibold">Transaction Date <span class="text-danger">*</span></label>
                            <input type="date" name="transaction_date" class="form-control" id="transaction_date" required />
                        </div>

                        <!-- Hajj Season Selection -->
                        <div class="col-md-4 mb-3">
                            <label for="hajj_season_id" class="form-label fw-semibold">Hajj Season</label>
                            <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                                @if(isset($seasons) && count($seasons) > 0)
                                    @foreach ($seasons as $season)
                                        <option value="{{ $season->id }}" {{ (isset($selectedSeasonId) && $selectedSeasonId == $season->id) || ($season->is_active && !isset($selectedSeasonId)) ? 'selected' : '' }}>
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
                            <label for="agent_id" class="form-label fw-semibold">HGO (Agent) <span class="text-danger">*</span></label>
                            <select name="agent_id" id="agent_id" class="form-select" required>
                                <option value="">Select HGO</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}" {{ (Auth::guard('account')->user()->role_id == 2 && Auth::guard('account')->id() == $agent->id) ? 'selected' : (old('agent_id') == $agent->id ? 'selected' : '') }}>
                                        {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Client Selection (Searchable) -->
                        <div class="col-md-4 mb-3">
                            <label for="client_id" class="form-label fw-semibold text-primary">Select Client <span class="text-danger">*</span></label>
                            <select name="client_id" id="client_id" class="form-select client_id" required>
                                <option value="">Select Client</option>
                            </select>
                        </div>

                        <!-- Account Selection -->
                        <div class="col-md-4 mb-3">
                            <label for="account_id" class="form-label fw-semibold">Account <span class="text-danger">*</span></label>
                            <select name="account_id" class="form-select" id="account_id" required>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}" data-currency="{{ $account->name }}" {{ old('account_id') == $account->id ? 'selected' : '' }}>
                                        {{ $account->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Bank Selection -->
                        <div class="col-md-4 mb-3">
                            <label for="bank_id" class="form-label fw-semibold">Bank <span class="text-danger">*</span></label>
                            <select name="bank_id" class="form-select" id="bank_id" required>
                                @if(Auth::guard('account')->user()->role_id != 2)
                                    <option value="">Select Bank</option>
                                @endif
                                @foreach (\App\Models\Bank::all() as $bank)
                                    @php
                                        $isHbl = str_contains(strtolower($bank->name), 'hbl') || str_contains(strtolower($bank->name), 'habib bank');
                                    @endphp
                                    @if(Auth::guard('account')->user()->role_id != 2 || $isHbl)
                                        <option value="{{ $bank->id }}" {{ old('bank_id') == $bank->id || (Auth::guard('account')->user()->role_id == 2 && $isHbl) ? 'selected' : '' }}>
                                            {{ $bank->name }} ({{ $bank->account_no }})
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                        </div>

                        <!-- Currency -->
                        <div class="col-md-4 mb-3">
                            <label for="currency" class="form-label fw-semibold">Currency <span class="text-danger">*</span></label>
                            <select name="currency" class="form-select" id="currency" required>
                                <option value="PKR" {{ old('currency', 'PKR') == 'PKR' ? 'selected' : '' }}>PKR</option>
                                @if(Auth::guard('account')->user()->role_id != 2)
                                    <option value="USD" {{ old('currency') == 'USD' ? 'selected' : '' }}>USD</option>
                                @endif
                            </select>
                        </div>


                        <!-- Payment Amount -->
                        <div class="col-md-4 mb-3">
                            <label for="amount" class="form-label fw-semibold text-success">Payment Amount <span class="text-danger">*</span></label>
                            <input type="text" id="amount" name="amount" class="form-control fw-bold fs-6" placeholder="Enter Amount"
                                value="{{ old('amount') }}" required>
                            <div id="amount_warning" class="text-danger small fw-semibold mt-1" style="display: none;"></div>
                        </div>

                        <!-- Transaction Type -->
                        <div class="col-md-4 mb-3">
                            <label for="transaction_type" class="form-label fw-semibold">Transaction Type <span class="text-danger">*</span></label>
                            <select name="transaction_type" class="form-select" id="transaction_type" required>
                                <option value="Debit" {{ old('transaction_type') == 'Debit' ? 'selected' : '' }}>Debit</option>
                                @if (Auth::guard('account')->user()->role_id == 1)
                                    <option value="Credit" {{ old('transaction_type') == 'Credit' ? 'selected' : '' }}>Credit</option>
                                @endif
                            </select>
                        </div>

                        <!-- USD Only Fields Wrapper -->
                        <div id="usd_fields_wrapper" class="row col-12 p-0 m-0" style="display: none;">
                            <!-- Rate of Exchange (ROE) -->
                            <div class="col-md-3 mb-3">
                                <label for="roe" class="form-label fw-semibold">Rate of Exchange (ROE)</label>
                                <input type="text" name="roe" id="roe" class="form-control" placeholder="Enter ROE"
                                    value="{{ old('roe', 1) }}">
                            </div>

                            <!-- Tax/Bank Charges -->
                            <div class="col-md-3 mb-3">
                                <label for="tax" class="form-label fw-semibold">Tax/Bank Charges (PKR)</label>
                                <input type="text" id="tax" name="tax" class="form-control"
                                    placeholder="Tax/Bank Charges" value="{{ old('tax', 0) }}">
                            </div>

                            <!-- Remittance Charges -->
                            <div class="col-md-3 mb-3">
                                <label for="remittence_tax" class="form-label fw-semibold">Remittance Charges</label>
                                <input type="text" id="remittence_tax" name="remittence_tax" class="form-control"
                                    placeholder="Remittance Tax" value="{{ old('remittence_tax', 0) }}">
                            </div>

                            <!-- Third Party Charges -->
                            <div class="col-md-3 mb-3">
                                <label for="third_tax" class="form-label fw-semibold">Third Party Charges</label>
                                <input type="text" id="third_tax" name="third_tax" class="form-control" placeholder="Third Party"
                                    value="{{ old('third_tax', 0) }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Section 2: Client Details & Payment Allocation --}}
                <div class="p-3 mb-4 rounded-3 border bg-white shadow-sm">
                    <h5 class="fw-bold text-dark mb-3">
                        <i class="fas fa-user-circle me-2 text-primary"></i>Client Details & Payment Allocation
                    </h5>
                    <div id="client_status_alert" style="display: none;" class="alert mb-3"></div>
                    <div class="row">
                        <!-- 1. Passport # -->
                        <div class="col-md-4 mb-3">
                            <label for="client_passport" class="form-label fw-semibold">Passport no <span class="text-danger">*</span></label>
                            <input type="text" id="client_passport" name="client_passport" class="form-control bg-light"
                                placeholder="Passport #" value="{{ old('client_passport') }}" readonly required>
                        </div>

                        <!-- 2. CNIC -->
                        <div class="col-md-4 mb-3">
                            <label for="client_cnic" class="form-label fw-semibold">CNIC #</label>
                            <input type="text" id="client_cnic" name="client_cnic" class="form-control bg-light"
                                placeholder="CNIC" value="{{ old('client_cnic') }}" readonly>
                        </div>

                        <!-- 3. Hajj Application Number -->
                        <div class="col-md-4 mb-3">
                            <label for="client_application_no" class="form-label fw-semibold">Hajj Application Number <span class="text-danger">*</span></label>
                            <input type="text" id="client_application_no" name="client_application_no"
                                class="form-control bg-light" placeholder="Application Number"
                                value="{{ old('client_application_no') }}" readonly required>
                        </div>

                        <!-- 4. Phone Number -->
                        <div class="col-md-4 mb-3">
                            <label for="client_phone_number" class="form-label fw-semibold">Phone Number</label>
                            <input type="text" id="client_phone_number" class="form-control bg-light" placeholder="Phone Number" readonly>
                        </div>

                        <!-- 5. WhatsApp Number -->
                        <div class="col-md-4 mb-3">
                            <label for="client_whatsapp_number" class="form-label fw-semibold">WhatsApp Number</label>
                            <input type="text" id="client_whatsapp_number" class="form-control bg-light" placeholder="WhatsApp Number" readonly>
                        </div>

                        <!-- 6. Package Name -->
                        <div class="col-md-4 mb-3">
                            <label for="client_package_name" class="form-label fw-semibold">Package Name</label>
                            <input type="text" id="client_package_name" class="form-control bg-light" placeholder="Package Name" readonly>
                        </div>

                        <!-- 7. Package Amount -->
                        <div class="col-md-4 mb-3">
                            <label for="package_amount" class="form-label fw-semibold">Package Amount</label>
                            <input type="text" id="package_amount" name="package_amount" class="form-control bg-light"
                                placeholder="Package Amount" value="{{ old('package_amount') }}" readonly>
                        </div>

                        <!-- Additional Facilities (Merged Title & Amount) -->
                        <div class="col-md-4 mb-3">
                            <label for="additional_facility_display" class="form-label fw-semibold">Additional Facilities</label>
                            <input type="text" id="additional_facility_display" class="form-control bg-light"
                                placeholder="Title (0.00)" value="{{ old('additional_facility_display') }}" readonly>
                            <input type="hidden" id="facility_amount" value="{{ old('facility_amount', 0) }}">
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="total_package_amount" class="form-label fw-semibold text-primary">Total Package Amount (Package + Additional)</label>
                            <input type="text" id="total_package_amount" name="total_package_amount" class="form-control bg-light fw-bold text-primary"
                                placeholder="0.00" value="{{ old('total_package_amount') }}" readonly>
                        </div>

                        <!-- 8. Package Category -->
                        <div class="col-md-4 mb-3">
                            <label for="client_package_category" class="form-label fw-semibold">Package Category</label>
                            <input type="text" id="client_package_category" class="form-control bg-light" placeholder="Package Category" readonly>
                        </div>

                        <!-- 9. Package Days -->
                        <div class="col-md-4 mb-3">
                            <label for="client_package_days" class="form-label fw-semibold">Package Days</label>
                            <input type="text" id="client_package_days" class="form-control bg-light" placeholder="Package Days" readonly>
                        </div>

                        <!-- 10. Package Duration -->
                        <div class="col-md-4 mb-3">
                            <label for="client_package_duration" class="form-label fw-semibold">Package Duration</label>
                            <input type="text" id="client_package_duration" class="form-control bg-light" placeholder="Package Duration" readonly>
                        </div>


                        <!-- 12. Departure From -->
                        <div class="col-md-4 mb-3">
                            <label for="client_departure_from" class="form-label fw-semibold">Departure From</label>
                            <input type="text" id="client_departure_from" class="form-control bg-light" placeholder="Departure From" readonly>
                        </div>

                        <!-- 13. Arrival From -->
                        <div class="col-md-4 mb-3">
                            <label for="client_arrival_from" class="form-label fw-semibold">Arrival From</label>
                            <input type="text" id="client_arrival_from" class="form-control bg-light" placeholder="Arrival From" readonly>
                        </div>

                        <!-- 14. Gender -->
                        <div class="col-md-4 mb-3">
                            <label for="client_gender" class="form-label fw-semibold">Gender</label>
                            <input type="text" id="client_gender" class="form-control text-capitalize bg-light" placeholder="Gender" readonly>
                        </div>

                        <!-- 15. City -->
                        <div class="col-md-4 mb-3">
                            <label for="client_city" class="form-label fw-semibold">City</label>
                            <input type="text" id="client_city" class="form-control bg-light" placeholder="City" readonly>
                        </div>

                        <!-- 16. Province (Suba) -->
                        <div class="col-md-4 mb-3">
                            <label for="client_province" class="form-label fw-semibold">Province (Suba)</label>
                            <input type="text" id="client_province" class="form-control bg-light" placeholder="Province" readonly>
                        </div>

                        <!-- 17. Nationality -->
                        <div class="col-md-4 mb-3">
                            <label for="client_nationality" class="form-label fw-semibold">Nationality</label>
                            <input type="text" id="client_nationality" class="form-control text-capitalize bg-light" placeholder="Nationality" readonly>
                        </div>

                        <!-- Deposit Amount (Credit Amount allocated in this transaction) -->
                        <div class="col-md-4 mb-3">
                            <label for="deposit_amount" class="form-label fw-semibold text-info">Credit Amount (Current Deposit)</label>
                            <input type="text" id="deposit_amount" name="deposit_amount" class="form-control fw-bold bg-light"
                                placeholder="Enter Amount above" value="{{ old('deposit_amount') }}" readonly>
                        </div>

                        <!-- Remaining Balance -->
                        <div class="col-md-4 mb-3">
                            <label for="balance" class="form-label fw-semibold text-danger">Remaining Balance</label>
                            <input type="text" id="balance" name="balance" class="form-control fw-bold bg-light text-danger fs-6"
                                placeholder="0.00" value="{{ old('balance') }}" readonly>
                        </div>

                        <!-- Balance Percentage -->
                        <div class="col-md-4 mb-3">
                            <label for="balance_percentage" class="form-label fw-semibold text-danger">Balance Percentage</label>
                            <input type="text" id="balance_percentage" name="balance_percentage"
                                class="form-control fw-bold bg-light text-danger" placeholder="0.00%"
                                value="{{ old('balance_percentage') }}" readonly>
                        </div>

                        
                        <!-- 11. Payment Plan -->
                        <div class="col-md-4 mb-3">
                            <label for="payment_plan" class="form-label fw-semibold text-primary">Payment Plan <span class="text-danger">*</span></label>
                            <select name="payment_plan" id="payment_plan" class="form-select fw-semibold text-capitalize" required>
                                <option value="">-- Select Payment Plan --</option>
                                <option value="full payment" {{ old('payment_plan') == 'full payment' ? 'selected' : '' }}>Full Payment</option>
                                <option value="1st half payment" {{ old('payment_plan') == '1st half payment' ? 'selected' : '' }}>1st Half Payment</option>
                                <option value="2nd half payment" {{ old('payment_plan') == '2nd half payment' ? 'selected' : '' }}>2nd Half Payment</option>
                                <option value="first installment" {{ old('payment_plan') == 'first installment' ? 'selected' : '' }}>1st Installment</option>
                                <option value="2nd installment" {{ old('payment_plan') == '2nd installment' ? 'selected' : '' }}>2nd Installment</option>
                                <option value="3rd installment" {{ old('payment_plan') == '3rd installment' ? 'selected' : '' }}>3rd Installment</option>
                            </select>
                        </div>

                        <!-- Order ID / PSID / Chalan -->
                        <div class="col-md-4 mb-3">
                            <label for="order_id" class="form-label fw-semibold">PSID Number / Order Number / Chalan Number <span class="text-danger">*</span></label>
                            <input type="text" id="order_id" name="order_id" class="form-control"
                                placeholder="Enter PSID / Order / Chalan Number" value="{{ old('order_id') }}" required>
                        </div>

                        <!-- Payment Method -->
                        <div class="col-md-4 mb-3">
                            <label for="payment_method" class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" id="payment_method" class="form-select" required>
                                <option value="">Select Payment Method</option>
                                <option value="1-link PSID" {{ old('payment_method') == '1-link PSID' ? 'selected' : '' }}>1-link PSID</option>
                                <option value="Credit / Debit Card" {{ old('payment_method') == 'Credit / Debit Card' ? 'selected' : '' }}>Credit / Debit Card</option>
                                <option value="Manual Bank Deposit" {{ old('payment_method') == 'Manual Bank Deposit' ? 'selected' : '' }}>Manual Bank Deposit</option>
                                </select>
                        </div>

                        <!-- Proof of Payment -->
                        <div class="col-md-4 mb-3">
                            <label for="payment" class="form-label fw-semibold">Proof of Payment <span class="text-danger">*</span></label>
                            <input type="file" id="payment" name="file" class="form-control" required>
                            <div class="text-danger">
                                @error('file')
                                    {{ $message }}
                                @enderror
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="col-md-8 mb-3">
                            <label for="description" class="form-label fw-semibold">Description</label>
                            <textarea id="description" name="reason" rows="1" placeholder="Description / Reason for Payment" class="form-control">{{ old('reason') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="col-12 mt-3">
                    <button type="submit" id="submitBtn" class="btn btn-primary px-5 py-2 fw-bold waves-effect waves-light">
                        <i class="fas fa-save me-2"></i> Submit Client Transaction
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Set default date
            if (!$('#transaction_date').val()) {
                $('#transaction_date').val(new Date().toISOString().split('T')[0]);
            }

            // ROE logic based on Account
            function updateROEField() {
                let selectedAccount = $('#account_id').find(':selected');
                let accountCurrency = selectedAccount.data('currency') || '';
                let roeInput = $('#roe');

                if (accountCurrency.includes('USD')) {
                    $('#currency').val('USD');
                    roeInput.prop('readonly', false);
                } else if (accountCurrency.includes('PKR')) {
                    $('#currency').val('PKR');
                    roeInput.val(1);
                    roeInput.prop('readonly', true);
                } else {
                    roeInput.val(1);
                    roeInput.prop('readonly', true);
                }
            }

            $('#account_id, #currency').on('change', updateROEField);
            updateROEField();

            // Currency Toggle for USD Fields
            function toggleCurrencyFields() {
                let currency = $('#currency').val();
                if (currency === 'USD') {
                    $('#usd_fields_wrapper').slideDown();
                } else {
                    $('#usd_fields_wrapper').slideUp();
                }
            }
            $('#currency').change(toggleCurrencyFields);
            toggleCurrencyFields();

            document.getElementById('tax').addEventListener('input', function(e) {
                let value = e.target.value.replace(/[^0-9.]/g, '');
                let parts = value.split('.');
                let integerPart = parts[0];
                let decimalPart = parts[1] ? '.' + parts[1] : '';
                integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                e.target.value = integerPart + decimalPart;
            });

            document.getElementById('transactionForm').addEventListener('submit', function(e) {
                let amountInput = document.getElementById('amount');
                let taxInput = document.getElementById('tax');
                let depositAmountInput = document.getElementById('deposit_amount');
                if (amountInput) amountInput.value = amountInput.value.replace(/,/g, '');
                if (taxInput) taxInput.value = taxInput.value.replace(/,/g, '');
                if (depositAmountInput) depositAmountInput.value = depositAmountInput.value.replace(/,/g, '');
            });

            var clientPreviousDeposits = 0;
            var clientPackageAmount = 0;
            var clientFacilityAmount = 0;
            var clientTotalPackageAmount = 0;
            var clientMaxRemaining = 0;
            var clientIsFullyPaid = false;

            // Balance and Percentage Auto Calculation
            function updateBalanceAndPercentage() {
                let packageAmount = parseFloat($('#package_amount').val().toString().replace(/,/g, '')) || 0;
                let facilityAmount = parseFloat($('#facility_amount').val().toString().replace(/,/g, '')) || 0;
                let totalPkgAmount = packageAmount + facilityAmount;
                $('#total_package_amount').val(totalPkgAmount > 0 ? totalPkgAmount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '');

                let inputAmount = parseFloat($('#amount').val().toString().replace(/,/g, '')) || 0;
                
                $('#deposit_amount').val(inputAmount > 0 ? inputAmount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '');

                let totalDeposited = clientPreviousDeposits + inputAmount;
                let balance = totalPkgAmount - totalDeposited;

                $('#balance').val(balance.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                let balancePercentage = totalPkgAmount > 0 ? ((balance / totalPkgAmount) * 100).toFixed(2) : 0;
                $('#balance_percentage').val(balancePercentage + '%');

                // Validate if input amount exceeds remaining balance
                if ($('.client_id').val() && totalPkgAmount > 0) {
                    if (inputAmount > clientMaxRemaining) {
                        $('#amount_warning').show().text('Amount exceeds remaining balance of PKR ' + clientMaxRemaining.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                        $('#submitBtn').prop('disabled', true).addClass('disabled');
                    } else {
                        $('#amount_warning').hide().text('');
                        if (!clientIsFullyPaid) {
                            $('#submitBtn').prop('disabled', false).removeClass('disabled');
                        }
                    }
                } else {
                    $('#amount_warning').hide().text('');
                }
            }

            $('#package_amount').on('input change', updateBalanceAndPercentage);
            $('#facility_amount').on('input change', updateBalanceAndPercentage);
            $('#amount').on('input change', updateBalanceAndPercentage);

            // Initialize Select2 on Client Dropdown
            function initClientSelect2() {
                $('.client_id').select2({
                    placeholder: "Search / Select Client",
                    allowClear: true,
                    width: '100%',
                    matcher: function(params, data) {
                        if ($.trim(params.term) === '') {
                            return data;
                        }
                        if (typeof data.text === 'undefined') {
                            return null;
                        }
                        var term = params.term.toLowerCase();
                        var text = data.text.toLowerCase();
                        var searchMeta = $(data.element).data('search') ? $(data.element).data('search').toString().toLowerCase() : '';

                        if (text.indexOf(term) > -1 || searchMeta.indexOf(term) > -1) {
                            return data;
                        }
                        return null;
                    }
                });
            }
            initClientSelect2();

            // ================== Agent → Client Load ===================
            $('#agent_id').change(function() {
                let agentId = $(this).val();
                if (agentId) {
                    $.get("{{ url('/account/get-clients-by-agent') }}/" + agentId, function(data) {
                        $('.client_id').empty().append('<option value="">Select Client</option>');
                        $.each(data, function(key, client) {
                            let searchMeta = [
                                client.name,
                                client.application_no,
                                client.cnic,
                                client.passport_no,
                                client.receipt_no,
                                client.hgomis_app_no
                            ].filter(Boolean).join(' ');

                            let $opt = $('<option></option>')
                                .attr('value', client.id)
                                .attr('data-search', searchMeta)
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

            // ================== Client → Auto Fill Details ===================
            $('.client_id').change(function() {
                let clientId = $(this).val();
                if (clientId) {
                    $.get("{{ url('/account/get-client-details') }}/" + clientId, function(data) {
                        clientPreviousDeposits = parseFloat(data.total_deposits) || 0;
                        clientPackageAmount = parseFloat(data.package_amount) || 0;
                        clientFacilityAmount = parseFloat(data.facility_amount) || 0;
                        clientTotalPackageAmount = parseFloat(data.total_package_amount) || (clientPackageAmount + clientFacilityAmount);
                        clientMaxRemaining = parseFloat(data.balance) || 0;
                        clientIsFullyPaid = data.is_fully_paid || (clientTotalPackageAmount > 0 && clientMaxRemaining <= 0);

                        $('#client_cnic').val(data.cnic || '');
                        $('#client_application_no').val(data.application_no || '');
                        $('#client_passport').val(data.passport_no || '');
                        $('#package_amount').val(clientPackageAmount > 0 ? clientPackageAmount : '');
                        $('#facility_amount').val(clientFacilityAmount);
                        if (data.facility_title) {
                            $('#additional_facility_display').val(data.facility_title + ' (' + clientFacilityAmount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ')');
                        } else {
                            $('#additional_facility_display').val('');
                        }
                        $('#total_package_amount').val(clientTotalPackageAmount > 0 ? clientTotalPackageAmount : '');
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

                        // Clear transaction-specific fields
                        $('#order_id').val('');
                        $('#payment_method').val('');
                        $('#payment').val('');
                        $('#description').val('');

                        // Reset Payment Plan Dropdown options
                        $('#payment_plan option').each(function() {
                            $(this).prop('disabled', false);
                            let val = $(this).val();
                            if (val === 'full payment') $(this).text('Full Payment');
                            else if (val === '1st half payment') $(this).text('1st Half Payment');
                            else if (val === '2nd half payment') $(this).text('2nd Half Payment');
                            else if (val === 'first installment') $(this).text('1st Installment');
                            else if (val === '2nd installment') $(this).text('2nd Installment');
                            else if (val === '3rd installment') $(this).text('3rd Installment');
                        });

                        let existingPlans = data.existing_plans || [];

                        if (clientIsFullyPaid || clientMaxRemaining <= 0) {
                            $('#client_status_alert')
                                .removeClass('alert-info alert-success')
                                .addClass('alert-danger d-flex align-items-center')
                                .html('<i class="fas fa-times-circle fs-4 me-2"></i><div><strong>Payment Complete:</strong> This client has <strong>0.00 Remaining Balance</strong> (Full payment completed). No further transaction allowed.</div>')
                                .slideDown();

                            $('#payment_plan option[value!=""]').prop('disabled', true);
                            $('#payment_plan').val('');
                            $('#amount').prop('disabled', true).val('');
                            $('#deposit_amount').val('');
                            $('#submitBtn').prop('disabled', true).addClass('disabled');
                        } else {
                            $('#amount').prop('disabled', false);
                            $('#submitBtn').prop('disabled', false).removeClass('disabled');

                            if (existingPlans.includes('full payment')) {
                                $('#client_status_alert')
                                    .removeClass('alert-danger alert-info')
                                    .addClass('alert-danger d-flex align-items-center')
                                    .html('<i class="fas fa-times-circle fs-4 me-2"></i><div><strong>Full Payment Completed:</strong> Full payment has already been recorded for this client.</div>')
                                    .slideDown();

                                $('#payment_plan option[value!=""]').prop('disabled', true);
                                $('#payment_plan').val('');
                                $('#amount').prop('disabled', true).val('');
                                $('#submitBtn').prop('disabled', true).addClass('disabled');
                            } else {
                                $('#client_status_alert').slideUp();

                                if (existingPlans.length > 0) {
                                    $('#payment_plan option[value="full payment"]').prop('disabled', true).text('Full Payment (Not Allowed)');
                                }

                                if (existingPlans.includes('1st half payment')) {
                                    $('#payment_plan option[value="1st half payment"]').prop('disabled', true).text('1st Half Payment (Already Paid)');
                                }

                                if (existingPlans.includes('2nd half payment')) {
                                    $('#payment_plan option[value="2nd half payment"]').prop('disabled', true).text('2nd Half Payment (Already Paid)');
                                }

                                if (existingPlans.includes('first installment')) {
                                    $('#payment_plan option[value="first installment"]').prop('disabled', true).text('1st Installment (Already Paid)');
                                }

                                if (existingPlans.includes('2nd installment')) {
                                    $('#payment_plan option[value="2nd installment"]').prop('disabled', true).text('2nd Installment (Already Paid)');
                                }

                                if (existingPlans.includes('3rd installment')) {
                                    $('#payment_plan option[value="3rd installment"]').prop('disabled', true).text('3rd Installment (Already Paid)');
                                }

                                // Auto select next available option
                                if (!existingPlans.includes('first installment') && !existingPlans.includes('1st half payment')) {
                                    $('#payment_plan').val('first installment');
                                } else if (existingPlans.includes('1st half payment') && !existingPlans.includes('2nd half payment')) {
                                    $('#payment_plan').val('2nd half payment');
                                } else if (!existingPlans.includes('2nd installment') && !existingPlans.includes('1st half payment')) {
                                    $('#payment_plan').val('2nd installment');
                                } else if (!existingPlans.includes('3rd installment') && !existingPlans.includes('1st half payment')) {
                                    $('#payment_plan').val('3rd installment');
                                } else {
                                    $('#payment_plan').val('');
                                }
                            }
                        }

                        updateBalanceAndPercentage();
                    }).fail(function(jqXHR, textStatus, errorThrown) {
                        clientPreviousDeposits = 0;
                        clientPackageAmount = 0;
                        clientFacilityAmount = 0;
                        clientTotalPackageAmount = 0;
                        clientMaxRemaining = 0;
                        clientIsFullyPaid = false;
                        $('#client_status_alert').slideUp();
                        $('#amount').prop('disabled', false);
                        $('#submitBtn').prop('disabled', false).removeClass('disabled');
                        $('#client_cnic, #client_application_no, #client_passport, #package_amount, #additional_facility_display, #total_package_amount, #balance, #deposit_amount, #balance_percentage, #order_id, #payment_method, #payment_plan, #client_gender, #client_city, #client_province, #client_nationality, #client_phone_number, #client_whatsapp_number, #client_package_category, #client_package_duration, #client_package_days, #client_package_name, #client_departure_from, #client_arrival_from, #payment, #description')
                            .val('');
                        $('#facility_amount').val(0);
                    });
                } else {
                    clientPreviousDeposits = 0;
                    clientPackageAmount = 0;
                    clientFacilityAmount = 0;
                    clientTotalPackageAmount = 0;
                    clientMaxRemaining = 0;
                    clientIsFullyPaid = false;
                    $('#client_status_alert').slideUp();
                    $('#amount').prop('disabled', false);
                    $('#submitBtn').prop('disabled', false).removeClass('disabled');
                    $('#payment_plan option').prop('disabled', false);
                    $('#client_cnic, #client_application_no, #client_passport, #package_amount, #additional_facility_display, #total_package_amount, #balance, #deposit_amount, #balance_percentage, #order_id, #payment_method, #payment_plan, #client_gender, #client_city, #client_province, #client_nationality, #client_phone_number, #client_whatsapp_number, #client_package_category, #client_package_duration, #client_package_days, #client_package_name, #client_departure_from, #client_arrival_from, #payment, #description')
                        .val('');
                    $('#facility_amount').val(0);
                }
            });

            $('#amount').on('input', function() {
                let val = $(this).val().replace(/[^0-9.]/g, '');
                let parts = val.split('.');
                let integerPart = parts[0];
                let decimalPart = parts[1] ? '.' + parts[1] : '';
                integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                $(this).val(integerPart + decimalPart);
                updateBalanceAndPercentage();
            });
        });
    </script>
@endsection
