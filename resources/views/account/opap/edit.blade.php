@extends('account.layout.master')

@section('page_title', 'Remittance Edit')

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

    @if ($errors->any())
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
                <h3 class="card-title fs-4 fw-semibold">Update Remittance</h3>
                <a href="{{ route('account.opap.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill">
                    <i class="fas fa-arrow-left me-1"></i> Back to List
                </a>
            </div>

            <form action="{{ route('account.opap.update', $opap->id) }}" method="POST" id="transactionForm" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="modal-body row">

                    <!-- Date -->
                    <div class="col-4 mb-3">
                        <label for="transaction_date" class="form-label">Date</label>
                        <input type="date"
                               name="transaction_date"
                               class="form-control @error('transaction_date') is-invalid @enderror"
                               id="transaction_date"
                               style="width: 100%; min-height: 38px;"
                               value="{{ old('transaction_date', $opap->transaction_date ? \Carbon\Carbon::parse($opap->transaction_date)->format('Y-m-d') : '') }}" />
                        @error('transaction_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Hajj Season -->
                    <div class="col-4 mb-3">
                        <label for="hajj_season_id" class="form-label">Hajj Season</label>
                        <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                            @foreach ($seasons as $season)
                                <option value="{{ $season->id }}"
                                    {{ old('hajj_season_id', $opap->hajj_season_id ?? $selectedSeasonId) == $season->id ? 'selected' : '' }}>
                                    {{ $season->name }} ({{ $season->year }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- From Account -->
                    <div class="col-4 mb-3">
                        <label for="from_account" class="form-label">From Account</label>
                        <select id="from_account" name="from_account" class="form-select @error('from_account') is-invalid @enderror">
                            @if(isset($accounts) && count($accounts) > 0)
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ old('from_account', $opap->account_id) == $acc->id ? 'selected' : '' }}>{{ $acc->name }}</option>
                                @endforeach
                            @else
                                <option value="1" {{ $opap->account_id == 1 ? 'selected' : '' }}>Collection Account (PKR)</option>
                                <option value="2" {{ $opap->account_id == 2 ? 'selected' : '' }}>Munazzam (USD)</option>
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
                            @if(isset($accounts) && count($accounts) > 0)
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ old('to_account', $opap->from_account ?? '3') == $acc->id ? 'selected' : '' }}>{{ $acc->name }}</option>
                                @endforeach
                            @else
                                <option value="3" selected>Remittance Account</option>
                            @endif
                        </select>
                        @error('to_account')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- ROE -->
                    <div class="col-4 mb-3">
                        <label for="roe" class="form-label">ROE (Rate of Exchange)</label>
                        <input type="text"
                               id="roe"
                               name="roe"
                               class="form-control @error('roe') is-invalid @enderror"
                               placeholder="Enter ROE"
                               value="{{ old('roe', $opap->roe) }}">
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
                            <option value="Debit" {{ old('transaction_type', $opap->transaction_type) == 'Debit' ? 'selected' : '' }}>Debit</option>
                            <option value="Credit" {{ old('transaction_type', $opap->transaction_type) == 'Credit' ? 'selected' : '' }}>Credit</option>
                        </select>
                        @error('transaction_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Opap Tax -->
                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="opap_tax" class="form-label">Remittance Tax (PKR)</label>
                        <input type="text"
                               id="opap_tax"
                               name="opap_tax"
                               class="form-control"
                               placeholder="Remittance Tax"
                               value="{{ old('opap_tax', $opap->opap_tax) }}">
                    </div>

                    <!-- Bank Tax -->
                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="tax" class="form-label" id="tax_label">Bank Tax PKR</label>
                        <input type="text"
                               id="tax"
                               name="tax"
                               class="form-control @error('tax') is-invalid @enderror"
                               placeholder="Tax/Bank Charges"
                               value="{{ old('tax', $opap->tax) }}">
                        @error('tax')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Remittance Tax -->
                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="remittence_tax" class="form-label" id="remittence_tax_label">Remittance Tax PKR</label>
                        <input type="text"
                               id="remittence_tax"
                               name="remittence_tax"
                               class="form-control"
                               placeholder="Remittance Tax"
                               value="{{ old('remittence_tax', $opap->remittance_tax) }}">
                    </div>

                    <!-- Third Party Tax -->
                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="third_tax" class="form-label" id="third_party_tax_label">Third Party Charges PKR</label>
                        <input type="text"
                               id="third_tax"
                               name="third_tax"
                               class="form-control"
                               placeholder="Third Party"
                               value="{{ old('third_tax', $opap->third_party) }}">
                    </div>

                    <!-- Reference -->
                    <div class="col-md-4 col-sm-4 mb-3">
                        <label for="reference" class="form-label">Reference</label>
                        <input type="text"
                               id="reference"
                               name="reference"
                               class="form-control"
                               placeholder="Bank Reference"
                               value="{{ old('reference', $opap->reference_no) }}">
                    </div>

                    <!-- Proof of Payment -->
                    <div class="col-4 mb-3">
                        <label for="file" class="form-label">Proof of Payment</label>
                        <input type="file" id="file" name="file" class="form-control">
                        @if ($opap->image)
                            <small class="text-muted mt-1 d-block">
                                Current file:
                                <a href="{{ asset('assets/agent_transactions/' . $opap->image) }}" target="_blank">View Proof</a>
                            </small>
                        @else
                            <small class="text-muted mt-1 d-block">No Proof Found</small>
                        @endif
                    </div>

                    <!-- Total Amount -->
                    <div class="col-md-4 mb-3">
                        <label for="total_amount" class="form-label">Enter Total Amount</label>
                        @php
                            $displayTotal = $opap->account_id == 2
                                ? ($opap->amount * ($opap->roe ?: 1))
                                : ($opap->amount / ($opap->roe ?: 1));
                        @endphp
                        <input type="text"
                               id="total_amount"
                               name="total_amount"
                               class="form-control"
                               value="{{ old('total_amount', $displayTotal) }}"
                               placeholder="Total Amount">
                    </div>

                    <!-- Description -->
                    <div class="col-12 mb-3">
                        <label for="reason" class="form-label">Description</label>
                        <textarea name="reason"
                                  rows="2"
                                  placeholder="Reason for Payment"
                                  class="form-control @error('reason') is-invalid @enderror">{{ old('reason', $opap->reason) }}</textarea>
                        @error('reason')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Agents Section -->
                    <div class="col-12 mb-3">
                        <div class="row">
                            <div class="col-lg-10"></div>
                            <div class="col-lg-2">
                                <input type="text" id="show_amount" name="show_amount" class="form-control" value="" placeholder="View Total Amount">
                            </div>
                        </div>

                        <label class="form-label">HGO</label>
                        <br>

                        <div id="agent-container">
                            @php
                                $agentId = $opap->agent->id ?? null;
                                $agentName = $opap->agent->name ?? '';
                                $agentAmount = $opap->amount ?? 0;
                            @endphp

                            <div class="d-flex align-items-center mb-2">
                                <select name="agent_id[]"
                                        onchange="updateRemainingBalance(this)"
                                        class="form-select"
                                        style="margin-right: 15px; flex-grow: 1;">
                                    @if(Auth::guard('account')->user()->role_id == 2)
                                        <option value="{{ Auth::guard('account')->user()->id }}" selected>{{ Auth::guard('account')->user()->name }}</option>
                                    @else
                                        <option value="">Select HGO</option>
                                        @foreach ($agents as $agent)
                                            <option value="{{ $agent->id }}" {{ $agentId == $agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
                                        @endforeach
                                    @endif
                                </select>

                                <div style="margin-top: -24px;">
                                    <label for="agent_amount" class="form-label">Amount (As Per Bank Currency)</label>
                                    <input type="text"
                                           name="agent_amount[]"
                                           class="form-control agent-amount"
                                           style="width: 280px; margin-left: 5px;"
                                           placeholder="Amount"
                                           value="{{ $agentAmount }}">
                                </div>

                                <div style="margin-top: -19px; margin-left: 10px;">
                                    <label for="tax" class="form-label" id="bank_tax_pkr">Bank Tax PKR</label>
                                    <input type="text" name="show_tax[]" class="form-control show_tax" style="width: 200px; margin-left: 5px;" value="" readonly>
                                </div>

                                <div style="margin-top: -19px; margin-left: 10px;">
                                    <label for="tax" class="form-label" id="remaining_after_tax">Remaining After Taxes PKR</label>
                                    <input type="text" name="remaining_balance[]" class="form-control remaining_balance" style="width: 200px; margin-left: 5px;" value="" readonly>
                                </div>

                                @if(Auth::guard('account')->user()->role_id == 1)
                                    <button type="button" class="btn btn-outline-secondary ms-2 add-agent"><i class="fas fa-plus"></i></button>
                                @endif
                            </div>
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
                        <button type="submit" class="btn btn-primary waves-effect waves-light px-5">
                            <i class="fas fa-save me-1"></i> Update Remittance
                        </button>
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

    function parseNumber(value) {
        return parseFloat(String(value || '').replace(/,/g, "")) || 0;
    }

    // =========================
    // Update Total
    // =========================
    function updateTotal() {
        let totalAmount = parseNumber($('#total_amount').val());
        let roe = parseNumber($('#roe').val());
        let fromAccount = $('#from_account').val() || $('#from_account_display').val();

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
            if (roe > 0) showAmount = (totalAmount / roe) - totalAgentAmount;
        } else if (fromAccount == '2') {
            showAmount = (totalAmount * roe) - totalAgentAmount;
        }

        $('#show_amount').val(showAmount.toFixed(2));
        $('#show_amount').css('color', showAmount < 0 ? 'red' : 'green');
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
        const accountId = $('#from_account').val() || $('#from_account_display').val();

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
    // Initial Load
    // =========================
    updateShowTax();
    updateTotal();

    // Load balance for pre-selected agent
    $('select[name="agent_id[]"]').each(function () {
        if ($(this).val()) {
            updateRemainingBalance(this);
        }
    });

});
</script>
@endpush