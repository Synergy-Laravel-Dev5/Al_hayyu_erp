@extends('account.layout.master')

@section('page_title', 'Remittance Create')

@section('main_section')

    {{-- ==================== ERROR / SUCCESS MESSAGES ==================== --}}
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bx bx-error-circle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bx bx-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif

<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="card-title fs-4 fw-semibold">Add Remittance</h3>
        </div>
        <form action="{{ route('account.opap.store') }}" method="POST" id="transactionForm" enctype="multipart/form-data">
            @csrf
            <div class="modal-body row">
            <div class="col-4 mb-3">
                <label for="transaction_date" class="form-label">Date</label>
                <input type="date" name="transaction_date" class="form-control @error('transaction_date') is-invalid @enderror" id="transaction_date" value="{{ old('transaction_date') }}" />
                @error('transaction_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

                    <!-- Hajj Season Selection -->
                    <div class="col-4 mb-3">
                        <label for="hajj_season_id" class="form-label">Hajj Season</label>
                        <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                            @foreach ($seasons as $season)
                                <option value="{{ $season->id }}"
                                    {{ (isset($selectedSeasonId) && $selectedSeasonId == $season->id) || ($season->is_active && !isset($selectedSeasonId)) ? 'selected' : '' }}>
                                    {{ $season->name }} ({{ $season->year }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- From Account Selection -->
                    <div class="col-4 mb-3">
                        <label for="from_account" class="form-label">From Account</label>
                        <select name="from_account"
                                class="form-select @error('from_account') is-invalid @enderror"
                                id="from_account">
                            <option value="">Select Account</option>
                            @if(isset($accounts) && count($accounts) > 0)
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ old('from_account', '1') == $acc->id ? 'selected' : '' }}>{{ $acc->name }}</option>
                                @endforeach
                            @else
                                <option value="1" selected>Collection Account (PKR)</option>
                            @endif
                        </select>
                        @error('from_account')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- To Account -->
                    <div class="col-4 mb-3">
                        <label for="to_account" class="form-label">To Account</label>
                        <select name="to_account" class="form-select @error('to_account') is-invalid @enderror" id="to_account">
                            <option value="">Select Account</option>
                            @if(isset($accounts) && count($accounts) > 0)
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ old('to_account', '3') == $acc->id ? 'selected' : '' }}>{{ $acc->name }}</option>
                                @endforeach
                            @else
                                <option value="3" selected>Remittance Account</option>
                            @endif
                        </select>
                        @error('to_account')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- SAR ROE -->
                    <div class="col-4 mb-3">
                        <label for="roe" class="form-label">ROE (Rate of Exchange)</label>
                        <input type="text"
                               id="roe"
                               name="roe"
                               class="form-control @error('roe') is-invalid @enderror"
                               placeholder="Enter ROE"
                               value="{{ old('roe', 1) }}">
                        @error('roe')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Transaction Type -->
                    <div class="col-md-4 col-sm-6 mb-3">
                        <label for="transaction_type" class="form-label">Transaction Type</label>
                        <select name="transaction_type"
                                class="form-select @error('transaction_type') is-invalid @enderror"
                                id="transaction_type">
                            <option value="Debit" {{ old('transaction_type') == 'Debit' ? 'selected' : '' }}>Debit</option>
                        </select>
                        @error('transaction_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="opap_tax" class="form-label">Remittance Tax (PKR)</label>
                        <input type="text"
                               id="opap_tax"
                               name="opap_tax"
                               class="form-control"
                               placeholder="Enter Remittance Tax"
                               value="{{ old('opap_tax', 0) }}">
                    </div>

                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="tax" class="form-label" id="tax_label">Bank Tax PKR</label>
                        <input type="text" name="tax" class="form-control" placeholder="Tax" value="">
                    </div>

                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="remittence_tax" class="form-label" id="remittence_tax_label">Remittance Tax PKR</label>
                        <input type="text" name="remittence_tax" class="form-control" placeholder="Bank Tax" value="{{ old('remittence_tax', 0) }}">
                    </div>

                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="third_party_tax" class="form-label" id="third_party_tax_label">Third Party Charges PKR</label>
                        <input type="text" name="third_party_tax" class="form-control" placeholder="Third Party Tax" value="{{ old('third_party_tax', 0) }}">
                    </div>

                    <!-- Reference -->
                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="reference" class="form-label">Refrence</label>
                        <input type="text"
                               id="reference"
                               name="reference"
                               class="form-control"
                               placeholder="Tax/Bank Charges"
                               value="{{ old('reference', $newReference) }}">
                    </div>

                    <!-- Proof of Payment -->
                    <div class="col-4">
                        <label for="payment" class="form-label">Proof of Payment</label>
                        <input type="file" id="payment" name="file" class="form-control">
                        @error('file')
                            <span class="text-danger">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="col-md-4">
                        <label for="total_amount" class="form-label">Enter Total Amount</label>
                        <input type="text"
                               id="total_amount"
                               name="total_amount"
                               class="form-control"
                               value="{{ old('total_amount') }}"
                               placeholder="Total Amount">
                    </div>

                    <!-- Description -->
                    <div class="col-12 mt-3 mb-3">
                        <label for="reason" class="form-label">Description</label>
                        <textarea name="reason"
                                  rows="2"
                                  placeholder="Reason for Payment"
                                  class="form-control @error('reason') is-invalid @enderror">{{ old('reason') }}</textarea>
                        @error('reason')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Agents -->
                    <div class="col-12 mb-3">
                        <div class="row">
                            <div class="col-lg-10"></div>
                            <div class="col-lg-2">
                                <input type="text" id="show_amount" name="show_amount" class="form-control" value="" placeholder="View Total Amount">
                            </div>
                        </div>

                        <label for="agent_id" class="form-label">HGO</label>
                        <br>

                        <div id="agent-container">
                            @if(old('agent_id'))
                                @foreach (old('agent_id') as $index => $oldAgentId)
                                    <div class="d-flex align-items-center mb-2">
                                        <select name="agent_id[]" class="form-select" style="margin-right: 15px; flex-grow: 1;">
                                            @if(Auth::guard('account')->user()->role_id == 2)
                                                <option value="{{ Auth::guard('account')->user()->id }}">{{ Auth::guard('account')->user()->name }}</option>
                                            @else
                                                <option value="">Select HGO</option>
                                                @foreach ($agents as $agent)
                                                    <option value="{{ $agent->id }}" {{ isset($oldAgentId) && $oldAgentId == $agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
                                                @endforeach
                                            @endif
                                        </select>

                                        <div style="margin-top: -24px;">
                                            <label for="agent_amount" class="form-label">Amount (As Per Bank Currency)</label>
                                            <input type="text" name="agent_amount[]" class="form-control agent-amount @error('agent_amount.'.$index) is-invalid @enderror" style="width: 280px; margin-left: 5px;" placeholder="Amount" value="{{ old('agent_amount.'.$index, 0) }}">
                                        </div>

                                        <button type="button" class="btn btn-outline-secondary ms-2 remove-agent"><i class="fas fa-minus"></i></button>
                                    </div>
                                @endforeach
                            @else
                                <div class="d-flex align-items-center mb-2">
                                    <select name="agent_id[]" onchange="updateRemainingBalance(this)" class="form-select" style="margin-right: 15px; flex-grow: 1;">
                                        @if(Auth::guard('account')->user()->role_id == 2)
                                            <option value="">Select HGO</option>
                                            <option value="{{ Auth::guard('account')->user()->id }}" selected>{{ Auth::guard('account')->user()->name }}</option>
                                        @else
                                            <option value="">Select HGO</option>
                                            @foreach ($agents as $agent)
                                                <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>

                                    <div style="margin-top: -24px;">
                                        <label for="agent_amount" class="form-label">Amount (As Per Bank Currency)</label>
                                        <input type="text" name="agent_amount[]" class="form-control agent-amount" style="width: 280px; margin-left: 5px;" placeholder="Amount" value="0">
                                    </div>

                                    <div style="margin-top: -19px; margin-left: 10px;">
                                        <label for="tax" class="form-label" id="bank_tax_pkr">Bank Tax PKR</label>
                                        <input type="text" name="show_tax[]" class="form-control show_tax" style="width: 200px; margin-left: 5px;" placeholder="" value="" readonly>
                                    </div>

                                    <div style="margin-top: -19px; margin-left: 10px;">
                                        <label for="tax" class="form-label" id="remaining_after_tax">Remaining After Taxes PKR</label>
                                        <input type="text" name="remaining_balance[]" class="form-control remaining_balance" style="width: 200px; margin-left: 5px;" placeholder="" value="" readonly>
                                    </div>

                                    @if(Auth::guard('account')->user()->role_id == 1)
                                        <button type="button" class="btn btn-outline-secondary ms-2 add-agent"><i class="fas fa-plus"></i></button>
                                    @endif
                                </div>
                            @endif
                        </div>

                        @error('agent_id.*')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @error('agent_amount.*')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Submit Button -->
                    <div class="col-12 mb-3">
                        <button type="submit" class="btn btn-primary waves-effect waves-light">Add Remittance</button>
                        <a href="{{ url()->previous() }}" class="btn btn-secondary">Back</a>
                    </div>

                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
$(document).ready(function () {

    // =========================
    // Format Number
    // =========================
    function formatNumberWithCommas(number) {
        number = String(number || '');
        let sanitizedNumber = number.replace(/[^\d.]/g, "");
        let parts = sanitizedNumber.split(".");
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        return parts.join(".");
    }

    // =========================
    // Parse Number
    // =========================
    function parseNumber(value) {
        return parseFloat(String(value || '').replace(/,/g, "")) || 0;
    }

    // =========================
    // Update Total
    // =========================
    function updateTotal() {
        let totalAmount = parseNumber($('#total_amount').val());
        let roe = parseNumber($('#roe').val());
        let fromAccount = $('#from_account').val();

        let agentAmounts = $('.agent-amount').map(function () {
            let amount = parseNumber($(this).val());
            if (fromAccount == '1') {
                if (roe <= 0) return 0;
                return amount / roe;
            } else if (fromAccount == '2') {
                return amount * roe;
            }
            return 0;
        }).get();

        let totalAgentAmount = agentAmounts.reduce((acc, val) => acc + val, 0);
        let showAmount = 0;

        if (fromAccount == '1') {
            if (roe > 0) {
                showAmount = (totalAmount / roe) - totalAgentAmount;
            }
        } else if (fromAccount == '2') {
            showAmount = (totalAmount * roe) - totalAgentAmount;
        }

        $('#show_amount').val(showAmount.toFixed(2));
        if (showAmount < 0) {
            $('#show_amount').css('color', 'red');
        } else {
            $('#show_amount').css('color', 'green');
        }
    }

    // =========================
    // Update Show Tax
    // =========================
    function updateShowTax() {
        let totalAgentAmount = 0;
        let taxValue = parseNumber($('input[name="tax"]').val());

        $('.agent-amount').each(function () {
            totalAgentAmount += parseNumber($(this).val());
        });

        $('.agent-amount').each(function () {
            let amount = parseNumber($(this).val());
            let dividedTax = 0;

            if (totalAgentAmount > 0 && amount > 0) {
                dividedTax = (amount / totalAgentAmount) * taxValue;
            }

            let row = $(this).closest('.d-flex');
            row.find('.show_tax').val(dividedTax.toFixed(2));

            let agentSelect = row.find('select[name="agent_id[]"]')[0];
            if (agentSelect) {
                updateRemainingBalance(agentSelect);
            }
        });

        updateTotal();
    }

    // =========================
    // Update Agent Balance
    // =========================
    window.updateRemainingBalance = function (elem) {
        const agentId = $(elem).val();
        const accountId = $('#from_account').val();

        const row = $(elem).closest('.d-flex');
        const showTaxField = row.find('.show_tax');
        const remainingBalanceField = row.find('.remaining_balance');

        if (!agentId || !accountId) {
            showTaxField.val('');
            remainingBalanceField.val('');
            return;
        }

        const url = `{{ route('account.get.agent.balance', ['userId' => '__USER_ID__', 'accountId' => '__ACCOUNT_ID__']) }}`
            .replace('__USER_ID__', agentId)
            .replace('__ACCOUNT_ID__', accountId);

        $.ajax({
            url: url,
            method: 'GET',
            success: function (response) {
                if (response.status === 'success' && response.data) {
                    const balance = parseFloat(response.data.balance) || 0;
                    const showTax = parseNumber(showTaxField.val());
                    const agentAmount = parseNumber(row.find('.agent-amount').val());
                    const remainingBalance = balance - showTax - agentAmount;

                    remainingBalanceField.val(remainingBalance.toFixed(2));
                    remainingBalanceField.css('color', remainingBalance < 0 ? 'red' : 'green');
                } else {
                    remainingBalanceField.val('');
                }
            },
            error: function (xhr) {
                console.log("Agent Balance Error:", xhr.status, xhr.responseText);
                remainingBalanceField.val('');
            }
        });
    };

    // =========================
    // Agent Amount Input
    // =========================
    $(document).on('input', 'input[name="agent_amount[]"]', function () {
        $(this).val(formatNumberWithCommas($(this).val()));
        updateShowTax();
        updateTotal();

        let row = $(this).closest('.d-flex');
        let agentSelect = row.find('select[name="agent_id[]"]')[0];
        if (agentSelect) {
            updateRemainingBalance(agentSelect);
        }
    });

    // =========================
    // Total Amount Input
    // =========================
    $('#total_amount').on('input', function () {
        $(this).val(formatNumberWithCommas($(this).val()));
        updateTotal();
    });

    // =========================
    // Tax Input
    // =========================
    $('input[name="tax"]').on('input', function () {
        updateShowTax();
    });

    // =========================
    // Agent Selection
    // =========================
    $(document).on('change', 'select[name="agent_id[]"]', function () {
        updateRemainingBalance(this);
    });

    // =========================
    // From Account Change
    // =========================
    $('#from_account').on('change', function () {
        let accountValue = $(this).val();
        $('#roe').val(accountValue == '2' ? 3.75 : 75);

        $('select[name="agent_id[]"]').each(function () {
            updateRemainingBalance(this);
        });

        updateTotal();
        updateShowTax();
    });

    // =========================
    // ROE Change
    // =========================
    $('#roe').on('input', function () {
        updateTotal();
    });

    // =========================
    // Add Agent
    // =========================
    $('.add-agent').click(function () {
        let newAgentField = `
            <div class="d-flex align-items-center mb-2">
                <select name="agent_id[]" onchange="updateRemainingBalance(this)" class="form-select mt-4" style="margin-right: 15px; flex-grow: 1;">
                    <option value="">Select HGO</option>
                    @foreach ($agents as $agent)
                        <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                    @endforeach
                </select>

                <div>
                    <label class="form-label">Amount (As Per Bank Currency)</label>
                    <input type="text" name="agent_amount[]" class="form-control agent-amount" style="width: 280px; margin-left: 5px;" placeholder="Amount" value="0">
                </div>

                <div style="margin-top: 2px; margin-left: 10px;">
                    <label class="form-label">Bank Tax PKR</label>
                    <input type="text" name="show_tax[]" class="form-control show_tax" style="width: 200px; margin-left: 5px;" readonly>
                </div>

                <div style="margin-top: 2px; margin-left: 10px;">
                    <label class="form-label">Remaining After Taxes PKR</label>
                    <input type="text" name="remaining_balance[]" class="form-control remaining_balance" style="width: 200px; margin-left: 5px;" readonly>
                </div>

                <button type="button" class="btn btn-outline-secondary ms-2 mt-4 remove-agent"><i class="fas fa-minus"></i></button>
            </div>
        `;
        $('#agent-container').append(newAgentField);
        updateShowTax();
        updateTotal();
    });

    // =========================
    // Remove Agent
    // =========================
    $(document).on('click', '.remove-agent', function () {
        $(this).closest('.d-flex').remove();
        updateShowTax();
        updateTotal();
    });

    // =========================
    // Today's Date
    // =========================
    const today = new Date().toISOString().split('T')[0];
    if ($('#transaction_date').length) {
        $('#transaction_date').val(today);
    }

    // =========================
    // Currency Labels
    // =========================
    function updateCurrencyLabels() {
        const accountValue = $('#from_account').val();
        const currency = accountValue == "2" ? "USD" : "PKR";

        $('#tax_label').text(`Bank Tax ${currency}`);
        $('#remittence_tax_label').text(`Remittance Tax ${currency}`);
        $('#third_party_tax_label').text(`Third Party Charges ${currency}`);
        $('#bank_tax_pkr').text(`Bank Tax ${currency}`);
        $('#remaining_after_tax').text(`Remaining After Taxes ${currency}`);
    }

    $('#from_account').on('change', function () {
        let accountValue = $(this).val();
        $('#roe').val(accountValue == '2' ? 3.75 : 75);

        $('select[name="agent_id[]"]').each(function () {
            updateRemainingBalance(this);
        });

        updateCurrencyLabels();
        updateTotal();
        updateShowTax();
    });

    // =========================
    // Initial Load
    // =========================
    updateCurrencyLabels();
    updateShowTax();
    updateTotal();

    $('select[name="agent_id[]"]').each(function () {
        if ($(this).val()) {
            updateRemainingBalance(this);
        }
    });

});
</script>
@endpush
