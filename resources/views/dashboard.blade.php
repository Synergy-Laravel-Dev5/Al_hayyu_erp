@extends('layout.master')

@section('content')

<style>
    /* Styling for the combined ERP & live analytics dashboard */
    .dashboard-container {
        font-family: 'Plus Jakarta Sans', 'DM Sans', sans-serif;
        color: #2b2b2b;
    }
    
    .text-teal {
        color: #005087 !important;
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
        background-color: #005087;
    }
    
    .progress-bar-light-teal {
        background-color: #67af5d;
    }
    
    .progress-bar-green {
        background-color: #67af5d;
    }
    
    .btn-apply-filters {
        background-color: #005087;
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
        color: #005087;
        border: 1px solid #005087;
        transition: all 0.3s ease;
    }
    
    .btn-reset-filters:hover {
        background-color: rgba(0, 80, 135, 0.08);
        color: #005087;
    }
    
    .dashboard-badge {
        font-size: 0.75rem;
        font-weight: 600;
        padding: 4px 8px;
        border-radius: 4px;
    }
    
    .badge-allocated {
        background-color: rgba(0, 80, 135, 0.1);
        color: #005087;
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
        background-color: #005087;
        color: #ffffff;
    }
    
    .table-teal th {
        font-weight: 600;
        border-color: #e2e8f0;
        color: #ffffff !important;
    }
    
    .btn-outline-teal {
        border: 1px solid #005087;
        color: #005087;
        background-color: transparent;
        transition: all 0.2s ease;
    }
    .btn-outline-teal:hover {
        background-color: #005087;
        color: #ffffff;
    }
    
    .dash-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: 1px solid rgba(0, 0, 0, 0.06);
        border-radius: 12px;
    }
    
    .dash-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 22px rgba(0, 80, 135, 0.12) !important;
    }

    .table-total-row th,
    .table-total-row td {
        background-color: #004f88 !important;
        color: #ffffff !important;
        font-weight: 700 !important;
        border-color: rgba(255, 255, 255, 0.2) !important;
    }

    /* ── Stat Cards Styling ── */
    .stat-card {
        background: #fff;
        border-radius: 16px;
        border: 1px solid #EDE8DC;
        box-shadow: 0 2px 16px rgba(15, 37, 68, .08);
        padding: 20px;
        transition: transform .25s ease, box-shadow .25s ease;
        position: relative;
        overflow: hidden;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        border-radius: 16px 16px 0 0;
    }

    .stat-card.gold::before {
        background: linear-gradient(90deg, #C9A84C, #F0D080);
    }

    .stat-card.emerald::before {
        background: linear-gradient(90deg, #1A6B4A, #4CAF82);
    }

    .stat-card.navy::before {
        background: linear-gradient(90deg, #0F2544, #1B3A6B);
    }

    .stat-card.teal::before {
        background: linear-gradient(90deg, #0D7A8A, #28C4D4);
    }

    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 32px rgba(15, 37, 68, .14);
    }

    .stat-icon-wrap {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: #142132 !important;
        color: #ffffff !important;
    }

    .stat-label {
        font-size: 12px;
        font-weight: 600;
        color: #6B7280;
        text-transform: uppercase;
        letter-spacing: .5px;
        margin-bottom: 4px;
    }

    .stat-value {
        font-family: 'Playfair Display', serif;
        font-size: 24px;
        font-weight: 700;
        color: #1C1C1E;
        line-height: 1.1;
        margin-bottom: 6px;
    }

    .badge-trend {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 11.5px;
        font-weight: 600;
        padding: 2px 7px;
        border-radius: 20px;
    }

    .badge-trend.up {
        background: #EDFBF4;
        color: #1A6B4A;
    }

    .badge-trend.down {
        background: #FEF0F0;
        color: #D94040;
    }

    .tracker-card {
        transition: transform .25s ease, box-shadow .25s ease;
        cursor: pointer;
    }

    .tracker-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 24px rgba(15, 37, 68, .12) !important;
    }

    .tracker-link {
        text-decoration: none !important;
        display: block;
        height: 100%;
        color: inherit;
    }

    .panel-card {
        background: #fff;
        border-radius: 16px;
        border: 1px solid #EDE8DC;
        box-shadow: 0 2px 16px rgba(15, 37, 68, .08);
    }

    .panel-card .panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        border-bottom: 1px solid #EDE8DC;
    }

    .panel-card .panel-header h5 {
        font-family: 'Playfair Display', serif;
        font-size: 15px;
        font-weight: 600;
        color: #0F2544;
        margin: 0;
    }

    .panel-card .panel-body {
        padding: 18px 20px;
    }

    .bookings-table th {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .6px;
        color: #6B7280;
        border-bottom: 1px solid #EDE8DC !important;
        padding: 10px 14px;
        background: #FAFAF8;
    }

    .bookings-table td {
        font-size: 13px;
        color: #1C1C1E;
        padding: 11px 14px;
        vertical-align: middle;
        border-bottom: 1px solid #F4F0E8 !important;
    }

    .qs-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 11px 0;
        border-bottom: 1px solid #F4F0E8;
    }

    .qs-row:first-child { padding-top: 0; }
    .qs-row:last-child { border-bottom: none; padding-bottom: 0; }

    .qs-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    .qs-label {
        font-size: 12px;
        color: #6B7280;
        font-weight: 500;
    }

    .qs-value {
        font-size: 14.5px;
        font-weight: 700;
        color: #1C1C1E;
        line-height: 1.1;
    }
