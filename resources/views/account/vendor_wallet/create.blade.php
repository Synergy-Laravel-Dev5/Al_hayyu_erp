@extends('account.layout.master')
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
            <h3 class="card-title fs-4 fw-semibold">Add Vendor Payment</h3>
        </div>
        <form action="{{ route('account.vendor_wallet.store') }}" method="POST" id="transactionForm" enctype="multipart/form-data">
            @csrf
            <div class="modal-body row">
                <!-- Transaction Date -->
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
                            <option value="{{ $season->id }}" {{ (isset($selectedSeasonId) && $selectedSeasonId == $season->id) || ($season->is_active && !isset($selectedSeasonId)) ? 'selected' : '' }}>
                                {{ $season->name }} ({{ $season->year }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Account / To Account -->
                <div class="col-4 mb-3">
                    <label for="to_account_id" class="form-label">To Account</label>
                    <select name="to_account_id" class="form-select" id="to_account_id">
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" {{ (old('to_account_id', $data->id ?? 4) == $account->id) ? 'selected' : '' }}>
                                {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Agent Selection -->
                <div class="col-4 mb-3">
                    <label for="agent_id" class="form-label">HGO</label>
                    <select name="agent_id" class="form-select" id="agent_id" required>
                        @if(Auth::guard('account')->user()->role_id == 2)
                            <option value="{{ Auth::guard('account')->user()->id }}">{{ Auth::guard('account')->user()->name }}</option>
                        @else
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}" {{ old('agent_id') == $agent->id ? 'selected' : '' }}>
                                    {{ $agent->name }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="col-4 mb-3">
                    <label for="vendor_type_id" class="form-label">Vendor Type</label>
                    <select name="vendor_type_id" class="form-select" id="vendor_type_id" onchange="ProgramData(this.value)">
                        <option value="">Select Vendor Type</option>

                        @foreach ($vendortypes as $vendortype)
                            <option value="{{ $vendortype->id }}">{{ $vendortype->vendor_type }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Vendor Selection -->
                <div class="col-4 mb-3">
                    <label for="vendor_id" class="form-label">Vendor</label>
                    <select name="vendor_id" class="form-select" id="vendor_id">
                        <option value="">Select a Vendor</option>
                    </select>
                </div>

                <!-- Amount -->
                <div class="col-4 mb-3">
                    <label for="amount" class="form-label">Amount</label>
                    <input type="text" id="amount" name="amount" class="form-control numeric-input" placeholder="Enter Amount">
                </div>


                  <!-- Tax/Bank Charges -->
                  <div class="col-md-4 col-sm-4 mb-3">
                    <label for="tax" class="form-label">Tax/Bank Charges(SAR)</label>
                    <input type="text" id="tax" name="tax" class="form-control" placeholder="Tax/Bank Charges" value="0">
                </div>
                  <!-- Tax/Bank Charges -->
                  <div class="col-md-4 col-sm-4 mb-3">
                    <label for="tax" class="form-label">Remittance Charges(SAR)</label>
                    <input type="text" id="remittence_tax" name="remittence_tax" class="form-control" placeholder="Remittance Tax" value="0">
                </div>
                  <!-- Tax/Bank Charges -->
                  <div class="col-md-4 col-sm-4 mb-3">
                    <label for="tax" class="form-label">Third Party Charges (SAR)</label>
                    <input type="text" id="third_tax" name="third_tax" class="form-control" placeholder="Third Party" value="0">
                </div>
                <div class="col-4 mb-3">
                    <label for="amount" class="form-label">Reference</label>
                    <input type="text" id="reference_no" name="reference_no" class="form-control" placeholder="Enter Reference " value="{{ $newReference }}">
                </div>
                <!-- Proof of Payment -->
                <div class="col-4 mb-3">
                    <label for="payment" class="form-label">Proof of Payment</label>
                    <input type="file" id="payment" name="file" class="form-control">
                </div>
                <!-- Description -->
                <div class="col-12 mb-3">
                    <label for="reason" class="form-label">Description</label>
                    <textarea name="reason" rows="2" placeholder="Reason for Payment" class="form-control @error('reason') is-invalid @enderror">{{ old('reason') }}</textarea>
                    @error('reason')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Submit Button -->
                <div class="col-12 mb-3">
                    <button type="submit" class="btn btn-primary waves-effect waves-light">Pay</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('transaction_date').value = today;
    });
    function ProgramData(typeId) {
        // Clear the vendor dropdown
        const vendorSelect = document.getElementById('vendor_id');
        vendorSelect.innerHTML = '<option value="">Select a Vendor</option>';

        if (typeId) {
            // Make an AJAX request to get vendors by type
            fetch("{{ url('account/vendors') }}/" + typeId)
                .then(response => response.json())
                .then(data => {
                    data.forEach(vendor => {
                        const option = document.createElement('option');
                        option.value = vendor.id;
                        option.textContent = vendor.name;
                        vendorSelect.appendChild(option);
                    });
                })
                .catch(error => console.error('Error fetching vendors:', error));
        }
    }
</script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll(".numeric-input").forEach(function (input) {
            input.addEventListener("input", function (e) {
                let value = e.target.value;

                value = value.replace(/[^0-9.]/g, '');
                value = value.replace(/(\..*)\./g, '$1');

                if (value.includes('.')) {
                    let parts = value.split('.');
                    if (parts[1].length > 2) {
                        parts[1] = parts[1].slice(0, 2);
                    }
                    value = parts.join('.');
                }

                e.target.value = value;
            });
        });
    });
</script>
@endsection
