@extends('layout.master')

@section('content')
    <link href="{{ asset('assets/al_hayyu/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <style>
        /* Styling for the custom dashboard layout */
        .dashboard-container {
            font-family: 'Plus Jakarta Sans', 'DM Sans', sans-serif;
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

        .badge-inactive {
            background-color: rgba(220, 53, 69, 0.15);
            color: #dc3545;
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

    <div class="content-page">
        <div class="content">
            <div class="container-fluid dashboard-container py-3">
                <!-- Header Section -->
                <div class="row mb-3 mt-1 align-items-center">
                    <div class="col-md-8 col-12">
                        @if ($roleId == 1)
                            <h2 class="text-teal fw-bold mb-1">AL-HAYYU MUNAZZAM SYSTEM</h2>
                            <div class="text-muted small">
                                Admin Panel Overview &nbsp;•&nbsp;
                                Total Active HGOs: <span class="fw-semibold">{{ $totalActiveHgos }}</span>
                            </div>
                        @else
                            @php
                                $hgoDisplayName = $accountUser->name ?? ($authCompany->company_name ?? ($user->name ?? 'Company Portal'));
                                $hgoRegNo = $accountUser->account_no ?? ($authCompany->company_code ?? 'N/A');
                            @endphp
                            <h2 class="text-teal fw-bold mb-1">{{ $hgoDisplayName }}</h2>
                            <div class="text-muted small">
                                Registration No: <span class="fw-semibold">{{ $hgoRegNo }}</span> &nbsp;•&nbsp;
                                Account Owner: <span class="fw-semibold">{{ $hgoDisplayName }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="col-md-4 col-12 mt-2 mt-md-0 text-md-end d-flex justify-content-md-end align-items-center gap-2">
                        <span class="badge rounded-pill px-3 py-2"
                            style="background:#FBF5E6;color:#C9A84C;border:1px solid #E0C97A;font-size:12px;font-weight:600;">
                            <i class="mdi mdi-calendar-month me-1"></i> {{ date('d M') }} {{ $year }}
                        </span>
                        <a href="{{ Auth::guard('account')->check() ? route('account.home') : route('account.login') }}"
                            class="btn text-white fw-bold px-3 py-2 rounded-pill shadow-sm"
                            style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                            <i class="mdi mdi-calculator-variant-outline" style="font-size: 16px;"></i> Accounts Panel
                        </a>
                    </div>
                </div>

                <!-- Filters Section -->
                <form method="GET" action="{{ route('dashboard') }}">
                    <div class="card mb-4 shadow-sm border-0">
                        <div class="card-body p-3">
                            <div class="row align-items-end g-2">
                                <div class="col-md-4">
                                    <label class="form-label text-teal fw-semibold mb-1"><i class="far fa-calendar-alt me-1"></i>
                                        From Date</label>
                                    <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-teal fw-semibold mb-1"><i class="far fa-calendar-alt me-1"></i> To
                                        Date</label>
                                    <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
                                </div>
                                <div class="col-md-4 d-flex justify-content-md-end gap-2">
                                    <a href="{{ route('dashboard') }}" class="btn btn-reset-filters d-flex align-items-center gap-1">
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
                                    @if ($roleId == 1)
                                        <h5 class="fw-bold mb-1 text-teal">All Munazzam Organisations Summary</h5>
                                        <p class="text-muted mb-1 small">Total HGOs Registered</p>
                                        <span class="badge bg-white text-teal border border-teal-light px-2 py-1">{{ $totalActiveHgos }} Active</span>
                                    @else
                                        <h5 class="fw-bold mb-1 text-teal">{{ $hgoDisplayName }}</h5>
                                        <p class="text-muted mb-1 small">Munazzam Organisation</p>
                                        <span class="badge bg-white text-teal border border-teal-light px-2 py-1">{{ $hgoRegNo }}</span>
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
                        <div class="card shadow-sm border-0 text-white rounded-3 p-2"
                            style="background: linear-gradient(135deg, #005187 0%, #00365cce 100%);">
                            <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-3">
                                    <div>
                                        <span class="text-white small fw-semibold text-uppercase d-block">
                                            @if ($roleId == 1)
                                                Total Mora 5% Guarantee (All HGOs & All Clients)
                                            @else
                                                Mora 5% Guarantee Sub-Total (All My Clients)
                                            @endif
                                        </span>
                                        <h3 class="fw-bold text-white mb-0">PKR {{ number_format($totalMoraGuarantee, 2) }}</h3>
                                        <small class="text-white">Calculated as 5% of package amount for clients</small>
                                    </div>
                                </div>
                                @if (Route::has('account.mora-guarantee-report.index'))
                                    <div class="mt-2 mt-md-0">
                                        <a href="{{ route('account.mora-guarantee-report.index') }}"
                                            class="btn btn-light btn-sm text-teal fw-semibold shadow-sm">
                                            <i class="fas fa-file-invoice me-1"></i> View Mora Guarantee Report
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Plan Clients Count Summary Cards -->
                <div class="row mb-3">
                    <!-- Full Payment -->
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <a href="{{ Route::has('account.payment-plan-transactions.index') ? route('account.payment-plan-transactions.index', array_filter(['payment_plan' => 'full_payment', 'from_date' => request('from_date'), 'to_date' => request('to_date')])) : '#' }}"
                            class="text-decoration-none text-dark d-block h-100">
                            <div class="card shadow-sm border-0 h-100"
                                style="border-left: 4px solid #198754 !important; cursor: pointer;">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1">Full Payment</span>
                                            <h3 class="fw-bold text-success mb-0">
                                                {{ number_format($paymentPlanCounts['full_payment'] ?? 0) }}</h3>
                                            <small class="text-muted">Total Transactions <i
                                                    class="fas fa-arrow-right ms-1 text-success small"></i></small>
                                        </div>
                                        <div class="bg-success bg-opacity-10 p-3 rounded-circle text-success">
                                            <i class="fas fa-check-double fa-lg"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- 1st Half Payment -->
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <a href="{{ Route::has('account.payment-plan-transactions.index') ? route('account.payment-plan-transactions.index', array_filter(['payment_plan' => 'first_half_payment', 'from_date' => request('from_date'), 'to_date' => request('to_date')])) : '#' }}"
                            class="text-decoration-none text-dark d-block h-100">
                            <div class="card shadow-sm border-0 h-100"
                                style="border-left: 4px solid #0dcaf0 !important; cursor: pointer;">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1">1st Half Payment</span>
                                            <h3 class="fw-bold text-info mb-0">
                                                {{ number_format($paymentPlanCounts['first_half_payment'] ?? 0) }}</h3>
                                            <small class="text-muted">Total Transactions <i
                                                    class="fas fa-arrow-right ms-1 text-info small"></i></small>
                                        </div>
                                        <div class="bg-info bg-opacity-10 p-3 rounded-circle text-info">
                                            <i class="fas fa-adjust fa-lg"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- 2nd Half Payment -->
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <a href="{{ Route::has('account.payment-plan-transactions.index') ? route('account.payment-plan-transactions.index', array_filter(['payment_plan' => 'second_half_payment', 'from_date' => request('from_date'), 'to_date' => request('to_date')])) : '#' }}"
                            class="text-decoration-none text-dark d-block h-100">
                            <div class="card shadow-sm border-0 h-100"
                                style="border-left: 4px solid #20c997 !important; cursor: pointer;">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1">2nd Half Payment</span>
                                            <h3 class="fw-bold mb-0" style="color: #20c997 !important;">
                                                {{ number_format($paymentPlanCounts['second_half_payment'] ?? 0) }}</h3>
                                            <small class="text-muted">Total Transactions <i class="fas fa-arrow-right ms-1 small"
                                                    style="color: #20c997;"></i></small>
                                        </div>
                                        <div class="p-3 rounded-circle"
                                            style="background-color: rgba(32, 201, 151, 0.1); color: #20c997;">
                                            <i class="fas fa-pie-chart fa-lg"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- 1st Installment -->
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <a href="{{ Route::has('account.payment-plan-transactions.index') ? route('account.payment-plan-transactions.index', array_filter(['payment_plan' => 'first_installment', 'from_date' => request('from_date'), 'to_date' => request('to_date')])) : '#' }}"
                            class="text-decoration-none text-dark d-block h-100">
                            <div class="card shadow-sm border-0 h-100"
                                style="border-left: 4px solid #0d6efd !important; cursor: pointer;">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1">1st Installment</span>
                                            <h3 class="fw-bold text-primary mb-0">
                                                {{ number_format($paymentPlanCounts['first_installment'] ?? 0) }}</h3>
                                            <small class="text-muted">Total Transactions <i
                                                    class="fas fa-arrow-right ms-1 text-primary small"></i></small>
                                        </div>
                                        <div class="bg-primary bg-opacity-10 p-3 rounded-circle text-primary">
                                            <i class="fas fa-file-invoice-dollar fa-lg"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- 2nd Installment -->
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <a href="{{ Route::has('account.payment-plan-transactions.index') ? route('account.payment-plan-transactions.index', array_filter(['payment_plan' => 'second_installment', 'from_date' => request('from_date'), 'to_date' => request('to_date')])) : '#' }}"
                            class="text-decoration-none text-dark d-block h-100">
                            <div class="card shadow-sm border-0 h-100"
                                style="border-left: 4px solid #fd7e14 !important; cursor: pointer;">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1">2nd Installment</span>
                                            <h3 class="fw-bold text-warning mb-0" style="color: #fd7e14 !important;">
                                                {{ number_format($paymentPlanCounts['second_installment'] ?? 0) }}</h3>
                                            <small class="text-muted">Total Transactions <i class="fas fa-arrow-right ms-1 small"
                                                    style="color: #fd7e14;"></i></small>
                                        </div>
                                        <div class="p-3 rounded-circle"
                                            style="background-color: rgba(253, 126, 20, 0.1); color: #fd7e14;">
                                            <i class="fas fa-calendar-check fa-lg"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>

                    <!-- 3rd Installment -->
                    <div class="col-xl-2 col-md-4 col-sm-6 mb-3">
                        <a href="{{ Route::has('account.payment-plan-transactions.index') ? route('account.payment-plan-transactions.index', array_filter(['payment_plan' => 'third_installment', 'from_date' => request('from_date'), 'to_date' => request('to_date')])) : '#' }}"
                            class="text-decoration-none text-dark d-block h-100">
                            <div class="card shadow-sm border-0 h-100"
                                style="border-left: 4px solid #6f42c1 !important; cursor: pointer;">
                                <div class="card-body p-3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div>
                                            <span class="text-muted small fw-semibold text-uppercase d-block mb-1">3rd Installment</span>
                                            <h3 class="fw-bold mb-0" style="color: #6f42c1 !important;">
                                                {{ number_format($paymentPlanCounts['third_installment'] ?? 0) }}</h3>
                                            <small class="text-muted">Total Transactions <i class="fas fa-arrow-right ms-1 small"
                                                    style="color: #6f42c1;"></i></small>
                                        </div>
                                        <div class="p-3 rounded-circle"
                                            style="background-color: rgba(111, 66, 193, 0.1); color: #6f42c1;">
                                            <i class="fas fa-coins fa-lg"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Refunded Transactions & Extra Facilities Summary Cards -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <a href="{{ Route::has('account.payment-plan-transactions.index') ? route('account.payment-plan-transactions.index', array_filter(['payment_plan' => 'refunded', 'from_date' => request('from_date'), 'to_date' => request('to_date')])) : '#' }}"
                            class="text-decoration-none text-dark d-block h-100">
                            <div class="card shadow-sm border-0 h-100"
                                style="border-left: 5px solid #dc3545 !important; cursor: pointer;">
                                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                                    <div>
                                        <span class="text-muted small fw-semibold text-uppercase d-block mb-1">
                                            <i class="fas fa-undo text-danger me-1"></i> Refunded Clients
                                        </span>
                                        <h3 class="fw-bold text-danger mb-0">
                                            {{ number_format($paymentPlanCounts['refunded'] ?? 0) }}</h3>
                                        <small class="text-muted">Total Refunded Clients <i
                                                class="fas fa-arrow-right ms-1 text-danger small"></i></small>
                                    </div>
                                    <div class="bg-danger bg-opacity-10 p-3 rounded-circle text-danger">
                                        <i class="fas fa-undo fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>

                    <div class="col-md-6">
                        <a href="{{ Route::has('account.clients.index') ? route('account.clients.index', array_filter(['has_facility' => 1, 'from_date' => request('from_date'), 'to_date' => request('to_date')])) : '#' }}"
                            class="text-decoration-none text-dark d-block h-100" title="View Clients with Extra Facilities">
                            <div class="card shadow-sm border-0 h-100"
                                style="border-left: 5px solid #005187 !important; cursor: pointer;">
                                <div class="card-body p-3 d-flex align-items-center justify-content-between">
                                    <div>
                                        <span class="text-muted small fw-semibold text-uppercase d-block mb-1">
                                            <i class="fas fa-plus-circle text-teal me-1"></i> Extra Facilities
                                        </span>
                                        <div class="d-flex align-items-baseline gap-2">
                                            <h3 class="fw-bold mb-0 text-teal">
                                                {{ number_format($additionalFacilitiesCount ?? 0) }}</h3>
                                        </div>
                                        <small class="text-muted">Assigned Client Facilities <i
                                                class="fas fa-arrow-right ms-1 text-teal small"></i></small>
                                    </div>
                                    <div class="p-3 rounded-circle"
                                        style="background-color: rgba(0, 81, 135, 0.1); color: #005187;">
                                        <i class="fas fa-plus fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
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
                                    <div class="progress-bar progress-bar-teal" role="progressbar" style="width: 100%;"
                                        aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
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
                                            <h3 class="fw-bold mb-0">{{ number_format($activePackages) }}</h3>
                                        </div>
                                    </div>
                                    <span class="dashboard-badge badge-verified">Utilized</span>
                                </div>
                                <div class="progress mb-1" style="height: 6px;">
                                    @php
                                        $utilizedPercentage = $totalQuota > 0 ? ($activePackages / $totalQuota) * 100 : 0;
                                    @endphp
                                    <div class="progress-bar progress-bar-light-teal" role="progressbar"
                                        style="width: {{ $utilizedPercentage }}%;" aria-valuenow="{{ $utilizedPercentage }}"
                                        aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <div class="d-flex justify-content-between text-muted small">
                                    <span>Bookings Utilization</span>
                                    <span>{{ round($utilizedPercentage, 2) }}%</span>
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
                                    <div class="progress-bar progress-bar-green" role="progressbar"
                                        style="width: {{ $remainingPercentage }}%;" aria-valuenow="{{ $remainingPercentage }}"
                                        aria-valuemin="0" aria-valuemax="100"></div>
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
                                @if ($roleId == 1)
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                        <div>
                                            <h5 class="fw-bold text-teal mb-1">Munazzam Organizers Summary & Quota Utilization</h5>
                                            <p class="text-muted small mb-0">Detailed breakdown of allotted quota, package creation, and booking requests per Munazzam.</p>
                                        </div>
                                        <div>
                                            <a href="{{ route('dashboard.organizers.pdf', request()->query()) }}"
                                                class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1 shadow-sm px-3 py-2 fw-semibold"
                                                target="_blank" title="Download PDF Summary">
                                                <i class="fas fa-file-pdf me-1"></i> Download PDF
                                            </a>
                                        </div>
                                    </div>
                                @else
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                        <div>
                                            <h5 class="fw-bold text-teal mb-1">
                                                Munazzam Clients Summary & Quota Utilization
                                                @if (request('client_tab') === 'refunded')
                                                    <span class="badge bg-danger ms-2 fs-6"><i class="fas fa-undo me-1"></i> Refunded</span>
                                                @endif
                                            </h5>
                                            <p class="text-muted small mb-2">Detailed breakdown of your registered clients, package amounts, collections, and quota booking status.</p>
                                            <ul class="nav nav-pills mt-1">
                                                <li class="nav-item">
                                                    <a class="nav-link {{ request('client_tab', 'regular') !== 'refunded' ? 'active fw-bold' : '' }}"
                                                        href="{{ route('dashboard', array_merge(request()->except('client_tab'), ['client_tab' => 'regular'])) }}">
                                                        <i class="fas fa-user-check me-1"></i> Regular Clients
                                                        ({{ $regularClientsCount ?? 0 }})
                                                    </a>
                                                </li>
                                                <li class="nav-item">
                                                    <a class="nav-link {{ request('client_tab') === 'refunded' ? 'active fw-bold bg-danger text-white' : 'text-danger' }}"
                                                        href="{{ route('dashboard', array_merge(request()->except('client_tab'), ['client_tab' => 'refunded'])) }}">
                                                        <i class="fas fa-undo me-1"></i> Refunded Clients
                                                        ({{ $refundedClientsCount ?? 0 }})
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                        <div>
                                            <a href="{{ route('dashboard.clients.pdf', request()->query()) }}"
                                                class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1 shadow-sm px-3 py-2 fw-semibold"
                                                target="_blank" title="Download Clients PDF Summary">
                                                <i class="fas fa-file-pdf me-1"></i> Download PDF
                                            </a>
                                        </div>
                                    </div>
                                @endif
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    @if ($roleId == 1)
                                        <table class="table table-hover table-striped mb-0 align-middle">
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
                                                        <td>
                                                            @if ($org['verified_quota'] > 0 && Route::has('account.payment-plan-transactions.index'))
                                                                <a href="{{ route('account.payment-plan-transactions.index', array_filter(['agent_id' => $org['id'], 'from_date' => request('from_date'), 'to_date' => request('to_date')])) }}"
                                                                    class="fw-bold text-decoration-none text-primary"
                                                                    title="View HGO Client Transactions">
                                                                    {{ number_format($org['verified_quota']) }}
                                                                </a>
                                                            @else
                                                                <span>{{ number_format($org['verified_quota']) }}</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <div class="progress flex-grow-1" style="height: 6px; min-width: 50px;">
                                                                    <div class="progress-bar progress-bar-teal" role="progressbar"
                                                                        style="width: {{ $org['utilization_percentage'] }}%;"></div>
                                                                </div>
                                                                <span class="small">{{ $org['utilization_percentage'] }}%</span>
                                                            </div>
                                                        </td>
                                                        <td class="fw-semibold">PKR {{ number_format($org['total_payments']) }}</td>
                                                        <td class="fw-semibold text-primary">PKR {{ number_format($org['mora_guarantee'], 2) }}</td>
                                                        <td>PKR {{ number_format($org['onelink']) }}</td>
                                                        <td>PKR {{ number_format($org['card']) }}</td>
                                                        <td>PKR {{ number_format($org['manual']) }}</td>
                                                        <td>
                                                            <span class="dashboard-badge {{ ($org['status'] ?? 'Active') === 'Active' ? 'badge-active' : 'badge-inactive' }}">{{ $org['status'] ?? 'Active' }}</span>
                                                        </td>
                                                        <td>
                                                            @if (Route::has('account.agents.edit'))
                                                                <a href="{{ route('account.agents.edit', $org['id']) }}"
                                                                    class="btn btn-sm btn-outline-teal">View Profile</a>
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
                                            @if (count($organizersData) > 0)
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
                                                        <th style="background-color: #004f88; color: #ffffff;">
                                                            @if ($totVerifiedQuota > 0 && Route::has('account.payment-plan-transactions.index'))
                                                                <a href="{{ route('account.payment-plan-transactions.index', array_filter(['from_date' => request('from_date'), 'to_date' => request('to_date')])) }}"
                                                                    class="text-white text-decoration-underline"
                                                                    title="View All Client Transactions">
                                                                    {{ number_format($totVerifiedQuota) }}
                                                                </a>
                                                            @else
                                                                <span>{{ number_format($totVerifiedQuota) }}</span>
                                                            @endif
                                                        </th>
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
                                        <table class="table table-hover table-striped mb-0 align-middle">
                                            <thead class="table-teal">
                                                <tr>
                                                    <th>S.NO</th>
                                                    <th>CLIENT NAME</th>
                                                    <th>CNIC</th>
                                                    <th>APP NO</th>
                                                    <th>PASSPORT</th>
                                                    <th>PACKAGE (PKR)</th>
                                                    <th>ADDITIONAL FACILITIES</th>
                                                    <th>TOTAL PACKAGE AMOUNT (PKR)</th>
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
                                                    @php
                                                        $isClientRefunded = !empty($clientItem['is_refunded']) || ($clientItem['status'] ?? '') == 'Refunded';
                                                    @endphp
                                                    <tr class="{{ $isClientRefunded ? 'table-danger' : '' }}" @if ($isClientRefunded) style="background-color: #ffe5e5 !important;" @endif>
                                                        <td>{{ $loop->iteration }}</td>
                                                        <td class="fw-semibold">{{ $clientItem['name'] }}</td>
                                                        <td>{{ $clientItem['cnic'] }}</td>
                                                        <td>{{ $clientItem['application_no'] }}</td>
                                                        <td>{{ $clientItem['passport_no'] }}</td>
                                                        <td class="fw-semibold">PKR {{ number_format($clientItem['package_amount']) }}</td>
                                                        <td>
                                                            @if (!empty($clientItem['facility_title']))
                                                                <div class="d-flex flex-column">
                                                                    <span class="fw-bold text-dark fs-6">{{ number_format($clientItem['facility_amount'], 2) }}</span>
                                                                    <span class="text-muted small">{{ $clientItem['facility_title'] }}</span>
                                                                </div>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                        <td class="fw-bold text-dark">
                                                            PKR {{ number_format($clientItem['total_package_amount'] ?? $clientItem['package_amount'] + ($clientItem['facility_amount'] ?? 0), 2) }}
                                                        </td>
                                                        <td class="fw-semibold text-primary">PKR {{ number_format($clientItem['mora_guarantee'], 2) }}</td>
                                                        <td class="fw-semibold text-success">PKR {{ number_format($clientItem['total_paid']) }}</td>
                                                        <td class="fw-semibold {{ $clientItem['balance'] <= 0 ? 'text-success' : 'text-danger' }}">
                                                            PKR {{ number_format($clientItem['balance']) }}
                                                        </td>
                                                        <td>PKR {{ number_format($clientItem['onelink']) }}</td>
                                                        <td>PKR {{ number_format($clientItem['card']) }}</td>
                                                        <td>PKR {{ number_format($clientItem['manual']) }}</td>
                                                        <td>
                                                            @if (!empty($clientItem['is_refunded']) || $clientItem['status'] == 'Refunded')
                                                                <span class="dashboard-badge bg-danger text-white"><i class="fas fa-undo me-1"></i> Refunded</span>
                                                            @elseif($clientItem['status'] == 'Verified')
                                                                <span class="dashboard-badge badge-verified"><i class="fas fa-check-circle me-1"></i> Verified</span>
                                                            @elseif($clientItem['status'] == 'Partially Paid')
                                                                <span class="dashboard-badge badge-allocated"><i class="fas fa-clock me-1"></i> Partial</span>
                                                            @else
                                                                <span class="dashboard-badge bg-secondary text-white"><i class="fas fa-hourglass-start me-1"></i> Pending</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <div class="d-flex gap-1">
                                                                @if (Route::has('account.client-report.detail'))
                                                                    <a href="{{ route('account.client-report.detail', $clientItem['id']) }}"
                                                                        class="btn btn-sm btn-outline-teal" title="View Detail">
                                                                        <i class="fas fa-eye"></i> Detail
                                                                    </a>
                                                                @endif
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="16" class="text-center text-muted py-4">
                                                            <i class="fas fa-users-slash me-2"></i> No clients found for this Munazzam.
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                            @if (count($clientsData) > 0)
                                                @php
                                                    $totClientPackage = collect($clientsData)->sum('package_amount');
                                                    $totClientFacility = collect($clientsData)->sum('facility_amount');
                                                    $totClientTotalPackage = collect($clientsData)->sum(function ($c) {
                                                        return $c['total_package_amount'] ?? ($c['package_amount'] + ($c['facility_amount'] ?? 0));
                                                    });
                                                    $totClientMora = collect($clientsData)->sum('mora_guarantee');
                                                    $totClientPaid = collect($clientsData)->sum('total_paid');
                                                    $totClientBalance = collect($clientsData)->sum('balance');
                                                    $totClientOnelink = collect($clientsData)->sum('onelink');
                                                    $totClientCard = collect($clientsData)->sum('card');
                                                    $totClientManual = collect($clientsData)->sum('manual');
                                                @endphp
                                                <tfoot class="table-total-row">
                                                    <tr class="fw-bold align-middle" style="background-color: #004f88; color: #ffffff;">
                                                        <th colspan="5" class="text-end fw-bold" style="background-color: #004f88; color: #ffffff;">TOTAL:</th>
                                                        <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totClientPackage) }}</th>
                                                        <th style="background-color: #004f88; color: #ffffff;">
                                                            @if ($totClientFacility > 0)
                                                                {{ number_format($totClientFacility, 2) }}
                                                            @else
                                                                -
                                                            @endif
                                                        </th>
                                                        <th style="background-color: #004f88; color: #ffffff;">PKR {{ number_format($totClientTotalPackage, 2) }}</th>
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
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            if (typeof ApexCharts === 'undefined') {
                return;
            }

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
                dataLabels: { enabled: false },
                plotOptions: {
                    pie: {
                        donut: {
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: 'Total Packages',
                                    formatter: function(w) {
                                        return '{{ array_sum($packagesByCategory) }}';
                                    }
                                }
                            }
                        }
                    }
                },
                responsive: [{
                    breakpoint: 480,
                    options: {
                        legend: { position: 'bottom' }
                    }
                }]
            };
            new ApexCharts(document.querySelector("#chart-packages"), optionsPackages).render();

            // 2. Quota Seat Availability Chart (Doughnut)
            var optionsQuota = {
                series: [{{ $activePackages }}, {{ $remainingQuota }}],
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
                dataLabels: { enabled: false },
                plotOptions: {
                    pie: {
                        donut: {
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: 'Total Quota',
                                    formatter: function(w) {
                                        return '{{ number_format($totalQuota) }}';
                                    }
                                }
                            }
                        }
                    }
                }
            };
            new ApexCharts(document.querySelector("#chart-quota"), optionsQuota).render();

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
                dataLabels: { enabled: false },
                plotOptions: {
                    pie: {
                        donut: {
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: 'Total Applicants',
                                    formatter: function(w) {
                                        return '{{ $maleVerified + $femaleVerified }}';
                                    }
                                }
                            }
                        }
                    }
                }
            };
            new ApexCharts(document.querySelector("#chart-gender"), optionsGender).render();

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
                dataLabels: { enabled: false },
                plotOptions: {
                    pie: {
                        donut: {
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: 'Total Applicants',
                                    formatter: function(w) {
                                        return '{{ $pakistaniCount + $overseasCount }}';
                                    }
                                }
                            }
                        }
                    }
                }
            };
            new ApexCharts(document.querySelector("#chart-nationality"), optionsNationality).render();

            // 5. Payments Trend (PKR) Chart (Area)
            var optionsPayments = {
                series: [{
                    name: 'Payments',
                    data: @json($paymentTrendData)
                }],
                chart: {
                    type: 'area',
                    height: 300,
                    toolbar: { show: false }
                },
                colors: ['#005087'],
                dataLabels: { enabled: false },
                stroke: { curve: 'smooth', width: 2 },
                xaxis: {
                    categories: @json($dates),
                    labels: { style: { fontFamily: 'Plus Jakarta Sans' } }
                },
                yaxis: {
                    labels: {
                        formatter: function(value) {
                            if (value >= 1000000) return (value / 1000000).toFixed(1) + 'M';
                            if (value >= 1000) return (value / 1000).toFixed(0) + 'k';
                            return value;
                        },
                        style: { fontFamily: 'Plus Jakarta Sans' }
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
            new ApexCharts(document.querySelector("#chart-payments-trend"), optionsPayments).render();

            // 6. Members Count Trend Chart (Area)
            var optionsMembers = {
                series: [{
                    name: 'Members',
                    data: @json($memberTrendData)
                }],
                chart: {
                    type: 'area',
                    height: 300,
                    toolbar: { show: false }
                },
                colors: ['#67af5d'],
                dataLabels: { enabled: false },
                stroke: { curve: 'smooth', width: 2 },
                xaxis: {
                    categories: @json($dates),
                    labels: { style: { fontFamily: 'Plus Jakarta Sans' } }
                },
                yaxis: {
                    labels: { style: { fontFamily: 'Plus Jakarta Sans' } }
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
            new ApexCharts(document.querySelector("#chart-members-trend"), optionsMembers).render();
        });
    </script>
@endsection
