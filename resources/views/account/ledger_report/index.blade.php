@extends('account.layout.master')
@section('page_title', 'Ledger Report | Al-Hayyu Munazzam')

@section('main_section')
    <div class="card shadow-sm border-0" style="border-radius: 10px;">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-semibold mb-0 text-dark">
                    <i class="mdi mdi-book-open-page-variant text-primary me-2"></i>Ledger Report
                </h4>
            </div>
            <hr class="mb-4">

            <form method="POST" action="{{ route('account.agent-transactions.show', 0) }}">
                @csrf
                <div class="row g-3">
                    {{-- HGO Select --}}
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <label for="user" class="form-label fw-semibold">HGO / Agent</label>
                        <select name="user[]" id="user" class="form-select hgo-select">
                            @if(Auth::guard('account')->user()->role_id != 2)
                                <option value="" disabled selected>Select HGO</option>
                                <option value="0">All HGOs</option>
                            @endif

                            @foreach ($uniqueAgents as $ad)
                                <option value="{{ $ad->id }}">{{ $ad->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Hajj Season --}}
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <label for="hajj_season_id" class="form-label fw-semibold">Hajj Season</label>
                        <select name="hajj_season_id" id="hajj_season_id" class="form-select">
                            <option value="">Current Selected Season</option>
                            @if(isset($seasons))
                                @foreach ($seasons as $s)
                                    <option value="{{ $s->id }}" {{ (session('selected_hajj_season_id') == $s->id) ? 'selected' : '' }}>
                                        {{ $s->name }} ({{ $s->year }})
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    {{-- Account Type --}}
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <label for="account_id" class="form-label fw-semibold">Account Type</label>
                        <select name="account_id" class="form-select" id="account_id" required>
                            <option value="">Select Account Type</option>
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Bank Container (Dynamic for PKR) --}}
                    <div class="col-lg-3 col-md-4 col-sm-6" id="bank_id_container" style="display: none;">
                        <label for="bank_id" class="form-label fw-semibold">Bank</label>
                        <select name="bank_id" class="form-select" id="bank_id">
                            <option value="">All Banks</option>
                            @if(isset($banks))
                                @foreach ($banks as $bank)
                                    <option value="{{ $bank->id }}">{{ $bank->name }} ({{ $bank->account_no }})</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    {{-- From Date --}}
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <label for="start_date" class="form-label fw-semibold">From Date (Optional)</label>
                        <input type="date" name="start_date" class="form-control" id="start_date">
                    </div>

                    {{-- To Date --}}
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <label for="end_date" class="form-label fw-semibold">To Date (Optional)</label>
                        <input type="date" name="end_date" class="form-control" id="end_date">
                    </div>

                    {{-- Submit Button --}}
                    <div class="col-12 mt-4 pt-2">
                        <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold shadow-sm">
                            <i class="mdi mdi-file-chart-outline me-1"></i> View Report
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        if ($.fn.select2) {
            $('.hgo-select').select2({
                placeholder: "Select HGO",
                allowClear: false,
                width: '100%'
            });
        }

        function toggleBankDropdown() {
            var accountVal = $('#account_id').val();
            if (accountVal == '1') {
                $('#bank_id_container').show();
            } else {
                $('#bank_id_container').hide();
                $('#bank_id').val('');
            }
        }

        $('#account_id').on('change', toggleBankDropdown);
        toggleBankDropdown();
    });
</script>
@endpush
