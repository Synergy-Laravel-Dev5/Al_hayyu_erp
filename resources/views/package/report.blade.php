@extends('layout.master')

@section('title', 'Package Assignment Report')

@section('content')
    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <div class="py-3 d-flex align-items-center justify-content-between">
                    <h4 class="fs-18 fw-semibold m-0">Package Assignment Report</h4>
                    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                        <i class="mdi mdi-printer me-1"></i> Print Report
                    </button>
                </div>

                {{-- FILTER CARD --}}
                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0 fs-15"><i class="mdi mdi-filter-variant me-1"></i> Filter Report</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('package.report') }}" class="row g-3">
                            @unless (isCompanyUser())
                                <div class="col-md-5">
                                    <label class="form-label">Company</label>
                                    <select name="company_id" class="form-select select2">
                                        <option value="">-- All Companies --</option>
                                        @foreach ($companies as $co)
                                            <option value="{{ $co->id }}" {{ request('company_id') == $co->id ? 'selected' : '' }}>
                                                {{ $co->company_name ?? $co->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endunless

                            <div class="col-md-{{ isCompanyUser() ? '8' : '4' }}">
                                <label class="form-label">Package Year</label>
                                <input type="number" name="year" class="form-control" placeholder="e.g. {{ date('Y') }}"
                                    value="{{ request('year') }}" min="2000" max="{{ date('Y') + 10 }}">
                            </div>

                            <div class="col-md-{{ isCompanyUser() ? '4' : '3' }} d-flex align-items-end gap-2">
                                <button type="submit" class="btn btn-primary w-100">Filter</button>
                                <a href="{{ route('package.report') }}" class="btn btn-light">Reset</a>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- SUMMARY STATS --}}
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="card card-body bg-primary text-white p-3">
                            <h6 class="text-white-50 mb-1">Total Packages Found</h6>
                            <h3 class="mb-0 text-white">{{ $packages->count() }}</h3>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card card-body bg-success text-white p-3">
                            <h6 class="text-white-50 mb-1">Company Assigned Packages</h6>
                            <h3 class="mb-0 text-white">{{ $packages->whereNotNull('company_id')->count() }}</h3>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card card-body bg-info text-white p-3">
                            <h6 class="text-white-50 mb-1">General / All Companies</h6>
                            <h3 class="mb-0 text-white">{{ $packages->whereNull('company_id')->count() }}</h3>
                        </div>
                    </div>
                </div>

                {{-- REPORT TABLE --}}
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="datatable" class="table table-bordered dt-responsive nowrap align-middle">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Assigned Company</th>
                                        <th>Package Name</th>
                                        <th>Code</th>
                                        <th>Year</th>
                                        <th>Category / Zone</th>
                                        <th>Days</th>
                                        <th>Maktab</th>
                                        <th>Created Date</th>
                                        <th class="d-print-none">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($packages as $pkg)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                @if ($pkg->company)
                                                    <strong><i class="mdi mdi-office-building me-1 text-success"></i>{{ $pkg->company->company_name ?? $pkg->company->name }}</strong>
                                                @else
                                                    <span class="badge bg-secondary">All Companies</span>
                                                @endif
                                            </td>
                                            <td><strong>{{ $pkg->name ?? 'N/A' }}</strong></td>
                                            <td><code>{{ $pkg->code ?? 'N/A' }}</code></td>
                                            <td>{{ $pkg->year ?? 'N/A' }}</td>
                                            <td>{{ $pkg->category ?? 'N/A' }} / {{ $pkg->zone ?? 'N/A' }}</td>
                                            <td>{{ $pkg->days ?? 0 }} Days</td>
                                            <td>{{ $pkg->maktab ?? 'N/A' }} ({{ $pkg->maktab_number ?? 'N/A' }})</td>
                                            <td>{{ $pkg->created_at ? $pkg->created_at->format('d M, Y h:i A') : 'N/A' }}</td>
                                            <td class="d-print-none">
                                                <a href="{{ route('package.show', $pkg->id) }}" class="btn btn-sm btn-outline-primary" title="View Package">
                                                    <i class="mdi mdi-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="10" class="text-center py-4 text-muted">No package assignment data found.</td>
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
@endsection
