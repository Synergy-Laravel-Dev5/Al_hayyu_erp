@extends('account.layout.master')
@section('page_title', 'Quota Ledger Report | Al-Hayyu Munazzam')

@section('main_section')
    <div class="card shadow-sm border-0" style="border-radius: 10px;">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-semibold mb-0 text-dark">
                    <i class="mdi mdi-clipboard-text-outline text-primary me-2"></i>Quota Ledger Report
                </h4>
            </div>
            <hr class="mb-4">

            <form method="POST" action="{{ route('account.quota-ledger.report') }}">
                @csrf
                <div class="row g-3">
                    <!-- Select HGO -->
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <label for="user" class="form-label fw-semibold">HGO / Agent</label>
                        <select name="user[]" id="user" class="form-select hgo-select" required>
                            @if(Auth::guard('account')->user()->role_id != 2)
                                <option value="" disabled selected>Select HGO</option>
                                <option value="0">All HGOs</option>
                            @endif

                            @foreach ($uniqueAgents as $ad)
                                <option value="{{ $ad->id }}">{{ $ad->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Select Season -->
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

                    <!-- Start Date -->
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <label for="start_date" class="form-label fw-semibold">From Date (Optional)</label>
                        <input type="date" name="start_date" class="form-control" id="start_date">
                    </div>

                    <!-- End Date -->
                    <div class="col-lg-3 col-md-4 col-sm-6">
                        <label for="end_date" class="form-label fw-semibold">To Date (Optional)</label>
                        <input type="date" name="end_date" class="form-control" id="end_date">
                    </div>

                    <!-- Submit Button -->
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
    $(document).ready(function () {
        if ($.fn.select2) {
            $('.hgo-select').select2({
                placeholder: "Select HGO",
                allowClear: false,
                width: '100%'
            });
        }
    });
</script>
@endpush
