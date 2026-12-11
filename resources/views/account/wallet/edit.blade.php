@extends('account.layout.master')
@section('page_title', 'Remittance To E-Wallet Edit')
@section('main_section')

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
            <i class="bx bx-error-circle me-1"></i> {{ $error }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endforeach
@endif

<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="card-title fs-4 fw-semibold">Update Remittance To E-Wallet</h3>
        </div>
        <form action="{{ route('account.wallet.update', $transactions->first()->reference_no) }}" method="POST" id="transactionForm" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="modal-body row">
                <!-- Transaction Date -->
                <div class="col-md-4 mb-3">
                    <label for="transaction_date" class="form-label">Date</label>
                    <input type="date" name="transaction_date" class="form-control @error('transaction_date') is-invalid @enderror" id="transaction_date" value="{{ old('transaction_date', $transactions->first()->transaction_date ?? '') }}" />
                    @error('transaction_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Hajj Season Selection -->
                <div class="col-md-4 mb-3">
                    <label for="hajj_season_id" class="form-label">Hajj Season</label>
                    <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                        @foreach ($seasons as $season)
                            <option value="{{ $season->id }}" {{ (old('hajj_season_id', $transactions->first()->hajj_season_id ?? $selectedSeasonId) == $season->id) ? 'selected' : '' }}>
                                {{ $season->name }} ({{ $season->year }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- From Account (Source: Remittance) -->
                <div class="col-md-4 mb-3">
                    <label for="to_account" class="form-label">From Account (Source)</label>
                    <select name="to_account" id="to_account" class="form-select">
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ (old('to_account', $transactions->first()->account_id ?? 3) == $acc->id) ? 'selected' : '' }}>
                                {{ $acc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- To Account (Destination: E-Wallet) -->
                <div class="col-md-4 mb-3">
                    <label for="from_account" class="form-label">To Account (Destination)</label>
                    <select name="from_account" id="from_account" class="form-select">
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ (old('from_account', $transactions->first()->from_account ?? 4) == $acc->id) ? 'selected' : '' }}>
                                {{ $acc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- SAR ROE (Rate of Exchange) -->
                <div class="col-md-4 mb-3">
                    <label for="roe" class="form-label">ROE (Rate of Exchange)</label>
                    <input type="text"
                           id="roe"
                           name="roe"
                           class="form-control @error('roe') is-invalid @enderror"
                           placeholder="Enter ROE (e.g. 75.00)"
                           value="{{ old('roe', $transactions->first()->roe ?? 75) }}">
                    @error('roe')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Transaction Type -->
                <div class="col-md-4 mb-3">
                    <label for="transaction_type" class="form-label">Transaction Type</label>
                    <select name="transaction_type" class="form-select @error('transaction_type') is-invalid @enderror" id="transaction_type">
                        <option value="Debit" {{ old('transaction_type', $transactions->first()->transaction_type ?? 'Debit') == 'Debit' ? 'selected' : '' }}>Debit</option>
                    </select>
                    @error('transaction_type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Tax/Bank Charges (PKR) -->
                <div class="col-md-4 mb-3">
                    <label for="tax" class="form-label">Bank Tax (PKR)</label>
                    <input type="text" id="tax" name="tax" class="form-control @error('tax') is-invalid @enderror" placeholder="Tax/Bank Charges" value="{{ old('tax', $totalTax) }}">
                    @error('tax')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Third Party Charges -->
                <div class="col-md-4 mb-3">
                    <label for="third_tax" class="form-label">Third Party (PKR)</label>
                    <input type="text" id="third_tax" name="third_tax" class="form-control @error('third_tax') is-invalid @enderror" placeholder="Third Party" value="{{ old('third_tax', $totalThirdParty) }}">
                    @error('third_tax')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Reference -->
                <div class="col-md-4 mb-3">
                    <label for="reference" class="form-label">Reference</label>
                    <input type="text" id="reference" name="reference" class="form-control @error('reference') is-invalid @enderror" placeholder="Reference" value="{{ old('reference', $transactions->first()->reference_no) }}">
                    <input type="hidden" name="old_reference" value="{{ $transactions->first()->reference_no }}">
                    @error('reference')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Proof of Payment -->
                <div class="col-md-4 mb-3">
                    <label for="payment" class="form-label">Proof of Payment</label>
                    <input type="file" id="payment" name="file" class="form-control">
                    @if($transactions->first()->image)
                        <small class="text-muted d-block mt-1">Current file: <a href="{{ asset('assets/agent_transactions/' . $transactions->first()->image) }}" target="_blank">View file</a></small>
                    @endif
                </div>

                <!-- Description -->
                <div class="col-12 mb-3">
                    <label for="reason" class="form-label">Description / Reason</label>
                    <textarea name="reason" rows="2" placeholder="Reason for Payment" class="form-control @error('reason') is-invalid @enderror">{{ old('reason', $transactions->first()->reason) }}</textarea>
                    @error('reason')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Agents Container -->
                <div class="col-12 mb-3">
                    <label class="form-label fw-bold">HGO Distribution</label>
                    <div id="agent-container">
                        @foreach ($transactions as $index => $transaction)
                            @php
                                $roeVal = ($transaction->roe > 0) ? (float)$transaction->roe : 1.0;
                                $pkrAmount = $transaction->amount * $roeVal;
                            @endphp
                            <div class="d-flex align-items-center mb-2 flex-wrap gap-2" data-initial-amount="{{ $pkrAmount }}" data-initial-agent="{{ $transaction->user_id }}">
                                <div style="flex: 2; min-width: 200px;">
                                    <label class="form-label small">HGO</label>
                                    <select name="agent_id[]" onchange="updateRemainingBalance(this)" class="form-select">
                                        @if(Auth::guard('account')->user()->role_id == 2)
                                            <option value="{{ Auth::guard('account')->user()->id }}" selected>{{ Auth::guard('account')->user()->name }}</option>
                                        @else
                                            <option value="">Select HGO</option>
                                            @foreach ($agents as $agent)
                                                <option value="{{ $agent->id }}" {{ $transaction->user_id == $agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                                <div style="flex: 2; min-width: 170px;">
                                    <label class="form-label small">Amount (PKR)</label>
                                    <input type="text" name="agent_amount[]" class="form-control agent-amount" placeholder="Amount (PKR)" value="{{ number_format($pkrAmount, 2, '.', '') }}">
                                </div>
                                <div style="flex: 1.5; min-width: 140px;">
                                    <label class="form-label small">Amount (SAR)</label>
                                    <input type="text" class="form-control converted-sar bg-light" placeholder="0.00 SAR" value="{{ number_format($transaction->amount, 2) }} SAR" readonly>
                                </div>
                                <div style="flex: 1.5; min-width: 130px;">
                                    <label class="form-label small">Bank Tax PKR</label>
                                    <input type="text" name="show_tax[]" class="form-control show_tax bg-light" placeholder="0.00" value="{{ number_format($transaction->tax ?? $transaction->opap_tax ?? 0, 2) }}" readonly>
                                </div>
                                <div style="flex: 1.5; min-width: 150px;">
                                    <label class="form-label small">Remittance Bal. (PKR)</label>
                                    <input type="text" name="remaining_balance[]" class="form-control remaining_balance bg-light" placeholder="0.00" readonly>
                                </div>
                                @if(Auth::guard('account')->user()->role_id == 1)
                                    @if($index == 0)
                                        <button type="button" class="btn btn-outline-secondary add-agent mt-4"><i class="fas fa-plus"></i></button>
                                    @else
                                        <button type="button" class="btn btn-outline-danger remove-agent mt-4"><i class="fas fa-minus"></i></button>
                                    @endif
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="col-12 mb-3">
                    <button type="submit" class="btn btn-primary waves-effect waves-light">Update Wallet</button>
                    <a href="{{ route('account.wallet.index') }}" class="btn btn-secondary">Back</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        function parseNumber(value) {
            return parseFloat(String(value || '').replace(/,/g, "")) || 0;
        }

        function formatNumberWithCommas(number) {
            let str = String(number || '').replace(/[^\d.]/g, "");
            let parts = str.split(".");
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            return parts.join(".");
        }

        function updateAllCalculations() {
            let totalAmountPKR = 0;
            let taxValue = parseNumber($('input[name="tax"]').val());
            let roe = parseNumber($('#roe').val()) || 1;

            // 1. Calculate total PKR amount
            $('input[name="agent_amount[]"]').each(function() {
                let pkrAmount = parseNumber($(this).val());
                totalAmountPKR += pkrAmount;
            });

            // 2. Update Converted SAR, Bank Tax, and Remaining Balance per row
            $('.agent-amount').each(function() {
                let row = $(this).closest('.d-flex');
                let pkrAmount = parseNumber($(this).val());
                let sarAmount = (roe > 0) ? (pkrAmount / roe) : pkrAmount;
                let dividedTax = (totalAmountPKR > 0 && pkrAmount > 0) ? ((pkrAmount / totalAmountPKR) * taxValue) : 0;

                row.find('.converted-sar').val(sarAmount > 0 ? sarAmount.toFixed(2) + ' SAR' : '0.00 SAR');
                row.find('.show_tax').val(dividedTax.toFixed(2));

                let agentSelect = row.find('select[name="agent_id[]"]')[0];
                if (agentSelect && $(agentSelect).val()) {
                    let balancePKR = row.data('remittance-balance');
                    if (balancePKR !== undefined && balancePKR !== null) {
                        let remaining = balancePKR - pkrAmount;
                        let remField = row.find('.remaining_balance');
                        remField.val(remaining.toFixed(2) + ' PKR');
                        if (remaining < 0) {
                            remField.css({'color': 'red', 'font-weight': 'bold'});
                        } else {
                            remField.css({'color': 'green', 'font-weight': 'bold'});
                        }
                    } else {
                        updateRemainingBalance(agentSelect);
                    }
                }
            });
        }

        $(document).on('input', 'input[name="agent_amount[]"]', function() {
            let value = $(this).val();
            if (value) {
                $(this).val(formatNumberWithCommas(value));
            }
            updateAllCalculations();
        });

        $(document).on('input', '#roe', function() {
            updateAllCalculations();
        });

        $(document).on('input', 'input[name="tax"]', function() {
            let value = $(this).val();
            if (value) {
                $(this).val(formatNumberWithCommas(value));
            }
            updateAllCalculations();
        });

        // Add new agent field
        $('.add-agent').click(function() {
            var newAgentField = `
                <div class="d-flex align-items-center mb-2 flex-wrap gap-2">
                    <div style="flex: 2; min-width: 200px;">
                        <label class="form-label small">HGO</label>
                        <select name="agent_id[]" onchange="updateRemainingBalance(this)" class="form-select">
                            <option value="">Select HGO</option>
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="flex: 2; min-width: 170px;">
                        <label class="form-label small">Amount (PKR)</label>
                        <input type="text" name="agent_amount[]" class="form-control agent-amount" placeholder="Amount (PKR)" value="0">
                    </div>
                    <div style="flex: 1.5; min-width: 140px;">
                        <label class="form-label small">Amount (SAR)</label>
                        <input type="text" class="form-control converted-sar bg-light" placeholder="0.00 SAR" readonly>
                    </div>
                    <div style="flex: 1.5; min-width: 130px;">
                        <label class="form-label small">Bank Tax PKR</label>
                        <input type="text" name="show_tax[]" class="form-control show_tax bg-light" placeholder="0.00" readonly>
                    </div>
                    <div style="flex: 1.5; min-width: 150px;">
                        <label class="form-label small">Remittance Bal. (PKR)</label>
                        <input type="text" name="remaining_balance[]" class="form-control remaining_balance bg-light" placeholder="0.00" readonly>
                    </div>
                    <button type="button" class="btn btn-outline-danger ms-2 remove-agent mt-4"><i class="fas fa-minus"></i></button>
                </div>
            `;
            $('#agent-container').append(newAgentField);
            updateAllCalculations();
        });

        // Remove agent field
        $(document).on('click', '.remove-agent', function() {
            $(this).closest('.d-flex').remove();
            updateAllCalculations();
        });

        // Update remaining balance based on selected agent
        window.updateRemainingBalance = function(elem) {
            const agentId = $(elem).val();
            const row = $(elem).closest('.d-flex');
            const remainingBalanceField = row.find('.remaining_balance');

            if (!agentId) {
                row.removeData('remittance-balance');
                remainingBalanceField.val('');
                return;
            }

            const initialAgent = row.data('initial-agent');
            const initialAmount = (initialAgent && String(initialAgent) === String(agentId)) ? (parseFloat(row.data('initial-amount')) || 0) : 0;

            const handleBalance = function(balancePKR) {
                const effectiveBalance = balancePKR + initialAmount;
                row.data('remittance-balance', effectiveBalance);

                const pkrAmount = parseNumber(row.find('.agent-amount').val());
                const remaining = (effectiveBalance - pkrAmount).toFixed(2);
                remainingBalanceField.val(remaining + ' PKR');

                if (remaining < 0) {
                    remainingBalanceField.css({'color': 'red', 'font-weight': 'bold'});
                } else {
                    remainingBalanceField.css({'color': 'green', 'font-weight': 'bold'});
                }
            };

            const url1 = "{{ url('account/get-wallet-balance') }}/" + agentId;
            const url2 = "{{ url('get-wallet-balance') }}/" + agentId;

            $.ajax({
                url: url1,
                method: 'GET',
                success: function(response) {
                    if (response.status === 'success' && response.data) {
                        handleBalance(parseFloat(response.data.balance) || 0);
                    }
                },
                error: function() {
                    $.ajax({
                        url: url2,
                        method: 'GET',
                        success: function(response) {
                            if (response.status === 'success' && response.data) {
                                handleBalance(parseFloat(response.data.balance) || 0);
                            }
                        }
                    });
                }
            });
        };

        $(document).on('change', 'select[name="agent_id[]"]', function() {
            updateRemainingBalance(this);
        });

        // Fetch balance for pre-selected agents on load
        $('select[name="agent_id[]"]').each(function() {
            if ($(this).val()) {
                updateRemainingBalance(this);
            }
        });

        // Trigger initial calculations
        updateAllCalculations();
    });
</script>

@endsection
