@extends('account.layout.master')
@section('page_title', 'Munazzam Create')
@section('main_section')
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
            <h3 class="card-title fs-4 fw-semibold">E-Wallet to E-Wallet Transaction</h3>
        </div>
        <form action="{{ route('account.wallet_munazzam.store') }}" method="POST" id="transactionForm" enctype="multipart/form-data">
            @csrf
            <div class="modal-body row">

                <!-- Transaction Date -->
                <div class="col-4 mb-3">
                    <label for="transaction_date" class="form-label">Transaction Date</label>
                    <input type="date" name="transaction_date" class="form-control" id="transaction_date" value="{{ old('transaction_date', date('Y-m-d')) }}" />
                </div>



                <!-- Hajj Season Selection -->
                <div class="col-4 mb-3">
                    <label for="hajj_season_id" class="form-label">Hajj Season</label>
                    <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                        @foreach ($seasons as $season)
                            <option value="{{ $season->id }}" {{ (isset($selectedSeasonId) && $selectedSeasonId == $season->id) || ($season->is_active && !isset($selectedSeasonId)) ? 'selected' : '' }}>
                                {{ $season->name }} ({{ $season->year }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Account Selection -->
                <div class="col-4 mb-3">
                    <label for="account_id" class="form-label">Account</label>
                    <select name="account_id" class="form-select" id="account_id">
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ (old('account_id', 4) == $acc->id) ? 'selected' : '' }}>
                                {{ $acc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>


                <!-- Credit Agent -->
                <div class="col-4 mb-3">
                    <label for="agent_id" class="form-label">Credit To (Sender Account)</label>
                    <select name="credit_agent_id" class="form-select" id="agent_id" onchange="updateSenderBalance()">
                        <option value="">Select Credit Account</option>
                        @if (Auth::guard('account')->user()->role_id == 2)
                        @php
                            $myBal = $agents->firstWhere('id', Auth::guard('account')->user()->id)->ewallet_balance ?? 0;
                        @endphp
                        <option value="{{ Auth::guard('account')->user()->id }}" data-balance="{{ $myBal }}" {{ old('credit_agent_id') == Auth::guard('account')->user()->id ? 'selected' : '' }}>
                            {{ Auth::guard('account')->user()->name }} (Available: {{ number_format($myBal, 2) }} SAR)
                        </option>
                        @else
                        @foreach ($agents as $agent)
                        <option value="{{ $agent->id }}" data-balance="{{ $agent->ewallet_balance ?? 0 }}" {{ old('credit_agent_id') == $agent->id ? 'selected' : '' }}>
                            {{ $agent->name }} (Available: {{ number_format($agent->ewallet_balance ?? 0, 2) }} SAR)
                        </option>
                        @endforeach
                        @endif
                    </select>
                    <div id="senderBalanceNotice" class="mt-1" style="display:none;">
                        <span class="badge bg-soft-success text-success border border-success" id="senderBalanceBadge"></span>
                    </div>
                </div>

                <!-- Debit Agent -->
                <div class="col-4 mb-3">
                    <label for="debit_agent_id" class="form-label">Debit To</label>
                    <select name="debit_agent_id" class="form-select" id="debit_agent_id">
                        <option value="">Select Debit Account</option>
                        @foreach ($agents as $agent)
                        <option value="{{ $agent->id }}" {{ old('debit_agent_id') == $agent->id ? 'selected' : '' }}>
                            {{ $agent->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-4 ">
                    <label for="payment" class="form-label">Proof of Payment</label>
                    <input type="file" id="payment" name="file" class="form-control">
                    @if ($errors->has('file'))
                    <span class="text-danger">{{ $errors->first('file') }}</span>
                    @endif
                </div>

                <!-- Amount SAR -->
                <div class="col-4 mb-3">
                    <label for="amount" class="form-label">Credit SAR Amount</label>
                    <input type="text" id="amount" name="amount" class="form-control" placeholder="Enter Amount" value="{{ old('amount')}}">
                </div>

                <!-- Rate of Exchange -->
                <div class="col-4 mb-3">
                    <label for="roe" class="form-label">Rate of Exchange (ROE)</label>
                    <input type="text" name="roe" id="roe" class="form-control" placeholder="Enter ROE" value="{{ old('roe', 1) }}" readonly>
                </div>

                <!-- Amount After ROE (PKR) -->
                <div class="col-4 mb-3">
                    <label for="after_roe" class="form-label">Debit SAR Amount </label>
                    <input type="text" name="after_roe" id="after_roe" class="form-control" placeholder="" value="" readonly>

                </div>

                <!-- Description -->
                <div class="col-12 mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea name="reason" rows="2" placeholder="E-Wallet To E-Wallet" class="form-control">{{ old('reason') }}</textarea>
                </div>

                <!-- Submit Button -->
                <div class="col-12 mb-3 d-flex justify-content-start">
                    <button type="submit" class="btn btn-primary waves-effect waves-light me-2">Add Transaction</button>
                    <a href="{{ url()->previous() }}" class="btn btn-secondary">Back</a>
                </div>

            </div>
        </form>

        <script>
            function updateSenderBalance() {
                const agentSelect = document.getElementById('agent_id');
                const notice = document.getElementById('senderBalanceNotice');
                const badge = document.getElementById('senderBalanceBadge');
                if (!agentSelect || !notice || !badge) return;
                const selected = agentSelect.options[agentSelect.selectedIndex];
                if (selected && selected.value && selected.hasAttribute('data-balance')) {
                    const balance = parseFloat(selected.getAttribute('data-balance')) || 0;
                    badge.innerHTML = `Available Balance: <strong>${balance.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})} SAR</strong>`;
                    notice.style.display = 'block';
                } else {
                    notice.style.display = 'none';
                }
            }

            document.addEventListener('DOMContentLoaded', function() {
                const amountInput = document.getElementById('amount');
                const roeInput = document.getElementById('roe');
                const afterRoeInput = document.getElementById('after_roe');

                function updateAfterRoe() {
                    const amount = parseFloat(amountInput.value) || 0;
                    const roe = parseFloat(roeInput.value) || 0;
                    if (afterRoeInput) {
                        afterRoeInput.value = (amount * roe).toFixed(2);
                    }
                }

                if (amountInput && roeInput) {
                    amountInput.addEventListener('input', updateAfterRoe);
                    roeInput.addEventListener('input', updateAfterRoe);
                }

                updateSenderBalance();
            });
        </script>


    </div>
</div>

@endsection
