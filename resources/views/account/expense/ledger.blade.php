@extends('account.layout.master')
@section('main_section')
    <div class="card">
        <div class="card-body">
            <div>
                <h4 class="mb-4 fw-semibold">Expense Ledger Report</h4>
                <form method="GET" action="{{ route('account.expense.report', 0) }}" >
                    @csrf
                    <div class="row">
                        <div class="col-12 mb-3">
                            <label class="form-label d-block">Payment Type</label>

                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="payment_type" id="radioAccounts" value="accounts"
                                       {{ old('payment_type', 'accounts') == 'accounts' ? 'checked' : '' }}>
                                <label class="form-check-label" for="radioAccounts">Accounts</label>
                            </div>

                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="payment_type" id="radioCheque" value="cheque"
                                       {{ old('payment_type') == 'cheque' ? 'checked' : '' }}>
                                <label class="form-check-label" for="radioCheque">Cheque</label>
                            </div>

                            @error('payment_type')
                                <div class="text-danger mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-3 mb-4" id="agentDropdown">
                            <label for="user" class="form-label">HGO</label>
                            <select name="agent_id" id="agent_id" class="form-select" >

                                @if(Auth::guard('account')->user()->role_id != 2)
                                <option disabled selected>Select HGO</option>
                                    <option value="0">All HGO</option>
                                @endif

                                @foreach ($uniqueAgents as $ad)
                                    <option value="{{ $ad->id }}" {{ (Auth::guard('account')->user()->role_id == 2 && Auth::guard('account')->id() == $ad->id) ? 'selected' : '' }}>{{ $ad->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-3 mb-4" id="accountDropdown">
                            <label for="currency" class="form-label">Account</label>
                            <select name="account_id" class="form-select" id="account_id" >
                                <option value="">Select Account</option>
                                @if(isset($accounts))
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                    @endforeach
                                @else
                                    <option value="1">Collection Account (PKR)</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-3 mb-3">
                            <label for="start_date" class="form-label">From Date</label>
                            <input type="date" name="start_date" class="form-control" id="start_date" value="{{ date('Y-m-d') }}" required>
                        </div>

                        <div class="col-3 mb-3">
                            <label for="end_date" class="form-label">To Date</label>
                            <input type="date" name="end_date" class="form-control" id="end_date">
                        </div>
                        <div class="col-6 mt-4">
                            <button class="btn btn-primary">View Report</button>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </div>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const radioAccounts = document.getElementById("radioAccounts");
            const radioCheque = document.getElementById("radioCheque");

            const accountDropdown = document.getElementById("accountDropdown");
            const agentDropdown = document.getElementById("agentDropdown");

            function toggleFields() {
                if (radioAccounts.checked) {
                    accountDropdown.style.display = 'block';
                    agentDropdown.style.display = 'block';
                } else if (radioCheque.checked) {
                    accountDropdown.style.display = 'none';
                    agentDropdown.style.display = 'none';
                }
            }

            radioAccounts.addEventListener('change', toggleFields);
            radioCheque.addEventListener('change', toggleFields);

            toggleFields();
        });
    </script>
@endsection
