@extends('app_panel.layout.master')
@section('title', 'Package Bookings')
@section('header-title', 'Package Bookings')
@section('content')
    <div class="content-page">
        <div class="content">
            <div class="container">
                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">Package Bookings</h4>
                    </div>
                </div>
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Bookings List</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="datatable" class="table table-bordered dt-responsive nowrap align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>S:NO</th>
                                                <th>Applicant Name</th>
                                                <th>Phone</th>
                                                <th>Package</th>
                                                <th>Type</th>
                                                 <th>Room Type</th>
                                                <th>Documents</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($bookings as $booking)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td><strong>{{ $booking->full_name }}</strong></td>
                                                    <td>{{ $booking->phone }}</td>
                                                    <td>
                                                        @if ($booking->package)
                                                            {{ $booking->package->title }}
                                                        @else
                                                            <span class="badge bg-soft-primary text-primary border border-primary">Custom Request</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @php
                                                            $pType = strtolower($booking->package->type ?? $booking->package_type ?? 'N/A');
                                                        @endphp
                                                        @if (str_starts_with($pType, 'custom_') || str_contains($pType, 'custom'))
                                                            <span class="badge bg-purple text-white text-uppercase">{{ str_replace('_', ' ', $pType) }}</span>
                                                        @else
                                                            <span class="text-uppercase">{{ $pType }}</span>
                                                        @endif
                                                    </td>
                                                    <td class="text-capitalize">{{ $booking->room_type }}</td>
                                                    <td>
                                                        @if ($booking->passport_document_url)
                                                            <span class="badge bg-soft-primary text-primary border border-primary me-1 mb-1" title="Passport Copy Uploaded"><i class="mdi mdi-passport me-1"></i> Passport</span>
                                                        @endif
                                                        @if ($booking->documents_upload_url)
                                                            <span class="badge bg-soft-info text-info border border-info me-1 mb-1" title="Documents Uploaded"><i class="mdi mdi-file-document me-1"></i> Docs</span>
                                                        @endif
                                                        @if ($booking->payment_proof_url)
                                                            <span class="badge bg-soft-success text-success border border-success me-1 mb-1" title="Payment Proof Uploaded"><i class="mdi mdi-cash-check me-1"></i> Proof</span>
                                                        @endif
                                                        @if (!$booking->passport_document_url && !$booking->documents_upload_url && !$booking->payment_proof_url)
                                                            <span class="text-muted small">None</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if ($booking->status == 'confirmed')
                                                            <span class="badge bg-success">Confirmed</span>
                                                        @elseif($booking->status == 'cancelled')
                                                            <span class="badge bg-danger">Cancelled</span>
                                                        @else
                                                            <span class="badge bg-warning">Pending</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="d-flex gap-2">
                                                            <a href="{{ route('app.package-booking.show', $booking->id) }}"
                                                                class="btn btn-sm btn-outline-primary" title="View Details">
                                                                <i class="mdi mdi-eye"></i>
                                                            </a>
                                                            @if ($booking->status !== 'cancelled')
                                                                <form action="{{ route('app.package-booking.cancel', $booking->id) }}" method="POST">
                                                                    @csrf
                                                                    @method('PUT')
                                                                    <button type="submit" class="btn btn-sm btn-outline-warning"
                                                                        title="Cancel Booking"
                                                                        onclick="return confirm('Are you sure you want to cancel this booking?')">
                                                                        <i class="mdi mdi-cancel"></i>
                                                                    </button>
                                                                </form>
                                                            @endif
                                                            <form
                                                                action="{{ route('app.package-booking.delete', $booking->id) }}"
                                                                method="POST">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button class="btn btn-sm btn-outline-danger"
                                                                    title="Delete Booking"
                                                                    onclick="return confirm('Are you sure?')">
                                                                    <i class="mdi mdi-delete"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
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
