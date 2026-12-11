@extends('layout.master')
@section('title', 'Edit Service Details (Flight, Hotel, Transport, Visa)')

@section('content')
    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <div class="py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="fs-18 fw-semibold m-0">Edit Service Details</h4>
                        <p class="text-muted fs-12 mb-0">Booking #{{ $booking->booking_number ?? ('BK-' . $booking->id) }} &bull; {{ $booking->company->name ?? $booking->company->company_name ?? $booking->client->name ?? 'N/A' }}</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('booking.show', $booking->id) }}" class="btn btn-info btn-sm">
                            <i class="mdi mdi-eye me-1"></i> View Booking
                        </a>
                        <a href="{{ route('booking.index') }}" class="btn btn-secondary btn-sm">
                            <i class="mdi mdi-arrow-left me-1"></i> Back to Listing
                        </a>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $e)
                                <li>{{ $e }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                {{-- Informational Banner --}}
                <div class="booking-summary-bar mb-3 px-3 py-2 d-flex flex-wrap gap-2 align-items-center rounded justify-content-between"
                    style="background:#f0fdf4; border:1px solid #bbf7d0; font-size:13px;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="mdi mdi-information-outline text-success fs-5"></i>
                        <span>
                            <strong>Service Edit Mode:</strong> Update Flights, Hotels, Transport Routes, and Visa details.
                        </span>
                    </div>
                    <div class="d-flex gap-2">
                        <span class="badge bg-secondary text-white fs-11">
                            <i class="mdi mdi-lock me-1"></i>Package, Booking & Passengers: Read-Only
                        </span>
                        <span class="badge bg-success text-white fs-11">
                            <i class="mdi mdi-pencil me-1"></i>Flight, Hotel, Transport & Visa: Editable
                        </span>
                    </div>
                </div>

                <form action="{{ route('booking.update-details', $booking->id) }}" method="POST" id="bookingForm" enctype="multipart/form-data" novalidate>
                    @csrf
                    @method('PUT')

                    {{-- TAB NAV --}}
                    <ul class="nav nav-tabs booking-tabs mb-0" id="bookingTabs">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#tab-package">
                                <i class="mdi mdi-tag me-1"></i>Package <span class="badge bg-light text-muted ms-1 fs-10"><i class="mdi mdi-lock"></i></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab-details">
                                <i class="mdi mdi-card-account-details-outline me-1"></i>Booking Details <span class="badge bg-light text-muted ms-1 fs-10"><i class="mdi mdi-lock"></i></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab-persons">
                                <i class="mdi mdi-account-group me-1"></i>Main Passenger / Pax <span class="badge bg-light text-muted ms-1 fs-10"><i class="mdi mdi-lock"></i></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab-flight">
                                <i class="mdi mdi-airplane me-1"></i>Flight <span class="badge bg-soft-primary text-primary ms-1 fs-10"><i class="mdi mdi-pencil"></i></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab-hotel">
                                <i class="mdi mdi-hotel me-1"></i>Hotel <span class="badge bg-soft-primary text-primary ms-1 fs-10"><i class="mdi mdi-pencil"></i></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab-transport">
                                <i class="mdi mdi-bus me-1"></i>Transport <span class="badge bg-soft-primary text-primary ms-1 fs-10"><i class="mdi mdi-pencil"></i></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab-visa">
                                <i class="mdi mdi-passport me-1"></i>Visa <span class="badge bg-soft-primary text-primary ms-1 fs-10"><i class="mdi mdi-pencil"></i></span>
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content border border-top-0 rounded-bottom p-4 bg-white">

                        {{-- TAB 1: Package (READ-ONLY) --}}
                        <div class="tab-pane fade show active" id="tab-package">
                            <div class="alert alert-light border py-2 px-3 mb-3 text-muted" style="font-size:13px;">
                                <i class="mdi mdi-lock me-1 text-secondary"></i>
                                <strong>Package Information (Read-Only):</strong> Package selection and type cannot be edited here.
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Package</label>
                                    <input type="text" class="form-control" value="{{ $booking->package->name ?? ($booking->package_name ?? 'Package') }}{{ $booking->package && $booking->package->code ? ' (' . $booking->package->code . ')' : '' }}" readonly style="background:#f8f9fa;">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Package Year</label>
                                    <input type="text" class="form-control" value="{{ $booking->package_year ?? date('Y') }}" readonly style="background:#f8f9fa;">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Package Name</label>
                                    <input type="text" class="form-control" value="{{ $booking->package_name ?? ($booking->package->name ?? '') }}" readonly style="background:#f8f9fa;">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Package Type</label>
                                    <input type="text" class="form-control" value="Hajj" readonly style="background:#f8f9fa;">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Booking Status</label>
                                    <input type="text" class="form-control fw-bold" value="{{ ucfirst(str_replace('_', ' ', $booking->status)) }}" readonly style="background:#f8f9fa;">
                                    @if ($booking->status === 'rejected')
                                        <small class="text-warning d-block mt-1">
                                            <i class="mdi mdi-information-outline me-1"></i>Note: Updating details on this rejected booking will automatically move it back to <strong>Pending</strong> for re-review.
                                        </small>
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex justify-content-end mt-4">
                                <button type="button" class="btn btn-primary btn-next">Next <i
                                        class="mdi mdi-arrow-right ms-1"></i></button>
                            </div>
                        </div>

                        {{-- TAB 2: Booking Details (READ-ONLY) --}}
                        <div class="tab-pane fade" id="tab-details">
                            <div class="alert alert-light border py-2 px-3 mb-3 text-muted" style="font-size:13px;">
                                <i class="mdi mdi-lock me-1 text-secondary"></i>
                                <strong>Booking Details (Read-Only):</strong> Booking owner, guardian/care of, and contact details are locked.
                            </div>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Booking Owner</label>
                                    <input type="text" class="form-control" value="{{ $booking->company->company_name ?? $booking->company->name ?? ($booking->client->name ?? 'Direct Booking') }}" readonly style="background:#f8f9fa;">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Total Pax</label>
                                    <input type="text" class="form-control fw-bold text-primary" value="{{ $booking->no_of_pax ?? $booking->persons->count() }} Pax" readonly style="background:#f8f9fa;">
                                    <input type="hidden" name="no_of_pax" id="no_of_pax" value="{{ $booking->no_of_pax ?? 1 }}">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Care Of</label>
                                    <input type="text" class="form-control" value="{{ $booking->care_of ?? '—' }}" readonly style="background:#f8f9fa;">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Phone Number</label>
                                    <input type="text" class="form-control" value="{{ $booking->phone ?? '—' }}" readonly style="background:#f8f9fa;">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Emergency Phone</label>
                                    <input type="text" class="form-control" value="{{ $booking->emergency_phone ?? '—' }}" readonly style="background:#f8f9fa;">
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-secondary btn-prev"><i
                                        class="mdi mdi-arrow-left me-1"></i> Prev</button>
                                <button type="button" class="btn btn-primary btn-next">Next <i
                                        class="mdi mdi-arrow-right ms-1"></i></button>
                            </div>
                        </div>

                        {{-- TAB 3: Main Passenger / Pax (READ-ONLY) --}}
                        <div class="tab-pane fade" id="tab-persons">
                            <div class="alert alert-light border py-2 px-3 mb-3 text-muted" style="font-size:13px;">
                                <i class="mdi mdi-lock me-1 text-secondary"></i>
                                <strong>Main Passenger & Pilgrim Records (Read-Only):</strong> Pilgrim details, passport information, addresses, nominee data, bank accounts, and attached documents cannot be modified here.
                            </div>

                            <div id="personsList">
                                @php
                                    $existingPersons = $booking->persons->count() > 0 ? $booking->persons : collect([new \App\Models\BookingPerson()]);
                                @endphp
                                @foreach ($existingPersons as $i => $person)
                                <div class="person-card border rounded p-3 mb-3 bg-light shadow-sm" id="person_card_{{ $i }}">
                                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                        <strong class="text-primary fs-14">
                                            <i class="mdi mdi-account-circle me-1"></i> {{ $i === 0 ? 'Main Passenger' : 'Passenger ' . ($i + 1) }} — {{ $person->full_name ?? ($person->given_name . ' ' . $person->surname) }}
                                        </strong>
                                        <div class="d-flex gap-1 align-items-center">
                                            @if ($i === 0)
                                                <span class="badge bg-success text-white">Primary Applicant</span>
                                            @else
                                                <span class="badge bg-info text-white">Pax #{{ $i + 1 }}</span>
                                            @endif
                                            <span class="badge bg-secondary text-white"><i class="mdi mdi-lock"></i> Read-Only</span>
                                        </div>
                                    </div>

                                    {{-- 1. Personal & Passport Info --}}
                                    <h6 class="text-secondary fw-bold fs-12 mb-2"><i class="mdi mdi-card-account-details-outline me-1"></i> Personal & Passport Details</h6>
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Given Name</label>
                                            <input type="text" class="form-control form-control-sm" id="person_given_name_{{ $i }}" value="{{ $person->given_name }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Surname</label>
                                            <input type="text" class="form-control form-control-sm" id="person_surname_{{ $i }}" value="{{ $person->surname }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Full Name</label>
                                            <input type="text" class="form-control form-control-sm fw-semibold" id="person_name_{{ $i }}" value="{{ $person->full_name }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Father / Husband Name</label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $person->father_name ?? '—' }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Passport #</label>
                                            <input type="text" class="form-control form-control-sm fw-bold" id="person_passport_{{ $i }}" value="{{ $person->passport_number }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Passport Type</label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $person->passport_type == 'P' ? 'Ordinary (P)' : ($person->passport_type == 'S' ? 'Official (S)' : ($person->passport_type == 'D' ? 'Diplomatic (D)' : 'Ordinary (P)')) }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Passport Issue Date</label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $person->passport_issue_date ? \Carbon\Carbon::parse($person->passport_issue_date)->format('d M Y') : '—' }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Passport Expiry Date</label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $person->passport_expiry_date ? \Carbon\Carbon::parse($person->passport_expiry_date)->format('d M Y') : '—' }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Date of Birth</label>
                                            <input type="text" class="form-control form-control-sm" id="person_dob_{{ $i }}" value="{{ $person->dob ? \Carbon\Carbon::parse($person->dob)->format('d M Y') : '—' }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Age</label>
                                            <input type="text" class="form-control form-control-sm bg-white fw-bold text-primary" value="{{ $person->dob ? \Carbon\Carbon::parse($person->dob)->age . ' Years' : '—' }}" readonly>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Gender</label>
                                            <input type="text" class="form-control form-control-sm" value="{{ ucfirst($person->gender ?? '—') }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Marital Status</label>
                                            <input type="text" class="form-control form-control-sm" value="{{ ucfirst($person->marital_status ?? '—') }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">CNIC / B-Form</label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $person->cnic ?? '—' }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Blood Group</label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $person->blood_group ?? '—' }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Fiqa</label>
                                            <input type="text" class="form-control form-control-sm" value="{{ ucfirst($person->fiqa ?? '—') }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Hajj Application #</label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $person->hajj_app_no ?? '—' }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label" style="font-size:12px;">Phone / Mobile</label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $person->phone ?? '—' }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label" style="font-size:12px;">WhatsApp Number</label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $person->whatsapp_number ?? '—' }}" readonly style="background:#fff;">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label" style="font-size:12px;">Email Address</label>
                                            <input type="text" class="form-control form-control-sm" value="{{ $person->email ?? '—' }}" readonly style="background:#fff;">
                                        </div>
                                    </div>

                                    {{-- 2. Address & Location --}}
                                    <div class="border-top pt-2 mt-2 mb-3">
                                        <h6 class="text-secondary fw-bold fs-12 mb-2"><i class="mdi mdi-map-marker-radius-outline me-1"></i> Address Details</h6>
                                        <div class="row g-2">
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Province</label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $person->province ?? '—' }}" readonly style="background:#fff;">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">District</label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $person->district ?? '—' }}" readonly style="background:#fff;">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Tehsil</label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $person->tehsil ?? '—' }}" readonly style="background:#fff;">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">City</label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $person->city ?? '—' }}" readonly style="background:#fff;">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" style="font-size:12px;">Residential Address</label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $person->residential_address ?? '—' }}" readonly style="background:#fff;">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" style="font-size:12px;">Postal Address</label>
                                                <input type="text" class="form-control form-control-sm" value="{{ $person->postal_address ?? '—' }}" readonly style="background:#fff;">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 3. Nominee & Bank Details --}}
                                    <div class="border-top pt-2 mt-2 mb-3">
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <h6 class="text-secondary fw-bold fs-12 mb-2"><i class="mdi mdi-account-alert-outline me-1"></i> Nominee / Next of Kin</h6>
                                                <div class="p-2 border rounded bg-white" style="font-size:12px;">
                                                    <div><strong>Name:</strong> {{ $person->nominee_name ?? '—' }} ({{ $person->nominee_relation ?? 'N/A' }})</div>
                                                    <div><strong>CNIC:</strong> {{ $person->nominee_cnic ?? '—' }} | <strong>Mobile:</strong> {{ $person->nominee_mobile ?? '—' }}</div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <h6 class="text-secondary fw-bold fs-12 mb-2"><i class="mdi mdi-bank me-1"></i> Bank Account / IBAN</h6>
                                                <div class="p-2 border rounded bg-white" style="font-size:12px;">
                                                    <div><strong>Bank:</strong> {{ $person->bank_name ?? '—' }}</div>
                                                    <div><strong>Account / Title:</strong> {{ $person->account_number ?? '—' }}</div>
                                                    <div><strong>IBAN:</strong> {{ $person->iban ?? '—' }}</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 4. Documents Preview --}}
                                    <div class="border-top pt-2 mt-2">
                                        <h6 class="text-secondary fw-bold fs-12 mb-2"><i class="mdi mdi-file-document-multiple-outline me-1"></i> Uploaded Documents</h6>
                                        <div class="d-flex flex-wrap gap-2">
                                            @if($person->photo)
                                                <a href="{{ getMediaUrl($person->photo) }}" target="_blank" class="btn btn-sm btn-outline-success">
                                                    <i class="mdi mdi-account-box me-1"></i> Haji Photo
                                                </a>
                                            @else
                                                <span class="badge bg-light text-muted border p-2">No Photo</span>
                                            @endif

                                            @if($person->passport_photo)
                                                <a href="{{ getMediaUrl($person->passport_photo) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="mdi mdi-passport me-1"></i> Passport Page 1
                                                </a>
                                            @endif

                                            @if($person->cnic_front)
                                                <a href="{{ getMediaUrl($person->cnic_front) }}" target="_blank" class="btn btn-sm btn-outline-info">
                                                    <i class="mdi mdi-card-account-details me-1"></i> CNIC Front
                                                </a>
                                            @endif

                                            @if($person->cnic_back)
                                                <a href="{{ getMediaUrl($person->cnic_back) }}" target="_blank" class="btn btn-sm btn-outline-info">
                                                    <i class="mdi mdi-card-account-details me-1"></i> CNIC Back
                                                </a>
                                            @endif

                                            @if($person->medical_certificate)
                                                <a href="{{ getMediaUrl($person->medical_certificate) }}" target="_blank" class="btn btn-sm btn-outline-warning">
                                                    <i class="mdi mdi-medical-bag me-1"></i> Medical Certificate
                                                </a>
                                            @endif
                                        </div>
                                    </div>

                                </div>
                                @endforeach
                            </div>

                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-secondary btn-prev"><i
                                        class="mdi mdi-arrow-left me-1"></i> Prev</button>
                                <button type="button" class="btn btn-primary btn-next">Next <i
                                        class="mdi mdi-arrow-right ms-1"></i></button>
                            </div>
                        </div>

                        {{-- TAB 4: Flight (EDITABLE) --}}
                        <div class="tab-pane fade" id="tab-flight">

                            <div class="alert alert-primary py-2 px-3 mb-3" style="font-size:13px; background:#eff6ff; border-color:#bfdbfe;">
                                <i class="mdi mdi-airplane me-1 text-primary"></i>
                                <strong>Flight Schedules & Ticket Upload (Editable):</strong> You can update departure/arrival flight details, airline, PNR, dates, and air ticket attachments below.
                            </div>

                            {{-- DEPARTURE --}}
                            <div class="row g-3 mb-4">
                                <div class="col-12">
                                    <h6 class="text-primary border-bottom pb-2 fw-bold">
                                        <i class="mdi mdi-airplane-takeoff me-1"></i> Departure Info
                                    </h6>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Date of Departure</label>
                                    <input type="date" name="departure_date" class="form-control"
                                        value="{{ old('departure_date', $booking->departure_date) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Departure Flight #</label>
                                    <input type="text" name="departure_flight" class="form-control"
                                        value="{{ old('departure_flight', $booking->departure_flight) }}"
                                        placeholder="PK-301">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Time of Departure</label>
                                    <input type="time" name="departure_time" class="form-control"
                                        value="{{ old('departure_time', $booking->departure_time) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Airline</label>
                                    <select name="departure_airline" class="form-select">
                                        <option value="">-- Select --</option>
                                        @foreach (['PIA', 'Air Arabia', 'Emirates', 'Qatar Airways', 'FlyDubai', 'Saudia', 'Air Sial', 'Fly Jinnah', 'Other'] as $air)
                                            <option
                                                {{ old('departure_airline', $booking->departure_airline) == $air ? 'selected' : '' }}>
                                                {{ $air }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Departure PNR / Ticket #</label>
                                    <input type="text" name="departure_pnr" class="form-control"
                                        value="{{ old('departure_pnr', $booking->departure_pnr) }}" placeholder="ABC123">
                                </div>
                            </div>

                            {{-- ARRIVAL --}}
                            <div class="row g-3 mb-4">
                                <div class="col-12">
                                    <h6 class="text-primary border-bottom pb-2 fw-bold">
                                        <i class="mdi mdi-airplane-landing me-1"></i> Arrival Info
                                    </h6>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Date of Arrival</label>
                                    <input type="date" name="arrival_date" class="form-control"
                                        value="{{ old('arrival_date', $booking->arrival_date) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Arrival Flight #</label>
                                    <input type="text" name="arrival_flight" class="form-control"
                                        value="{{ old('arrival_flight', $booking->arrival_flight) }}"
                                        placeholder="PK-302">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Time of Arrival</label>
                                    <input type="time" name="arrival_time" class="form-control"
                                        value="{{ old('arrival_time', $booking->arrival_time) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Airline</label>
                                    <select name="arrival_airline" class="form-select">
                                        <option value="">-- Select --</option>
                                        @foreach (['PIA', 'Air Arabia', 'Emirates', 'Qatar Airways', 'FlyDubai', 'Saudia', 'Air Sial', 'Fly Jinnah', 'Other'] as $air)
                                            <option
                                                {{ old('arrival_airline', $booking->arrival_airline) == $air ? 'selected' : '' }}>
                                                {{ $air }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Arrival PNR / Ticket #</label>
                                    <input type="text" name="arrival_pnr" class="form-control"
                                        value="{{ old('arrival_pnr', $booking->arrival_pnr) }}" placeholder="XYZ456">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Upload Air Ticket / Flight Document</label>
                                    @if($booking->flight_attachment)
                                        <div class="mb-1"><a href="{{ getMediaUrl($booking->flight_attachment) }}" target="_blank" class="badge bg-primary text-white"><i class="mdi {{ Str::endsWith(strtolower($booking->flight_attachment), '.pdf') ? 'mdi-file-pdf-box' : 'mdi-file-image' }} me-1"></i>View Current Ticket</a></div>
                                    @endif
                                    <input type="hidden" name="old_flight_attachment" value="{{ $booking->flight_attachment }}">
                                    <input type="file" name="flight_attachment" class="form-control" accept="image/*,.pdf">
                                </div>
                            </div>

                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-secondary btn-prev">
                                    <i class="mdi mdi-arrow-left me-1"></i> Prev
                                </button>
                                <button type="button" class="btn btn-primary btn-next">
                                    Next <i class="mdi mdi-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </div>

                        {{-- TAB 5: Hotel (EDITABLE) --}}
                        <div class="tab-pane fade" id="tab-hotel">
                            <div class="alert alert-primary py-2 px-3 mb-3" style="font-size:13px; background:#eff6ff; border-color:#bfdbfe;">
                                <i class="mdi mdi-hotel me-1 text-primary"></i>
                                <strong>Hotels & Accommodations (Editable):</strong> Add, remove, or modify hotel assignments, room sharing, check-in/out dates, and hotel voucher documents.
                            </div>

                            <div id="hotelsList">
                                @foreach ($booking->hotels as $hotel)
                                    <div class="hotel-block border rounded p-3 mb-3 bg-light">
                                        <div class="d-flex justify-content-between mb-2">
                                            <h6 class="text-primary mb-0 fw-bold">
                                                <i class="mdi mdi-domain me-1"></i>{{ $hotel->location === 'makkah' ? 'Makkah Hotel' : ($hotel->location === 'madinah' ? 'Madinah Hotel' : ucfirst($hotel->location)) }}
                                            </h6>
                                            <button type="button" class="btn btn-outline-danger btn-sm remove-hotel">× Remove</button>
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label">Location</label>
                                                <select name="hotels[{{ $loop->index }}][location]" class="form-select">
                                                    <option value="makkah" {{ $hotel->location == 'makkah' ? 'selected' : '' }}>Makkah</option>
                                                    <option value="madinah" {{ $hotel->location == 'madinah' ? 'selected' : '' }}>Madinah</option>
                                                    <option value="azizia" {{ $hotel->location == 'azizia' ? 'selected' : '' }}>Azizia</option>
                                                    <option value="other" {{ $hotel->location == 'other' ? 'selected' : '' }}>Other</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Hotel Name</label>
                                                <input type="text" name="hotels[{{ $loop->index }}][hotel_name]"
                                                    class="form-control" value="{{ $hotel->hotel_name }}" placeholder="Hotel name">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Nights</label>
                                                <input type="number" name="hotels[{{ $loop->index }}][no_of_nights]"
                                                    class="form-control" value="{{ $hotel->no_of_nights }}"
                                                    min="1">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Room Type</label>
                                                <select name="hotels[{{ $loop->index }}][room_type]"
                                                    class="form-select room-type-select">
                                                    @foreach (['single', 'double', 'triple', 'quad', 'suite', 'sharing'] as $rt)
                                                        <option value="{{ $rt }}"
                                                            {{ strtolower($hotel->room_type) == $rt ? 'selected' : '' }}>
                                                            {{ ucfirst($rt) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label hotel-rooms-label">No. of Rooms</label>
                                                <input type="number" name="hotels[{{ $loop->index }}][no_of_rooms]"
                                                    class="form-control hotel-rooms-input" value="{{ $hotel->no_of_rooms }}"
                                                    min="1">
                                            </div>
                                            <div class="col-12 sharing-details-row" style="{{ strtolower($hotel->room_type) === 'sharing' ? '' : 'display: none;' }}">
                                                <div class="p-2 border border-info border-opacity-25 rounded bg-light">
                                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                                        <span class="fs-12 fw-bold text-primary">
                                                            <i class="mdi mdi-account-group me-1"></i> Sharing Room Allocation (Male &amp; Female)
                                                        </span>
                                                        <small class="text-muted fs-11">Enter rooms / beds for Male &amp; Female (Auto-sums to Total Rooms)</small>
                                                    </div>
                                                    <div class="row g-2 align-items-center">
                                                        <div class="col-md-4">
                                                            <label class="form-label fs-12 mb-1 text-primary fw-semibold">
                                                                <i class="mdi mdi-gender-male me-1"></i> Male Rooms / Beds
                                                            </label>
                                                            <input type="number" name="hotels[{{ $loop->index }}][male_beds]"
                                                                class="form-control form-control-sm sharing-male-input border-primary fw-bold"
                                                                value="{{ old("hotels.{$loop->index}.male_beds", $hotel->male_beds ?? 0) }}" min="0" placeholder="0">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fs-12 mb-1 text-danger fw-semibold">
                                                                <i class="mdi mdi-gender-female me-1"></i> Female Rooms / Beds
                                                            </label>
                                                            <input type="number" name="hotels[{{ $loop->index }}][female_beds]"
                                                                class="form-control form-control-sm sharing-female-input border-danger fw-bold"
                                                                value="{{ old("hotels.{$loop->index}.female_beds", $hotel->female_beds ?? 0) }}" min="0" placeholder="0">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fs-12 mb-1 text-dark fw-semibold">
                                                                <i class="mdi mdi-calculator me-1"></i> Total Sharing Rooms
                                                            </label>
                                                            <input type="number" class="form-control form-control-sm sharing-total-display fw-bold bg-white text-center"
                                                                value="{{ old("hotels.{$loop->index}.no_of_rooms", $hotel->no_of_rooms ?? 0) }}" readonly>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Check In</label>
                                                <input type="date" name="hotels[{{ $loop->index }}][check_in]"
                                                    class="form-control" value="{{ $hotel->check_in }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Check Out</label>
                                                <input type="date" name="hotels[{{ $loop->index }}][check_out]"
                                                    class="form-control" value="{{ $hotel->check_out }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Hotel Voucher / Receipt</label>
                                                @if($hotel->hotel_voucher)
                                                    <div class="mb-1"><a href="{{ getMediaUrl($hotel->hotel_voucher) }}" target="_blank" class="badge bg-primary text-white">View Current Voucher</a></div>
                                                @endif
                                                <input type="hidden" name="hotels[{{ $loop->index }}][old_hotel_voucher]" value="{{ $hotel->hotel_voucher }}">
                                                <input type="file" name="hotels[{{ $loop->index }}][hotel_voucher]" class="form-control" accept="image/*,.pdf">
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="addHotel">
                                <i class="mdi mdi-plus-circle me-1"></i> + Add Hotel Option
                            </button>

                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-secondary btn-prev"><i
                                        class="mdi mdi-arrow-left me-1"></i> Prev</button>
                                <button type="button" class="btn btn-primary btn-next">Next <i
                                        class="mdi mdi-arrow-right ms-1"></i></button>
                            </div>
                        </div>

                        {{-- TAB 6: Transport (EDITABLE) --}}
                        <div class="tab-pane fade" id="tab-transport">
                            <div class="alert alert-primary py-2 px-3 mb-3" style="font-size:13px; background:#eff6ff; border-color:#bfdbfe;">
                                <i class="mdi mdi-bus me-1 text-primary"></i>
                                <strong>Transport Routes & Vehicles (Editable):</strong> Add, remove, or modify transport arrangements, vehicles, notes, and ticket attachments.
                            </div>

                            <div id="routesList">
                                @forelse($booking->transports as $i => $t)
                                    <div class="route-block border rounded p-3 mb-2 bg-light">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold text-dark fs-12"><i class="mdi mdi-map-marker-distance me-1 text-primary"></i> Route #{{ $i + 1 }}</span>
                                            @if ($loop->index > 0 || $booking->transports->count() > 1)
                                                <button type="button" class="btn btn-outline-danger btn-sm remove-route py-0 px-2">×</button>
                                            @endif
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-5">
                                                <label class="form-label">Route</label>
                                                <input type="text" name="transports[{{ $i }}][route]"
                                                    class="form-control" value="{{ $t->route }}" placeholder="e.g. Jeddah → Makkah">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Transport Type</label>
                                                <select name="transports[{{ $i }}][transport_type]"
                                                    class="form-select">
                                                    @foreach (['private_car' => 'Private Car', 'bus' => 'Bus / Coach', 'train' => 'Train', 'shared_van' => 'Shared Van', 'taxi' => 'Taxi', 'flight' => 'Flight'] as $val => $lbl)
                                                        <option value="{{ $val }}"
                                                            {{ $t->transport_type == $val ? 'selected' : '' }}>
                                                            {{ $lbl }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Notes</label>
                                                <input type="text" name="transports[{{ $i }}][notes]"
                                                    class="form-control" value="{{ $t->notes }}" placeholder="Vehicle # / Notes">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Transport Ticket / Receipt</label>
                                                @if($t->transport_ticket)
                                                    <div class="mb-1"><a href="{{ getMediaUrl($t->transport_ticket) }}" target="_blank" class="badge bg-primary text-white">View Current Ticket</a></div>
                                                @endif
                                                <input type="hidden" name="transports[{{ $i }}][old_transport_ticket]" value="{{ $t->transport_ticket }}">
                                                <input type="file" name="transports[{{ $i }}][transport_ticket]" class="form-control" accept="image/*,.pdf">
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="route-block border rounded p-3 mb-2 bg-light">
                                        <div class="row g-3">
                                            <div class="col-md-5">
                                                <label class="form-label">Route</label>
                                                <input type="text" name="transports[0][route]" class="form-control"
                                                    placeholder="e.g. Jeddah Airport → Makkah Hotel">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Transport Type</label>
                                                <select name="transports[0][transport_type]" class="form-select">
                                                    <option value="private_car">Private Car</option>
                                                    <option value="bus" selected>Bus / Coach</option>
                                                    <option value="train">Train</option>
                                                    <option value="shared_van">Shared Van</option>
                                                    <option value="taxi">Taxi</option>
                                                    <option value="flight">Flight</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Notes</label>
                                                <input type="text" name="transports[0][notes]" class="form-control"
                                                    placeholder="Optional">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label">Transport Ticket / Receipt</label>
                                                <input type="file" name="transports[0][transport_ticket]" class="form-control" accept="image/*,.pdf">
                                            </div>
                                        </div>
                                    </div>
                                @endforelse
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="addRoute">
                                <i class="mdi mdi-plus-circle me-1"></i> + Add Transport Route
                            </button>

                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-secondary btn-prev"><i
                                        class="mdi mdi-arrow-left me-1"></i> Prev</button>
                                <button type="button" class="btn btn-primary btn-next">Next <i
                                        class="mdi mdi-arrow-right ms-1"></i></button>
                            </div>
                        </div>

                        {{-- TAB 7: Visa (EDITABLE - LAST TAB) --}}
                        <div class="tab-pane fade" id="tab-visa">
                            <div class="alert alert-primary py-2 px-3 mb-3" style="font-size:13px; background:#eff6ff; border-color:#bfdbfe;">
                                <i class="mdi mdi-passport me-1 text-primary"></i>
                                <strong>Visa Applications & Statuses (Editable):</strong> Update visa details, application status, issuing company/shirka, and upload visa e-visas / PDFs.
                            </div>

                            <div id="visasList">
                                @php
                                    $visasToRenderCount = max($booking->visas->count(), $booking->persons->count(), $booking->no_of_pax ?: 1);
                                @endphp
                                @for ($i = 0; $i < $visasToRenderCount; $i++)
                                    @php
                                        $visaObj = $booking->visas[$i] ?? null;
                                        $personObj = $booking->persons[$i] ?? null;
                                        $passNum = $visaObj?->passport_number ?? ($personObj?->passport_number ?? '');
                                        $givenName = $personObj?->given_name ?? '';
                                        $surname = $personObj?->surname ?? '';
                                        $personName = $personObj ? trim($givenName . ' ' . $surname) : ($personObj?->full_name ?? '');
                                        $fullName = $visaObj?->given_name ?? ($personName ?: '');
                                        $dob = ($visaObj && $visaObj->date_of_birth) 
                                            ? \Carbon\Carbon::parse($visaObj->date_of_birth)->format('Y-m-d') 
                                            : (($personObj && $personObj->dob) ? \Carbon\Carbon::parse($personObj->dob)->format('Y-m-d') : '');
                                    @endphp
                                    <div class="visa-card mb-3" id="visa_card_{{ $i }}">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <strong class="text-warning visa-title" style="font-size:13px;">
                                                <i class="mdi mdi-passport me-1"></i> Visa {{ $i + 1 }}: {{ $fullName ?: 'Passenger ' . ($i + 1) }}
                                            </strong>
                                            <button type="button" class="btn btn-outline-danger btn-sm remove-visa-card">× Remove</button>
                                        </div>
                                        <div class="row g-2 mt-1">
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Passport Number</label>
                                                <input type="text" name="visas[{{ $i }}][passport_number]"
                                                    class="form-control form-control-sm"
                                                    value="{{ old('visas.'.$i.'.passport_number', $passNum) }}" placeholder="Passport #">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Full Name</label>
                                                <input type="text" name="visas[{{ $i }}][given_name]"
                                                    class="form-control form-control-sm"
                                                    value="{{ old('visas.'.$i.'.given_name', $fullName) }}" placeholder="Full Name">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Date of Birth</label>
                                                <input type="date" name="visas[{{ $i }}][date_of_birth]"
                                                    class="form-control form-control-sm"
                                                    value="{{ old('visas.'.$i.'.date_of_birth', $dob) }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Company / Shirka</label>
                                                <input type="text" name="visas[{{ $i }}][company]"
                                                    class="form-control form-control-sm" value="{{ old('visas.'.$i.'.company', $visaObj?->company ?? '') }}" placeholder="Company">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Send To</label>
                                                <select name="visas[{{ $i }}][send_to]"
                                                    class="form-select form-select-sm">
                                                    <option value="">-- Select --</option>
                                                    @foreach (['shirka' => 'Shirka', 'consulate' => 'Consulate', 'both' => 'Both'] as $val => $lbl)
                                                        <option value="{{ $val }}"
                                                            {{ old('visas.'.$i.'.send_to', $visaObj?->send_to ?? '') == $val ? 'selected' : '' }}>
                                                            {{ $lbl }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Status</label>
                                                <select name="visas[{{ $i }}][status]"
                                                    class="form-select form-select-sm">
                                                    @foreach (['pending' => 'Pending', 'submitted' => 'Submitted', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $val => $lbl)
                                                        <option value="{{ $val }}"
                                                            {{ old('visas.'.$i.'.status', $visaObj?->status ?? 'pending') == $val ? 'selected' : '' }}>
                                                            {{ $lbl }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" style="font-size:12px;">Visa Attachment (e.g. Visa PDF / Image)</label>
                                                @if($visaObj && $visaObj->visa_attachment)
                                                    <div class="mb-1"><a href="{{ getMediaUrl($visaObj->visa_attachment) }}" target="_blank" class="badge bg-primary text-white">View Current Visa</a></div>
                                                @endif
                                                <input type="hidden" name="visas[{{ $i }}][old_visa_attachment]" value="{{ $visaObj?->visa_attachment ?? '' }}">
                                                <input type="file" name="visas[{{ $i }}][visa_attachment]" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                        </div>
                                    </div>
                                @endfor
                            </div>
                            <button type="button" class="btn btn-outline-warning btn-sm mt-2" id="addVisaBtn">
                                <i class="mdi mdi-plus-circle me-1"></i> + Add Visa Row
                            </button>

                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-secondary btn-prev">
                                    <i class="mdi mdi-arrow-left me-1"></i> Prev
                                </button>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('booking.show', $booking->id) }}" class="btn btn-secondary">Cancel</a>
                                    <button type="submit" class="btn btn-success px-5">
                                        <i class="mdi mdi-content-save me-1"></i> Save Service Details
                                    </button>
                                </div>
                            </div>
                        </div>

                    </div>{{-- end tab-content --}}
                </form>
            </div>
        </div>
    </div>

    <style>
        .booking-tabs .nav-link {
            color: #555;
            font-size: 13px;
            padding: 8px 14px;
            border-bottom: none;
        }

        .booking-tabs .nav-link.active {
            color: #0d6efd;
            font-weight: 600;
            border-color: #dee2e6 #dee2e6 #fff;
            background: #fff;
        }

        .tab-content {
            min-height: 380px;
        }

        .person-card {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 10px;
        }

        .visa-card {
            background: #fff8f0;
            border: 1px solid #fde8c8;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 10px;
        }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const packagesData     = @json($packages);
        const existingVisas    = @json($booking->visas);

        function updatePersonFullName(idx) {
            const given = document.getElementById(`person_given_name_${idx}`)?.value || '';
            const sur   = document.getElementById(`person_surname_${idx}`)?.value || '';
            const combined = [given.trim(), sur.trim()].filter(Boolean).join(' ');
            const el = document.getElementById(`person_name_${idx}`);
            if (el) el.value = combined;
        }

        function setSelectValueWithFallback(selectEl, val) {
            if (!selectEl || !val) return;
            const strVal = String(val).trim();
            let found = false;
            for (let i = 0; i < selectEl.options.length; i++) {
                const opt = selectEl.options[i];
                if (opt.value.toLowerCase() === strVal.toLowerCase() || opt.text.toLowerCase() === strVal.toLowerCase()) {
                    selectEl.selectedIndex = i;
                    found = true;
                    break;
                }
            }
            if (!found) {
                const newOpt = new Option(strVal, strVal, true, true);
                selectEl.add(newOpt);
            }
        }

        function onPackageSelectChange(sel) {
            const pkgId = parseInt(sel.value);
            if (!pkgId) return;

            const pkg = packagesData.find(p => p.id == pkgId);
            if (!pkg) return;

            if (document.getElementById('package_name')) {
                document.getElementById('package_name').value = pkg.name || '';
            }
            if (document.getElementById('package_year') && pkg.year) {
                document.getElementById('package_year').value = pkg.year;
            }
            if (document.getElementById('package_type')) {
                document.getElementById('package_type').value = 'hajj';
            }

            // Flights
            const flights = pkg.transport_flights || pkg.transportFlights || [];
            if (flights.length > 0) {
                const depFlight = flights[0];
                if (depFlight) {
                    setSelectValueWithFallback(document.querySelector('select[name="departure_airline"]'), depFlight.airline);
                    const depFl = document.querySelector('input[name="departure_flight"]') || document.querySelector('input[name="departure_flight_no"]');
                    if (depFl) depFl.value = depFlight.flight_no || '';
                    const depDate = document.querySelector('input[name="departure_date"]');
                    if (depDate && depFlight.departure_date) depDate.value = String(depFlight.departure_date).substring(0, 10);
                    const depTime = document.querySelector('input[name="departure_time"]');
                    if (depTime && depFlight.departure_time) depTime.value = String(depFlight.departure_time).substring(0, 5);
                    const depPnr = document.querySelector('input[name="departure_pnr"]');
                    if (depPnr) depPnr.value = depFlight.pnr_no || '';
                }
                const arrFlight = flights[1] || depFlight;
                if (arrFlight) {
                    setSelectValueWithFallback(document.querySelector('select[name="arrival_airline"]'), arrFlight.airline);
                    const arrFl = document.querySelector('input[name="arrival_flight"]') || document.querySelector('input[name="arrival_flight_no"]');
                    if (arrFl) arrFl.value = arrFlight.arrival_flight || arrFlight.flight_no || '';
                    const arrDate = document.querySelector('input[name="arrival_date"]');
                    const aDate = arrFlight.arrival_date || arrFlight.departure_date;
                    if (arrDate && aDate) arrDate.value = String(aDate).substring(0, 10);
                    const arrTime = document.querySelector('input[name="arrival_time"]');
                    if (arrTime && arrFlight.arrival_time) arrTime.value = String(arrFlight.arrival_time).substring(0, 5);
                    const arrPnr = document.querySelector('input[name="arrival_pnr"]');
                    if (arrPnr) arrPnr.value = arrFlight.pnr_no || '';
                }
            }

            // Accommodations / Hotels
            const accommodations = pkg.accommodations || [];
            const hotelsList = document.getElementById('hotelsList');
            if (hotelsList && accommodations.length > 0) {
                hotelsList.innerHTML = '';
                accommodations.forEach((acc, idx) => {
                    let loc = 'other';
                    if (acc.place) {
                        const p = String(acc.place).toLowerCase();
                        if (p.includes('makkah')) loc = 'makkah';
                        else if (p.includes('madin')) loc = 'madinah';
                        else if (p.includes('aziz')) loc = 'azizia';
                        else loc = 'other';
                    } else {
                        loc = idx === 0 ? 'makkah' : (idx === 1 ? 'madinah' : 'other');
                    }

                    const hotelName = (acc.hotel && acc.hotel.name) ? acc.hotel.name : (acc.hotel_name || acc.accommodation_type || '');
                    const rawRoomType = String(acc.sharing_type || acc.room_type || 'double').toLowerCase();
                    let roomType = 'double';
                    if (rawRoomType.includes('single')) roomType = 'single';
                    else if (rawRoomType.includes('triple')) roomType = 'triple';
                    else if (rawRoomType.includes('quad')) roomType = 'quad';
                    else if (rawRoomType.includes('suite')) roomType = 'suite';
                    else if (rawRoomType.includes('sharing')) roomType = 'sharing';

                    let checkIn = acc.check_in ? String(acc.check_in).substring(0, 10) : '';
                    let checkOut = acc.check_out ? String(acc.check_out).substring(0, 10) : '';
                    let nights = acc.nights || acc.days || 1;

                    if (checkIn && checkOut) {
                        const dIn = new Date(checkIn);
                        const dOut = new Date(checkOut);
                        const diff = Math.round((dOut.getTime() - dIn.getTime()) / (1000 * 3600 * 24));
                        if (!isNaN(diff) && diff >= 0) nights = diff;
                    } else if (checkIn && nights && !checkOut) {
                        const dIn = new Date(checkIn);
                        dIn.setDate(dIn.getDate() + parseInt(nights));
                        const year = dIn.getFullYear();
                        const month = String(dIn.getMonth() + 1).padStart(2, '0');
                        const day = String(dIn.getDate()).padStart(2, '0');
                        checkOut = `${year}-${month}-${day}`;
                    } else if (checkOut && nights && !checkIn) {
                        const dOut = new Date(checkOut);
                        dOut.setDate(dOut.getDate() - parseInt(nights));
                        const year = dOut.getFullYear();
                        const month = String(dOut.getMonth() + 1).padStart(2, '0');
                        const day = String(dOut.getDate()).padStart(2, '0');
                        checkIn = `${year}-${month}-${day}`;
                    }

                    hotelsList.insertAdjacentHTML('beforeend', `
                        <div class="hotel-block border rounded p-3 mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <h6 class="text-primary mb-0">${acc.place || 'Hotel Option ' + (idx + 1)}</h6>
                                <button type="button" class="btn btn-outline-danger btn-sm remove-hotel">× Remove</button>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Location</label>
                                    <select name="hotels[${idx}][location]" class="form-select">
                                        <option value="makkah" ${loc === 'makkah' ? 'selected' : ''}>Makkah</option>
                                        <option value="madinah" ${loc === 'madinah' ? 'selected' : ''}>Madinah</option>
                                        <option value="azizia" ${loc === 'azizia' ? 'selected' : ''}>Azizia</option>
                                        <option value="other" ${loc === 'other' ? 'selected' : ''}>Other</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Hotel Name</label>
                                    <input type="text" name="hotels[${idx}][hotel_name]" class="form-control" value="${hotelName}" placeholder="Hotel name">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Nights</label>
                                    <input type="number" name="hotels[${idx}][no_of_nights]" class="form-control" value="${nights}" min="1">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Room Type</label>
                                    <select name="hotels[${idx}][room_type]" class="form-select room-type-select">
                                        <option value="single" ${roomType === 'single' ? 'selected' : ''}>Single</option>
                                        <option value="double" ${roomType === 'double' ? 'selected' : ''}>Double</option>
                                        <option value="triple" ${roomType === 'triple' ? 'selected' : ''}>Triple</option>
                                        <option value="quad" ${roomType === 'quad' ? 'selected' : ''}>Quad</option>
                                        <option value="suite" ${roomType === 'suite' ? 'selected' : ''}>Suite</option>
                                        <option value="sharing" ${roomType === 'sharing' ? 'selected' : ''}>Sharing</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label hotel-rooms-label">No. of Rooms</label>
                                    <input type="number" name="hotels[${idx}][no_of_rooms]" class="form-control hotel-rooms-input" value="1" min="1">
                                </div>
                                <div class="col-12 sharing-details-row" style="${roomType === 'sharing' ? '' : 'display: none;'}">
                                    <div class="p-2 border border-info border-opacity-25 rounded bg-light">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fs-12 fw-bold text-primary">
                                                <i class="mdi mdi-account-group me-1"></i> Sharing Room Allocation (Male &amp; Female)
                                            </span>
                                            <small class="text-muted fs-11">Enter rooms / beds for Male &amp; Female (Auto-sums to Total Rooms)</small>
                                        </div>
                                        <div class="row g-2 align-items-center">
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 mb-1 text-primary fw-semibold">
                                                    <i class="mdi mdi-gender-male me-1"></i> Male Rooms / Beds
                                                </label>
                                                <input type="number" name="hotels[${idx}][male_beds]" class="form-control form-control-sm sharing-male-input border-primary fw-bold" value="0" min="0" placeholder="0">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 mb-1 text-danger fw-semibold">
                                                    <i class="mdi mdi-gender-female me-1"></i> Female Rooms / Beds
                                                </label>
                                                <input type="number" name="hotels[${idx}][female_beds]" class="form-control form-control-sm sharing-female-input border-danger fw-bold" value="0" min="0" placeholder="0">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 mb-1 text-dark fw-semibold">
                                                    <i class="mdi mdi-calculator me-1"></i> Total Sharing Rooms
                                                </label>
                                                <input type="number" class="form-control form-control-sm sharing-total-display fw-bold bg-white text-center" value="0" readonly>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Check In</label>
                                    <input type="date" name="hotels[${idx}][check_in]" class="form-control" value="${checkIn}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Check Out</label>
                                    <input type="date" name="hotels[${idx}][check_out]" class="form-control" value="${checkOut}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Hotel Voucher / Booking Confirmation</label>
                                    <input type="file" name="hotels[${idx}][hotel_voucher]" class="form-control" accept="image/*,.pdf">
                                </div>
                            </div>
                        </div>
                    `);
                });
                refreshAllHotelSharingStates();
            }

            // Transports & Trains
            const transports = pkg.transports || [];
            const trains = pkg.transport_trains || pkg.transportTrains || [];
            const routesList = document.getElementById('routesList');
            if (routesList && (transports.length > 0 || trains.length > 0)) {
                routesList.innerHTML = '';
                let trCount = 0;

                transports.forEach((tr) => {
                    const rawType = (tr.type || 'bus').toLowerCase();
                    let trType = 'bus';
                    if (rawType.includes('car') || rawType.includes('private')) trType = 'private_car';
                    else if (rawType.includes('train')) trType = 'train';
                    else if (rawType.includes('van') || rawType.includes('shared')) trType = 'shared_van';
                    else if (rawType.includes('taxi')) trType = 'taxi';
                    else if (rawType.includes('flight')) trType = 'flight';
                    else trType = 'bus';

                    const routeName = tr.route || (tr.departure && tr.arrival ? `${tr.departure} → ${tr.arrival}` : (tr.vehicle || 'Transport Route'));
                    const notes = tr.vehicle || tr.notes || '';

                    routesList.insertAdjacentHTML('beforeend', `
                        <div class="route-block border rounded p-3 mb-2">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted small">Route ${trCount + 1}</span>
                                <button type="button" class="btn btn-outline-danger btn-sm remove-route">× Remove</button>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label">Route</label>
                                    <input type="text" name="transports[${trCount}][route]" class="form-control" value="${routeName}" placeholder="Route">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Transport Type</label>
                                    <select name="transports[${trCount}][transport_type]" class="form-select">
                                        <option value="private_car" ${trType === 'private_car' ? 'selected' : ''}>Private Car</option>
                                        <option value="bus" ${trType === 'bus' ? 'selected' : ''}>Bus / Coach</option>
                                        <option value="train" ${trType === 'train' ? 'selected' : ''}>Train</option>
                                        <option value="shared_van" ${trType === 'shared_van' ? 'selected' : ''}>Shared Van</option>
                                        <option value="taxi" ${trType === 'taxi' ? 'selected' : ''}>Taxi</option>
                                        <option value="flight" ${trType === 'flight' ? 'selected' : ''}>Flight</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Notes</label>
                                    <input type="text" name="transports[${trCount}][notes]" class="form-control" value="${notes}" placeholder="Optional">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Transport Ticket / Receipt</label>
                                    <input type="file" name="transports[${trCount}][transport_ticket]" class="form-control" accept="image/*,.pdf">
                                </div>
                            </div>
                        </div>
                    `);
                    trCount++;
                });

                trains.forEach((t) => {
                    const routeStr = (t.origin && t.destination) ? `${t.origin} → ${t.destination}` : (t.railway || t.route || 'Train Route');
                    const notes = `${t.railway || ''} ${t.train_no ? 'No: ' + t.train_no : ''}`.trim();

                    routesList.insertAdjacentHTML('beforeend', `
                        <div class="route-block border rounded p-3 mb-2">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted small">Route ${trCount + 1} (Train)</span>
                                <button type="button" class="btn btn-outline-danger btn-sm remove-route">× Remove</button>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label">Route</label>
                                    <input type="text" name="transports[${trCount}][route]" class="form-control" value="${routeStr}" placeholder="Route">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Transport Type</label>
                                    <select name="transports[${trCount}][transport_type]" class="form-select">
                                        <option value="train" selected>Train</option>
                                        <option value="private_car">Private Car</option>
                                        <option value="bus">Bus / Coach</option>
                                        <option value="shared_van">Shared Van</option>
                                        <option value="taxi">Taxi</option>
                                        <option value="flight">Flight</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Notes</label>
                                    <input type="text" name="transports[${trCount}][notes]" class="form-control" value="${notes}" placeholder="Optional">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Transport Ticket / Receipt</label>
                                    <input type="file" name="transports[${trCount}][transport_ticket]" class="form-control" accept="image/*,.pdf">
                                </div>
                            </div>
                        </div>
                    `);
                    trCount++;
                });
            }
        }

        function activateTab(idx) {
            const tabs = Array.from(document.querySelectorAll('#bookingTabs .nav-link'));
            if (idx < 0 || idx >= tabs.length) return;

            const tabEl = tabs[idx];

            // 1. Toggle Active Nav Link
            tabs.forEach(t => t.classList.remove('active'));
            tabEl.classList.add('active');

            // 2. Toggle Target Tab Pane
            const targetId = tabEl.getAttribute('href') || tabEl.getAttribute('data-bs-target');
            if (targetId) {
                const panes = document.querySelectorAll('.tab-content .tab-pane');
                panes.forEach(p => p.classList.remove('show', 'active'));
                const targetPane = document.querySelector(targetId);
                if (targetPane) {
                    targetPane.classList.add('show', 'active');
                }
            }

            // 3. Trigger Bootstrap Tab instance if present
            if (window.bootstrap && bootstrap.Tab) {
                try {
                    bootstrap.Tab.getOrCreateInstance(tabEl).show();
                } catch(err) {}
            }

            if (targetId === '#tab-visa' && typeof syncVisas === 'function') syncVisas();

            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-next, .btn-prev');
            if (!btn) return;
            e.preventDefault();
            e.stopPropagation();

            const tabs = Array.from(document.querySelectorAll('#bookingTabs .nav-link'));
            const cur = tabs.findIndex(t => t.classList.contains('active'));
            if (btn.classList.contains('btn-next')) {
                activateTab(cur + 1);
            } else {
                activateTab(cur - 1);
            }
        });

        function buildVisaCardHtml(idx, data = {}, titleLabel = '') {
            const passNum = data.passport_number || '';
            const fullName = data.given_name || data.full_name || '';
            const dob = data.date_of_birth || '';
            const company = data.company || '';
            const sendTo = data.send_to || '';
            const status = data.status || 'pending';
            const oldAttachment = data.visa_attachment || data.old_visa_attachment || '';
            const title = titleLabel || `Visa ${idx + 1}`;

            let attachmentHtml = '';
            if (oldAttachment) {
                const visaUrl = (oldAttachment.startsWith('http://') || oldAttachment.startsWith('https://') || oldAttachment.startsWith('/') || oldAttachment.startsWith('assets/'))
                    ? (oldAttachment.startsWith('assets/') ? '/' + oldAttachment : oldAttachment)
                    : (oldAttachment.startsWith('storage/') ? '/' + oldAttachment : '/assets/uploads/' + oldAttachment);
                attachmentHtml = `<div class="mb-1"><a href="${visaUrl}" target="_blank" class="badge bg-primary text-white">View Current Visa</a></div>`;
            }

            return `
            <div class="visa-card mb-3" id="visa_card_${idx}">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <strong class="text-warning visa-title" style="font-size:13px;">
                        <i class="mdi mdi-passport me-1"></i> ${title}
                    </strong>
                    <button type="button" class="btn btn-outline-danger btn-sm remove-visa-card">× Remove</button>
                </div>
                <div class="row g-2 mt-1">
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Passport Number</label>
                        <input type="text" name="visas[${idx}][passport_number]"
                            class="form-control form-control-sm"
                            value="${passNum}" placeholder="Passport #">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Full Name</label>
                        <input type="text" name="visas[${idx}][given_name]"
                            class="form-control form-control-sm"
                            value="${fullName}" placeholder="Full Name">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Date of Birth</label>
                        <input type="date" name="visas[${idx}][date_of_birth]"
                            class="form-control form-control-sm"
                            value="${dob}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Company / Shirka</label>
                        <input type="text" name="visas[${idx}][company]"
                            class="form-control form-control-sm"
                            value="${company}" placeholder="Company">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Send To</label>
                        <select name="visas[${idx}][send_to]" class="form-select form-select-sm">
                            <option value="">-- Select --</option>
                            <option value="shirka" ${sendTo === 'shirka' ? 'selected' : ''}>Shirka</option>
                            <option value="consulate" ${sendTo === 'consulate' ? 'selected' : ''}>Consulate</option>
                            <option value="both" ${sendTo === 'both' ? 'selected' : ''}>Both</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" style="font-size:12px;">Status</label>
                        <select name="visas[${idx}][status]" class="form-select form-select-sm">
                            <option value="pending" ${status === 'pending' ? 'selected' : ''}>Pending</option>
                            <option value="submitted" ${status === 'submitted' ? 'selected' : ''}>Submitted</option>
                            <option value="approved" ${status === 'approved' ? 'selected' : ''}>Approved</option>
                            <option value="rejected" ${status === 'rejected' ? 'selected' : ''}>Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" style="font-size:12px;">Visa Attachment (e.g. Visa PDF / Image)</label>
                        ${attachmentHtml}
                        <input type="hidden" name="visas[${idx}][old_visa_attachment]" value="${oldAttachment}">
                        <input type="file" name="visas[${idx}][visa_attachment]" class="form-control form-control-sm" accept="image/*,.pdf">
                    </div>
                </div>
            </div>`;
        }

        function syncVisas() {
            const pax = parseInt(document.getElementById('no_of_pax')?.value) || 1;
            const list = document.getElementById('visasList');
            if (!list) return;

            let cards = list.querySelectorAll('.visa-card');
            
            for (let i = cards.length; i < pax; i++) {
                const v = existingVisas[i] || {};
                const surname = document.getElementById(`person_surname_${i}`)?.value || '';
                const givenName = document.getElementById(`person_given_name_${i}`)?.value || '';
                const personName = v.given_name || ((givenName + ' ' + surname).trim() || document.getElementById(`person_name_${i}`)?.value || '');
                const personPass = v.passport_number || document.getElementById(`person_passport_${i}`)?.value || '';
                const personDob = v.date_of_birth || document.getElementById(`person_dob_${i}`)?.value || '';

                list.insertAdjacentHTML('beforeend', buildVisaCardHtml(i, {
                    given_name: personName,
                    passport_number: personPass,
                    date_of_birth: personDob,
                    company: v.company || '',
                    send_to: v.send_to || '',
                    status: v.status || 'pending',
                    visa_attachment: v.visa_attachment || ''
                }, `Visa ${i + 1}: ${personName || 'Passenger ' + (i + 1)}`));
            }
        }

        function updateSharingTotals(hotelBlock) {
            if (!hotelBlock) return;
            const maleInput = hotelBlock.querySelector('.sharing-male-input');
            const femaleInput = hotelBlock.querySelector('.sharing-female-input');
            const roomsInput = hotelBlock.querySelector('.hotel-rooms-input') || hotelBlock.querySelector('input[name$="[no_of_rooms]"]');
            const totalDisplay = hotelBlock.querySelector('.sharing-total-display');

            const male = parseInt(maleInput?.value) || 0;
            const female = parseInt(femaleInput?.value) || 0;
            const total = male + female;

            if (totalDisplay) {
                totalDisplay.value = total;
            }
            if (roomsInput) {
                roomsInput.value = total > 0 ? total : 1;
            }
        }

        function refreshAllHotelSharingStates() {
            document.querySelectorAll('.hotel-block').forEach(function(hotelBlock) {
                const rtSelect = hotelBlock.querySelector('.room-type-select') || hotelBlock.querySelector('select[name$="[room_type]"]');
                const sharingRow = hotelBlock.querySelector('.sharing-details-row');
                if (rtSelect && sharingRow) {
                    const isSharing = (rtSelect.value || '').toLowerCase() === 'sharing';
                    sharingRow.style.display = isSharing ? '' : 'none';
                    if (isSharing) {
                        updateSharingTotals(hotelBlock);
                    }
                }
            });
        }

        document.addEventListener('change', function(e) {
            if (e.target && e.target.name && e.target.name.includes('[room_type]')) {
                const hotelBlock = e.target.closest('.hotel-block');
                if (!hotelBlock) return;
                const sharingRow = hotelBlock.querySelector('.sharing-details-row');
                const isSharing = (e.target.value || '').toLowerCase() === 'sharing';
                if (sharingRow) {
                    sharingRow.style.display = isSharing ? '' : 'none';
                }
                if (isSharing) {
                    updateSharingTotals(hotelBlock);
                }
            }
        });

        document.addEventListener('input', function(e) {
            if (e.target && (e.target.classList.contains('sharing-male-input') || e.target.classList.contains('sharing-female-input'))) {
                const hotelBlock = e.target.closest('.hotel-block');
                updateSharingTotals(hotelBlock);
            }
        });

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', refreshAllHotelSharingStates);
        } else {
            refreshAllHotelSharingStates();
        }

        document.getElementById('addVisaBtn')?.addEventListener('click', function(e) {
            e.preventDefault();
            const list = document.getElementById('visasList');
            if (!list) return;
            const idx = list.querySelectorAll('.visa-card').length;
            list.insertAdjacentHTML('beforeend', buildVisaCardHtml(idx, {}, `Additional Visa ${idx + 1}`));
        });

        document.getElementById('visasList')?.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-visa-card') || e.target.closest('.remove-visa-card')) {
                const card = e.target.closest('.visa-card');
                if (card) card.remove();
            }
        });

        document.addEventListener('click', function(e) {
            if (e.target && (e.target.id === 'addHotel' || e.target.closest('#addHotel'))) {
                e.preventDefault();
                const list = document.getElementById('hotelsList');
                if (!list) return;
                const idx = list.querySelectorAll('.hotel-block').length;
                list.insertAdjacentHTML('beforeend', `
                    <div class="hotel-block border rounded p-3 mb-3 bg-light">
                        <div class="d-flex justify-content-between mb-2">
                            <h6 class="text-primary mb-0 fw-bold"><i class="mdi mdi-domain me-1"></i>Additional Hotel Option</h6>
                            <button type="button" class="btn btn-outline-danger btn-sm remove-hotel"><i class="mdi mdi-close"></i> Remove</button>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Location</label>
                                <select name="hotels[${idx}][location]" class="form-select">
                                    <option value="makkah">Makkah</option>
                                    <option value="madinah">Madinah</option>
                                    <option value="azizia">Azizia</option>
                                    <option value="other" selected>Other</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Hotel Name</label>
                                <input type="text" name="hotels[${idx}][hotel_name]" class="form-control" placeholder="Hotel name">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Nights</label>
                                <input type="number" name="hotels[${idx}][no_of_nights]" class="form-control" value="1" min="1">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Room Type</label>
                                <select name="hotels[${idx}][room_type]" class="form-select room-type-select">
                                    <option value="single">Single</option>
                                    <option value="double" selected>Double</option>
                                    <option value="triple">Triple</option>
                                    <option value="quad">Quad</option>
                                    <option value="suite">Suite</option>
                                    <option value="sharing">Sharing</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label hotel-rooms-label">No. of Rooms</label>
                                <input type="number" name="hotels[${idx}][no_of_rooms]" class="form-control hotel-rooms-input" value="1" min="1">
                            </div>
                            <div class="col-12 sharing-details-row" style="display: none;">
                                <div class="p-2 border border-info border-opacity-25 rounded bg-light">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="fs-12 fw-bold text-primary">
                                            <i class="mdi mdi-account-group me-1"></i> Sharing Room Allocation (Male &amp; Female)
                                        </span>
                                        <small class="text-muted fs-11">Enter rooms / beds for Male &amp; Female (Auto-sums to Total Rooms)</small>
                                    </div>
                                    <div class="row g-2 align-items-center">
                                        <div class="col-md-4">
                                            <label class="form-label fs-12 mb-1 text-primary fw-semibold">
                                                <i class="mdi mdi-gender-male me-1"></i> Male Rooms / Beds
                                            </label>
                                            <input type="number" name="hotels[${idx}][male_beds]" class="form-control form-control-sm sharing-male-input border-primary fw-bold" value="0" min="0" placeholder="0">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fs-12 mb-1 text-danger fw-semibold">
                                                <i class="mdi mdi-gender-female me-1"></i> Female Rooms / Beds
                                            </label>
                                            <input type="number" name="hotels[${idx}][female_beds]" class="form-control form-control-sm sharing-female-input border-danger fw-bold" value="0" min="0" placeholder="0">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fs-12 mb-1 text-dark fw-semibold">
                                                <i class="mdi mdi-calculator me-1"></i> Total Sharing Rooms
                                            </label>
                                            <input type="number" class="form-control form-control-sm sharing-total-display fw-bold bg-white text-center" value="0" readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Check In</label>
                                <input type="date" name="hotels[${idx}][check_in]" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Check Out</label>
                                <input type="date" name="hotels[${idx}][check_out]" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Hotel Voucher / Receipt</label>
                                <input type="file" name="hotels[${idx}][hotel_voucher]" class="form-control" accept="image/*,.pdf">
                            </div>
                        </div>
                    </div>`);
            }

            if (e.target && (e.target.id === 'addRoute' || e.target.closest('#addRoute'))) {
                e.preventDefault();
                const list = document.getElementById('routesList');
                if (!list) return;
                const idx = list.querySelectorAll('.route-block').length;
                list.insertAdjacentHTML('beforeend', `
                    <div class="route-block border rounded p-3 mb-2 bg-light">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-bold text-dark fs-12"><i class="mdi mdi-map-marker-distance me-1 text-primary"></i> Route ${idx + 1}</span>
                            <button type="button" class="btn btn-outline-danger btn-sm remove-route">× Remove</button>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label">Route</label>
                                <input type="text" name="transports[${idx}][route]" class="form-control" placeholder="e.g. Makkah → Madinah">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Transport Type</label>
                                <select name="transports[${idx}][transport_type]" class="form-select">
                                    <option value="private_car">Private Car</option>
                                    <option value="bus" selected>Bus / Coach</option>
                                    <option value="train">Train</option>
                                    <option value="shared_van">Shared Van</option>
                                    <option value="taxi">Taxi</option>
                                    <option value="flight">Flight</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Notes</label>
                                <input type="text" name="transports[${idx}][notes]" class="form-control" placeholder="Notes / Vehicle">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Transport Ticket / Receipt</label>
                                <input type="file" name="transports[${idx}][transport_ticket]" class="form-control" accept="image/*,.pdf">
                            </div>
                        </div>
                    </div>`);
            }

            if (e.target && (e.target.classList.contains('remove-hotel') || e.target.closest('.remove-hotel'))) {
                e.preventDefault();
                const block = e.target.closest('.hotel-block');
                if (block) block.remove();
            }

            if (e.target && (e.target.classList.contains('remove-route') || e.target.closest('.remove-route'))) {
                e.preventDefault();
                const block = e.target.closest('.route-block');
                if (block) block.remove();
            }
        });

        // Hotel Check In / Check Out / Nights Auto Calculation
        (function() {
            function handleHotelDateCalc(target) {
                const row = target.closest('.hotel-block');
                if (!row) return;

                const checkInEl  = row.querySelector('input[name*="[check_in]"]');
                const checkOutEl = row.querySelector('input[name*="[check_out]"]');
                const nightsEl   = row.querySelector('input[name*="[no_of_nights]"]');

                if (!checkInEl || !checkOutEl || !nightsEl) return;

                const isCheckIn  = target === checkInEl;
                const isCheckOut = target === checkOutEl;
                const isNights   = target === nightsEl;

                if (!isCheckIn && !isCheckOut && !isNights) return;

                const inVal  = checkInEl.value;
                const outVal = checkOutEl.value;
                const nVal   = parseInt(nightsEl.value);

                if ((isCheckIn || isCheckOut) && inVal && outVal) {
                    const dIn  = new Date(inVal);
                    const dOut = new Date(outVal);
                    const diff = Math.round((dOut.getTime() - dIn.getTime()) / (1000 * 3600 * 24));
                    if (!isNaN(diff) && diff >= 0) {
                        nightsEl.value = diff;
                    }
                } else if ((isCheckIn || isNights) && inVal && !isNaN(nVal) && nVal >= 0) {
                    const dIn = new Date(inVal);
                    dIn.setDate(dIn.getDate() + nVal);
                    const year = dIn.getFullYear();
                    const month = String(dIn.getMonth() + 1).padStart(2, '0');
                    const day = String(dIn.getDate()).padStart(2, '0');
                    checkOutEl.value = `${year}-${month}-${day}`;
                } else if (isCheckOut && outVal && !isNaN(nVal) && nVal >= 0 && !inVal) {
                    const dOut = new Date(outVal);
                    dOut.setDate(dOut.getDate() - nVal);
                    const year = dOut.getFullYear();
                    const month = String(dOut.getMonth() + 1).padStart(2, '0');
                    const day = String(dOut.getDate()).padStart(2, '0');
                    checkInEl.value = `${year}-${month}-${day}`;
                }
            }

            document.addEventListener('input', function(e) {
                handleHotelDateCalc(e.target);
            });
            document.addEventListener('change', function(e) {
                handleHotelDateCalc(e.target);
            });

            document.addEventListener('change', function(e) {
                if (e.target && e.target.matches('input[type="file"]')) {
                    const input = e.target;
                    let previewContainer = input.parentNode.querySelector('.file-live-preview');
                    if (!previewContainer) {
                        previewContainer = document.createElement('div');
                        previewContainer.className = 'file-live-preview mt-1';
                        input.parentNode.appendChild(previewContainer);
                    }
                    
                    if (input.files && input.files[0]) {
                        const file = input.files[0];
                        const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
                        
                        if (isPdf) {
                            previewContainer.innerHTML = `<div class="d-flex align-items-center gap-1 text-danger fw-semibold" style="font-size:11px; background:#ffebee; padding:4px 8px; border-radius:4px; border:1px solid #ffcdd2; display:inline-flex;">
                                <i class="mdi mdi-file-pdf-box fs-5"></i> <span>PDF Selected: ${file.name}</span>
                            </div>`;
                        } else {
                            const url = URL.createObjectURL(file);
                            previewContainer.innerHTML = `<div class="d-flex align-items-center gap-2" style="font-size:11px; background:#f8f9fa; padding:4px 8px; border-radius:4px; border:1px solid #e9ecef; display:inline-flex;">
                                <img src="${url}" style="height:45px; max-width:80px; object-fit:cover; border-radius:4px; border:1px solid #ddd;">
                                <span class="text-dark fw-medium text-truncate" style="max-width:140px;">${file.name}</span>
                            </div>`;
                        }
                    } else {
                        previewContainer.innerHTML = '';
                    }
                }
            });
        })();
    </script>
@endsection
