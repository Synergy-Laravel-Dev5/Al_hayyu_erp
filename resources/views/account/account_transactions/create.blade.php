@extends('account.layout.master')
@section('main_section')
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="card-title fs-4 fw-semibold">Bank Transactions</h3>
            </div>
            <form action="{{ route('account.agent-transactions.store') }}" method="POST">
                @csrf
                <div class="modal-body row">
                    <!-- Agent Selection -->
                    <div class="col-6 mb-3">
                        <label for="agent_id" class="form-label">HGO</label>
                        <select name="agent_id" class="form-select" id="agent_id" required>
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}" {{ (Auth::guard('account')->user()->role_id == 2 && Auth::guard('account')->id() == $agent->id) ? 'selected' : '' }}>{{ $agent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 mb-3">
                        <label for="account_id" class="form-label">Account</label>
                        <select name="account_id" class="form-select" id="account_id" required>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 mb-3">
                        <label for="amount" class="form-label">Amount</label>
                        <input type="number" name="amount" step=".01" class="form-control" placeholder="Enter Amount" required>
                    </div>
                    <div class="col-6 mb-3">
                        <label for="currency" class="form-label">Currency</label>
                        <select name="currency" class="form-select" id="currency" required readonly>
                            <option value="">Select Currency</option>
                            <option value="PKR">PKR</option>
                            <option value="USD">USD</option>
                        </select>
                    </div>
                    <input type="hidden" name="transaction_type" value="Credit">
                    <div class="col-6 mb-3">
                        <label for="transaction_date" class="form-label">Transaction Date</label>
                        <input type="datetime-local" name="transaction_date" class="form-control" required />
                    </div>
                    <div class="col-6 mb-3">
                        <label for="tax" class="form-label">Tax/Bank Charges</label>
                        <input type="number" name="tax" class="form-control" step=".01" required placeholder="Tax/Bank Charges" value="0" />
                    </div>
                    <div class="col-12 mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea name="reason" rows="2" placeholder="Reason for Payment" class="form-control"></textarea>
                    </div>
                    <div class="col-12 mb-3">
                        <button type="submit" class="btn btn-primary waves-effect waves-light">Add Transaction</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            $('#account_id').on('change', function() {
                let accountValue = $(this).val();
                                if (accountValue == '1') {
                    $('#currency').val('PKR');
                } else if (accountValue == '2') {
                    $('#currency').val('USD');
                } else {
                    $('#currency').val(''); // Reset if other account selected
                }
            });
        });
    </script>
@endsection
