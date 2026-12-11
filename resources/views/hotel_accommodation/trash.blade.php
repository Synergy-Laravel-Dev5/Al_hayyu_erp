@extends('layout.master')

@section('title', 'Hotel Accommodation Trash')
@section('header-title', 'Hotel Accommodation Trash')

@section('content')
    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <!-- PAGE HEADER -->
                <div class="py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <h4 class="fs-18 fw-semibold m-0 ">
                            <i class="mdi mdi-trash-can me-1"></i> Hotel Accommodation Trash
                        </h4>
                    </div>
                    <div>
                        <a href="{{ route('hotel-accommodation.index') }}" class="btn btn-secondary btn-sm">
                            <i class="mdi mdi-arrow-left me-1"></i> Back to List
                        </a>
                    </div>
                </div>

                <!-- SUCCESS MESSAGE -->
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show fs-13" role="alert">
                        <i class="mdi mdi-check-circle me-1"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- FILTER CARD -->
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body p-3">
                        <form method="GET" action="{{ route('hotel-accommodation.trash') }}"
                            class="row g-2 align-items-end">
                            <div class="col-md-6">
                                <label class="form-label fs-12 fw-semibold text-muted mb-1">Search</label>
                                <input type="text" name="search" class="form-control form-control-sm"
                                    placeholder="Search Hotel Name, Concern Person, Contact No..."
                                    value="{{ request('search') }}">
                            </div>

                            <div class="col-md-3 d-flex gap-1">
                                <button type="submit" class="btn btn-primary btn-sm flex-fill">
                                    <i class="mdi mdi-magnify me-1"></i> Filter
                                </button>
                                @if (request()->filled('search'))
                                    <a href="{{ route('hotel-accommodation.trash') }}"
                                        class="btn btn-outline-secondary btn-sm" title="Reset">
                                        <i class="mdi mdi-refresh"></i>
                                    </a>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>

                <!-- TABLE CARD -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped align-middle mb-0 fs-13">
                                <thead class="table-light text-nowrap">
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Hotel / Building Name</th>
                                        <th>Type</th>
                                        <th>City</th>
                                        <th>Concern Person</th>
                                        <th>Contact No</th>
                                        <th>Floor(s)</th>
                                        <th>Room Type</th>
                                        <th>Total Rooms</th>
                                        <th>Deleted At</th>
                                        <th class="text-center" style="width: 140px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($accommodations as $item)
                                        <tr>
                                            <td>{{ $loop->iteration + ($accommodations->currentPage() - 1) * $accommodations->perPage() }}
                                            </td>
                                            <td>
                                                <strong class="text-dark">{{ $item->hotel_name }}</strong>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge {{ $item->accommodation_type === 'Hotel' ? 'bg-info' : 'bg-warning' }} fs-11">
                                                    {{ $item->accommodation_type }}
                                                </span>
                                            </td>
                                            <td>{{ $item->city_display }}</td>
                                            <td>{{ $item->concern_person ?? '—' }}</td>
                                            <td>{{ $item->contact_no ?? '—' }}</td>
                                            <td>{{ $item->floor_no ?? '—' }}</td>
                                            <td>{{ $item->room_type ?? '—' }}</td>
                                            <td>
                                                @if ($item->number_of_rooms)
                                                    <span
                                                        class="badge bg-light text-dark border">{{ $item->number_of_rooms }}</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="text-muted fs-12">
                                                    {{ $item->deleted_at ? $item->deleted_at->format('d M Y, h:i A') : '—' }}
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center gap-1">
                                                    <a href="{{ route('hotel-accommodation.restore', $item->id) }}"
                                                        class="btn btn-sm btn-outline-success" title="Restore"
                                                        onclick="return confirm('Are you sure you want to restore this hotel accommodation?');">
                                                        <i class="mdi mdi-restore me-1"></i> Restore
                                                    </a>

                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="11" class="text-center py-4 text-muted">
                                                <i class="mdi mdi-delete-empty fs-3 d-block text-muted mb-1"></i>
                                                Trash is empty.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if ($accommodations->hasPages())
                        <div class="card-footer bg-white border-top py-2 d-flex justify-content-between align-items-center">
                            <span class="text-muted fs-12">
                                Showing {{ $accommodations->firstItem() }} to {{ $accommodations->lastItem() }} of
                                {{ $accommodations->total() }} records
                            </span>
                            <div>
                                {{ $accommodations->links() }}
                            </div>
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </div>
@endsection
