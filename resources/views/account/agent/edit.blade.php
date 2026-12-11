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
<form action="{{ route('account.agents.update', $agent->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row">
                <input type="hidden" name="id" id="id" value="{{ $agent->id }}">
                <div class="col-4 mb-3">
                    <label for="name" class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" placeholder="Enter Name" value="{{ $agent->name }}" required>
                </div>

                <div class="col-4 mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="text" name="email" class="form-control" placeholder="Enter Email" value="{{ $agent->email }}">
                </div>

                  <div class="col-4 mb-3">
                    <label for="account_no" class="form-label">Account No</label>
                    <input type="text" name="account_no" class="form-control" placeholder="Enter Account No" value="{{ $agent->account_no }}">
                </div>
                <div class="col-4 mb-3">
                    <label for="edit_quota" class="form-label">Quota</label>
                    <input type="number" step="any" min="0" name="quota" id="edit_quota" class="form-control edit-quota-calc" placeholder="Enter Quota (e.g. 197)" value="{{ old('quota', $agent->quota) }}">
                </div>

                <div class="col-4 mb-3">
                    <label for="edit_haji_per_quota" class="form-label">Haji Per Quota</label>
                    <input type="number" min="1" name="haji_per_quota" id="edit_haji_per_quota" class="form-control edit-quota-calc" placeholder="Default 1" value="{{ old('haji_per_quota', $agent->haji_per_quota ?? 1) }}">
                </div>

                <div class="col-4 mb-3">
                    <label for="edit_price_per_haji" class="form-label">Price Per Haji (PKR)</label>
                    <input type="number" step="any" min="0" name="price_per_haji" id="edit_price_per_haji" class="form-control edit-quota-calc" placeholder="Default 2000" value="{{ old('price_per_haji', $agent->price_per_haji ?? 2000) }}">
                </div>

                <!-- Live Calculation Banner -->
                <div class="col-12 mb-3">
                    <div class="p-3 rounded bg-light border d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small d-block">Calculated Total Haji (Pilgrims):</span>
                            <strong id="edit_live_haji" class="text-primary fs-5">0 Haji</strong>
                        </div>
                        <div class="text-end">
                            <span class="text-muted small d-block">Expected Total Balance (PKR):</span>
                            <strong id="edit_live_balance" class="text-success fs-5">PKR 0.00</strong>
                        </div>
                    </div>
                </div>

                <div class="col-4 mb-3">
                    <label for="mora_percentage" class="form-label fw-bold">Mora Guarantee % <span class="text-primary">(5% or 0% Exempt)</span></label>
                    <select name="mora_percentage" id="mora_percentage" class="form-select">
                        <option value="5" {{ (float)old('mora_percentage', $agent->mora_percentage ?? 5) == 5.00 ? 'selected' : '' }}>5% (Standard Guarantee)</option>
                        <option value="0" {{ (float)old('mora_percentage', $agent->mora_percentage ?? 5) == 0.00 ? 'selected' : '' }}>0% (Exempt - No Mora Guarantee)</option>
                    </select>
                    <small class="text-muted">Changing this will automatically update all existing and future clients of this HGO.</small>
                </div>

                @if(Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                <div class="col-4 mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Enter New Password (Leave blank to keep current)">
                </div>
                @endif

            </div>

            <div class="col-4 mb-3">
                <label class="form-label">User Validations</label><br>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="user_opap" value="1" id="opap" {{ $agent->user_opap == 1 ? 'checked' : '' }}>
                    <label class="form-check-label" for="opap">Munazzam Remittance</label>
                </div>
                {{-- Uncomment if needed
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="user_Munazzam" value="1" id="Munazzam" {{ $agent->user_Munazzam == 1 ? 'checked' : '' }}>
                    <label class="form-check-label" for="Munazzam">Munazzam</label>
                </div>
                --}}
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="wallet_vendor" value="1" id="wallet_vendor" {{ $agent->wallet_vendor == 1 ? 'checked' : '' }}>
                    <label class="form-check-label" for="wallet_vendor">Munazzam To Vendor</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="vendor_payment" value="1" id="vendor_payment" {{ $agent->vendor_payment == 1 ? 'checked' : '' }}>
                    <label class="form-check-label" for="vendor_payment">Vendor Payment</label>
                </div>
            </div>

            <div class="col-4 mb-3">
                <label class="form-label">User Roles</label><br>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="user_role" value="0" id="all_access" {{ $agent->user_role == '0' ? 'checked' : '' }}>
                    <label class="form-check-label" for="all_access">All Access</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="user_role" value="1" id="view_only" {{ $agent->user_role == '1' ? 'checked' : '' }}>
                    <label class="form-check-label" for="view_only">View Only</label>
                </div>
            </div>

            <div class="col-4 mb-3">
                <label class="form-label">Account Status</label><br>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="status" value="1" id="status_active" {{ ($agent->status ?? 1) == 1 ? 'checked' : '' }}>
                    <label class="form-check-label text-success fw-bold" for="status_active">
                        <i class="fa fa-check-circle me-1"></i> Active
                    </label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="status" value="0" id="status_inactive" {{ ($agent->status ?? 1) == 0 ? 'checked' : '' }}>
                    <label class="form-check-label text-danger fw-bold" for="status_inactive">
                        <i class="fa fa-ban me-1"></i> Inactive (Block Login)
                    </label>
                </div>
            </div>

            <div class="col-12 mt-4 pt-2">
                <button class="btn btn-primary" type="submit">Update HGO</button>
            </div>
        </form>

    </div>
   </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
        function updateEditQuotaCalc() {
            const q = parseFloat($('#edit_quota').val()) || 0;
            const hpq = parseFloat($('#edit_haji_per_quota').val()) || 1;
            const pph = parseFloat($('#edit_price_per_haji').val()) || 0;
            const totalHaji = q * hpq;
            const totalBalance = totalHaji * pph;
            $('#edit_live_haji').text(totalHaji.toLocaleString() + ' Haji');
            $('#edit_live_balance').text('PKR ' + totalBalance.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        }

        $(document).on('input change', '.edit-quota-calc', updateEditQuotaCalc);
        $(document).ready(updateEditQuotaCalc);
    </script>
@endsection
