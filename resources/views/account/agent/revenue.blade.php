@extends('account.layout.master')
@section('main_section')

    <div class="row">
        <div class="col-12">
            <div class="card mb-4" style="background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); border-radius: 12px; border: 1px solid rgba(224, 224, 224, 0.5); box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <h3 class="card-title fs-4 fw-bold text-dark mb-1">
                                <i class="bx bx-bar-chart-alt-2 text-primary me-2"></i>Revenue Management
                            </h3>
                            <p class="text-muted mb-0">Track HGO Quotas, Expected & Received Revenue, Munazzam Expenses, and Net Profits.</p>
                        </div>
                        
                        <div class="d-flex align-items-center flex-wrap mt-3 mt-md-0">
                            <!-- Season Filter Form -->
                            <form action="{{ route('account.revenue.management') }}" method="GET" class="d-flex align-items-center me-3 mb-2 mb-sm-0">
                                <label for="hajj_season_id" class="me-2 fw-semibold text-secondary mb-0">Season:</label>
                                <select name="hajj_season_id" id="hajj_season_id" class="form-select form-select-sm" style="width: 160px; border-radius: 6px;" onchange="this.form.submit()">
                                    <option value="">Active Season</option>
                                    @foreach($seasons as $season)
                                        <option value="{{ $season->id }}" {{ $selectedSeasonId == $season->id ? 'selected' : '' }}>
                                            {{ $season->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Statistics Cards -->
    <div class="row">
        <!-- Expected Revenue Card -->
        <div class="col-md-4 col-xl-2-4 mb-4">
            <div class="card h-100 border-0" style="background: linear-gradient(135deg, #4f46e5, #3b82f6); border-radius: 12px; transition: transform 0.2s; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='none'">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-semibold text-white-50 fs-7">Total Expected Revenue</span>
                        <div class="bg-white bg-opacity-20 p-2 rounded-circle">
                            <i class="bx bx-money fs-4 text-white"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold text-white mb-1">PKR {{ number_format($totalExpectedRevenue, 2) }}</h3>
                    <p class="text-white-50 mb-0 fs-8">From HGO Quotas (PKR 2,000/Haji)</p>
                </div>
            </div>
        </div>

        <!-- Received Revenue Card -->
        <div class="col-md-4 col-xl-2-4 mb-4">
            <div class="card h-100 border-0" style="background: linear-gradient(135deg, #10b981, #059669); border-radius: 12px; transition: transform 0.2s; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='none'">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-semibold text-white-50 fs-7">Total Received Revenue</span>
                        <div class="bg-white bg-opacity-20 p-2 rounded-circle">
                            <i class="bx bx-trending-up fs-4 text-white"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold text-white mb-1">PKR {{ number_format($totalReceivedRevenue, 2) }}</h3>
                    @php
                        $receivedPercentage = $totalExpectedRevenue > 0 ? ($totalReceivedRevenue / $totalExpectedRevenue) * 100 : 0;
                    @endphp
                    <p class="text-white-50 mb-0 fs-8">{{ round($receivedPercentage, 1) }}% of expected revenue collected</p>
                </div>
            </div>
        </div>

        <!-- Munazzam Expenses Card -->
        <div class="col-md-4 col-xl-2-4 mb-4">
            <div class="card h-100 border-0" style="background: linear-gradient(135deg, #ef4444, #dc2626); border-radius: 12px; transition: transform 0.2s; box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='none'">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-semibold text-white-50 fs-7">Munazzam Expenses</span>
                        <div class="bg-white bg-opacity-20 p-2 rounded-circle">
                            <i class="bx bx-wallet-alt fs-4 text-white"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold text-white mb-1">PKR {{ number_format($totalExpenses, 2) }}</h3>
                    <p class="text-white-50 mb-0 fs-8">Total operational expenses incurred</p>
                </div>
            </div>
        </div>

        <!-- Net Expected Profit Card -->
        <div class="col-md-6 col-xl-2-4 mb-4">
            <div class="card h-100 border-0" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); border-radius: 12px; transition: transform 0.2s; box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3);" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='none'">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-semibold text-white-50 fs-7">Net Profit (Expected)</span>
                        <div class="bg-white bg-opacity-20 p-2 rounded-circle">
                            <i class="bx bx-pie-chart-alt fs-4 text-white"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold text-white mb-1">PKR {{ number_format($expectedProfit, 2) }}</h3>
                    <p class="text-white-50 mb-0 fs-8">Expected revenue minus expenses</p>
                </div>
            </div>
        </div>

        <!-- Net Received Profit Card -->
        <div class="col-md-6 col-xl-2-4 mb-4">
            <div class="card h-100 border-0" style="background: linear-gradient(135deg, #f59e0b, #d97706); border-radius: 12px; transition: transform 0.2s; box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='none'">
                <div class="card-body text-white">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-semibold text-white-50 fs-7">Net Profit (Received)</span>
                        <div class="bg-white bg-opacity-20 p-2 rounded-circle">
                            <i class="bx bx-check-shield fs-4 text-white"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold text-white mb-1">PKR {{ number_format($receivedProfit, 2) }}</h3>
                    <p class="text-white-50 mb-0 fs-8">Profit from cash already collected</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Details Table -->
    <div class="row">
        <!-- HGO Quota & Revenue Details -->
        <div class="col-xl-8 mb-4">
            <div class="card h-100" style="border-radius: 12px; border: 1px solid rgba(224, 224, 224, 0.5); box-shadow: 0 4px 20px rgba(0,0,0,0.02);">
                <div class="card-body">
                    <h5 class="card-title fw-bold text-dark mb-4">HGO Quotas & Revenue Breakdown</h5>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>HGO Name</th>
                                    <th class="text-center">Quota</th>
                                    <th class="text-center">Hajis</th>
                                    <th class="text-end">Expected (PKR)</th>
                                    <th class="text-end">Received (PKR)</th>
                                    <th class="text-end">Remaining (PKR)</th>
                                    <th class="text-center" style="width: 15%;">Progress</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($agents as $agent)
                                    <tr>
                                        <td>
                                            <span class="fw-semibold text-dark">{{ $agent->name }}</span>
                                            <br><small class="text-muted">{{ $agent->email }}</small>
                                        </td>
                                        <td class="text-center fw-semibold text-secondary">{{ $agent->quota }}</td>
                                        <td class="text-center fw-semibold text-secondary">{{ $agent->hajis }}</td>
                                        <td class="text-end fw-semibold text-primary">{{ number_format($agent->expected_revenue, 2) }}</td>
                                        <td class="text-end fw-semibold text-success">{{ number_format($agent->received_revenue, 2) }}</td>
                                        <td class="text-end">
                                            @if($agent->remaining_revenue > 0)
                                                <span class="fw-semibold text-danger">{{ number_format($agent->remaining_revenue, 2) }}</span>
                                            @else
                                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Fully Paid</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php
                                                $pct = $agent->expected_revenue > 0 ? min(100, ($agent->received_revenue / $agent->expected_revenue) * 100) : 0;
                                                $barClass = $pct >= 100 ? 'bg-success' : ($pct >= 50 ? 'bg-primary' : 'bg-warning');
                                            @endphp
                                            <div class="d-flex align-items-center">
                                                <div class="progress flex-grow-1" style="height: 6px;">
                                                    <div class="progress-bar {{ $barClass }}" role="progressbar" style="width: {{ $pct }}%;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                                <span class="ms-2 fs-8 fw-semibold text-secondary">{{ round($pct) }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">No HGO data found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Expense Head Breakdown -->
        <div class="col-xl-4 mb-4">
            <div class="card h-100" style="border-radius: 12px; border: 1px solid rgba(224, 224, 224, 0.5); box-shadow: 0 4px 20px rgba(0,0,0,0.02);">
                <div class="card-body">
                    <h5 class="card-title fw-bold text-dark mb-4">Expense Head Breakdown</h5>
                    
                    <div class="list-group list-group-flush mb-0">
                        @forelse($expensesGrouped as $expenseGroup)
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0 py-3 border-bottom border-light">
                                <div>
                                    <h6 class="fw-semibold text-dark mb-0">{{ $expenseGroup->expense_type }}</h6>
                                </div>
                                <span class="fw-bold text-danger">PKR {{ number_format($expenseGroup->total, 2) }}</span>
                            </div>
                        @empty
                            <div class="text-center py-5">
                                <i class="bx bx-check-circle fs-1 text-success mb-2"></i>
                                <p class="text-muted mb-0">No expenses recorded for this season.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom CSS styles for layout -->
    <style>
        .fs-7 { font-size: 0.85rem; }
        .fs-8 { font-size: 0.75rem; }
        .col-xl-2-4 {
            flex: 0 0 100%;
            max-width: 100%;
        }
        @media (min-width: 768px) {
            .col-xl-2-4 {
                flex: 0 0 50%;
                max-width: 50%;
            }
        }
        @media (min-width: 1200px) {
            .col-xl-2-4 {
                flex: 0 0 20%;
                max-width: 20%;
            }
        }
    </style>

@endsection