</style>

<div class="content-page">
    <div class="content">
        <div class="container-fluid dashboard-container py-3">

            <!-- ════ Header Section ════ -->
            <div class="row mb-3 mt-1 align-items-center">
                <div class="col-md-8 col-12">
                    @if(!$isCompany)
                        <h2 class="text-teal fw-bold mb-1" style="letter-spacing: -0.5px;">🕋 Hajj Dashboard &mdash; AL-Hayyu MUNAZZAM</h2>
                        <div class="text-muted small">
                            Main ERP Admin Overview &nbsp;•&nbsp; 
                            Total Active HGOs: <span class="fw-semibold text-dark">{{ $totalCompanies }}</span> &nbsp;•&nbsp; 
                            Hajj Season: <span class="badge bg-primary text-white">{{ $year }}</span>
                        </div>
                    @else
                        <h2 class="text-teal fw-bold mb-1" style="letter-spacing: -0.5px;">{{ $authCompany->company_name ?? ($user->name ?? 'Company Portal') }}</h2>
                        <div class="text-muted small">
                            Registration No: <span class="fw-semibold text-dark">{{ $authCompany->company_code ?? 'N/A' }}</span> &nbsp;•&nbsp; 
                            Munazzam Organisation &nbsp;•&nbsp; 
                            Account Owner: <span class="fw-semibold text-dark">{{ $authCompany->company_name ?? $user->name }}</span>
                        </div>
                    @endif
                </div>
                <div class="col-md-4 col-12 mt-2 mt-md-0 text-md-end d-flex justify-content-md-end align-items-center gap-2">
                    <span class="badge rounded-pill px-3 py-2"
                        style="background:#FBF5E6;color:#C9A84C;border:1px solid #E0C97A;font-size:12px;font-weight:600;">
                        <i class="mdi mdi-calendar-month me-1"></i> {{ date('d M') }} {{ $year }}
                    </span>
                    <a href="{{ route('account.login') }}" class="btn text-white fw-bold px-3 py-2 rounded-pill shadow-sm"
                        style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="mdi mdi-calculator-variant-outline" style="font-size: 16px;"></i> Accounts Panel
                    </a>
                </div>
            </div>

            <!-- ════ Filters Section ════ -->
            <form method="GET" action="{{ route('dashboard') }}" id="filterForm">
                <div class="card mb-4 shadow-sm border-0 dash-card">
                    <div class="card-body p-3">
                        <div class="row align-items-end g-2">
                            <div class="col-md-3 col-sm-6">
                                <label class="form-label text-teal fw-semibold mb-1 small"><i class="far fa-calendar-alt me-1"></i> From Date</label>
                                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ request('from_date', $fromDate) }}">
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <label class="form-label text-teal fw-semibold mb-1 small"><i class="far fa-calendar-alt me-1"></i> To Date</label>
                                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ request('to_date', $toDate) }}">
                            </div>
                            <div class="col-md-2 col-sm-6">
                                <label class="form-label text-teal fw-semibold mb-1 small"><i class="mdi mdi-calendar-range me-1"></i> Season Year</label>
                                <select name="year" class="form-select form-select-sm" onchange="document.getElementById('filterForm').submit()">
                                    @foreach ($availableYears as $yr)
                                        <option value="{{ $yr }}" {{ $yr == $year ? 'selected' : '' }}>
                                            {{ $yr }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 col-sm-6 d-flex justify-content-md-end gap-2">
                                <a href="{{ route('dashboard') }}" class="btn btn-reset-filters btn-sm d-flex align-items-center gap-1">
                                    <i class="fas fa-redo-alt"></i> Reset
                                </a>
                                <button type="submit" class="btn btn-apply-filters btn-sm d-flex align-items-center gap-1">
                                    <i class="fas fa-filter"></i> Apply Filters
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <!-- ════ Organisation & Active Hujjaj Cards ════ -->
            <div class="row mb-4 g-3">
                <div class="col-md-6">
                    <div class="card shadow-sm border-0 bg-teal-light h-100 dash-card">
                        <div class="card-body d-flex align-items-center p-3">
                            <div class="me-3 bg-white p-3 rounded shadow-sm text-teal">
                                <i class="fas fa-hotel fa-2x"></i>
                            </div>
                            <div>
                                @if(!$isCompany)
                                    <h5 class="fw-bold mb-1 text-teal">All Munazzam Organisations Summary</h5>
                                    <p class="text-muted mb-1 small">Total HGOs Registered</p>
                                    <span class="badge bg-white text-teal border px-2 py-1">{{ $totalCompanies }} Active</span>
                                @else
                                    <h5 class="fw-bold mb-1 text-teal">{{ $authCompany->company_name ?? ($user->name ?? 'Company') }}</h5>
                                    <p class="text-muted mb-1 small">Munazzam Organisation</p>
                                    <span class="badge bg-white text-teal border px-2 py-1">Code: {{ $authCompany->company_code ?? 'N/A' }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card shadow-sm border-0 bg-gold-light h-100 dash-card">
                        <div class="card-body d-flex align-items-center p-3">
                            <div class="me-3 bg-white p-3 rounded shadow-sm text-warning">
                                <i class="fas fa-box-open fa-2x text-warning"></i>
                            </div>
                            <div>
                                <h3 class="fw-bold mb-0 text-dark">{{ number_format($activePackages) }}</h3>
                                <p class="fw-semibold text-teal mb-0">Active hujjaj</p>
                                <small class="text-warning fw-semibold">Out of {{ number_format($totalRegistered) }} Total Registered</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════ Mora 5% Guarantee Highlight Card ════ -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm border-0 text-white rounded-3 p-2 dash-card" style="background: linear-gradient(135deg, #005187 0%, #00365cce 100%);">
                        <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-3">
                                <div>
                                    <span class="text-white small fw-semibold text-uppercase d-block">
                                        @if(!$isCompany)
                                            Total Mora 5% Guarantee (All HGOs & All Clients)
                                        @else
                                            Mora 5% Guarantee Sub-Total (All My Clients)
                                        @endif
                                    </span>
                                    <h3 class="fw-bold text-white mb-0">PKR {{ number_format($totalMoraGuarantee, 2) }}</h3>
                                    <small class="text-white opacity-75">Calculated as 5% of package amount for clients</small>
                                </div>
                            </div>
                            <div class="mt-2 mt-md-0">
                                @if(Route::has('account.mora-guarantee-report.index'))
                                    <a href="{{ route('account.mora-guarantee-report.index') }}" class="btn btn-light btn-sm text-teal fw-semibold shadow-sm">
                                        <i class="fas fa-file-invoice me-1"></i> View Mora Guarantee Report
                                    </a>
                                @else
                                    <a href="{{ route('booking.index') }}" class="btn btn-light btn-sm text-teal fw-semibold shadow-sm">
                                        <i class="fas fa-file-invoice me-1"></i> View Bookings
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════ Payment Plan Clients Count Summary Cards ════ -->
            <div class="row mb-4 g-3">
                <!-- Full Payment -->
                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm border-0 h-100 dash-card" style="border-left: 4px solid #198754 !important;">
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
                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm border-0 h-100 dash-card" style="border-left: 4px solid #0d6efd !important;">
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
                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm border-0 h-100 dash-card" style="border-left: 4px solid #fd7e14 !important;">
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
                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm border-0 h-100 dash-card" style="border-left: 4px solid #6f42c1 !important;">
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

            <!-- ════ Quotas Summary Cards ════ -->
            <div class="row mb-4 g-3">
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 h-100 dash-card">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="bg-light p-2 rounded text-primary">
                                        <i class="fas fa-chart-bar"></i>
                                    </div>
                                    <div>
                                        <span class="text-muted small d-block">Total Quota</span>
                                        <h3 class="fw-bold mb-0 text-dark">{{ number_format($totalQuota) }}</h3>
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
                
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 h-100 dash-card">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="bg-light p-2 rounded text-success">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div>
                                        <span class="text-muted small d-block">Utilized Quota</span>
                                        <h3 class="fw-bold mb-0 text-success">{{ number_format($verifiedCount) }}</h3>
                                    </div>
                                </div>
                                <span class="dashboard-badge badge-verified">Verified</span>
                            </div>
                            <div class="progress mb-1" style="height: 6px;">
                                @php
                                    $verifiedPercentage = $totalQuota > 0 ? ($verifiedCount / $totalQuota) * 100 : 0;
                                @endphp
                                <div class="progress-bar progress-bar-light-teal" role="progressbar" style="width: {{ min(100, $verifiedPercentage) }}%;" aria-valuenow="{{ $verifiedPercentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="d-flex justify-content-between text-muted small">
                                <span>Verified Bookings Utilization</span>
                                <span>{{ round($verifiedPercentage, 2) }}%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm border-0 h-100 dash-card">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="bg-light p-2 rounded text-info">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div>
                                        <span class="text-muted small d-block">Remaining Quota</span>
                                        <h3 class="fw-bold mb-0 text-info">{{ number_format($remainingQuota) }}</h3>
                                    </div>
                                </div>
                                <span class="dashboard-badge badge-available">Available</span>
                            </div>
                            <div class="progress mb-1" style="height: 6px;">
                                @php
                                    $remainingPercentage = $totalQuota > 0 ? ($remainingQuota / $totalQuota) * 100 : 0;
                                @endphp
                                <div class="progress-bar progress-bar-green" role="progressbar" style="width: {{ min(100, $remainingPercentage) }}%;" aria-valuenow="{{ $remainingPercentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="d-flex justify-content-between text-muted small">
                                <span>Available Slots Balance</span>
                                <span>{{ round($remainingPercentage, 2) }}%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════ Payments Summary Cards ════ -->
            <div class="row mb-4 g-3">
                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm border-0 bg-collection-light h-100 dash-card">
                        <div class="card-body d-flex align-items-center p-3">
                            <div class="me-3 text-teal">
                                <i class="fas fa-money-bill-wave fa-lg"></i>
                            </div>
                            <div>
                                <span class="text-muted small d-block">TOTAL COLLECTION</span>
                                <h5 class="fw-bold mb-0 text-dark">PKR {{ number_format($totalCollection) }}</h5>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm border-0 bg-1link-light h-100 dash-card">
                        <div class="card-body d-flex align-items-center p-3">
                            <div class="me-3 text-primary">
                                <i class="fas fa-exchange-alt fa-lg"></i>
                            </div>
                            <div>
                                <span class="text-muted small d-block">1LINK PSID</span>
                                <h5 class="fw-bold mb-0 text-primary">PKR {{ number_format($oneLinkCollection) }}</h5>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm border-0 bg-card-light h-100 dash-card">
                        <div class="card-body d-flex align-items-center p-3">
                            <div class="me-3 text-warning">
                                <i class="fas fa-credit-card fa-lg"></i>
                            </div>
                            <div>
                                <span class="text-muted small d-block">CARD CHECKOUT</span>
                                <h5 class="fw-bold mb-0 text-warning" style="color: #ea580c !important;">PKR {{ number_format($cardCollection) }}</h5>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 col-sm-6">
                    <div class="card shadow-sm border-0 bg-manual-light h-100 dash-card">
                        <div class="card-body d-flex align-items-center p-3">
                            <div class="me-3 text-secondary">
                                <i class="fas fa-file-invoice-dollar fa-lg"></i>
                            </div>
                            <div>
                                <span class="text-muted small d-block">MANUAL RECEIPTS</span>
                                <h5 class="fw-bold mb-0 text-secondary">PKR {{ number_format($manualCollection) }}</h5>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════ ERP Operational Stat Cards (Total Users, Expenses, Revenue, Received) ════ -->
            @if(!$isCompany)
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-4">
                    <div class="stat-card gold">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <div class="stat-icon-wrap">
                                <i class="mdi mdi-account-group fs-20"></i>
                            </div>
                            <p class="stat-label mb-0">Total Users</p>
                        </div>
                        <div class="stat-value">{{ number_format($totalUsers) }}</div>
                        <span class="badge-trend {{ $usersTrend >= 0 ? 'up' : 'down' }}">
                            <i class="mdi mdi-trending-{{ $usersTrend >= 0 ? 'up' : 'down' }}"></i>
                            {{ abs($usersTrend) }}%
                        </span>
                        <span class="ms-2 small text-muted">Last 7 days</span>
                    </div>
                </div>

                <div class="col-6 col-md-4">
                    <div class="stat-card emerald">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <div class="stat-icon-wrap">
                                <i class="mdi mdi-cash-multiple fs-20"></i>
                            </div>
                            <p class="stat-label mb-0">Expenses (PKR)</p>
                        </div>
                        <div class="stat-value">{{ number_format($totalExpensesPkr) }}</div>
                        <span class="badge-trend {{ $expensesTrend >= 0 ? 'up' : 'down' }}">
                            <i class="mdi mdi-trending-{{ $expensesTrend >= 0 ? 'up' : 'down' }}"></i>
                            {{ abs($expensesTrend) }}%
                        </span>
                        <span class="ms-2 small text-muted">Last 7 days</span>
                    </div>
                </div>

                <div class="col-6 col-md-4">
                    <div class="stat-card" style="border-color:#EDE8DC;">
                        <div style="position:absolute;top:0;left:0;right:0;height:3px;background:linear-gradient(90deg,#B45309,#F59E0B);"></div>
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <div class="stat-icon-wrap">
                                <i class="mdi mdi-currency-usd fs-20"></i>
                            </div>
                            <p class="stat-label mb-0">Expenses (SAR)</p>
                        </div>
                        <div class="stat-value">
                            {{ number_format($totalExpensesSar) }} <span class="fs-14 text-muted fw-normal">SAR</span>
                        </div>
                        <div class="small fw-semibold text-warning mb-1">
                            ≈ PKR {{ number_format($totalExpensesSarInPkr) }}
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- ════ Booking Status Tracker ════ -->
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <h5 class="fs-15 fw-semibold text-dark mb-1"><i class="mdi mdi-format-list-checks me-1 text-primary"></i> Booking Status Tracker (Hajj {{ $year }})</h5>
                </div>
                <div class="col-6 col-md-3">
                    <a href="{{ route('booking.index', ['status' => 'pending', 'package_year' => $year]) }}" class="tracker-link">
                        <div class="card card-body border-warning bg-warning bg-opacity-10 p-3 rounded-3 shadow-sm mb-0 tracker-card h-100">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="text-uppercase fw-bold fs-11 text-warning">Pending Bookings</span>
                                    <h3 class="mb-0 mt-1 text-warning fw-bold">{{ number_format($pendingBookings) }}</h3>
                                </div>
                                <div class="avatar-sm bg-warning text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                    <i class="mdi mdi-clock-outline fs-20"></i>
                                </div>
                            </div>
                            <div class="mt-2 pt-2 border-top border-warning border-opacity-25 d-flex align-items-center justify-content-between fs-11 text-warning fw-semibold">
                                <span>View Bookings</span>
                                <i class="mdi mdi-arrow-right"></i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="{{ route('booking.index', ['status' => 'submitted', 'package_year' => $year]) }}" class="tracker-link">
                        <div class="card card-body border-info bg-info bg-opacity-10 p-3 rounded-3 shadow-sm mb-0 tracker-card h-100">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="text-uppercase fw-bold fs-11 text-info">Submitted Bookings</span>
                                    <h3 class="mb-0 mt-1 text-info fw-bold">{{ number_format($submittedBookings) }}</h3>
                                </div>
                                <div class="avatar-sm bg-info text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                    <i class="mdi mdi-send-check fs-20"></i>
                                </div>
                            </div>
                            <div class="mt-2 pt-2 border-top border-info border-opacity-25 d-flex align-items-center justify-content-between fs-11 text-info fw-semibold">
                                <span>View Bookings</span>
                                <i class="mdi mdi-arrow-right"></i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="{{ route('booking.index', ['status' => 'approved', 'package_year' => $year]) }}" class="tracker-link">
                        <div class="card card-body border-success bg-success bg-opacity-10 p-3 rounded-3 shadow-sm mb-0 tracker-card h-100">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="text-uppercase fw-bold fs-11 text-success">Approved Bookings</span>
                                    <h3 class="mb-0 mt-1 text-success fw-bold">{{ number_format($approvedBookings) }}</h3>
                                </div>
                                <div class="avatar-sm bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                    <i class="mdi mdi-check-decagram fs-20"></i>
                                </div>
                            </div>
                            <div class="mt-2 pt-2 border-top border-success border-opacity-25 d-flex align-items-center justify-content-between fs-11 text-success fw-semibold">
                                <span>View Bookings</span>
                                <i class="mdi mdi-arrow-right"></i>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-3">
                    <a href="{{ route('booking.index', ['status' => 'rejected', 'package_year' => $year]) }}" class="tracker-link">
                        <div class="card card-body border-danger bg-danger bg-opacity-10 p-3 rounded-3 shadow-sm mb-0 tracker-card h-100">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="text-uppercase fw-bold fs-11 text-danger">Rejected Bookings</span>
                                    <h3 class="mb-0 mt-1 text-danger fw-bold">{{ number_format($rejectedBookings) }}</h3>
                                </div>
                                <div class="avatar-sm bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                    <i class="mdi mdi-close-circle-outline fs-20"></i>
                                </div>
                            </div>
                            <div class="mt-2 pt-2 border-top border-danger border-opacity-25 d-flex align-items-center justify-content-between fs-11 text-danger fw-semibold">
                                <span>View Bookings</span>
                                <i class="mdi mdi-arrow-right"></i>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- ════ Company Quota & Bookings Overview ════ -->
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden dash-card" style="background: #ffffff;">
                        <div class="card-header bg-transparent border-0 pt-3 px-4 pb-0 d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <h5 class="fw-bold mb-1 text-teal">
                                    <i class="mdi mdi-office-building-cog text-warning me-1"></i> Company Quota & Bookings Overview
                                </h5>
                                <p class="text-muted fs-12 mb-0">Select a company to view total quota, bookings made, and remaining quota ({{ $year }}).</p>
                            </div>
                            <div style="min-width: 250px; max-width: 320px;" class="flex-grow-1 flex-sm-grow-0">
                                <select id="companyQuotaSelect" class="form-select form-select-sm fw-semibold" style="border-radius: 10px; border-color: #005087;">
                                    @forelse($companyQuotas as $idx => $cq)
                                        <option value="{{ $cq['id'] }}" {{ $idx === 0 ? 'selected' : '' }}>
                                            {{ $cq['name'] }} (Code: {{ $cq['code'] }})
                                        </option>
                                    @empty
                                        <option value="">No Companies Available</option>
                                    @endforelse
                                </select>
                            </div>
                        </div>
                        <div class="card-body px-4 py-3">
                            @if(count($companyQuotas) > 0)
                                <div id="companyQuotaDetails">
                                    <div class="row g-3 align-items-center mb-3">
                                        <div class="col-12 col-md-4">
                                            <div class="p-3 rounded-3 text-center" style="background: #F8FAF7; border: 1px solid #E2E8F0;">
                                                <div class="text-uppercase fs-11 fw-bold text-muted mb-1">Total Quota</div>
                                                <h2 class="fw-bold mb-0 text-dark" id="cqTotalQuota">0</h2>
                                                <span class="fs-12 text-muted">Total Allocated</span>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <div class="p-3 rounded-3 text-center" style="background: #EEF2FF; border: 1px solid #C7D2FE;">
                                                <div class="text-uppercase fs-11 fw-bold text-primary mb-1">Bookings Made (Used)</div>
                                                <h2 class="fw-bold mb-0 text-primary" id="cqUsedPax">0</h2>
                                                <span class="fs-12 text-primary" id="cqUsedBookings">0 Bookings</span>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <div class="p-3 rounded-3 text-center" style="background: #ECFDF5; border: 1px solid #A7F3D0;">
                                                <div class="text-uppercase fs-11 fw-bold text-success mb-1">Remaining Quota</div>
                                                <h2 class="fw-bold mb-0 text-success" id="cqRemainingQuota">0</h2>
                                                <span class="fs-12 text-success">Available Seats</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row g-3 align-items-center">
                                        <div class="col-12 col-md-4">
                                            <div class="p-3 rounded-3 text-center" style="background: #F8FAF7; border: 1px solid #E2E8F0;">
                                                <div class="text-uppercase fs-11 fw-bold text-muted mb-1">Total Amount</div>
                                                <h3 class="fw-bold mb-0 text-dark" id="cTotalAmount">0</h3>
                                                <span class="fs-12 text-muted">Total Package Amount</span>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <div class="p-3 rounded-3 text-center" style="background: #EEF2FF; border: 1px solid #C7D2FE;">
                                                <div class="text-uppercase fs-11 fw-bold text-primary mb-1">Received Amount</div>
                                                <h3 class="fw-bold mb-0 text-primary" id="cReceivedAmount">0</h3>
                                                <span class="fs-12 text-primary">Total Paid</span>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <div class="p-3 rounded-3 text-center" style="background: #ECFDF5; border: 1px solid #A7F3D0;">
                                                <div class="text-uppercase fs-11 fw-bold text-success mb-1">Balance Amount</div>
                                                <h3 class="fw-bold mb-0 text-success" id="cBalanceAmount">0</h3>
                                                <span class="fs-12 text-success">Outstanding Balance</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3">
                                        <div class="d-flex justify-content-between align-items-center fs-12 mb-1">
                                            <span class="fw-semibold text-muted">Quota Usage Progress</span>
                                            <span class="fw-bold text-dark" id="cqUsageText">0% Used</span>
                                        </div>
                                        <div class="progress" style="height: 8px; border-radius: 10px; background: #E2E8F0;">
                                            <div id="cqProgressBar" class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%; border-radius: 10px;"></div>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="text-center py-4 text-muted">
                                    <i class="mdi mdi-office-building-off fs-36 d-block mb-2"></i>
                                    No company record found for {{ $year }}.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════ Chart Row 1: Packages, Quota Availability, Gender Distribution, Nationality Distribution ════ -->
            <div class="row mb-4 g-3">
                <div class="col-xl-3 col-md-6">
                    <div class="card shadow-sm border-0 h-100 dash-card">
                        <div class="card-body p-3">
                            <h5 class="fw-bold text-teal mb-3 fs-15">Packages by Category</h5>
                            <div id="chart-packages" style="min-height: 250px;"></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6">
                    <div class="card shadow-sm border-0 h-100 dash-card">
                        <div class="card-body p-3">
                            <h5 class="fw-bold text-teal mb-3 fs-15">Quota Seat Availability</h5>
                            <div id="chart-quota" style="min-height: 250px;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card shadow-sm border-0 h-100 dash-card">
                        <div class="card-body p-3">
                            <h5 class="fw-bold text-teal mb-3 fs-15">Gender Distribution</h5>
                            <div id="chart-gender" style="min-height: 250px;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card shadow-sm border-0 h-100 dash-card">
                        <div class="card-body p-3">
                            <h5 class="fw-bold text-teal mb-3 fs-15">Nationality Distribution</h5>
                            <div id="chart-nationality" style="min-height: 250px;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════ Chart Row 2: Payments Trend, Members Count Trend, Monthly Bookings Bar Chart ════ -->
            <div class="row mb-4 g-3">
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 h-100 dash-card">
                        <div class="card-body p-3">
                            <h5 class="fw-bold text-teal mb-3 fs-15">Payments Trend (PKR)</h5>
                            <div id="chart-payments-trend" style="min-height: 280px;"></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 h-100 dash-card">
                        <div class="card-body p-3">
                            <h5 class="fw-bold text-teal mb-3 fs-15">Members Count Trend</h5>
                            <div id="chart-members-trend" style="min-height: 280px;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm border-0 h-100 dash-card">
                        <div class="card-body p-3">
                            <h5 class="fw-bold text-teal mb-3 fs-15">Monthly Bookings ({{ $year }})</h5>
                            <div id="bookings-chart" style="min-height: 280px;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════ Summary & Quota Table ════ -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm border-0 dash-card">
                        <div class="card-header bg-white border-0 py-3 px-3">
                            @if(!$isCompany)
                                <h5 class="fw-bold text-teal mb-1 fs-16">Munazzam Organizers Summary & Quota Utilization</h5>
                                <p class="text-muted small mb-0">Detailed breakdown of allotted quota, package creation, and booking requests per Munazzam.</p>
                            @else
                                <h5 class="fw-bold text-teal mb-1 fs-16">Munazzam Clients Summary & Quota Utilization</h5>
                                <p class="text-muted small mb-0">Detailed breakdown of your registered clients, package amounts, collections, and quota booking status.</p>
                            @endif
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                @if(!$isCompany)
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
                                                    <td class="fw-semibold text-dark">{{ $org['company_name'] }}</td>
                                                    <td>{{ number_format($org['quota_allotted']) }}</td>
                                                    <td>{{ $org['packages'] }}</td>
                                                    <td>{{ number_format($org['verified_quota']) }}</td>
                                                    <td>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <div class="progress flex-grow-1" style="height: 6px; min-width: 50px;">
                                                                <div class="progress-bar progress-bar-teal" role="progressbar" style="width: {{ $org['utilization_percentage'] }}%;"></div>
                                                            </div>
                                                            <span class="small fw-semibold">{{ $org['utilization_percentage'] }}%</span>
                                                        </div>
                                                    </td>
                                                    <td class="fw-semibold">PKR {{ number_format($org['total_payments']) }}</td>
                                                    <td class="fw-semibold text-primary">PKR {{ number_format($org['mora_guarantee'], 2) }}</td>
                                                    <td>PKR {{ number_format($org['onelink']) }}</td>
                                                    <td>PKR {{ number_format($org['card']) }}</td>
                                                    <td>PKR {{ number_format($org['manual']) }}</td>
                                                    <td><span class="dashboard-badge badge-active">Active</span></td>
                                                    <td>
                                                        @if(Route::has('company.edit'))
                                                            <a href="{{ route('company.edit', $org['id']) }}" class="btn btn-sm btn-outline-teal">View Profile</a>
                                                        @else
                                                            <a href="{{ route('booking.index', ['company_id' => $org['id']]) }}" class="btn btn-sm btn-outline-teal">Bookings</a>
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
                                    {{-- Client Table for Company View --}}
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
                                                    <td class="fw-semibold text-dark">{{ $clientItem['name'] }}</td>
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
                                                            @if(Route::has('booking.show'))
                                                                <a href="{{ route('booking.show', $clientItem['id']) }}" class="btn btn-sm btn-outline-teal" title="View Detail">
                                                                    <i class="fas fa-eye"></i> Detail
                                                                </a>
                                                            @endif
                                                            @if(Route::has('booking.edit'))
                                                                <a href="{{ route('booking.edit', $clientItem['id']) }}" class="btn btn-sm btn-outline-secondary" title="Edit Booking">
                                                                    <i class="fas fa-edit"></i>
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="15" class="text-center text-muted py-4">
                                                        <i class="fas fa-users-slash me-2"></i> No clients / bookings found for this Munazzam.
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

            <!-- ════ Recent Bookings Table & Quick Stats Panel ════ -->
            <div class="row g-3 mb-4">
                <div class="col-md-12 col-xl-8">
                    <div class="panel-card">
                        <div class="panel-header">
                            <h5>Recent Hajj Bookings</h5>
                            <a href="{{ route('booking.index') }}"
                                style="font-size:12.5px;font-weight:600;color:#005087;text-decoration:none;">
                                View All <i class="mdi mdi-arrow-right"></i>
                            </a>
                        </div>
                        <div class="panel-body p-0">
                            <div class="table-responsive">
                                <table class="table bookings-table mb-0">
                                    <thead>
                                        <tr>
                                            <th>Customer</th>
                                            <th>Package</th>
                                            <th>Pax</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                            <th>Balance</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($recentBookings as $booking)
                                            @php
                                                $isCompanyBooking = $booking->booking_for === 'company';
                                                $clientName = $isCompanyBooking
                                                    ? optional($booking->company)->company_name ?? (optional($booking->company)->name ?? 'N/A')
                                                    : optional($booking->client)->name ?? ($booking->persons->first()?->full_name ?? 'N/A');

                                                $clientEmail = $isCompanyBooking
                                                    ? optional($booking->company)->email ?? ''
                                                    : optional($booking->client)->email ?? ($booking->persons->first()?->email ?? '');

                                                $words = explode(' ', trim($clientName));
                                                $initials = strtoupper(
                                                    substr($words[0] ?? '', 0, 1) . substr($words[1] ?? '', 0, 1)
                                                );
                                            @endphp
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg, #005087, #67af5d);display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;font-size:11px;flex-shrink:0;">
                                                            {{ $initials ?: 'BK' }}
                                                        </div>
                                                        <div>
                                                            <div style="font-weight:600;font-size:13px;">
                                                                {{ $clientName }}
                                                                @if ($isCompanyBooking)
                                                                    <span class="badge bg-primary text-white" style="font-size: 9.5px;">CO</span>
                                                                @else
                                                                    <span class="badge bg-warning text-dark" style="font-size: 9.5px;">CL</span>
                                                                @endif
                                                            </div>
                                                            <div style="font-size:11.5px;color:#6B7280;">{{ $clientEmail }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border">
                                                        {{ $booking->package_name ?? (optional($booking->package)->name ?? 'Hajj Package') }}
                                                    </span>
                                                </td>
                                                <td style="font-size:13px;">{{ $booking->no_of_pax ?? 1 }}</td>
                                                <td style="font-weight:600;">PKR {{ number_format($booking->total_amount) }}</td>
                                                <td>
                                                    @php
                                                        $stBadgeClass = match($booking->status) {
                                                            'submitted' => 'bg-info text-white',
                                                            'approved', 'confirmed' => 'bg-success text-white',
                                                            'rejected', 'cancelled' => 'bg-danger text-white',
                                                            default => 'bg-warning text-dark'
                                                        };
                                                    @endphp
                                                    <span class="badge {{ $stBadgeClass }}">{{ ucfirst($booking->status ?? 'pending') }}</span>
                                                </td>
                                                <td>
                                                    @if (($booking->balance ?? 0) <= 0)
                                                        <span class="badge bg-success text-white">Paid</span>
                                                    @else
                                                        <span style="font-size:12px;color:#D94040;font-weight:600;">
                                                            PKR {{ number_format($booking->balance) }}
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-4 text-muted">No Hajj bookings found.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-12 col-xl-4">
                    <div class="panel-card">
                        <div class="panel-header">
                            <h5>Quick Stats &mdash; Hajj</h5>
                        </div>
                        <div class="panel-body">
                            <div class="qs-row">
                                <div class="qs-icon" style="background:#FBF5E6;">✈️</div>
                                <div>
                                    <div class="qs-label">With Flight Charges</div>
                                    <div class="qs-value">{{ number_format($flightsThisMonth) }} this month</div>
                                </div>
                            </div>
                            <div class="qs-row">
                                <div class="qs-icon" style="background:#E8F5EE;">🏨</div>
                                <div>
                                    <div class="qs-label">With Hotel Charges</div>
                                    <div class="qs-value">{{ number_format($hotelsThisMonth) }} this month</div>
                                </div>
                            </div>
                            <div class="qs-row">
                                <div class="qs-icon" style="background:#EEF2FF;">📄</div>
                                <div>
                                    <div class="qs-label">With Visa Charges</div>
                                    <div class="qs-value">{{ number_format($visasApproved) }} total</div>
                                </div>
                            </div>
                            <div class="qs-row">
                                <div class="qs-icon" style="background:#FFF8E8;">👥</div>
                                <div>
                                    <div class="qs-label">Total Registered Hujjaj</div>
                                    <div class="qs-value">{{ number_format($totalRegistered) }} pilgrims</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>{{-- container-fluid --}}
    </div>{{-- content --}}
</div>{{-- content-page --}}

<script>
    document.addEventListener("DOMContentLoaded", function() {
        // 1. Packages by Category Chart (Doughnut)
        var optionsPackages = {
            series: [
                {{ (int)($packagesByCategory['economy'] ?? 0) }},
                {{ (int)($packagesByCategory['standard'] ?? 0) }},
                {{ (int)($packagesByCategory['premium'] ?? 0) }},
                {{ (int)($packagesByCategory['luxury'] ?? 0) }}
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
                fontFamily: 'Plus Jakarta Sans, sans-serif',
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
            series: [{{ (int)$verifiedCount }}, {{ (int)$remainingQuota }}],
            chart: {
                type: 'donut',
                height: 250
            },
            labels: ['Booked', 'Available'],
            colors: ['#67af5d', '#005087'],
            legend: {
                position: 'right',
                offsetY: 50,
                fontFamily: 'Plus Jakarta Sans, sans-serif',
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
            series: [{{ (int)$maleVerified }}, {{ (int)$femaleVerified }}],
            chart: {
                type: 'donut',
                height: 250
            },
            labels: ['Males', 'Females'],
            colors: ['#005087', '#67af5d'],
            legend: {
                position: 'right',
                offsetY: 50,
                fontFamily: 'Plus Jakarta Sans, sans-serif',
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
                                    return '{{ $maleVerified + $femaleVerified }}'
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
            series: [{{ (int)$pakistaniCount }}, {{ (int)$overseasCount }}],
            chart: {
                type: 'donut',
                height: 250
            },
            labels: ['Pakistani', 'Overseas'],
            colors: ['#005087', '#67af5d'],
            legend: {
                position: 'right',
                offsetY: 50,
                fontFamily: 'Plus Jakarta Sans, sans-serif',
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

        // 5. Payments Trend (PKR) Chart (Area)
        var optionsPayments = {
            series: [{
                name: 'Payments',
                data: @json($paymentTrendData)
            }],
            chart: {
                type: 'area',
                height: 280,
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
                        fontFamily: 'Plus Jakarta Sans, sans-serif'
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
                        fontFamily: 'Plus Jakarta Sans, sans-serif'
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

        // 6. Members Count Trend Chart (Area)
        var optionsMembers = {
            series: [{
                name: 'Members',
                data: @json($memberTrendData)
            }],
            chart: {
                type: 'area',
                height: 280,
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
                        fontFamily: 'Plus Jakarta Sans, sans-serif'
                    }
                }
            },
            yaxis: {
                labels: {
                    style: {
                        fontFamily: 'Plus Jakarta Sans, sans-serif'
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

        // 7. Monthly Bar Chart
        new ApexCharts(document.querySelector("#bookings-chart"), {
            series: [{
                name: 'Hajj Bookings',
                data: {!! json_encode($monthlyData) !!}
            }],
            chart: {
                type: 'bar',
                height: 280,
                toolbar: {
                    show: false
                },
                fontFamily: 'Plus Jakarta Sans, sans-serif'
            },
            plotOptions: {
                bar: {
                    borderRadius: 6,
                    columnWidth: '48%'
                }
            },
            colors: ['#C9A84C'],
            fill: {
                type: 'gradient',
                gradient: {
                    shade: 'light',
                    type: 'vertical',
                    gradientToColors: ['#F0D080'],
                    stops: [0, 100]
                }
            },
            dataLabels: {
                enabled: false
            },
            xaxis: {
                categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: {
                    style: {
                        colors: '#9CA3AF',
                        fontSize: '11px'
                    }
                }
            },
            yaxis: {
                labels: {
                    style: {
                        colors: '#9CA3AF',
                        fontSize: '11px'
                    }
                }
            },
            grid: {
                borderColor: '#F4F0E8',
                strokeDashArray: 4
            }
        }).render();

        // 8. Company Quota Interactive Dropdown Script
        const companyQuotas = {!! json_encode($companyQuotas ?? []) !!};
        const selectEl = document.getElementById('companyQuotaSelect');

        function updateCompanyQuotaView(companyId) {
            const cq = companyQuotas.find(c => c.id == companyId);
            if (!cq) return;

            document.getElementById('cqTotalQuota').textContent = cq.total_quota;
            document.getElementById('cqUsedPax').textContent = cq.used_pax;
            document.getElementById('cqUsedBookings').textContent = cq.used_bookings + (cq.used_bookings === 1 ? ' Booking' : ' Bookings');

            document.getElementById('cTotalAmount').textContent = 'PKR ' + Number(cq.total_amount || 0).toLocaleString('en-US');
            document.getElementById('cReceivedAmount').textContent = 'PKR ' + Number(cq.total_received || 0).toLocaleString('en-US');
            document.getElementById('cBalanceAmount').textContent = 'PKR ' + Number(cq.balance || 0).toLocaleString('en-US');

            document.getElementById('cqRemainingQuota').textContent = cq.remaining_quota;
            document.getElementById('cqUsageText').textContent = cq.usage_percentage + '% Used (' + cq.used_pax + ' / ' + cq.total_quota + ' Pax)';

            const bar = document.getElementById('cqProgressBar');
            if (bar) {
                bar.style.width = cq.usage_percentage + '%';
                bar.className = 'progress-bar progress-bar-striped progress-bar-animated ';
                if (cq.usage_percentage >= 90) {
                    bar.className += 'bg-danger';
                } else if (cq.usage_percentage >= 60) {
                    bar.className += 'bg-warning';
                } else {
                    bar.className += 'bg-success';
                }
            }
        }

        if (selectEl) {
            selectEl.addEventListener('change', function () {
                updateCompanyQuotaView(this.value);
            });
            if (selectEl.value) {
                updateCompanyQuotaView(selectEl.value);
            }
        }
    });
</script>
@endsection
