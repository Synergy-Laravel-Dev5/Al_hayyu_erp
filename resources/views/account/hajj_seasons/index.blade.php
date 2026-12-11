@extends('account.layout.master')

@section('page_title', 'Manage Hajj Seasons')

@section('main_section')
<style>
    .crud-header {
        background: linear-gradient(135deg, #0d3b66 0%, #19535f 100%);
        border-radius: 16px;
        color: white;
    }
    .season-table th {
        font-weight: 600;
        text-transform: uppercase;
        font-size: 12px;
        letter-spacing: 0.5px;
    }
</style>

<div class="container-fluid py-2">

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm border-0 bg-success text-white" role="alert">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        @foreach($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm border-0 bg-danger text-white" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> {{ $error }}
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        @endforeach
    @endif

    {{-- Top Header Section --}}
    <div class="crud-header p-4 mb-4 shadow-sm d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-bold mb-1 text-white">
                <i class="fas fa-kaaba me-2 text-warning"></i> Hajj Seasons Directory
            </h3>
            <p class="text-white-50 mb-0">Add, edit and activate Hajj year seasons for transaction carry-forward tracking.</p>
        </div>
        <div>
            <a href="{{ route('account.select-season') }}" class="btn btn-light rounded-pill px-4 fw-semibold shadow-sm text-primary">
                <i class="fas fa-th me-1"></i> View Welcome Screen
            </a>
        </div>
    </div>

    <div class="row">
        {{-- Add New Hajj Season Form --}}
        <div class="col-lg-4 mb-4">
            <div class="card shadow-sm border-0 rounded-4 h-100">
                <div class="card-header bg-white p-3 border-bottom">
                    <h5 class="card-title mb-0 fs-6 fw-bold text-dark d-flex align-items-center">
                        <i class="fas fa-plus-circle text-primary me-2"></i> Create New Season
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('account.hajj-seasons.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold text-secondary">Season Title</label>
                            <input type="text" name="name" id="name" class="form-control form-control-lg rounded-3 fs-6" placeholder="e.g. Hajj 2027" required>
                        </div>

                        <div class="mb-3">
                            <label for="year" class="form-label fw-semibold text-secondary">Year (YYYY)</label>
                            <input type="number" name="year" id="year" class="form-control form-control-lg rounded-3 fs-6" placeholder="e.g. 2027" min="2000" max="2100" required>
                        </div>

                        <div class="mb-3">
                            <label for="start_date" class="form-label fw-semibold text-secondary">Start Date (Optional)</label>
                            <input type="date" name="start_date" id="start_date" class="form-control rounded-3">
                        </div>

                        <div class="mb-3">
                            <label for="end_date" class="form-label fw-semibold text-secondary">End Date (Optional)</label>
                            <input type="date" name="end_date" id="end_date" class="form-control rounded-3">
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-3 rounded-3 fw-bold shadow-sm">
                            <i class="fas fa-save me-1"></i> Save Hajj Season
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Hajj Seasons Table --}}
        <div class="col-lg-8 mb-4">
            <div class="card shadow-sm border-0 rounded-4 overflow-hidden h-100">
                <div class="card-header bg-white p-3 border-bottom">
                    <h5 class="card-title mb-0 fs-6 fw-bold text-dark">
                        <i class="fas fa-list text-primary me-2"></i> Configured Seasons List
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="datatable" class="table season-table table-bordered table-hover align-middle mb-0 text-center">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Season Name</th>
                                    <th>Year</th>
                                    <th>Active Status</th>
                                    <th>Dates</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($seasons as $season)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="fw-bold text-dark fs-6">{{ $season->name }}</td>
                                        <td><span class="badge bg-secondary rounded-pill px-3 py-1 font-size-13">{{ $season->year }}</span></td>
                                        <td>
                                            @if($season->is_active)
                                                <span class="badge bg-success-subtle text-success border border-success rounded-pill px-3 py-1 font-size-12">
                                                    <i class="fas fa-check-circle me-1"></i> Active Default
                                                </span>
                                            @else
                                                <span class="badge bg-light text-muted border rounded-pill px-3 py-1 font-size-12">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="small text-muted">
                                            @if($season->start_date && $season->end_date)
                                                {{ $season->start_date->format('d/M/Y') }} → {{ $season->end_date->format('d/M/Y') }}
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex justify-content-center gap-2">
                                                @if(!$season->is_active)
                                                    <a href="{{ route('account.hajj-seasons.set-active', $season->id) }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                                                        <i class="fas fa-check me-1"></i> Make Active
                                                    </a>
                                                @endif

                                                <button type="button" class="btn btn-sm btn-outline-warning rounded-circle shadow-sm" data-bs-toggle="modal" data-bs-target="#editSeasonModal{{ $season->id }}" style="width: 32px; height: 32px; padding: 0;">
                                                    <i class="fas fa-edit"></i>
                                                </button>

                                                <form action="{{ route('account.hajj-seasons.destroy', $season->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this season?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-sm btn-outline-danger rounded-circle shadow-sm" style="width: 32px; height: 32px; padding: 0;">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>

                                            {{-- Edit Modal --}}
                                            <div class="modal fade" id="editSeasonModal{{ $season->id }}" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content border-0 shadow rounded-4">
                                                        <div class="modal-header border-bottom bg-light">
                                                            <h5 class="modal-header-title fw-bold text-dark mb-0 fs-6">
                                                                <i class="fas fa-edit text-warning me-2"></i> Edit Hajj Season
                                                            </h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                        </div>
                                                        <form action="{{ route('account.hajj-seasons.update', $season->id) }}" method="POST">
                                                            @csrf
                                                            @method('PUT')
                                                            <div class="modal-body p-4 text-start">
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold text-secondary">Season Title</label>
                                                                    <input type="text" name="name" class="form-control rounded-3" value="{{ $season->name }}" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold text-secondary">Year (YYYY)</label>
                                                                    <input type="number" name="year" class="form-control rounded-3" value="{{ $season->year }}" min="2000" max="2100" required>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold text-secondary">Start Date</label>
                                                                    <input type="date" name="start_date" class="form-control rounded-3" value="{{ $season->start_date ? $season->start_date->format('Y-m-d') : '' }}">
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-semibold text-secondary">End Date</label>
                                                                    <input type="date" name="end_date" class="form-control rounded-3" value="{{ $season->end_date ? $season->end_date->format('Y-m-d') : '' }}">
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer border-top bg-light">
                                                                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                                <button type="submit" class="btn btn-warning rounded-pill px-4 fw-bold">Update Season</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-muted py-5">
                                            <i class="fas fa-folder-open fa-2x mb-2 text-secondary"></i>
                                            <p class="mb-0">No Hajj Seasons created yet.</p>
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
@endsection
