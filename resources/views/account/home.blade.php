@extends('account.layout.master')

@section('main_section')

<style>
    /* Styling for the custom dashboard layout */
    .dashboard-container {
        font-family: 'Plus Jakarta Sans', sans-serif;
        color: #2b2b2b;
    }
    
    .text-teal {
        color: rgb(0 80 135) !important;
    }
    
    .bg-teal-light {
        background-color: rgba(0, 80, 135, 0.06) !important;
    }
    
    .bg-gold-light {
        background-color: rgba(103, 175, 93, 0.08) !important;
    }
    
    .bg-collection-light {
        background-color: rgba(0, 80, 135, 0.04) !important;
    }
    
    .bg-1link-light {
        background-color: #eef2ff !important;
    }
    
    .bg-card-light {
        background-color: #fff7ed !important;
    }
    
    .bg-manual-light {
        background-color: #f3f4f6 !important;
    }
    
    .progress-bar-teal {
        background-color: rgb(0 80 135);
    }
    
    .progress-bar-light-teal {
        background-color: #67af5d;
    }
    
    .progress-bar-green {
        background-color: #67af5d;
    }
    
    .btn-apply-filters {
        background-color: rgb(0 80 135);
        color: #ffffff;
        border: none;
        transition: all 0.3s ease;
    }
    
    .btn-apply-filters:hover {
        background-color: #003f6b;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(0, 80, 135, 0.25);
    }
    
    .btn-reset-filters {
        background-color: #ffffff;
        color: rgb(0 80 135);
        border: 1px solid rgb(0 80 135);
        transition: all 0.3s ease;
    }
    
    .btn-reset-filters:hover {
        background-color: rgba(0, 80, 135, 0.08);
        color: rgb(0 80 135);
    }
    
    .dashboard-badge {
        font-size: 0.75rem;
        font-weight: 600;
        padding: 4px 8px;
        border-radius: 4px;
    }
    
    .badge-allocated {
        background-color: rgba(0, 80, 135, 0.1);
        color: rgb(0 80 135);
    }
    
    .badge-verified {
        background-color: rgba(103, 175, 93, 0.15);
        color: #67af5d;
    }
    
    .badge-available {
        background-color: rgba(103, 175, 93, 0.1);
        color: #67af5d;
    }
    
    .badge-active {
        background-color: rgba(103, 175, 93, 0.15);
        color: #67af5d;
    }
    
    .table-teal thead {
        background-color: rgb(0 80 135);
        color: #ffffff;
    }
    
    .table-teal th {
        font-weight: 600;
        border-color: #e2e8f0;
    }
    
    .btn-outline-teal {
        border: 1px solid rgb(0 80 135);
        color: rgb(0 80 135);
        background-color: transparent;
        transition: all 0.2s ease;
    }
    .btn-outline-teal:hover {
        background-color: rgb(0 80 135);
        color: #ffffff;
    }
    
    .card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: 1px solid rgba(0, 0, 0, 0.04);
    }
    
    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 22px rgba(0, 80, 135, 0.12) !important;
    }

    .table-total-row th,
    .table-total-row td {
        background-color: #004f88 !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        border-color: rgba(255, 255, 255, 0.2) !important;
    }
</style>

