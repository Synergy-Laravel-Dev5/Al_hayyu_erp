@extends('account.layout.master')
@section('main_section')
    <!-- Start page title & Season Filter -->
    <div class="row align-items-center mb-3">
        <div class="col-md-6">
            <h3 class="mb-0 fw-semibold font-size-18">
                <i class="fas fa-kaaba text-primary me-2"></i> Dashboard 
                @if(isset($selectedSeason))
                    <span class="badge bg-primary rounded-pill fs-6 ms-2">{{ $selectedSeason->name }}</span>
                @endif
            </h3>
        </div>
        <div class="col-md-6 text-md-end mt-2 mt-md-0">
            @if(isset($seasons) && count($seasons) > 0)
                <div class="d-inline-flex align-items-center bg-white p-2 rounded-3 shadow-sm border">
                    <label class="me-2 mb-0 fw-semibold text-secondary small">
                        <i class="fas fa-calendar-alt me-1 text-primary"></i> Hajj Season:
                    </label>
                    <select class="form-select form-select-sm" style="min-width: 160px;" onchange="window.location.href='{{ url('/account/set-season') }}/' + this.value;">
                        @foreach($seasons as $season)
                            <option value="{{ $season->id }}" {{ (isset($selectedSeason) && $selectedSeason->id == $season->id) ? 'selected' : '' }}>
                                {{ $season->name }} ({{ $season->year }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </div>

    <!-- Start table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">HGO Wise Summary ({{ $selectedSeason->name ?? 'Current Season' }})</h4>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table id="datatable" class="table table-striped table-bordered mb-0" style="width: 100% !important">
                            <thead class="table-dark">
                                <tr>
                                    <th>S.No</th>
                                    <th>HGO</th>
                                    <th>Collection Account (PKR)</th>
                                    <th>Munazzam (USD)</th>
                                    <th>Remittance (PKR)</th>
                                    <th>E-Wallet (SAR)</th>
                                    {{-- <th>Vendor</th> --}}
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($agents as $agent)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $agent->name }}</td>
                                        <td>PKR {{ number_format($agent->pkr_balance ?? 0, 2) }}</td>
                                        <td>USD {{ number_format($agent->usd_balance ?? 0, 2) }}</td>
                                        <td>PKR {{ number_format($agent->opap_balance ?? 0, 2) }}</td>
                                        <td>SAR {{ number_format($agent->ewallet_balance ?? 0, 2) }}</td>
                                    </tr>
                                @endforeach

                            </tbody>
                            <tfoot>
                                <tr class="">
                                    <th colspan="2">Total</th>
                                    <th>PKR {{ number_format($totalPKR ?? 0, 2) }}</th>
                                    <th>USD {{ number_format($totalUSD ?? 0, 2) }}</th>
                                    <th>PKR {{ number_format($totalOPAP ?? 0, 2) }}</th>
                                    <th>SAR {{ number_format($totalEWallet ?? 0, 2) }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End table -->

@endsection
