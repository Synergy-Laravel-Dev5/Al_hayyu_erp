@extends('layout.master')

@section('title', 'Hotel Accommodation Detail')
@section('header-title', 'Hotel Accommodation Detail')

@section('content')
    <style>
        /* Prevent table responsive container from clipping dropdowns and spawning vertical scrollbars */
        .hotel-table-responsive {
            overflow-x: auto;
            overflow-y: visible !important;
            min-height: 220px;
        }

        .card-table-wrap {
            overflow: visible !important;
        }

        .dropdown-menu {
            z-index: 1060 !important;
        }
    </style>
    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <!-- PAGE HEADER -->
                <div class="py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <h4 class="fs-18 fw-semibold m-0 text-primary">
                            <i class="mdi mdi-office-building-marker text-primary me-1"></i> Hotel Accommodation Detail
                        </h4>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('hotel-accommodation.create') }}" class="btn btn-primary btn-sm">
                            <i class="mdi mdi-plus-circle me-1"></i> Add New
                        </a>
                        <a href="{{ route('hotel-accommodation.trash') }}" class="btn btn-danger btn-sm">
                            <i class="mdi mdi-trash-can me-1"></i> Trash
                            @if (isset($trashCount) && $trashCount > 0)
                                <span class="badge bg-white text-danger ms-1">{{ $trashCount }}</span>
                            @endif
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

                <!-- FILTER & SEARCH CARD -->
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body p-3">
                        <form method="GET" action="{{ route('hotel-accommodation.index') }}"
                            class="row g-2 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label fs-12 fw-semibold text-muted mb-1">Search</label>
                                <input type="text" name="search" class="form-control form-control-sm"
                                    placeholder="Search Hotel Name, Concern Person, Contact No..."
                                    value="{{ request('search') }}">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold text-muted mb-1">Accommodation Type</label>
                                <select name="accommodation_type" class="form-select form-select-sm">
                                    <option value="">All Types</option>
                                    <option value="Hotel" {{ request('accommodation_type') == 'Hotel' ? 'selected' : '' }}>
                                        Hotel</option>
                                    <option value="Building"
                                        {{ request('accommodation_type') == 'Building' ? 'selected' : '' }}>Building
                                    </option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-12 fw-semibold text-muted mb-1">City</label>
                                <select name="city_id" class="form-select form-select-sm select2">
                                    <option value="">All Cities</option>
                                    @foreach ($saudiCities as $c)
                                        <option value="{{ $c->id }}"
                                            {{ request('city_id') == $c->id ? 'selected' : '' }}>
                                            {{ $c->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-2 d-flex gap-1">
                                <button type="submit" class="btn btn-primary btn-sm flex-fill">
                                    Filter
                                </button>
                                @if (request()->hasAny(['search', 'accommodation_type', 'city_id']))
                                    <a href="{{ route('hotel-accommodation.index') }}"
                                        class="btn btn-outline-secondary btn-sm" title="Reset">
                                        <i class="mdi mdi-refresh"></i>
                                    </a>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>

                <!-- TABLE CARD -->
                <div class="card border-0 shadow-sm card-table-wrap">
                    <div class="card-body p-0">
                        <div class="table-responsive hotel-table-responsive">
                            <table class="table  table-bordered align-middle fs-13 mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 40px;" class="text-center">#</th>
                                        <th>Hotel Name</th>
                                        <th style="width: 120px;" class="text-center">Accommodation Type</th>
                                        <th>Address</th>
                                        <th style="width: 100px;">City</th>
                                        <th>Concern Person</th>
                                        <th>Contact No</th>
                                        <th style="width: 80px;" class="text-center">Floor No</th>
                                        <th style="width: 100px;" class="text-center">Room Type</th>
                                        <th style="width: 110px;" class="text-center">Room No(s)</th>
                                        <th style="width: 80px;" class="text-center">Map</th>
                                        <th style="width: 130px;" class="text-center">File Uploads</th>
                                        <th style="width: 110px;" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($accommodations as $item)
                                        <tr>
                                            <td class="text-center text-muted">
                                                {{ ($accommodations->currentPage() - 1) * $accommodations->perPage() + $loop->iteration }}
                                            </td>
                                            <td class="fw-semibold text-dark">
                                                <a href="{{ route('hotel-accommodation.show', $item->id) }}"
                                                    class="text-dark text-decoration-none">
                                                    {{ $item->hotel_name }}
                                                </a>
                                            </td>
                                            <td class="text-center">
                                                <span
                                                    class="badge {{ $item->accommodation_type === 'Hotel' ? 'bg-soft-primary text-primary' : 'bg-soft-warning text-warning' }} px-2 py-1 fs-12">
                                                    {{ $item->accommodation_type }}
                                                </span>
                                            </td>
                                            <td>{{ $item->address ?: '—' }}</td>
                                            <td>
                                                @if ($item->city_display && $item->city_display !== '—')
                                                    <span
                                                        class="badge bg-soft-success text-success">{{ $item->city_display }}</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>{{ $item->concern_person ?: '—' }}</td>
                                            <td>
                                                @if ($item->contact_no)
                                                    <a href="tel:{{ $item->contact_no }}"
                                                        class="text-primary text-decoration-none">
                                                        {{ $item->contact_no }}
                                                    </a>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-center">{{ $item->floor_no ?: '—' }}</td>
                                            <td class="text-center">
                                                @if ($item->room_type)
                                                    <span
                                                        class="badge bg-soft-primary text-primary fs-11">{{ $item->room_type }}</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if (!empty($item->room_numbers) && is_array($item->room_numbers))
                                                    <span class="badge bg-light text-dark border fs-11"
                                                        title="{{ implode(', ', $item->room_numbers) }}">
                                                        {{ count($item->room_numbers) }} R
                                                        ({{ implode(', ', array_slice($item->room_numbers, 0, 3)) }}{{ count($item->room_numbers) > 3 ? '...' : '' }})
                                                    </span>
                                                @else
                                                    {{ $item->room_no ?: '—' }}
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if ($item->google_map_link)
                                                    <a href="{{ $item->google_map_link }}" target="_blank"
                                                        class="btn btn-xs btn-outline-danger" title="Open Map">
                                                        <i class="mdi mdi-map-marker"></i> Link
                                                    </a>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @php
                                                    $filesCount = 0;
                                                    if ($item->agreement_file) {
                                                        $filesCount++;
                                                    }
                                                    if ($item->tasreeh_file) {
                                                        $filesCount++;
                                                    }
                                                    if ($item->tasneef_file) {
                                                        $filesCount++;
                                                    }
                                                    if ($item->curukey_file) {
                                                        $filesCount++;
                                                    }
                                                    if ($item->hotel_card_file) {
                                                        $filesCount++;
                                                    }
                                                @endphp
                                                @if ($filesCount > 0)
                                                    <div class="dropdown">
                                                        <button class="btn btn-xs btn-outline-info dropdown-toggle fs-11"
                                                            type="button" data-bs-toggle="dropdown"
                                                            data-bs-strategy="fixed" aria-expanded="false">
                                                            {{ $filesCount }} Files
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm fs-12">
                                                            @if ($item->agreement_file)
                                                                <li><a class="dropdown-item"
                                                                        href="{{ asset($item->agreement_file) }}"
                                                                        target="_blank">1- Agreement</a></li>
                                                            @endif
                                                            @if ($item->tasreeh_file)
                                                                <li><a class="dropdown-item"
                                                                        href="{{ asset($item->tasreeh_file) }}"
                                                                        target="_blank">2- Tasreeh (License)</a></li>
                                                            @endif
                                                            @if ($item->tasneef_file)
                                                                <li><a class="dropdown-item"
                                                                        href="{{ asset($item->tasneef_file) }}"
                                                                        target="_blank">3- Tasneef (License)</a></li>
                                                            @endif
                                                            @if ($item->curukey_file)
                                                                <li><a class="dropdown-item"
                                                                        href="{{ asset($item->curukey_file) }}"
                                                                        target="_blank">4- Curukey (Room Plan)</a></li>
                                                            @endif
                                                            @if ($item->hotel_card_file)
                                                                <li><a class="dropdown-item"
                                                                        href="{{ asset($item->hotel_card_file) }}"
                                                                        target="_blank">5- Hotel Card</a></li>
                                                            @endif
                                                        </ul>
                                                    </div>
                                                @else
                                                    <span class="text-muted fs-12">—</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center gap-1">
                                                    <a href="{{ route('hotel-accommodation.show', $item->id) }}"
                                                        class="btn btn-sm btn-outline-info" title="View">
                                                        <i class="mdi mdi-eye"></i>
                                                    </a>
                                                    <a href="{{ route('hotel-accommodation.edit', $item->id) }}"
                                                        class="btn btn-sm btn-outline-primary" title="Edit">
                                                        <i class="mdi mdi-pencil"></i>
                                                    </a>
                                                    <form action="{{ route('hotel-accommodation.delete', $item->id) }}"
                                                        method="POST"
                                                        onsubmit="return confirm('Are you sure you want to delete?');"
                                                        class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                            title="Delete">
                                                            <i class="mdi mdi-trash-can"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="12" class="text-center py-4 text-muted">
                                                No records found.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if ($accommodations->hasPages())
                        <div
                            class="card-footer bg-white border-top py-2 d-flex justify-content-between align-items-center">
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
