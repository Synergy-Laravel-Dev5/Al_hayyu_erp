@extends('account.layout.master')
@section('main_section')

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bx bx-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">
                        <i class="fas fa-history text-primary me-2"></i> User Activity Logs
                    </h4>
                </div>

                <div class="card-body">
                    <!-- Filter Form -->
                    <form method="GET" action="{{ route('account.user-activities.index') }}" class="mb-4">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Activity Type</label>
                                <select name="activity_type" class="form-select">
                                    <option value="">All Activity Types</option>
                                    <option value="Create" {{ request('activity_type') == 'Create' ? 'selected' : '' }}>Create</option>
                                    <option value="Update" {{ request('activity_type') == 'Update' ? 'selected' : '' }}>Update</option>
                                    <option value="Delete" {{ request('activity_type') == 'Delete' ? 'selected' : '' }}>Delete</option>
                                    <option value="Restore" {{ request('activity_type') == 'Restore' ? 'selected' : '' }}>Restore</option>
                                    <option value="Error" {{ request('activity_type') == 'Error' ? 'selected' : '' }}>Error</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex gap-2">
                                <button type="submit" class="btn btn-primary"><i class="bx bx-filter-alt me-1"></i> Filter</button>
                                <a href="{{ route('account.user-activities.index') }}" class="btn btn-secondary"><i class="bx bx-reset me-1"></i> Reset</a>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table id="datatable" class="table table-striped table-bordered mb-0" style="width: 100% !important">
                            <thead class="table-dark">
                                <tr>
                                    <th>S.No</th>
                                    <th>User</th>
                                    <th>Activity Type</th>
                                    <th>Details</th>
                                    <th>IP Address</th>
                                    <th>Date & Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($activities as $activity)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <span class="fw-semibold">{{ $activity->user->name ?? 'System/Guest' }}</span>
                                            @if($activity->user)
                                                <br><small class="text-muted">{{ $activity->user->email }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            @if($activity->activity_type == 'Create')
                                                <span class="badge bg-success font-size-12"><i class="bx bx-plus me-1"></i> Create</span>
                                            @elseif($activity->activity_type == 'Update')
                                                <span class="badge bg-warning font-size-12 text-dark"><i class="bx bx-edit me-1"></i> Update</span>
                                            @elseif($activity->activity_type == 'Delete')
                                                <span class="badge bg-danger font-size-12"><i class="bx bx-trash me-1"></i> Delete</span>
                                            @elseif($activity->activity_type == 'Restore')
                                                <span class="badge bg-info font-size-12"><i class="bx bx-undo me-1"></i> Restore</span>
                                            @else
                                                <span class="badge bg-secondary font-size-12">{{ $activity->activity_type }}</span>
                                            @endif
                                        </td>
                                        <td style="white-space: normal; word-wrap: break-word; max-width: 400px;">
                                            {{ $activity->details }}
                                        </td>
                                        <td><code>{{ $activity->ip_address ?? '-' }}</code></td>
                                        <td>
                                            <span>{{ $activity->created_at->setTimezone('Asia/Karachi')->format('d M Y') }}</span>
                                            <br><small class="text-muted">{{ $activity->created_at->setTimezone('Asia/Karachi')->format('h:i:s A') }}</small>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                        <div class="text-muted small">
                            @if ($activities->total() > 0)
                                Showing {{ $activities->firstItem() }} to {{ $activities->lastItem() }} of {{ $activities->total() }} entries
                            @else
                                Showing 0 entries
                            @endif
                        </div>
                        <div>{{ $activities->links('pagination::bootstrap-5') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('partials.server_datatable_js', ['perPage' => 50])
@endsection