<div class="dashboard-container">
    <!-- Header Section -->
    <div class="row mb-3 mt-2">
        <div class="col-12">
            @if(Auth::guard('account')->user()->role_id == 1)
                <h2 class="text-teal fw-bold mb-1">AL-HAYYU MUNAZZAM SYSTEM</h2>
                <div class="text-muted small">
                    Admin Panel Overview &nbsp;•&nbsp; 
                    Total Active HGOs: <span class="fw-semibold">{{ \App\Models\AccountUser::where('role_id', 2)->count() }}</span>
                </div>
            @else
                <h2 class="text-teal fw-bold mb-1">{{ $user->name }}</h2>
                <div class="text-muted small">
                    Registration No: <span class="fw-semibold">{{$user->account_no}}</span> &nbsp;•&nbsp; 
                   
                    Account Owner: <span class="fw-semibold">{{ $user->name }}</span>
                </div>
            @endif
        </div>
    </div>

    <!-- Filters Section -->
    <form method="GET" action="{{ route('account.home') }}">
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-body p-3">
                <div class="row align-items-end g-2">
                    <div class="col-md-4">
                        <label class="form-label text-teal fw-semibold mb-1"><i class="far fa-calendar-alt me-1"></i> From Date</label>
                        <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-teal fw-semibold mb-1"><i class="far fa-calendar-alt me-1"></i> To Date</label>
                        <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
                    </div>
                    <div class="col-md-4 d-flex justify-content-md-end gap-2">
                        <a href="{{ route('account.home') }}" class="btn btn-reset-filters d-flex align-items-center gap-1">
                            <i class="fas fa-redo-alt"></i> Reset
                        </a>
                        <button type="submit" class="btn btn-apply-filters d-flex align-items-center gap-1">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- Organisation & Active Packages -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm border-0 bg-teal-light h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="me-3 bg-white p-3 rounded shadow-sm text-teal">
                        <i class="fas fa-hotel fa-2x"></i>
                    </div>
                    <div>
                        @if(Auth::guard('account')->user()->role_id == 1)
                            <h5 class="fw-bold mb-1 text-teal">All Munazzam Organisations Summary</h5>
                            <p class="text-muted mb-1 small">Total HGOs Registered</p>
                            <span class="badge bg-white text-teal border border-teal-light px-2 py-1">{{ \App\Models\AccountUser::where('role_id', 2)->count() }} Active</span>
                        @else
                            <h5 class="fw-bold mb-1 text-teal">{{ $user->name }}</h5>
                            <p class="text-muted mb-1 small">Munazzam Organisation</p>
                            <span class="badge bg-white text-teal border border-teal-light px-2 py-1">{{$user->account_no}}</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 mt-3 mt-md-0">
            <div class="card shadow-sm border-0 bg-gold-light h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="me-3 bg-white p-3 rounded shadow-sm text-warning">
                        <i class="fas fa-box-open fa-2x text-warning"></i>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0">{{ $activePackages }}</h3>
                        <p class="fw-semibold text-teal mb-0">Active hujjaj</p>
                        <small class="text-warning fw-semibold">Out of {{ $totalRegistered }} Total Registered</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

       <!-- Mora 5% Guarantee Highlight Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0 text-white rounded-3 p-2" style="background: linear-gradient(135deg, #005187 0%, #00365cce 100%);">
                <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-3">
                        {{-- <div class="bg-white bg-opacity-20 p-3 rounded-circle text-white shadow-sm">
                            <i class="fas fa-shield-alt fa-2x"></i>
                        </div> --}}
                        <div>
                            <span class="text-white small fw-semibold text-uppercase d-block">
                                @if(Auth::guard('account')->user()->role_id == 1)
                                    Total Mora 5% Guarantee (All HGOs & All Clients)
                                @else
                                    Mora 5% Guarantee Sub-Total (All My Clients)
                                @endif
                            </span>
                            <h3 class="fw-bold text-white mb-0">PKR {{ number_format($totalMoraGuarantee, 2) }}</h3>
                            <small class="text-white">Calculated as 5% of package amount for clients</small>
                        </div>
                    </div>
                    <div class="mt-2 mt-md-0">
                        <a href="{{ route('account.mora-guarantee-report.index') }}" class="btn btn-light btn-sm text-teal fw-semibold shadow-sm">
                            <i class="fas fa-file-invoice me-1"></i> View Mora Guarantee Report
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Plan Clients Count Summary Cards -->
    <div class="row mb-4">
        <!-- Full Payment -->
        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
            <div class="card shadow-sm border-0 h-100" style="border-left: 4px solid #198754 !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1">Full Payment</span>
                            <h3 class="fw-bold text-success mb-0">{{ number_format($paymentPlanCounts['full_payment'] ?? 0) }}</h3>
                            <small class="text-muted">Total Clients</small>
                        </div>
                        <div class="bg-success bg-opacity-10 p-3 rounded-circle text-success">
                            <i class="fas fa-check-double fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- 1st Installment -->
        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
            <div class="card shadow-sm border-0 h-100" style="border-left: 4px solid #0d6efd !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1">1st Installment</span>
                            <h3 class="fw-bold text-primary mb-0">{{ number_format($paymentPlanCounts['first_installment'] ?? 0) }}</h3>
                            <small class="text-muted">Total Clients</small>
                        </div>
                        <div class="bg-primary bg-opacity-10 p-3 rounded-circle text-primary">
                            <i class="fas fa-file-invoice-dollar fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2nd Installment -->
        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
            <div class="card shadow-sm border-0 h-100" style="border-left: 4px solid #fd7e14 !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1">2nd Installment</span>
                            <h3 class="fw-bold text-warning mb-0" style="color: #fd7e14 !important;">{{ number_format($paymentPlanCounts['second_installment'] ?? 0) }}</h3>
                            <small class="text-muted">Total Clients</small>
                        </div>
                        <div class="p-3 rounded-circle" style="background-color: rgba(253, 126, 20, 0.1); color: #fd7e14;">
                            <i class="fas fa-calendar-check fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3rd Installment -->
        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
            <div class="card shadow-sm border-0 h-100" style="border-left: 4px solid #6f42c1 !important;">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1">3rd Installment</span>
                            <h3 class="fw-bold mb-0" style="color: #6f42c1 !important;">{{ number_format($paymentPlanCounts['third_installment'] ?? 0) }}</h3>
                            <small class="text-muted">Total Clients</small>
                        </div>
                        <div class="p-3 rounded-circle" style="background-color: rgba(111, 66, 193, 0.1); color: #6f42c1;">
                            <i class="fas fa-coins fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quotas Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-light p-2 rounded">
                                <i class="fas fa-chart-bar text-primary"></i>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Total Quota</span>
                                <h3 class="fw-bold mb-0">{{ number_format($totalQuota) }}</h3>
                            </div>
                        </div>
                        <span class="dashboard-badge badge-allocated">Allocated</span>
                    </div>
                    <div class="progress mb-1" style="height: 6px;">
                        <div class="progress-bar progress-bar-teal" role="progressbar" style="width: 100%;" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex justify-content-between text-muted small">
                        <span>Allotted Quota</span>
                        <span>100%</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-3 mb-md-0">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-light p-2 rounded text-success">
                                <i class="fas fa-check-circle text-success"></i>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Utilized Quota</span>
                                <h3 class="fw-bold mb-0">{{ number_format($verifiedCount) }}</h3>
                            </div>
                        </div>
                        <span class="dashboard-badge badge-verified">Verified</span>
                    </div>
                    <div class="progress mb-1" style="height: 6px;">
                        @php
                            $verifiedPercentage = $totalQuota > 0 ? ($verifiedCount / $totalQuota) * 100 : 0;
                        @endphp
                        <div class="progress-bar progress-bar-light-teal" role="progressbar" style="width: {{ $verifiedPercentage }}%;" aria-valuenow="{{ $verifiedPercentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex justify-content-between text-muted small">
                        <span>Verified Bookings Utilization</span>
                        <span>{{ round($verifiedPercentage, 2) }}%</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="bg-light p-2 rounded text-info">
                                <i class="fas fa-users text-info"></i>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Remaining Quota</span>
                                <h3 class="fw-bold mb-0">{{ number_format($remainingQuota) }}</h3>
                            </div>
                        </div>
                        <span class="dashboard-badge badge-available">Available</span>
                    </div>
                    <div class="progress mb-1" style="height: 6px;">
                        @php
                            $remainingPercentage = $totalQuota > 0 ? ($remainingQuota / $totalQuota) * 100 : 0;
                        @endphp
                        <div class="progress-bar progress-bar-green" role="progressbar" style="width: {{ $remainingPercentage }}%;" aria-valuenow="{{ $remainingPercentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex justify-content-between text-muted small">
                        <span>Available Slots Balance</span>
                        <span>{{ round($remainingPercentage, 2) }}%</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

 

    <!-- Payments Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
            <div class="card shadow-sm border-0 bg-collection-light h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="me-3 text-teal">
                        <i class="fas fa-money-bill-wave fa-lg"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">TOTAL COLLECTION</span>
                        <h5 class="fw-bold mb-0">PKR {{ number_format($totalCollection) }}</h5>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 mb-3 mb-md-0">
            <div class="card shadow-sm border-0 bg-1link-light h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="me-3 text-primary">
                        <i class="fas fa-exchange-alt fa-lg"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">1LINK PSID</span>
                        <h5 class="fw-bold mb-0">PKR {{ number_format($oneLinkCollection) }}</h5>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6 mb-3 mb-sm-0">
            <div class="card shadow-sm border-0 bg-card-light h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="me-3 text-warning">
                        <i class="fas fa-credit-card fa-lg"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">CARD CHECKOUT</span>
                        <h5 class="fw-bold mb-0">PKR {{ number_format($cardCollection) }}</h5>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6">
            <div class="card shadow-sm border-0 bg-manual-light h-100">
                <div class="card-body d-flex align-items-center">
                    <div class="me-3 text-secondary">
                        <i class="fas fa-file-invoice-dollar fa-lg"></i>
                    </div>
                    <div>
                        <span class="text-muted small d-block">MANUAL RECEIPTS</span>
                        <h5 class="fw-bold mb-0">PKR {{ number_format($manualCollection) }}</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart Row 1: Packages, Quota Availability, Gender Distribution, Nationality Distribution -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h5 class="fw-bold text-teal mb-3">Packages by Category</h5>
                    <div id="chart-packages" style="min-height: 250px;"></div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h5 class="fw-bold text-teal mb-3">Quota Seat Availability</h5>
                    <div id="chart-quota" style="min-height: 250px;"></div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h5 class="fw-bold text-teal mb-3">Gender Distribution</h5>
                    <div id="chart-gender" style="min-height: 250px;"></div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h5 class="fw-bold text-teal mb-3">Nationality Distribution</h5>
                    <div id="chart-nationality" style="min-height: 250px;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart Row 2: Payments Trend, Members Count Trend -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h5 class="fw-bold text-teal mb-3">Payments Trend (PKR)</h5>
                    <div id="chart-payments-trend" style="min-height: 300px;"></div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h5 class="fw-bold text-teal mb-3">Members Count Trend</h5>
                    <div id="chart-members-trend" style="min-height: 300px;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary & Quota Table -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0 py-3">
                    @if(Auth::guard('account')->user()->role_id == 1)
                        <h5 class="fw-bold text-teal mb-1">Munazzam Organizers Summary & Quota Utilization</h5>
                        <p class="text-muted small mb-0">Detailed breakdown of allotted quota, package creation, and booking requests per Munazzam.</p>
                    @else
                        <h5 class="fw-bold text-teal mb-1">Munazzam Clients Summary & Quota Utilization</h5>
                        <p class="text-muted small mb-0">Detailed breakdown of your registered clients, package amounts, collections, and quota booking status.</p>
                    @endif
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        @if(Auth::guard('account')->user()->role_id == 1)
                            <table id="datatable" class="table table-hover table-striped table-bordered mb-0 align-middle">
                                <thead class="table-teal">
                                    <tr>
                                        <th>S.NO</th>
                                        <th>Reg. NO</th>
                                        <th>COMPANY NAME</th>
                                        <th>QUOTA ALLOTTED</th>
                                        <th>PACKAGES</th>
                                        <th>QUOTA AVAILED (VERIFIED)</th>
                                        <th>QUOTA UTILIZATION</th>
                                        <th>TOTAL PAYMENTS (PKR)</th>
                                        <th>MORA 5% GUARANTEE (PKR)</th>
                                        <th>1LINK (PKR)</th>
                                        <th>CARD (PKR)</th>
                                        <th>MANUAL (PKR)</th>
                                        <th>STATUS</th>
                                        <th>ACTION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($organizersData as $org)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td class="fw-semibold">{{ $org['munazzam_no'] }}</td>
                                            <td class="fw-semibold">{{ $org['company_name'] }}</td>
                                            <td>{{ number_format($org['quota_allotted']) }}</td>
                                            <td>{{ $org['packages'] }}</td>
                                            <td>{{ number_format($org['verified_quota']) }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 6px; min-width: 50px;">
                                                        <div class="progress-bar progress-bar-teal" role="progressbar" style="width: {{ $org['utilization_percentage'] }}%;"></div>
                                                    </div>
                                                    <span class="small">{{ $org['utilization_percentage'] }}%</span>
                                                </div>
                                            </td>
                                            <td class="fw-semibold">PKR {{ number_format($org['total_payments']) }}</td>
                                            <td class="fw-semibold text-primary">PKR {{ number_format($org['mora_guarantee'], 2) }}</td>
                                            <td>PKR {{ number_format($org['onelink']) }}</td>
                                            <td>PKR {{ number_format($org['card']) }}</td>
                                            <td>PKR {{ number_format($org['manual']) }}</td>
                                            <td><span class="dashboard-badge badge-active">Active</span></td>
                                            <td>
                                                @if(Route::has('agents.edit'))
                                                    <a href="{{ route('account.agents.edit', $org['id']) }}" class="btn btn-sm btn-outline-teal">View Profile</a>
                                                @else
                                                    <a href="#" class="btn btn-sm btn-outline-teal">View Profile</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="14" class="text-center text-muted py-4">No organizers found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if(count($organizersData) > 0)
                                    @php
                                        $totQuotaAllotted = collect($organizersData)->sum('quota_allotted');
                                        $totPackages = collect($organizersData)->sum('packages');
                                        $totVerifiedQuota = collect($organizersData)->sum('verified_quota');
                                        $totUtilization = $totQuotaAllotted > 0 ? round(($totVerifiedQuota / $totQuotaAllotted) * 100, 2) : 0;
                                        $totPayments = collect($organizersData)->sum('total_payments');
                                        $totOrgMora = collect($organizersData)->sum('mora_guarantee');
                                        $totOnelink = collect($organizersData)->sum('onelink');
                                        $totCard = collect($organizersData)->sum('card');
                                        $totManual = collect($organizersData)->sum('manual');
                                    @endphp
                                    <tfoot class="table-total-row">
                                        <tr class="fw-bold align-middle" style="background-color: #004f88; color: #ffffff;">
                                            <th colspan="3" class="text-end fw-bold" style="background-color: #004f88; color: #ffffff;">TOTAL:</th>
                                            <th style="background-color: #004f88; color: #ffffff;">{{ number_format($totQuotaAllotted) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;">{{ number_format($totPackages) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;">{{ number_format($totVerifiedQuota) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 6px; min-width: 50px; background-color: rgba(255, 255, 255, 0.3);">
                                                        <div class="progress-bar" role="progressbar" style="width: {{ $totUtilization }}%; background-color: #67af5d;"></div>
                                                    </div>
                                                    <span class="small fw-bold text-white">{{ $totUtilization }}%</span>
                                                </div>
                                            </th>
                                            <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totPayments) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totOrgMora, 2) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totOnelink) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totCard) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totManual) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;"></th>
                                            <th style="background-color: #004f88; color: #ffffff;"></th>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        @else
                            {{-- Client Table for Role 2 --}}
                            <table id="datatable" class="table table-hover table-striped table-bordered mb-0 align-middle">
                                <thead class="table-teal">
                                    <tr>
                                        <th>S.NO</th>
                                        <th>CLIENT NAME</th>
                                        <th>CNIC</th>
                                        <th>APP NO</th>
                                        <th>PASSPORT</th>
                                        <th>PAYMENT PLAN</th>
                                        <th>PACKAGE (PKR)</th>
                                        <th>MORA 5% GUARANTEE (PKR)</th>
                                        <th>PAID (PKR)</th>
                                        <th>BALANCE (PKR)</th>
                                        <th>1LINK (PKR)</th>
                                        <th>CARD (PKR)</th>
                                        <th>MANUAL (PKR)</th>
                                        <th>STATUS</th>
                                        <th>ACTION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($clientsData as $clientItem)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td class="fw-semibold">{{ $clientItem['name'] }}</td>
                                            <td>{{ $clientItem['cnic'] }}</td>
                                            <td>{{ $clientItem['application_no'] }}</td>
                                            <td>{{ $clientItem['passport_no'] }}</td>
                                            <td>
                                                @if($clientItem['payment_plan'] && $clientItem['payment_plan'] !== '-')
                                                    <span class="badge bg-info text-dark fw-semibold text-uppercase">{{ $clientItem['payment_plan'] }}</span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td class="fw-semibold">PKR {{ number_format($clientItem['package_amount']) }}</td>
                                            <td class="fw-semibold text-primary">PKR {{ number_format($clientItem['mora_guarantee'], 2) }}</td>
                                            <td class="fw-semibold text-success">PKR {{ number_format($clientItem['total_paid']) }}</td>
                                            <td class="fw-semibold {{ $clientItem['balance'] <= 0 ? 'text-success' : 'text-danger' }}">
                                                PKR {{ number_format($clientItem['balance']) }}
                                            </td>
                                            <td>PKR {{ number_format($clientItem['onelink']) }}</td>
                                            <td>PKR {{ number_format($clientItem['card']) }}</td>
                                            <td>PKR {{ number_format($clientItem['manual']) }}</td>
                                            <td>
                                                @if($clientItem['status'] == 'Verified')
                                                    <span class="dashboard-badge badge-verified"><i class="fas fa-check-circle me-1"></i> Verified</span>
                                                @elseif($clientItem['status'] == 'Partially Paid')
                                                    <span class="dashboard-badge badge-allocated"><i class="fas fa-clock me-1"></i> Partial</span>
                                                @else
                                                    <span class="dashboard-badge bg-secondary text-white"><i class="fas fa-hourglass-start me-1"></i> Pending</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    @if(Route::has('client-report.detail'))
                                                        <a href="{{ route('account.client-report.detail', $clientItem['id']) }}" class="btn btn-sm btn-outline-teal" title="View Detail">
                                                             <i class="fas fa-eye"></i> Detail
                                                        </a>
                                                    @endif
                                                    @if(Route::has('clients.edit'))
                                                        <a href="{{ route('account.clients.edit', $clientItem['id']) }}" class="btn btn-sm btn-outline-secondary" title="Edit Client">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="15" class="text-center text-muted py-4">
                                                <i class="fas fa-users-slash me-2"></i> No clients found for this Munazzam.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if(count($clientsData) > 0)
                                    @php
                                        $totClientPackage = collect($clientsData)->sum('package_amount');
                                        $totClientMora = collect($clientsData)->sum('mora_guarantee');
                                        $totClientPaid = collect($clientsData)->sum('total_paid');
                                        $totClientBalance = collect($clientsData)->sum('balance');
                                        $totClientOnelink = collect($clientsData)->sum('onelink');
                                        $totClientCard = collect($clientsData)->sum('card');
                                        $totClientManual = collect($clientsData)->sum('manual');
                                    @endphp
                                    <tfoot class="table-total-row">
                                        <tr class="fw-bold align-middle" style="background-color: #004f88; color: #ffffff;">
                                            <th colspan="6" class="text-end fw-bold" style="background-color: #004f88; color: #ffffff;">TOTAL:</th>
                                            <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totClientPackage) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totClientMora, 2) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totClientPaid) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totClientBalance) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totClientOnelink) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totClientCard) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totClientManual) }}</th>
                                            <th style="background-color: #004f88; color: #ffffff;"></th>
                                            <th style="background-color: #004f88; color: #ffffff;"></th>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        // 1. Packages by Category Chart (Doughnut)
        var optionsPackages = {
            series: [
                {{ $packagesByCategory['economy'] }},
                {{ $packagesByCategory['standard'] }},
                {{ $packagesByCategory['premium'] }},
                {{ $packagesByCategory['luxury'] }}
            ],
            chart: {
                type: 'donut',
                height: 250
            },
            labels: ['Economy', 'Standard', 'Premium', 'Luxury'],
            colors: ['#005087', '#33739f', '#67af5d', '#8bc583'],
            legend: {
                position: 'right',
                offsetY: 40,
                fontFamily: 'Plus Jakarta Sans',
                formatter: function(seriesName, opts) {
                    return seriesName + " :  " + opts.w.globals.series[opts.seriesIndex].toLocaleString();
                }
            },
            dataLabels: {
                enabled: false
            },
            plotOptions: {
                pie: {
                    donut: {
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total Packages',
                                formatter: function (w) {
                                    return '{{ array_sum($packagesByCategory) }}'
                                }
                            }
                        }
                    }
                }
            },
            responsive: [{
                breakpoint: 480,
                options: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }]
        };
        var chartPackages = new ApexCharts(document.querySelector("#chart-packages"), optionsPackages);
        chartPackages.render();

        // 2. Quota Seat Availability Chart (Doughnut)
        var optionsQuota = {
            series: [{{ $verifiedCount }}, {{ $remainingQuota }}],
            chart: {
                type: 'donut',
                height: 250
            },
            labels: ['Booked', 'Available'],
            colors: ['#67af5d', '#005087'],
            legend: {
                position: 'right',
                offsetY: 50,
                fontFamily: 'Plus Jakarta Sans',
                formatter: function(seriesName, opts) {
                    return seriesName + " :  " + opts.w.globals.series[opts.seriesIndex].toLocaleString();
                }
            },
            dataLabels: {
                enabled: false
            },
            plotOptions: {
                pie: {
                    donut: {
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total Quota',
                                formatter: function (w) {
                                    return '{{ number_format($totalQuota) }}'
                                }
                            }
                        }
                    }
                }
            }
        };
        var chartQuota = new ApexCharts(document.querySelector("#chart-quota"), optionsQuota);
        chartQuota.render();

        // 3. Gender Distribution Chart (Doughnut)
        var optionsGender = {
            series: [{{ $maleVerified }}, {{ $femaleVerified }}],
            chart: {
                type: 'donut',
                height: 250
            },
            labels: ['Males', 'Females'],
            colors: ['#005087', '#67af5d'],
            legend: {
                position: 'right',
                offsetY: 50,
                fontFamily: 'Plus Jakarta Sans',
                formatter: function(seriesName, opts) {
                    return seriesName + " :  " + opts.w.globals.series[opts.seriesIndex].toLocaleString();
                }
            },
            dataLabels: {
                enabled: false
            },
            plotOptions: {
                pie: {
                    donut: {
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total Applicants',
                                formatter: function (w) {
                                    return '{{ $verifiedCount }}'
                                }
                            }
                        }
                    }
                }
            }
        };
        var chartGender = new ApexCharts(document.querySelector("#chart-gender"), optionsGender);
        chartGender.render();

        // 4. Nationality Distribution Chart (Doughnut)
        var optionsNationality = {
            series: [{{ $pakistaniCount }}, {{ $overseasCount }}],
            chart: {
                type: 'donut',
                height: 250
            },
            labels: ['Pakistani', 'Overseas'],
            colors: ['#005087', '#67af5d'],
            legend: {
                position: 'right',
                offsetY: 50,
                fontFamily: 'Plus Jakarta Sans',
                formatter: function(seriesName, opts) {
                    return seriesName + " :  " + opts.w.globals.series[opts.seriesIndex].toLocaleString();
                }
            },
            dataLabels: {
                enabled: false
            },
            plotOptions: {
                pie: {
                    donut: {
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total Applicants',
                                formatter: function (w) {
                                    return '{{ $pakistaniCount + $overseasCount }}'
                                }
                            }
                        }
                    }
                }
            }
        };
        var chartNationality = new ApexCharts(document.querySelector("#chart-nationality"), optionsNationality);
        chartNationality.render();

        // 4. Payments Trend (PKR) Chart (Area)
        var optionsPayments = {
            series: [{
                name: 'Payments',
                data: @json($paymentTrendData)
            }],
            chart: {
                type: 'area',
                height: 300,
                toolbar: {
                    show: false
                }
            },
            colors: ['#005087'],
            dataLabels: {
                enabled: false
            },
            stroke: {
                curve: 'smooth',
                width: 2
            },
            xaxis: {
                categories: @json($dates),
                labels: {
                    style: {
                        fontFamily: 'Plus Jakarta Sans'
                    }
                }
            },
            yaxis: {
                labels: {
                    formatter: function (value) {
                        if (value >= 1000000) return (value / 1000000).toFixed(1) + 'M';
                        if (value >= 1000) return (value / 1000).toFixed(0) + 'k';
                        return value;
                    },
                    style: {
                        fontFamily: 'Plus Jakarta Sans'
                    }
                }
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.45,
                    opacityTo: 0.05,
                    stops: [0, 100]
                }
            }
        };
        var chartPayments = new ApexCharts(document.querySelector("#chart-payments-trend"), optionsPayments);
        chartPayments.render();

        // 5. Members Count Trend Chart (Area)
        var optionsMembers = {
            series: [{
                name: 'Members',
                data: @json($memberTrendData)
            }],
            chart: {
                type: 'area',
                height: 300,
                toolbar: {
                    show: false
                }
            },
            colors: ['#67af5d'],
            dataLabels: {
                enabled: false
            },
            stroke: {
                curve: 'smooth',
                width: 2
            },
            xaxis: {
                categories: @json($dates),
                labels: {
                    style: {
                        fontFamily: 'Plus Jakarta Sans'
                    }
                }
            },
            yaxis: {
                labels: {
                    style: {
                        fontFamily: 'Plus Jakarta Sans'
                    }
                }
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.45,
                    opacityTo: 0.05,
                    stops: [0, 100]
                }
            }
        };
        var chartMembers = new ApexCharts(document.querySelector("#chart-members-trend"), optionsMembers);
        chartMembers.render();
    });
</script>
@endsection
