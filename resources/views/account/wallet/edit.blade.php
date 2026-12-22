@extends('account.layout.master')
@section('page_title', 'E Wallet Edit')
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
            <h3 class="card-title fs-4 fw-semibold">Update Wallet</h3>
        </div>
        <form action="{{ route('account.wallet.update', $transactions->first()->reference_no) }}" method="POST" id="transactionForm" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="modal-body row">
                <!-- Transaction Date -->
                <div class="col-4 mb-3">
                    <label for="transaction_date" class="form-label">Date</label>
                    <input type="date" name="transaction_date" class="form-control @error('transaction_date') is-invalid @enderror" id="transaction_date" value="{{ old('transaction_date', $transactions->first()->transaction_date ?? '') }}" />
                    @error('transaction_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Hajj Season Selection -->
                <div class="col-4 mb-3">
                    <label for="hajj_season_id" class="form-label">Hajj Season</label>
                    <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                        @foreach ($seasons as $season)
                            <option value="{{ $season->id }}" {{ (old('hajj_season_id', $transactions->first()->hajj_season_id ?? $selectedSeasonId) == $season->id) ? 'selected' : '' }}>
                                {{ $season->name }} ({{ $season->year }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- From Account (OPAP) -->
                <div class="col-4 mb-3">
                    <label for="to_account_display" class="form-label">From Account</label>
                    <input type="hidden" name="to_account" value="{{ $transactions->first()->account_id ?? 3 }}">
                    <input type="text" id="to_account_display" class="form-control" value="OPAP" readonly>
                </div>

                <!-- To Account (E WALLET) -->
                <div class="col-4 mb-3">
                    <label for="from_account_display" class="form-label">To Account</label>
                    <input type="hidden" name="from_account" value="{{ $transactions->first()->from_account ?? 4 }}">
                    <input type="text" id="from_account_display" class="form-control" value="E WALLET" readonly>
                </div>

                <!-- Transaction Type -->
                <div class="col-md-4 col-sm-6 mb-3">
                    <label for="transaction_type" class="form-label">Transaction Type</label>
                    <select name="transaction_type" class="form-select @error('transaction_type') is-invalid @enderror" id="transaction_type">
                        <option value="Debit" {{ old('transaction_type', $transactions->first()->transaction_type ?? 'Debit') == 'Debit' ? 'selected' : '' }}>Debit</option>
                    </select>
                    @error('transaction_type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Tax/Bank Charges (SAR) -->
                <div class="col-md-4 col-sm-4 mb-3">
                    <label for="tax" class="form-label">Tax/Bank Charges (SAR)</label>
                    <input type="text" id="tax" name="tax" class="form-control @error('tax') is-invalid @enderror" placeholder="Tax/Bank Charges" value="{{ old('tax', $totalTax) }}">
                    @error('tax')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Third Party Charges -->
                <div class="col-md-4 col-sm-4 mb-3">
                    <label for="third_tax" class="form-label">Third Party Charges</label>
                    <input type="text" id="third_tax" name="third_tax" class="form-control @error('third_tax') is-invalid @enderror" placeholder="Third Party" value="{{ old('third_tax', $totalThirdParty) }}">
                    @error('third_tax')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Reference -->
                <div class="col-md-4 col-sm-4 mb-3">
                    <label for="reference" class="form-label">Reference</label>
                    <input type="text" id="reference" name="reference" class="form-control @error('reference') is-invalid @enderror" placeholder="Reference" value="{{ old('reference', $transactions->first()->reference_no) }}">
                    <input type="hidden" name="old_reference" value="{{ $transactions->first()->reference_no }}">
                    @error('reference')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Proof of Payment -->
                <div class="col-4 mb-3">
                    <label for="payment" class="form-label">Proof of Payment</label>
                    <input type="file" id="payment" name="file" class="form-control">
                    @if($transactions->first()->image)
                        <small class="text-muted d-block mt-1">Current file: <a href="{{ asset('assets/agent_transactions/' . $transactions->first()->image) }}" target="_blank">View file</a></small>
                    @endif
                </div>

                <!-- Description -->
                <div class="col-12 mb-3">
                    <label for="reason" class="form-label">Description</label>
                    <textarea name="reason" rows="2" placeholder="Reason for Payment" class="form-control @error('reason') is-invalid @enderror">{{ old('reason', $transactions->first()->reason) }}</textarea>
                    @error('reason')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- HGOs -->
                <div class="col-12 mb-3">
                    <label for="agent_id" class="form-label">HGO</label>
                    <div id="agent-container">
                        @foreach ($transactions as $index => $transaction)
                            <div class="d-flex align-items-center mb-2">
                                <select name="agent_id[]" class="form-select mt-4" style="margin-right: 15px;">
                                    @if(Auth::guard('account')->user()->role_id == 2)
                                        <option value="{{ Auth::guard('account')->user()->id }}" selected>{{ Auth::guard('account')->user()->name }}</option>
                                    @else
                                        <option value="">Select HGO</option>
                                        @foreach ($agents as $agent)
                                            <option value="{{ $agent->id }}" {{ $transaction->user_id == $agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div>
                                    <label for="agent_amount" class="form-label">Amount SAR</label>
                                    <input type="text" name="agent_amount[]" class="form-control agent-amount @error('agent_amount.*') is-invalid @enderror" style="width: 280px; margin-left: 5px;" placeholder="Amount" value="{{ number_format((float)$transaction->amount, 2, '.', ',') }}">
                                </div>
                                <div style="margin-top: 2px; margin-left: 10px;">
                                    <label for="show_tax" class="form-label">Bank Tax PKR</label>
                                    <input type="text" name="show_tax[]" class="form-control show_tax" style="width: 200px; margin-left: 5px;" placeholder="" value="{{ number_format((float)$transaction->tax, 2, '.', '') }}" readonly>
                                </div>
                                @if(Auth::guard('account')->user()->role_id == 1)
                                    @if($index === 0)
                                        <button type="button" class="btn btn-outline-secondary ms-2 add-agent mt-4"><i class="fas fa-plus"></i></button>
                                    @else
                                        <button type="button" class="btn btn-outline-danger ms-2 remove-agent mt-4"><i class="fas fa-minus"></i></button>
                                    @endif
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @error('agent_id.*')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                    @error('agent_amount.*')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Submit Button -->
                <div class="col-12 mb-3">
                    <button type="submit" class="btn btn-primary waves-effect waves-light">Update Wallet</button>
                    <a href="{{ url()->previous() }}" class="btn btn-secondary">Back</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    $(document).ready(function() {
        function updateShowTax() {
            let totalAmount = 0;
            let taxValue = parseFloat($('input[name="tax"]').val()) || 0;

            $('input[name="agent_amount[]"]').each(function() {
                let amount = parseFloat($(this).val().replace(/,/g, "")) || 0;
                totalAmount += amount;
            });

            $('input[name="agent_amount[]"]').each(function() {
                let amount = parseFloat($(this).val().replace(/,/g, "")) || 0;
                let dividetax = 0;

                if (totalAmount > 0 && amount > 0) {
                    dividetax = (amount / totalAmount) * taxValue;
                }

                $(this).closest('.d-flex').find('.show_tax').val(dividetax.toFixed(2));
            });
        }

        function formatNumberWithCommas(number) {
            number = number.replace(/[^\d.]/g, "");
            let parts = number.split(".");
            parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            return parts.join(".");
        }

        $(document).on('input', 'input[name="agent_amount[]"]', function() {
            let value = $(this).val();
            if (value) {
                $(this).val(formatNumberWithCommas(value));
            }
            updateShowTax();
        });

        $(document).on('input', 'input[name="tax"]', function() {
            updateShowTax();
        });

        $('.add-agent').click(function() {
            var newAgentField = `
                <div class="d-flex align-items-center mb-2">
                    <select name="agent_id[]" class="form-select mt-4" style="margin-right: 15px;">
                        <option value="">Select HGO</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                        @endforeach
                    </select>
                    <div>
                        <label for="agent_amount" class="form-label">Amount SAR</label>
                        <input type="text" name="agent_amount[]" class="form-control agent-amount" style="width: 280px; margin-left: 5px;" placeholder="Amount" value="0">
                    </div>
                    <div style="margin-top: 2px; margin-left: 10px;">
                        <label for="show_tax" class="form-label">Bank Tax PKR</label>
                        <input type="text" name="show_tax[]" class="form-control show_tax" style="width: 200px; margin-left: 5px;" placeholder="" value="" readonly>
                    </div>
                    <button type="button" class="btn btn-outline-danger ms-2 remove-agent mt-4"><i class="fas fa-minus"></i></button>
                </div>
            `;
            $('#agent-container').append(newAgentField);
        });

        $(document).on('click', '.remove-agent', function() {
            $(this).closest('.d-flex').remove();
            updateShowTax();
        });
    });
</script>
@endsection
