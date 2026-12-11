@extends('account.layout.master')
@section('page_title', $typeName . ' Details')

@section('main_section')
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm rounded-4 border-0">
            <div class="card-body p-4">
                {{-- Header --}}
                <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
                    <div>
                        <h3 class="fw-bold text-primary mb-1">
                            @if($type == 'hotel')
                                <i class="fa fa-hotel me-2"></i>
                            @elseif($type == 'transport')
                                <i class="fa fa-bus me-2"></i>
                            @else
                                <i class="fa fa-utensils me-2"></i>
                            @endif
                            {{ $typeName }} Details
                        </h3>
                        {{-- <p class="text-muted mb-0">Submitted by: <strong>{{ $requestData->user->name ?? 'N/A' }}</strong></p> --}}
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <div>
                            @if(($requestData->status ?? 'pending') == 'pending')
                                <span class="badge bg-warning text-dark px-3 py-2 fs-6"><i class="fa fa-clock me-1"></i> New Request</span>
                            @else
                                <span class="badge bg-success text-white px-3 py-2 fs-6"><i class="fa fa-check-double me-1"></i> Seen</span>
                            @endif
                        </div>
                        @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1 && ($requestData->status ?? 'pending') == 'pending')
                            <form action="{{ route('account.hgo-requests.mark-seen', ['type' => $type, 'id' => $requestData->id]) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-check me-1"></i> Seen
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('account.hgo-requests.index', ['tab' => $type]) }}" class="btn btn-outline-secondary">
                            <i class="fa fa-arrow-left me-1"></i> Back to List
                        </a>
                    </div>
                </div>

                {{-- Content Details --}}
                @if($type == 'hotel')
                    {{-- HOTEL DETAILS --}}
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="card bg-light border-0 rounded-3 p-3 h-100">
                                <h5 class="text-dark fw-semibold mb-3 border-bottom pb-2"><i class="fa fa-building text-primary me-2"></i>Hotel & Location Information</h5>
                                <table class="table table-borderless table-sm mb-0">
                                    <tr><th class="text-muted text-nowrap" style="width: 40%;">Hotel Name:</th><td class="fw-semibold">{{ $requestData->hotel_name ?? 'N/A' }}</td></tr>
                                    <tr><th class="text-muted text-nowrap">City:</th><td><span class="badge bg-soft-info text-dark font-size-12">{{ $requestData->location ?? 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">Tasree / Tasni No:</th><td>{{ $requestData->tasree_number ?? 'N/A' }}</td></tr>
                                    <tr><th class="text-muted text-nowrap">Level:</th><td><span class="badge bg-secondary">Level {{ $requestData->level ?? 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">Hotel Category:</th><td><span class="badge bg-soft-warning text-dark">{{ $requestData->hotel_category ?? 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">Hotel Address:</th><td>{{ $requestData->hotel_address ?? 'N/A' }}</td></tr>
                                </table>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card bg-light border-0 rounded-3 p-3 h-100">
                                <h5 class="text-dark fw-semibold mb-3 border-bottom pb-2"><i class="fa fa-user-tie text-primary me-2"></i>Owner & Rates Information</h5>
                                <table class="table table-borderless table-sm mb-0">
                                    <tr><th class="text-muted text-nowrap" style="width: 40%;">Owner Name:</th><td class="fw-semibold">{{ $requestData->owner_name ?? 'N/A' }}</td></tr>
                                    <tr><th class="text-muted text-nowrap">Owner Phone:</th><td>{{ $requestData->owner_phone ?? 'N/A' }}</td></tr>
                                    <tr><th class="text-muted text-nowrap">Rate (with Tax):</th><td><span class="text-primary fw-bold">{{ $requestData->rate_with_tax ? number_format($requestData->rate_with_tax, 2) : 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">Rate (without Tax):</th><td><span class="text-secondary fw-bold">{{ $requestData->rate_without_tax ? number_format($requestData->rate_without_tax, 2) : 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">No. of Hujjaj:</th><td><span class="badge bg-dark">{{ $requestData->no_of_hujjaj ?? 'N/A' }}</span></td></tr>
                                </table>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card bg-light border-0 rounded-3 p-3 h-100">
                                <h5 class="text-dark fw-semibold mb-3 border-bottom pb-2"><i class="fa fa-calendar-alt text-primary me-2"></i>Stay & Timing Details</h5>
                                <table class="table table-borderless table-sm mb-0">
                                    <tr><th class="text-muted text-nowrap" style="width: 40%;">Check-in Date:</th><td>{{ $requestData->check_in_date ? date('d-M-Y', strtotime($requestData->check_in_date)) : 'N/A' }}</td></tr>
                                    <tr><th class="text-muted text-nowrap">Check-in Time:</th><td><span class="badge bg-soft-primary text-dark">{{ $requestData->check_in_time ? date('H:i', strtotime($requestData->check_in_time)) : 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">Check-out Date:</th><td>{{ $requestData->check_out_date ? date('d-M-Y', strtotime($requestData->check_out_date)) : 'N/A' }}</td></tr>
                                    <tr><th class="text-muted text-nowrap">Check-out Time:</th><td><span class="badge bg-soft-primary text-dark">{{ $requestData->check_out_time ? date('H:i', strtotime($requestData->check_out_time)) : 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">Total Days:</th><td><strong>{{ $requestData->no_of_days ?? 'N/A' }}</strong> Days</td></tr>
                                </table>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card bg-light border-0 rounded-3 p-3 h-100">
                                <h5 class="text-dark fw-semibold mb-3 border-bottom pb-2"><i class="fa fa-bed text-primary me-2"></i>Rooms & Documentation</h5>
                                <table class="table table-borderless table-sm mb-0">
                                    <tr><th class="text-muted text-nowrap" style="width: 40%;">No. of Rooms:</th><td><strong>{{ $requestData->no_of_rooms ?? 'N/A' }}</strong></td></tr>
                                    <tr>
                                        <th class="text-muted text-nowrap">Room Types:</th>
                                        <td>
                                            @if($requestData->room_type)
                                                @foreach(explode(',', $requestData->room_type) as $rt)
                                                    <span class="badge bg-soft-primary text-dark me-1 mb-1">{{ trim($rt) }}</span>
                                                @endforeach
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="text-muted text-nowrap">Attachment:</th>
                                        <td>
                                            @if($requestData->attachment)
                                                <a href="{{ asset('assets/uploads/hgo_requests/' . $requestData->attachment) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="fa fa-paperclip me-1"></i> View / Download File
                                                </a>
                                            @else
                                                <span class="text-muted">No Attachment Uploaded</span>
                                            @endif
                                        </td>
                                    </tr>
                                    {{-- <tr><th class="text-muted text-nowrap">Submitted On:</th><td>{{ $requestData->created_at ? $requestData->created_at->format('d-M-Y h:i A') : 'N/A' }}</td></tr> --}}
                                </table>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="card bg-light border-0 rounded-3 p-3">
                                <h5 class="text-dark fw-semibold mb-2"><i class="fa fa-comment-alt text-primary me-2"></i>Remarks</h5>
                                <p class="mb-0 text-dark">{{ $requestData->remarks ?: 'No remarks provided.' }}</p>
                            </div>
                        </div>
                    </div>

                @elseif($type == 'transport')
                    {{-- TRANSPORT DETAILS --}}
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="card bg-light border-0 rounded-3 p-3 h-100">
                                <h5 class="text-dark fw-semibold mb-3 border-bottom pb-2"><i class="fa fa-bus text-primary me-2"></i>Transport & Company Information</h5>
                                <table class="table table-borderless table-sm mb-0">
                                    <tr><th class="text-muted text-nowrap" style="width: 40%;">Transport Type:</th><td><span class="badge bg-soft-primary text-dark font-size-12">{{ $requestData->transport_type ?? 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">City:</th><td><span class="badge bg-soft-info text-dark font-size-12">{{ $requestData->location ?? 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">Company Name:</th><td class="fw-semibold">{{ $requestData->company_name ?? 'N/A' }}</td></tr>
                                    <tr><th class="text-muted text-nowrap">License No:</th><td>{{ $requestData->license_no ?? 'N/A' }}</td></tr>
                                    <tr><th class="text-muted text-nowrap">Owner / Shirka Name:</th><td>{{ $requestData->owner_name ?? 'N/A' }}</td></tr>
                                    <tr><th class="text-muted text-nowrap">Phone (Transport Shirka):</th><td>{{ $requestData->shirka_phone ?? 'N/A' }}</td></tr>
                                </table>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card bg-light border-0 rounded-3 p-3 h-100">
                                <h5 class="text-dark fw-semibold mb-3 border-bottom pb-2"><i class="fa fa-money-bill-wave text-primary me-2"></i>Rates & Passenger Capacity</h5>
                                <table class="table table-borderless table-sm mb-0">
                                    <tr><th class="text-muted text-nowrap" style="width: 40%;">Rate (with Tax):</th><td><span class="text-primary fw-bold">{{ $requestData->rate_with_tax ? number_format($requestData->rate_with_tax, 2) : 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">Rate (without Tax):</th><td><span class="text-secondary fw-bold">{{ $requestData->rate_without_tax ? number_format($requestData->rate_without_tax, 2) : 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">No. of Passengers:</th><td><span class="badge bg-dark">{{ $requestData->no_of_passengers ?? 'N/A' }}</span></td></tr>
                                    <tr>
                                        <th class="text-muted text-nowrap">Attachment:</th>
                                        <td>
                                            @if($requestData->attachment)
                                                <a href="{{ asset('assets/uploads/hgo_requests/' . $requestData->attachment) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="fa fa-paperclip me-1"></i> View / Download File
                                                </a>
                                            @else
                                                <span class="text-muted">No Attachment Uploaded</span>
                                            @endif
                                        </td>
                                    </tr>
                                    {{-- <tr><th class="text-muted text-nowrap">Submitted On:</th><td>{{ $requestData->created_at ? $requestData->created_at->format('d-M-Y h:i A') : 'N/A' }}</td></tr> --}}
                                </table>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="card bg-light border-0 rounded-3 p-3">
                                <h5 class="text-dark fw-semibold mb-3 border-bottom pb-2"><i class="fa fa-route text-primary me-2"></i>Route & Schedule Information</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <table class="table table-borderless table-sm mb-0">
                                            <tr><th class="text-muted text-nowrap" style="width: 35%;">Travel Date:</th><td><strong>{{ $requestData->travel_date ? date('d-M-Y', strtotime($requestData->travel_date)) : 'N/A' }}</strong></td></tr>
                                            <tr><th class="text-muted text-nowrap">Pickup Location:</th><td>{{ $requestData->pickup_location ?? 'N/A' }}</td></tr>
                                            <tr><th class="text-muted text-nowrap">Drop-off Location:</th><td>{{ $requestData->dropoff_location ?? 'N/A' }}</td></tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-2"><strong class="text-muted">Selected Route(s):</strong></div>
                                        @if($requestData->route)
                                            @foreach(explode(',', $requestData->route) as $rt)
                                                <div class="badge bg-soft-info text-dark border p-2 mb-1 d-block text-start text-wrap">
                                                    <i class="fa fa-map-marker-alt text-primary me-1"></i> {{ trim($rt) }}
                                                </div>
                                            @endforeach
                                        @else
                                            <span class="text-muted">N/A</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="card bg-light border-0 rounded-3 p-3">
                                <h5 class="text-dark fw-semibold mb-2"><i class="fa fa-comment-alt text-primary me-2"></i>Remarks</h5>
                                <p class="mb-0 text-dark">{{ $requestData->remarks ?: 'No remarks provided.' }}</p>
                            </div>
                        </div>
                    </div>

                @else
                    {{-- FOOD DETAILS --}}
                    <div class="row g-4">
                        <div class="col-md-6">
                            <div class="card bg-light border-0 rounded-3 p-3 h-100">
                                <h5 class="text-dark fw-semibold mb-3 border-bottom pb-2"><i class="fa fa-utensils text-primary me-2"></i>Catering & Company Information</h5>
                                <table class="table table-borderless table-sm mb-0">
                                    <tr><th class="text-muted text-nowrap" style="width: 40%;">City:</th><td><span class="badge bg-soft-info text-dark font-size-12">{{ $requestData->location ?? 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">Company Name:</th><td class="fw-semibold">{{ $requestData->company_name ?? 'N/A' }}</td></tr>
                                    <tr><th class="text-muted text-nowrap">License No:</th><td>{{ $requestData->license_no ?? 'N/A' }}</td></tr>
                                    <tr><th class="text-muted text-nowrap">Hotel Name:</th><td>{{ $requestData->hotel_name ?? 'N/A' }}</td></tr>
                                    <tr><th class="text-muted text-nowrap">Phone (Kitchen Owner):</th><td>{{ $requestData->kitchen_owner_phone ?? 'N/A' }}</td></tr>
                                </table>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card bg-light border-0 rounded-3 p-3 h-100">
                                <h5 class="text-dark fw-semibold mb-3 border-bottom pb-2"><i class="fa fa-money-bill-wave text-primary me-2"></i>Rates & Persons Information</h5>
                                <table class="table table-borderless table-sm mb-0">
                                    <tr><th class="text-muted text-nowrap" style="width: 40%;">Rate (with Tax):</th><td><span class="text-primary fw-bold">{{ $requestData->rate_with_tax ? number_format($requestData->rate_with_tax, 2) : 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">Rate (without Tax):</th><td><span class="text-secondary fw-bold">{{ $requestData->rate_without_tax ? number_format($requestData->rate_without_tax, 2) : 'N/A' }}</span></td></tr>
                                    <tr><th class="text-muted text-nowrap">No. of Persons:</th><td><span class="badge bg-dark">{{ $requestData->no_of_persons ?? 'N/A' }}</span></td></tr>
                                    <tr>
                                        <th class="text-muted text-nowrap">Attachment:</th>
                                        <td>
                                            @if($requestData->attachment)
                                                <a href="{{ asset('assets/uploads/hgo_requests/' . $requestData->attachment) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="fa fa-paperclip me-1"></i> View / Download File
                                                </a>
                                            @else
                                                <span class="text-muted">No Attachment Uploaded</span>
                                            @endif
                                        </td>
                                    </tr>
                                    {{-- <tr><th class="text-muted text-nowrap">Submitted On:</th><td>{{ $requestData->created_at ? $requestData->created_at->format('d-M-Y h:i A') : 'N/A' }}</td></tr> --}}
                                </table>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="card bg-light border-0 rounded-3 p-3">
                                <h5 class="text-dark fw-semibold mb-3 border-bottom pb-2"><i class="fa fa-calendar-check text-primary me-2"></i>Meal Types & Schedule</h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <table class="table table-borderless table-sm mb-0">
                                            <tr><th class="text-muted text-nowrap" style="width: 35%;">Start Date:</th><td><strong>{{ $requestData->start_date ? date('d-M-Y', strtotime($requestData->start_date)) : ($requestData->meal_date ? date('d-M-Y', strtotime($requestData->meal_date)) : 'N/A') }}</strong></td></tr>
                                            <tr><th class="text-muted text-nowrap">End Date:</th><td><strong>{{ $requestData->end_date ? date('d-M-Y', strtotime($requestData->end_date)) : 'N/A' }}</strong></td></tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-2"><strong class="text-muted">Selected Meal Type(s):</strong></div>
                                        @if($requestData->meal_type)
                                            @foreach(explode(',', $requestData->meal_type) as $mt)
                                                <span class="badge bg-soft-success text-dark me-1 mb-1 fs-6 p-2">{{ trim($mt) }}</span>
                                            @endforeach
                                        @else
                                            <span class="text-muted">N/A</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="card bg-light border-0 rounded-3 p-3 mb-3">
                                <h5 class="text-dark fw-semibold mb-2"><i class="fa fa-clipboard-list text-primary me-2"></i>Menu / Meal Details</h5>
                                <p class="mb-0 text-dark">{{ $requestData->menu_details ?: 'No menu details specified.' }}</p>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="card bg-light border-0 rounded-3 p-3">
                                <h5 class="text-dark fw-semibold mb-2"><i class="fa fa-comment-alt text-primary me-2"></i>Remarks</h5>
                                <p class="mb-0 text-dark">{{ $requestData->remarks ?: 'No remarks provided.' }}</p>
                            </div>
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </div>
</div>
@endsection