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
            <h3 class="card-title fs-4 fw-semibold">Edit Vendor Wallet</h3>
        </div>
        <form action="{{ route('account.vendor_wallet.update', $wallet->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="modal-body row">
                <!-- Transaction Date -->
                <div class="col-4 mb-3">
                    <label for="transaction_date" class="form-label">Date</label>
                    <input type="date" name="transaction_date" class="form-control @error('transaction_date') is-invalid @enderror"
                           value="{{ old('transaction_date', $wallet->date) }}" />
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
                                {{ old('hajj_season_id', $wallet->hajj_season_id) == $season->id ? 'selected' : '' }}>
                                {{ $season->name }} ({{ $season->year }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- To Account -->
                <div class="col-4 mb-3">
                    <label for="to_account_id" class="form-label">To Account</label>
                    <select name="to_account_id" class="form-select" id="to_account_id">
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" {{ (old('to_account_id', $wallet->to_account_id ?? 4) == $account->id) ? 'selected' : '' }}>
                                {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Agent Selection -->
                <div class="col-4 mb-3">
                    <label for="agent_id" class="form-label">HGO</label>
                    <select name="agent_id" class="form-select @error('agent_id') is-invalid @enderror" id="agent_id">
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" {{ $wallet->agent_id == $agent->id ? 'selected' : '' }}>
                                {{ $agent->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('agent_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Vendor Type -->
                <div class="col-4 mb-3">
                    <label for="vendor_type_id" class="form-label">Vendor Type</label>
                    <input type="text" id="vendor_type_id" name="vendor_type_id" class="form-control text-white"
                           value="{{ $wallet->vendors->name ?? 'N/A' }}" readonly style="background-color: #b13838ab; ">
                </div>

                <!-- Vendor -->
                <div class="col-4 mb-3">
                    <label for="vendor_id" class="form-label">Vendor</label>
                    <input type="text" id="vendor_id" name="vendor_id" class="form-control text-white"
                           value="{{ $wallet->vendorType->vendor_type ?? 'N/A' }}" readonly  style="background-color: #b13838ab; ">
                </div>

                <!-- Amount -->
                <div class="col-4 mb-3">
                    <label for="amount" class="form-label">Amount</label>
                    <input type="text" id="amount" name="amount" class="form-control numeric-input @error('amount') is-invalid @enderror"
                           placeholder="Enter Amount" value="{{ old('amount', $wallet->amount) }}">
                    @error('amount')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                   <!-- Tax/Bank Charges -->
                   <div class="col-md-4 col-sm-4 mb-3">
                    <label for="tax" class="form-label">Tax/Bank Charges(SAR)</label>
                    <input type="text" id="tax" name="tax" class="form-control" placeholder="Tax/Bank Charges" value="{{ $wallet->tax }}">
                </div>
                  <!-- Tax/Bank Charges -->
                  <div class="col-md-4 col-sm-4 mb-3">
                    <label for="tax" class="form-label">Remittance Charges(SAR)</label>
                    <input type="text" id="remittence_tax" name="remittence_tax" class="form-control" placeholder="Remittance Tax" value="{{ $wallet->remittance_tax }}">
                </div>
                  <!-- Tax/Bank Charges -->
                  <div class="col-md-4 col-sm-4 mb-3">
                    <label for="tax" class="form-label">Third Party Charges (SAR)</label>
                    <input type="text" id="third_tax" name="third_tax" class="form-control" placeholder="Third Party" value="{{ $wallet->third_party }}">
                </div>
                <div class="col-4 mb-3">
                    <label for="amount" class="form-label">Reference</label>
                    <input type="text" id="reference_no" name="reference_no" class="form-control" placeholder="Enter Reference" value="{{ $wallet->reference_no }}">
                </div>
                <!-- Proof of Payment -->
                <div class="col-3 mb-3">
                    <label for="payment" class="form-label">Proof of Payment</label>
                    <input type="file" id="payment" name="file" class="form-control @error('file') is-invalid @enderror">
                    @if($wallet->image)
                        <img src="{{ asset('assets/agent_transactions/' . $wallet->image) }}" alt="Proof of Payment" style="max-width: 100%; height: auto;">
                    @else
                        <p>No Proof Found</p>
                    @endif
                    @error('file')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Description -->
                <div class="col-12 mb-3">
                    <label for="reason" class="form-label">Description</label>
                    <textarea name="reason" rows="2" placeholder="Reason for Payment" class="form-control @error('reason') is-invalid @enderror">{{ old('reason', $wallet->reason) }}</textarea>
                    @error('reason')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Submit Button -->
                <div class="col-12 mb-3">
                    <button type="submit" class="btn btn-primary waves-effect waves-light">Update Wallet</button>
                </div>
            </div>
        </form>
    </div>
</div>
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
