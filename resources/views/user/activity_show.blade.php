@extends('layout.master')

@php
    $isCompany = isCompanyUser();
    $pageTitle = $isCompany ? 'Company Activity Logs' : 'System User Activities & Audit Trail';
@endphp

@section('title', $pageTitle)
@section('header-title', $pageTitle)

@section('content')

    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <!-- Header Title & Context -->
                <div class="py-3 d-flex align-items-sm-center justify-content-between flex-sm-row flex-column">
                    <div class="flex-grow-1">
                        <h4 class="fs-20 fw-bold m-0 text-dark">
                            <i class="mdi mdi-history text-primary me-2"></i>{{ $pageTitle }}
                        </h4>
                        <p class="text-muted mb-0 fs-13">
                            @if($isCompany)
                                Complete real-time audit log of all actions, bookings, transactions, and changes within your company.
                            @else
                                Complete system-wide audit trail of all administrative and company user actions, creations, updates, and deletions.
                            @endif
                        </p>
                    </div>
                    <div class="mt-2 mt-sm-0">
                        @if($isCompany)
                            <span class="badge bg-success-subtle text-success fs-12 px-3 py-2 border border-success-subtle">
                                <i class="mdi mdi-office-building me-1"></i>{{ getAuthCompany()->company_name ?? (getAuthCompany()->name ?? 'Company Portal') }}
                            </span>
                        @else
                            <span class="badge bg-primary-subtle text-primary fs-12 px-3 py-2 border border-primary-subtle">
                                <i class="mdi mdi-shield-crown me-1"></i>Global Master Audit Log
                            </span>
                        @endif
                    </div>
                </div>

                <!-- 1. Live Metric Counters -->
                <div class="row g-3 mb-3">
                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card shadow-sm border-0 h-100 mb-0">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm rounded bg-primary-subtle text-primary d-flex align-items-center justify-content-center me-2">
                                        <i class="mdi mdi-chart-timeline-variant fs-20"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted text-uppercase fs-11 fw-semibold mb-1">Total Logs</h6>
                                        <h4 class="fs-18 fw-bold mb-0 text-dark">{{ number_format($totalActivities) }}</h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card shadow-sm border-0 h-100 mb-0">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm rounded bg-success-subtle text-success d-flex align-items-center justify-content-center me-2">
                                        <i class="mdi mdi-plus-circle-outline fs-20"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted text-uppercase fs-11 fw-semibold mb-1">Creations</h6>
                                        <h4 class="fs-18 fw-bold mb-0 text-success">{{ number_format($createCount) }}</h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card shadow-sm border-0 h-100 mb-0">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm rounded bg-info-subtle text-info d-flex align-items-center justify-content-center me-2">
                                        <i class="mdi mdi-pencil-circle-outline fs-20"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted text-uppercase fs-11 fw-semibold mb-1">Updates</h6>
                                        <h4 class="fs-18 fw-bold mb-0 text-info">{{ number_format($updateCount) }}</h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card shadow-sm border-0 h-100 mb-0">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm rounded bg-danger-subtle text-danger d-flex align-items-center justify-content-center me-2">
                                        <i class="mdi mdi-delete-clock-outline fs-20"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted text-uppercase fs-11 fw-semibold mb-1">Deletions</h6>
                                        <h4 class="fs-18 fw-bold mb-0 text-danger">{{ number_format($deleteCount) }}</h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card shadow-sm border-0 h-100 mb-0">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm rounded bg-warning-subtle text-warning d-flex align-items-center justify-content-center me-2">
                                        <i class="mdi mdi-login fs-20"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted text-uppercase fs-11 fw-semibold mb-1">Logins</h6>
                                        <h4 class="fs-18 fw-bold mb-0 text-warning">{{ number_format($loginCount) }}</h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-2 col-md-4 col-6">
                        <div class="card shadow-sm border-0 h-100 mb-0">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm rounded bg-secondary-subtle text-secondary d-flex align-items-center justify-content-center me-2">
                                        <i class="mdi mdi-filter-check-outline fs-20"></i>
                                    </div>
                                    <div>
                                        <h6 class="text-muted text-uppercase fs-11 fw-semibold mb-1">Filtered Results</h6>
                                        <h4 class="fs-18 fw-bold mb-0 text-dark">{{ number_format($userActivities->count()) }}</h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Multi-Criteria Filter Card -->
                <div class="card shadow-sm border-0 mb-3">
                    <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fs-13 fw-bold text-dark">
                            <i class="mdi mdi-filter-variant me-1"></i>Filter Activities & Search Records
                        </h6>
                        @if(request()->anyFilled(['search', 'entity_type', 'activity_type', 'company_id', 'date_from', 'date_to']))
                            <a href="{{ route('user_activity.index') }}" class="btn btn-sm btn-outline-danger py-0 px-2 fs-12">
                                <i class="mdi mdi-close-circle-outline me-1"></i>Clear Filters
                            </a>
                        @endif
                    </div>
                    <div class="card-body p-3">
                        <form method="GET" action="{{ route('user_activity.index') }}" class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold text-muted mb-1">Search Keywords</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white"><i class="mdi mdi-magnify"></i></span>
                                    <input type="text" name="search" class="form-control" placeholder="User, Details, IP, Action..." value="{{ request('search') }}">
                                </div>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fs-12 fw-semibold text-muted mb-1">Module / Entity</label>
                                <select name="entity_type" class="form-select form-select-sm">
                                    <option value="all">All Modules</option>
                                    @foreach($modules as $mod)
                                        <option value="{{ $mod }}" {{ request('entity_type') == $mod ? 'selected' : '' }}>
                                            {{ $mod }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fs-12 fw-semibold text-muted mb-1">Action Type</label>
                                <select name="activity_type" class="form-select form-select-sm">
                                    <option value="all">All Actions</option>
                                    @foreach($activityTypes as $type)
                                        <option value="{{ $type }}" {{ request('activity_type') == $type ? 'selected' : '' }}>
                                            {{ $type }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            @unless($isCompany)
                                <div class="col-md-2">
                                    <label class="form-label fs-12 fw-semibold text-muted mb-1">Company Filter</label>
                                    <select name="company_id" class="form-select form-select-sm">
                                        <option value="all">All Companies</option>
                                        <option value="system_admin" {{ request('company_id') === 'system_admin' ? 'selected' : '' }}>Direct / System Admin</option>
                                        @foreach($companies as $comp)
                                            <option value="{{ $comp->id }}" {{ request('company_id') == $comp->id ? 'selected' : '' }}>
                                                {{ $comp->company_name ?? $comp->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endunless

                            <div class="col-md-{{ $isCompany ? '3' : '2' }}">
                                <label class="form-label fs-12 fw-semibold text-muted mb-1">Date Range</label>
                                <div class="input-group input-group-sm">
                                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" title="From Date">
                                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}" title="To Date">
                                </div>
                            </div>

                            <div class="col-md-1 d-grid">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="mdi mdi-filter me-1"></i>Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- 3. Activities Data Table Card -->
                <div class="row">
                    <div class="col-12">
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 fs-15 fw-bold text-dark">
                                    <i class="mdi mdi-format-list-bulleted me-1 text-primary"></i>Activity Log Records
                                </h5>
                                <span class="fs-12 text-muted">
                                    Showing latest {{ $userActivities->count() }} records
                                </span>
                            </div>

                            <div class="card-body p-3">
                                <div class="table-responsive">
                                    <table id="datatable" class="table table-bordered table-hover dt-responsive nowrap align-middle w-100" style="font-size: 12.5px;">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width: 4%;">#</th>
                                                <th style="width: 18%;">User / Actor</th>
                                                <th style="width: 16%;">Action / Event</th>
                                                <th style="width: 12%;">Module</th>
                                                <th>Activity Details</th>
                                                <th style="width: 10%;">IP Address</th>
                                                <th style="width: 14%;">Timestamp</th>
                                            </tr>
                                        </thead>

                                        <tbody>
                                            @forelse ($userActivities as $act)
                                                @php
                                                    $actType = strtolower($act->activity_type ?? '');
                                                    $badgeClass = 'bg-secondary';
                                                    if (str_contains($actType, 'created') || str_contains($actType, 'restored') || str_contains($actType, 'approved')) {
                                                        $badgeClass = 'bg-success';
                                                    } elseif (str_contains($actType, 'updated') || str_contains($actType, 'changed') || str_contains($actType, 'signed')) {
                                                        $badgeClass = 'bg-info';
                                                    } elseif (str_contains($actType, 'deleted') || str_contains($actType, 'trash') || str_contains($actType, 'cancelled') || str_contains($actType, 'rejected')) {
                                                        $badgeClass = 'bg-danger';
                                                    } elseif (str_contains($actType, 'login')) {
                                                        $badgeClass = 'bg-warning text-dark';
                                                    } elseif (str_contains($actType, 'logout')) {
                                                        $badgeClass = 'bg-dark';
                                                    }
                                                @endphp
                                                <tr>
                                                    <td class="text-center fw-semibold text-muted">{{ $loop->iteration }}</td>

                                                    <td>
                                                        @if ($act->actor_name)
                                                            @if (str_starts_with($act->actor_name, 'Admin'))
                                                                <span class="badge bg-dark-subtle text-dark border border-dark-subtle fs-11 px-2 py-1">
                                                                    <i class="mdi mdi-shield-account me-1 text-primary"></i>{{ $act->actor_name }}
                                                                </span>
                                                            @elseif (str_starts_with($act->actor_name, 'Company'))
                                                                <span class="badge bg-success-subtle text-success border border-success-subtle fs-11 px-2 py-1">
                                                                    <i class="mdi mdi-office-building me-1"></i>{{ $act->actor_name }}
                                                                </span>
                                                            @elseif (str_starts_with($act->actor_name, 'User'))
                                                                <span class="badge bg-info-subtle text-info border border-info-subtle fs-11 px-2 py-1">
                                                                    <i class="mdi mdi-account me-1"></i>{{ $act->actor_name }}
                                                                </span>
                                                            @else
                                                                <span class="badge bg-secondary-subtle text-secondary border fs-11 px-2 py-1">
                                                                    {{ $act->actor_name }}
                                                                </span>
                                                            @endif
                                                        @elseif ($act->user)
                                                            <span class="badge bg-dark-subtle text-dark border fs-11 px-2 py-1">
                                                                <i class="mdi mdi-account me-1"></i>{{ $act->user->name }}
                                                            </span>
                                                        @elseif ($act->company)
                                                            <span class="badge bg-success-subtle text-success border fs-11 px-2 py-1">
                                                                <i class="mdi mdi-office-building me-1"></i>{{ $act->company->company_name ?? $act->company->name }}
                                                            </span>
                                                        @else
                                                            <span class="badge bg-secondary-subtle text-secondary border fs-11 px-2 py-1">System</span>
                                                        @endif
                                                    </td>

                                                    <td>
                                                        <span class="badge {{ $badgeClass }} px-2 py-1 fs-11 fw-semibold">
                                                            {{ ucfirst($act->activity_type ?? 'N/A') }}
                                                        </span>
                                                    </td>

                                                    <td>
                                                        @if ($act->entity_type)
                                                            <span class="badge bg-light text-dark border fs-11 fw-semibold">
                                                                {{ $act->entity_type }}{{ $act->entity_id ? ' #' . $act->entity_id : '' }}
                                                            </span>
                                                        @else
                                                            <span class="text-muted fs-11">—</span>
                                                        @endif
                                                    </td>

                                                    <td class="text-wrap" style="max-width: 320px; line-height: 1.35;">
                                                        {{ $act->details ?? '—' }}
                                                    </td>

                                                    <td>
                                                        @if($act->ip_address)
                                                            <code class="fs-11 px-1 py-0 bg-light border rounded text-dark">{{ $act->ip_address }}</code>
                                                        @else
                                                            <span class="text-muted fs-11">—</span>
                                                        @endif
                                                    </td>

                                                    <td>
                                                        @if($act->created_at)
                                                            <span class="fw-semibold text-dark fs-12 d-block">
                                                                {{ $act->created_at->format('d M Y, h:i A') }}
                                                            </span>
                                                            <small class="text-muted fs-11">
                                                                {{ $act->created_at->diffForHumans() }}
                                                            </small>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="7" class="text-center py-5 text-muted">
                                                        <i class="mdi mdi-history fs-36 text-muted d-block mb-2"></i>
                                                        <h6 class="text-muted">No User Activities Found</h6>
                                                        <p class="fs-12 text-muted mb-0">Try changing your search keywords or filter criteria.</p>
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

@endsection

