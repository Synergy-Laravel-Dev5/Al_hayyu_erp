@extends('layout.master')
@section('title', 'Edit Booking')

@section('content')
    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <div class="py-3 d-flex justify-content-between align-items-center">
                    <h4 class="fs-18 fw-semibold m-0">Edit Booking</h4>
                    <div class="d-flex gap-2">
                        <a href="{{ route('booking.show', $booking->id) }}" class="btn btn-info btn-sm">
                            <i class="mdi mdi-eye me-1"></i> View
                        </a>
                        <a href="{{ route('booking.index') }}" class="btn btn-secondary btn-sm">
                            <i class="mdi mdi-arrow-left me-1"></i> Back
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
                    <script>
                        document.addEventListener("DOMContentLoaded", function() {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Validation Error',
                                    html: `<ul style="text-align:left; font-size:13px; max-height:220px; overflow-y:auto; padding-left:20px;">
                                        @foreach ($errors->all() as $e)
                                            <li class="text-danger mb-1">{{ $e }}</li>
                                        @endforeach
                                    </ul>`,
                                    confirmButtonText: 'OK',
                                    confirmButtonColor: '#142132'
                                });
                            }
                        });
                    </script>
                @endif

                {{-- Summary Bar --}}
                <div class="booking-summary-bar mb-3 px-3 py-2 d-flex flex-wrap gap-3 align-items-center rounded"
                    style="background:#f0f4ff; border:1px solid #d0d9f0; font-size:13px;">
                    <span>Adult Costing: <strong
                            id="bar_adult">{{ number_format($booking->package_cost, 2) }}</strong></span>
                    <span>|</span>
                    <span>Extra Facilities: <strong
                            id="bar_extra">{{ number_format($booking->extra_facilities_amount ?? 0, 2) }}</strong></span>
                    <span>|</span>
                    <span>Discount: <strong
                            id="bar_discount" class="text-danger">{{ number_format($booking->discount ?? 0, 2) }}</strong></span>
                    <span>|</span>
                    <span class="text-primary fw-semibold">Total: <strong
                            id="bar_total">{{ number_format($booking->total_amount, 2) }}</strong></span>
                    <span>|</span>
                    <span class="text-danger fw-semibold">Balance: <strong
                            id="bar_balance">{{ number_format($booking->balance, 2) }}</strong></span>
                </div>

                <form action="{{ route('booking.update', $booking->id) }}" method="POST" id="bookingForm" enctype="multipart/form-data" novalidate>
                    @csrf
                    @method('PUT')

                    {{-- TAB NAV --}}
                    <ul class="nav nav-tabs booking-tabs mb-0" id="bookingTabs">
                        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-package"><i
                                    class="mdi mdi-tag me-1"></i>Package</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-details"><i
                                    class="mdi mdi-account me-1"></i>Booking Details</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-persons"><i
                                    class="mdi mdi-account me-1"></i>Main Passenger</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-flight"><i
                                    class="mdi mdi-airplane me-1"></i>Flight</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-hotel"><i
                                    class="mdi mdi-hotel me-1"></i>Hotel</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-transport"><i
                                    class="mdi mdi-bus me-1"></i>Transport</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-visa"><i
                                    class="mdi mdi-passport me-1"></i>Visa</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-costing"><i
                                    class="mdi mdi-cash me-1"></i>Costing</a></li>
                    </ul>

                    <div class="tab-content border border-top-0 rounded-bottom p-4 bg-white">

                        {{-- TAB 1: Package --}}
                        <div class="tab-pane fade show active" id="tab-package">
                            <div class="row g-3">

                                <div class="col-md-6">
                                    <label class="form-label">Select Package <span class="text-danger">*</span></label>
                                    <select name="package_id" id="packageSelect" class="form-select" onchange="onPackageSelectChange(this)" required>
                                        <option value="">-- Select Package --</option>
                                        @foreach ($packages as $pkg)
                                            <option value="{{ $pkg->id }}" {{ old('package_id', $booking->package_id) == $pkg->id ? 'selected' : '' }}>
                                                {{ $pkg->name }}{{ $pkg->code ? ' (' . $pkg->code . ')' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Year</label>
                                    <select name="package_year" id="package_year" class="form-select">
                                        @php $currentYear = date('Y'); @endphp
                                        @for ($year = $currentYear - 1; $year <= $currentYear + 5; $year++)
                                            <option value="{{ $year }}"
                                                {{ old('package_year', $booking->package_year ?? $currentYear) == $year ? 'selected' : '' }}>
                                                {{ $year }}
                                            </option>
                                        @endfor
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Package Name</label>
                                    <input type="text" name="package_name" id="package_name" class="form-control"
                                        value="{{ old('package_name', $booking->package_name) }}"
                                        placeholder="e.g. Economy Hajj 2025">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Package Type</label>
                                    <select class="form-select" disabled>
                                        <option value="hajj" selected>Hajj</option>
                                    </select>
                                    <input type="hidden" name="package_type" id="package_type" value="hajj">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Booking Status</label>
                                    @if (!isCompanyUser())
                                        <select name="status" class="form-select">
                                            <option value="pending" {{ $booking->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                            <option value="submitted" {{ $booking->status == 'submitted' ? 'selected' : '' }}>Submitted</option>
                                            <option value="first_approved" {{ $booking->status == 'first_approved' ? 'selected' : '' }}>1st Approved</option>
                                            <option value="approved" {{ in_array($booking->status, ['approved', 'confirmed']) ? 'selected' : '' }}>Approved</option>
                                            <option value="rejected" {{ $booking->status == 'rejected' ? 'selected' : '' }}>Rejected</option>
                                            <option value="cancelled" {{ $booking->status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                        </select>
                                        @if ($booking->status === 'rejected')
                                            <small class="text-warning d-block mt-1">
                                                <i class="mdi mdi-information-outline me-1"></i>Note: Editing this rejected booking will automatically move it back to <strong>Pending</strong> upon saving.
                                            </small>
                                        @endif
                                    @else
                                        <input type="text" class="form-control" value="{{ ucfirst(str_replace('_', ' ', $booking->status ?? 'pending')) }}" disabled readonly style="background:#e9ecef;">
                                        <input type="hidden" name="status" value="{{ $booking->status }}">
                                        @if ($booking->status === 'rejected')
                                            <small class="text-warning d-block mt-1">
                                                <i class="mdi mdi-information-outline me-1"></i>Note: Since this booking was rejected, saving updates will automatically submit it to <strong>Pending</strong> for Admin review.
                                            </small>
                                        @else
                                            <small class="text-muted"><i class="mdi mdi-lock me-1"></i>Only Administrator can approve or modify booking status.</small>
                                        @endif
                                    @endif
                                </div>

                            </div>
                            <div class="d-flex justify-content-end mt-4">
                                <button type="button" class="btn btn-primary btn-next">Next <i
                                        class="mdi mdi-arrow-right ms-1"></i></button>
                            </div>
                        </div>

                        {{-- TAB 2: Booking Details --}}
                        <div class="tab-pane fade" id="tab-details">
                            <div class="row g-3">
                                @if (isCompanyUser())
                                    <input type="hidden" name="booking_for" value="company">
                                    <input type="hidden" name="company_id" value="{{ getAuthCompanyId() }}">
                                    @php
                                        $authCo = getAuthCompany();
                                    @endphp
                                    <div class="col-md-4">
                                        <label class="form-label">Booking Owner</label>
                                        <input type="text" class="form-control" value="Company: {{ $authCo->company_name ?? $authCo->name ?? 'Company' }}" readonly>
                                    </div>
                                    @if ($authCo)
                                    <div class="col-md-8">
                                        <label class="form-label text-muted">Company Quota Status</label>
                                        <div class="alert alert-info py-2 px-3 mb-0 d-flex flex-wrap gap-3 align-items-center rounded shadow-sm" style="font-size:13px;">
                                            <span>Allocated Quota: <strong class="badge bg-primary fs-6">{{ $authCo->allocated_quota }}</strong></span>
                                            <span>Booked Pax: <strong class="badge bg-warning text-dark fs-6">{{ $authCo->booked_pax_count }}</strong></span>
                                            <span>Remaining Quota: <strong class="badge bg-success fs-6">{{ $authCo->remaining_quota }}</strong></span>
                                        </div>
                                    </div>
                                    @endif
                                @else
                                    <input type="hidden" name="booking_for" value="company">
                                    <div class="col-md-4" id="companyBlock">
                                        <label class="form-label">Company</label>
                                        <select name="company_id" id="companySelect" class="form-select" onchange="updateSelectedCompanyQuota(this)">
                                            <option value="">-- Select Company --</option>
                                            @foreach ($companies as $co)
                                                <option value="{{ $co->id }}"
                                                    data-allocated="{{ $co->allocated_quota }}"
                                                    data-booked="{{ $co->booked_pax_count }}"
                                                    data-remaining="{{ $co->remaining_quota }}"
                                                    {{ (old('company_id', $booking->company_id) == $co->id) ? 'selected' : '' }}>
                                                    {{ $co->company_name ?? $co->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <div id="companyQuotaBadge" class="mt-1" style="display:none;">
                                            <span class="badge bg-soft-info text-info border border-info py-1 px-2" id="companyQuotaText"></span>
                                        </div>
                                    </div>
                                @endif

                                <input type="hidden" name="no_of_pax" id="no_of_pax" value="1">
                                <div class="col-md-4">
                                    <label class="form-label">Care Of</label>
                                    <input type="text" name="care_of" class="form-control"
                                        value="{{ old('care_of', $booking->care_of) }}" placeholder="Guardian / Agent">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Phone Number</label>
                                    <input type="text" name="phone" id="fill_phone" class="form-control"
                                        value="{{ old('phone', $booking->phone) }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Emergency Phone</label>
                                    <input type="text" name="emergency_phone" class="form-control"
                                        value="{{ old('emergency_phone', $booking->emergency_phone) }}">
                                </div>
                            </div>
                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-secondary btn-prev"><i
                                        class="mdi mdi-arrow-left me-1"></i> Prev</button>
                                <button type="button" class="btn btn-primary btn-next">Next <i
                                        class="mdi mdi-arrow-right ms-1"></i></button>
                            </div>
                        </div>

                        {{-- TAB 3: Persons --}}
                        <div class="tab-pane fade" id="tab-persons">
                            <p class="text-muted small mb-3">
                                <i class="mdi mdi-information me-1"></i>
                                Rows are based on No. of Pax. Main passenger can be linked to a client.
                            </p>
                            <div id="personsBookingForNote"
                                class="alert alert-info py-2 px-3 {{ $booking->booking_for == 'company' ? '' : 'd-none' }}"
                                style="font-size:13px;">
                                <i class="mdi mdi-information me-1"></i>
                                This is a company booking. The client dropdown is hidden for the main passenger. Please enter passenger details manually.
                            </div>
                            <div id="personsList">
                                @php
                                    $existingPersons = $booking->persons->count() > 0 ? $booking->persons : collect([new \App\Models\BookingPerson()]);
                                @endphp
                                @foreach ($existingPersons as $i => $person)
                                <div class="person-card border rounded p-3 mb-3 bg-white shadow-sm" id="person_card_{{ $i }}">
                                    <input type="hidden" name="persons[{{ $i }}][id]" value="{{ $person->id ?? '' }}">
                                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                        <strong class="text-primary fs-14">
                                            <i class="mdi mdi-account-circle me-1"></i> {{ $i === 0 ? 'Main Passenger' : 'Passenger ' . ($i + 1) }}
                                        </strong>
                                        @if ($i === 0)
                                            <span class="badge bg-soft-success text-success">Primary Applicant</span>
                                        @else
                                            <span class="badge bg-soft-info text-info">Pax #{{ $i + 1 }}</span>
                                        @endif
                                    </div>

                                    {{-- 1. Primary Personal & Passport Info --}}
                                    <h6 class="text-secondary fw-bold fs-12 mb-2"><i class="mdi mdi-card-account-details-outline me-1"></i> Personal & Passport Details</h6>
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Given Name (Passport) <span class="text-danger">*</span></label>
                                            <input type="text" name="persons[{{ $i }}][given_name]" id="person_given_name_{{ $i }}"
                                                class="form-control form-control-sm" value="{{ $person->given_name }}" placeholder="Given Name" oninput="updatePersonFullName({{ $i }})" autocomplete="off" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Surname (Passport) <span class="text-danger">*</span></label>
                                            <input type="text" name="persons[{{ $i }}][surname]" id="person_surname_{{ $i }}"
                                                class="form-control form-control-sm" value="{{ $person->surname }}" placeholder="Surname" oninput="updatePersonFullName({{ $i }})" autocomplete="off" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Full Name</label>
                                            <input type="text" name="persons[{{ $i }}][full_name]" id="person_name_{{ $i }}"
                                                class="form-control form-control-sm" value="{{ $person->full_name }}" placeholder="Full Name" autocomplete="off">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Father / Husband Name</label>
                                            <input type="text" name="persons[{{ $i }}][father_name]" id="person_father_name_{{ $i }}"
                                                class="form-control form-control-sm" value="{{ $person->father_name }}" placeholder="Father or Husband Name" autocomplete="off">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Passport # <span class="text-danger">*</span></label>
                                            <input type="text" name="persons[{{ $i }}][passport_number]" id="person_passport_{{ $i }}"
                                                class="form-control form-control-sm" value="{{ $person->passport_number }}" placeholder="Passport #" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Passport Type</label>
                                            <select name="persons[{{ $i }}][passport_type]" id="person_passport_type_{{ $i }}" class="form-select form-select-sm">
                                                <option value="P" {{ ($person->passport_type ?? 'P') == 'P' ? 'selected' : '' }}>Ordinary (P)</option>
                                                <option value="S" {{ ($person->passport_type ?? '') == 'S' ? 'selected' : '' }}>Official (S)</option>
                                                <option value="D" {{ ($person->passport_type ?? '') == 'D' ? 'selected' : '' }}>Diplomatic (D)</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Passport Issue Date</label>
                                            <input type="date" name="persons[{{ $i }}][passport_issue_date]" id="person_passport_issue_{{ $i }}"
                                                class="form-control form-control-sm" value="{{ $person->passport_issue_date ? \Carbon\Carbon::parse($person->passport_issue_date)->format('Y-m-d') : '' }}">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Passport Expiry Date <span class="text-danger">*</span></label>
                                            <input type="date" name="persons[{{ $i }}][passport_expiry_date]" id="person_passport_expiry_{{ $i }}"
                                                class="form-control form-control-sm" value="{{ $person->passport_expiry_date ? \Carbon\Carbon::parse($person->passport_expiry_date)->format('Y-m-d') : '' }}" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Date of Birth <span class="text-danger">*</span></label>
                                            <input type="date" name="persons[{{ $i }}][dob]" id="person_dob_{{ $i }}"
                                                class="form-control form-control-sm" value="{{ $person->dob ? \Carbon\Carbon::parse($person->dob)->format('Y-m-d') : '' }}"
                                                onchange="updatePersonAge({{ $i }})" oninput="updatePersonAge({{ $i }})" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Age <small class="text-muted">(Auto)</small></label>
                                            <input type="text" id="person_age_{{ $i }}"
                                                class="form-control form-control-sm bg-light fw-bold text-primary"
                                                value="{{ $person->dob ? \Carbon\Carbon::parse($person->dob)->age . ' Years' : '' }}"
                                                placeholder="Auto Calculated" readonly tabindex="-1">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Gender</label>
                                            <select name="persons[{{ $i }}][gender]" id="person_gender_{{ $i }}" class="form-select form-select-sm">
                                                <option value="">-- Select --</option>
                                                <option value="male" {{ strtolower($person->gender ?? '') == 'male' ? 'selected' : '' }}>Male</option>
                                                <option value="female" {{ strtolower($person->gender ?? '') == 'female' ? 'selected' : '' }}>Female</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Marital Status</label>
                                            <select name="persons[{{ $i }}][marital_status]" id="person_marital_status_{{ $i }}" class="form-select form-select-sm">
                                                <option value="Married" {{ ($person->marital_status ?? 'Married') == 'Married' ? 'selected' : '' }}>Married</option>
                                                <option value="Single" {{ ($person->marital_status ?? '') == 'Single' ? 'selected' : '' }}>Single</option>
                                                <option value="Divorced" {{ ($person->marital_status ?? '') == 'Divorced' ? 'selected' : '' }}>Divorced</option>
                                                <option value="Widowed" {{ ($person->marital_status ?? '') == 'Widowed' ? 'selected' : '' }}>Widowed</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">CNIC / B-Form</label>
                                            <input type="text" name="persons[{{ $i }}][cnic]"
                                                id="person_cnic_{{ $i }}"
                                                class="form-control form-control-sm"
                                                value="{{ $person->cnic ?? '' }}" placeholder="XXXXX-XXXXXXX-X">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Blood Group</label>
                                            <select name="persons[{{ $i }}][blood_group]" id="person_blood_group_{{ $i }}" class="form-select form-select-sm">
                                                <option value="">-- Select --</option>
                                                @foreach(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $bg)
                                                    <option value="{{ $bg }}" {{ ($person->blood_group ?? '') == $bg ? 'selected' : '' }}>{{ $bg }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Fiqa</label>
                                            <select name="persons[{{ $i }}][fiqa]" id="person_fiqa_{{ $i }}" class="form-select form-select-sm">
                                                <option value="Sunni" {{ ($person->fiqa ?? 'Sunni') == 'Sunni' ? 'selected' : '' }}>Sunni</option>
                                                <option value="Shia" {{ ($person->fiqa ?? '') == 'Shia' ? 'selected' : '' }}>Shia</option>
                                                <option value="Other" {{ ($person->fiqa ?? '') == 'Other' ? 'selected' : '' }}>Other</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size:12px;">Hajj Application #</label>
                                            <input type="text" name="persons[{{ $i }}][hajj_app_no]"
                                                id="person_hajj_app_no_{{ $i }}"
                                                class="form-control form-control-sm"
                                                value="{{ $person->hajj_app_no ?? '' }}"
                                                {{ ($booking->status === 'approved') ? 'readonly style=background:#e9ecef;' : '' }}
                                                placeholder="e.g. HA-123456">
                                            @if ($booking->status === 'approved')
                                                <small class="text-muted" style="font-size:10px;"><i class="mdi mdi-lock me-1"></i>Locked on Approved</small>
                                            @endif
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label" style="font-size:12px;">Phone / Mobile</label>
                                            <input type="text" name="persons[{{ $i }}][phone]"
                                                id="person_phone_{{ $i }}"
                                                class="form-control form-control-sm"
                                                value="{{ $person->phone ?? '' }}" placeholder="+92 300 0000000">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label" style="font-size:12px;">WhatsApp Number</label>
                                            <input type="text" name="persons[{{ $i }}][whatsapp_number]"
                                                id="person_whatsapp_{{ $i }}"
                                                class="form-control form-control-sm"
                                                value="{{ $person->whatsapp_number ?? '' }}" placeholder="+92 300 0000000">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label {{ $i === 0 ? 'text-primary fw-bold' : '' }}" style="font-size:12px;">
                                                <i class="mdi mdi-email-outline me-1"></i>Email {{ $i === 0 ? '(App Login)' : 'Address' }}
                                            </label>
                                            <input type="email" name="persons[{{ $i }}][email]"
                                                id="person_email_{{ $i }}"
                                                class="form-control form-control-sm"
                                                value="{{ $person->email ?? '' }}" placeholder="{{ $i === 0 ? 'client@example.com' : 'email@example.com' }}">
                                        </div>
                                    </div>

                                    {{-- 2. Address & Location Details --}}
                                    <div class="border-top pt-3 mt-2 mb-3">
                                        <h6 class="text-secondary fw-bold fs-12 mb-2"><i class="mdi mdi-map-marker-radius-outline me-1"></i> Address & Location Details</h6>
                                        <div class="row g-2">
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Province</label>
                                                <input type="text" name="persons[{{ $i }}][province]" id="person_province_{{ $i }}"
                                                    class="form-control form-control-sm" value="{{ $person->province ?? '' }}" placeholder="e.g. Punjab / Sindh">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">District</label>
                                                <input type="text" name="persons[{{ $i }}][district]" id="person_district_{{ $i }}"
                                                    class="form-control form-control-sm" value="{{ $person->district ?? '' }}" placeholder="e.g. Sargodha / Lahore">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Tehsil</label>
                                                <input type="text" name="persons[{{ $i }}][tehsil]" id="person_tehsil_{{ $i }}"
                                                    class="form-control form-control-sm" value="{{ $person->tehsil ?? '' }}" placeholder="e.g. Bhalwal">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">City</label>
                                                <input type="text" name="persons[{{ $i }}][city]" id="person_city_{{ $i }}"
                                                    class="form-control form-control-sm" value="{{ $person->city ?? '' }}" placeholder="e.g. Lahore / Karachi">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" style="font-size:12px;">Residential Address</label>
                                                <input type="text" name="persons[{{ $i }}][residential_address]" id="person_res_address_{{ $i }}"
                                                    class="form-control form-control-sm" value="{{ $person->residential_address ?? '' }}" placeholder="Complete residential address">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" style="font-size:12px;">Postal Address</label>
                                                <input type="text" name="persons[{{ $i }}][postal_address]" id="person_post_address_{{ $i }}"
                                                    class="form-control form-control-sm" value="{{ $person->postal_address ?? '' }}" placeholder="Complete postal / mailing address">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 3. Nominee / Next of Kin Details --}}
                                    <div class="border-top pt-3 mt-2 mb-3">
                                        <h6 class="text-secondary fw-bold fs-12 mb-2"><i class="mdi mdi-account-alert-outline me-1"></i> Nominee / Next of Kin Details</h6>
                                        <div class="row g-2">
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Nominee Name</label>
                                                <input type="text" name="persons[{{ $i }}][nominee_name]" id="person_nominee_name_{{ $i }}"
                                                    class="form-control form-control-sm" value="{{ $person->nominee_name ?? '' }}" placeholder="Nominee full name">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Relation with Haji</label>
                                                <input type="text" name="persons[{{ $i }}][nominee_relation]" id="person_nominee_relation_{{ $i }}"
                                                    class="form-control form-control-sm" value="{{ $person->nominee_relation ?? '' }}" placeholder="e.g. Son / Wife / Brother">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Nominee CNIC</label>
                                                <input type="text" name="persons[{{ $i }}][nominee_cnic]" id="person_nominee_cnic_{{ $i }}"
                                                    class="form-control form-control-sm" value="{{ $person->nominee_cnic ?? '' }}" placeholder="XXXXX-XXXXXXX-X">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label" style="font-size:12px;">Nominee Mobile #</label>
                                                <input type="text" name="persons[{{ $i }}][nominee_mobile]" id="person_nominee_mobile_{{ $i }}"
                                                    class="form-control form-control-sm" value="{{ $person->nominee_mobile ?? '' }}" placeholder="+92 300 0000000">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 4. Bank Account / IBAN Details --}}
                                    <div class="border-top pt-3 mt-2 mb-3">
                                        <h6 class="text-secondary fw-bold fs-12 mb-2"><i class="mdi mdi-bank me-1"></i> Bank Account / IBAN Details</h6>
                                        <div class="row g-2">
                                            <div class="col-md-4">
                                                <label class="form-label" style="font-size:12px;">Bank Name</label>
                                                <input type="text" name="persons[{{ $i }}][bank_name]" id="person_bank_name_{{ $i }}"
                                                    class="form-control form-control-sm" value="{{ $person->bank_name ?? '' }}" placeholder="e.g. Meezan Bank / HBL / UBL">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label" style="font-size:12px;">Account Number / Title</label>
                                                <input type="text" name="persons[{{ $i }}][account_number]" id="person_account_number_{{ $i }}"
                                                    class="form-control form-control-sm" value="{{ $person->account_number ?? '' }}" placeholder="Account Number or Title">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label" style="font-size:12px;">IBAN Number</label>
                                                <input type="text" name="persons[{{ $i }}][iban]" id="person_iban_{{ $i }}"
                                                    class="form-control form-control-sm" value="{{ $person->iban ?? '' }}" placeholder="e.g. PK33UNIL0109000203086476">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 5. Passenger Documents --}}
                                    <div class="border-top pt-3 mt-2">
                                        <strong class="text-secondary d-block mb-2" style="font-size:12px;">
                                            <i class="mdi mdi-file-document-multiple-outline me-1"></i> Documents & Photographs (Optional)
                                        </strong>
                                        <div class="row g-2">
                                            <div class="col-md-4">
                                                <label class="form-label" style="font-size:11px;">CNIC Front</label>
                                                @if($person->cnic_front)
                                                    <div class="mb-1"><a href="{{ getMediaUrl($person->cnic_front) }}" target="_blank" class="badge bg-primary text-white">View</a></div>
                                                @endif
                                                <input type="hidden" name="persons[{{ $i }}][old_cnic_front]" value="{{ $person->cnic_front }}">
                                                <input type="file" name="persons[{{ $i }}][cnic_front]" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label" style="font-size:11px;">CNIC Back</label>
                                                @if($person->cnic_back)
                                                    <div class="mb-1"><a href="{{ getMediaUrl($person->cnic_back) }}" target="_blank" class="badge bg-primary text-white">View</a></div>
                                                @endif
                                                <input type="hidden" name="persons[{{ $i }}][old_cnic_back]" value="{{ $person->cnic_back }}">
                                                <input type="file" name="persons[{{ $i }}][cnic_back]" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label" style="font-size:11px;">Passport First Page</label>
                                                @if($person->passport_photo)
                                                    <div class="mb-1"><a href="{{ getMediaUrl($person->passport_photo) }}" target="_blank" class="badge bg-primary text-white">View</a></div>
                                                @endif
                                                <input type="hidden" name="persons[{{ $i }}][old_passport_photo]" value="{{ $person->passport_photo }}">
                                                <input type="file" name="persons[{{ $i }}][passport_photo]" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <div class="col-md-6 mt-2">
                                                <label class="form-label" style="font-size:11px;">Picture of Haji <span class="text-danger">*</span></label>
                                                @if($person->photo)
                                                    <div class="mb-1"><a href="{{ getMediaUrl($person->photo) }}" target="_blank" class="badge bg-success text-white"><i class="mdi {{ Str::endsWith(strtolower($person->photo), '.pdf') ? 'mdi-file-pdf-box' : 'mdi-file-image' }} me-1"></i>View Current Photo</a></div>
                                                @endif
                                                <input type="hidden" name="persons[{{ $i }}][old_photo]" value="{{ $person->photo }}">
                                                <input type="file" name="persons[{{ $i }}][photo]" class="form-control form-control-sm" accept="image/*,.pdf" {{ $person->photo ? '' : 'required' }}>
                                            </div>
                                            <div class="col-md-6 mt-2">
                                                <label class="form-label" style="font-size:11px;">Medical Fitness Certificate</label>
                                                @if($person->medical_certificate)
                                                    <div class="mb-1"><a href="{{ getMediaUrl($person->medical_certificate) }}" target="_blank" class="badge bg-primary text-white">View</a></div>
                                                @endif
                                                <input type="hidden" name="persons[{{ $i }}][old_medical_certificate]" value="{{ $person->medical_certificate }}">
                                                <input type="file" name="persons[{{ $i }}][medical_certificate]" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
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

                        {{-- TAB 4: Flight --}}
                        <div class="tab-pane fade" id="tab-flight">

                            {{-- DEPARTURE --}}
                            <div class="row g-3 mb-4">
                                <div class="col-12">
                                    <h6 class="text-muted border-bottom pb-2">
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
                                        @foreach (['PIA', 'Air Arabia', 'Emirates', 'Qatar Airways', 'FlyDubai', 'Other'] as $air)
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
                                    <h6 class="text-muted border-bottom pb-2">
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
                                        @foreach (['PIA', 'Air Arabia', 'Emirates', 'Qatar Airways', 'FlyDubai', 'Other'] as $air)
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

                            {{-- PASSENGER TICKETS --}}
                            <h6 class="text-muted border-bottom pb-2 mb-3">
                                <i class="mdi mdi-ticket-outline me-1"></i> Main Passenger Ticket
                            </h6>
                            <div id="flightPersonsList"></div>

                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-secondary btn-prev">
                                    <i class="mdi mdi-arrow-left me-1"></i> Prev
                                </button>
                                <button type="button" class="btn btn-primary btn-next">
                                    Next <i class="mdi mdi-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </div>

                        {{-- TAB 5: Hotel --}}
                        <div class="tab-pane fade" id="tab-hotel">
                            <div id="hotelsList">
                                @foreach ($booking->hotels as $hotel)
                                    <div class="hotel-block border rounded p-3 mb-3">
                                        <div class="d-flex justify-content-between mb-2">
                                            <h6 class="text-primary mb-0">
                                                {{ $hotel->location === 'makkah' ? 'Makkah' : ($hotel->location === 'madinah' ? 'Madinah' : ucfirst($hotel->location)) }}
                                            </h6>
                                            <button type="button" class="btn btn-outline-danger btn-sm remove-hotel">× Remove</button>
                                        </div>
                                        <input type="hidden" name="hotels[{{ $loop->index }}][location]"
                                            value="{{ $hotel->location }}">
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label">Hotel Name</label>
                                                <input type="text" name="hotels[{{ $loop->index }}][hotel_name]"
                                                    class="form-control" value="{{ $hotel->hotel_name }}">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Nights</label>
                                                <input type="number" name="hotels[{{ $loop->index }}][no_of_nights]"
                                                    class="form-control" value="{{ $hotel->no_of_nights }}"
                                                    min="1">
                                            </div>
                                            <div class="col-md-3">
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
                                            <div class="col-md-6">
                                                <label class="form-label">Hotel Voucher / Booking Confirmation</label>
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
                            <button type="button" class="btn btn-outline-primary btn-sm" id="addHotel">+ Add
                                Hotel</button>

                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-secondary btn-prev"><i
                                        class="mdi mdi-arrow-left me-1"></i> Prev</button>
                                <button type="button" class="btn btn-primary btn-next">Next <i
                                        class="mdi mdi-arrow-right ms-1"></i></button>
                            </div>
                        </div>

                        {{-- TAB 6: Transport --}}
                        <div class="tab-pane fade" id="tab-transport">
                            <div id="routesList">
                                @forelse($booking->transports as $i => $t)
                                    <div class="route-block border rounded p-3 mb-2">
                                        @if ($loop->index > 0)
                                            <div class="d-flex justify-content-end mb-1">
                                                <button type="button"
                                                    class="btn btn-outline-danger btn-sm remove-route">×</button>
                                            </div>
                                        @endif
                                        <div class="row g-3">
                                            <div class="col-md-5">
                                                <label class="form-label">Route</label>
                                                <input type="text" name="transports[{{ $i }}][route]"
                                                    class="form-control" value="{{ $t->route }}">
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
                                                    class="form-control" value="{{ $t->notes }}">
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
                                    <div class="route-block border rounded p-3 mb-2">
                                        <div class="row g-3">
                                            <div class="col-md-5">
                                                <label class="form-label">Route</label>
                                                <input type="text" name="transports[0][route]" class="form-control"
                                                    placeholder="Karachi → Makkah">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label">Transport Type</label>
                                                <select name="transports[0][transport_type]" class="form-select">
                                                    <option value="private_car">Private Car</option>
                                                    <option value="bus">Bus / Coach</option>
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
                            <button type="button" class="btn btn-outline-primary btn-sm mt-2" id="addRoute">+ Add
                                Route</button>

                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-secondary btn-prev"><i
                                        class="mdi mdi-arrow-left me-1"></i> Prev</button>
                                <button type="button" class="btn btn-primary btn-next">Next <i
                                        class="mdi mdi-arrow-right ms-1"></i></button>
                            </div>
                        </div>

                        {{-- TAB 7: Visa --}}
                        <div class="tab-pane fade" id="tab-visa">
                            <p class="text-muted small mb-3">
                                <i class="mdi mdi-information me-1"></i>
                                Edit visa details for each passenger below.
                            </p>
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
                                                <label class="form-label" style="font-size:12px;">Company</label>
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
                            <button type="button" class="btn btn-outline-warning btn-sm mt-2" id="addVisaBtn">+ Add Visa Row</button>
                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-secondary btn-prev"><i
                                        class="mdi mdi-arrow-left me-1"></i> Prev</button>
                                <button type="button" class="btn btn-primary btn-next">Next <i
                                        class="mdi mdi-arrow-right ms-1"></i></button>
                            </div>
                        </div>

                        {{-- TAB 8: Costing --}}
                        <div class="tab-pane fade" id="tab-costing">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Package Cost</label>
                                    <input type="number" name="package_cost" id="package_cost"
                                        class="form-control calc"
                                        value="{{ old('package_cost', $booking->package_cost ?: '') }}"
                                        placeholder="Enter package cost" step="0.01">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Extra Facilities Amount</label>
                                    <input type="number" name="extra_facilities_amount" id="extra_facilities_amount"
                                        class="form-control calc"
                                        value="{{ old('extra_facilities_amount', $booking->extra_facilities_amount ?: '') }}"
                                        placeholder="Enter extra facilities amount" step="0.01">
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">Extra Facilities Details</label>
                                    <input type="text" name="extra_facilities_details" id="extra_facilities_details"
                                        class="form-control"
                                        value="{{ old('extra_facilities_details', $booking->extra_facilities_details ?: '') }}"
                                        placeholder="e.g. VIP Tent, Special Transport, Private Bath">
                                    <small class="text-muted">Specify the breakdown or details of extra facilities included in this booking.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Discount Amount</label>
                                    <input type="number" name="discount" id="discount"
                                        class="form-control calc"
                                        value="{{ old('discount', $booking->discount ?: '') }}"
                                        placeholder="Enter discount amount" step="0.01">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Discount Reason</label>
                                    <input type="text" name="discount_reason" id="discount_reason"
                                        class="form-control"
                                        value="{{ old('discount_reason', $booking->discount_reason ?: '') }}"
                                        placeholder="Enter discount reason">
                                </div>

                                <div class="col-12">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm bg-light">
                                            <thead class="table-primary">
                                                <tr>
                                                    <th>Package Cost</th>
                                                    <th>Extra Facilities</th>
                                                    <th class="text-danger">Discount</th>
                                                    <th class="text-success">Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td id="sum_pkg">
                                                        {{ number_format($booking->package_cost ?? 0, 2) }}
                                                    </td>
                                                    <td id="sum_extra">
                                                        {{ number_format($booking->extra_facilities_amount ?? 0, 2) }}</td>
                                                    <td class="text-danger fw-bold" id="sum_discount">
                                                        {{ number_format($booking->discount ?? 0, 2) }}</td>
                                                    <td class="text-success fw-bold" id="sum_total">
                                                        {{ number_format($booking->total_amount ?? 0, 2) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Total Amount</label>
                                    <input type="number" name="total_amount" id="total_amount"
                                        class="form-control bg-light fw-bold"
                                        value="{{ old('total_amount', $booking->total_amount ?: '') }}"
                                        placeholder="Auto calculated" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Total Received</label>
                                    <input type="number" name="total_received" id="total_received"
                                        class="form-control bg-light fw-bold text-success"
                                        value="{{ old('total_received', $booking->total_received ?: '') }}"
                                        placeholder="0.00" step="0.01" readonly>
                                    <small class="text-muted" style="font-size: 11px;">Auto-calculated from payment entries</small>
                                </div>

                                @php
                                    $bookingBalance = $booking->balance ?? 0;
                                    $bookingAbsBalance = abs($bookingBalance);
                                    $bookingBalanceSign = $bookingBalance < 0 ? '+' : '';
                                    $bookingBalanceText =
                                        $bookingBalance != 0
                                            ? $bookingBalanceSign . number_format($bookingAbsBalance, 0)
                                            : '0';
                                @endphp

                                <div class="col-md-4">
                                    <label class="form-label">
                                        Balance Remaining
                                        <span id="balance_badge" class="badge {{ $bookingBalance > 0 ? 'bg-danger' : 'bg-success' }} ms-1" style="font-size:10px;">
                                            {{ $bookingBalance > 0 ? 'Due' : ($bookingBalance < 0 ? 'Advance' : 'Clear') }}
                                        </span>
                                    </label>

                                    <input type="text"
                                        class="form-control bg-light fw-bold {{ $bookingBalance > 0 ? 'text-danger' : 'text-success' }}"
                                        value="{{ $bookingBalanceText }}" placeholder="Auto calculated" readonly id="balance_display">

                                    <input type="hidden" name="balance" id="balance"
                                        value="{{ old('balance', $booking->balance ?: '') }}">
                                </div>

                                {{-- DYNAMIC PAYMENT ENTRIES --}}
                                <div class="col-12 mt-4">
                                    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                                        <div>
                                            <h6 class="text-primary mb-0 fw-bold">
                                                <i class="mdi mdi-cash-multiple me-1"></i> Payment Entries / Transactions
                                            </h6>
                                            <small class="text-muted">Click "+ Add Payment" to add payment installments</small>
                                        </div>
                                        <button type="button" class="btn btn-outline-primary btn-sm" id="addPaymentBtn">
                                            <i class="mdi mdi-plus-circle me-1"></i> + Add Payment
                                        </button>
                                    </div>

                                    <div id="noPaymentsAlert" class="alert alert-light border text-muted py-3 px-3 text-center mb-3" style="{{ (isset($bookingTransactions) && $bookingTransactions->count() > 0) ? 'display: none;' : '' }}">
                                        <i class="mdi mdi-cash-plus fs-4 text-primary d-block mb-1"></i>
                                        <span>No payment entry added yet. Click <strong>+ Add Payment</strong> if you want to record an advance or payment installment.</span>
                                    </div>

                                    <div id="paymentsList">
                                        @if(isset($bookingTransactions) && $bookingTransactions->count() > 0)
                                            @foreach ($bookingTransactions as $idx => $pay)
                                                <div class="payment-row border rounded p-3 mb-3 bg-light position-relative shadow-sm">
                                                    <input type="hidden" name="payments[{{ $idx }}][id]" value="{{ $pay->id }}">
                                                    <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span class="fw-bold text-dark payment-badge-title" style="font-size: 13px;">
                                                                <i class="mdi mdi-receipt me-1 text-primary"></i> Payment #{{ $idx + 1 }}
                                                            </span>
                                                            @if(!empty($pay->status))
                                                                <span class="badge {{ $pay->status === 'confirmed' ? 'bg-success' : ($pay->status === 'pending' ? 'bg-warning text-dark' : 'bg-danger') }}" style="font-size: 10px;">
                                                                    {{ ucfirst($pay->status) }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <button type="button" class="btn btn-outline-danger btn-sm remove-payment py-0 px-2" style="font-size:12px;">
                                                            <i class="mdi mdi-trash-can-outline me-1"></i> Remove
                                                        </button>
                                                    </div>
                                                    <div class="row g-3">
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">Amount (PKR) <span class="text-danger">*</span></label>
                                                            <input type="number" name="payments[{{ $idx }}][amount]" class="form-control form-control-sm payment-amount calc" value="{{ old('payments.'.$idx.'.amount', $pay->amount ?: '') }}" placeholder="0.00" step="0.01">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">Payment Mode</label>
                                                            @php
                                                                $currentPType = old('payments.'.$idx.'.payment_type', $pay->payment_type ?? 'cash');
                                                            @endphp
                                                            <select name="payments[{{ $idx }}][payment_type]" class="form-select form-select-sm">
                                                                <option value="cash" {{ $currentPType == 'cash' ? 'selected' : '' }}>Cash</option>
                                                                <option value="bank_transfer" {{ in_array($currentPType, ['bank_transfer', 'bank']) ? 'selected' : '' }}>Online / Bank Transfer</option>
                                                                <option value="cheque" {{ $currentPType == 'cheque' ? 'selected' : '' }}>Cheque</option>
                                                                <option value="online" {{ $currentPType == 'online' ? 'selected' : '' }}>Online</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">Payment Date</label>
                                                            <input type="date" name="payments[{{ $idx }}][payment_date]" class="form-control form-control-sm" value="{{ old('payments.'.$idx.'.payment_date', ($pay->payment_date ? (\Carbon\Carbon::parse($pay->payment_date)->format('Y-m-d')) : date('Y-m-d'))) }}">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">Receipt / Ref #</label>
                                                            <input type="text" name="payments[{{ $idx }}][reference_number]" class="form-control form-control-sm" value="{{ old('payments.'.$idx.'.reference_number', $pay->reference_number ?: '') }}" placeholder="e.g. REC-10293">
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label small fw-semibold">Proof of Payment <small class="text-muted">(PDF / Image)</small></label>
                                                            @if (!empty($pay->proof_of_payment))
                                                                @php
                                                                    $proofUrl = getMediaUrl($pay->proof_of_payment);
                                                                    $proofIsPdf = Str::endsWith(strtolower($pay->proof_of_payment), '.pdf');
                                                                @endphp
                                                                <div class="mb-1">
                                                                    <a href="{{ $proofUrl }}" target="_blank" class="badge bg-info text-white text-decoration-none">
                                                                        <i class="mdi {{ $proofIsPdf ? 'mdi-file-pdf-box' : 'mdi-file-image' }} me-1"></i> View Current Proof
                                                                    </a>
                                                                </div>
                                                                <input type="hidden" name="payments[{{ $idx }}][old_proof_of_payment]" value="{{ $pay->proof_of_payment }}">
                                                            @endif
                                                            <input type="file" name="payments[{{ $idx }}][proof_of_payment]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label small fw-semibold">Notes / Remarks</label>
                                                            <input type="text" name="payments[{{ $idx }}][notes]" class="form-control form-control-sm" value="{{ old('payments.'.$idx.'.notes', $pay->notes ?: '') }}" placeholder="e.g. Advance Token Payment">
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between mt-4">
                                <button type="button" class="btn btn-outline-secondary btn-prev">
                                    <i class="mdi mdi-arrow-left me-1"></i> Prev
                                </button>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('booking.index') }}" class="btn btn-secondary">Cancel</a>
                                    <button type="submit" class="btn btn-success px-5" id="btnUpdateBooking">
                                        <i class="mdi mdi-content-save me-1"></i> Update Booking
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
        const clientsData      = @json($clients);
        const existingVisas    = @json($booking->visas);
        const transactionsPaid = {{ $transactionsPaid ?? 0 }};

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

            const pkgCost = parseFloat(pkg.package_amount || pkg.adult_pkr || pkg.adult_sar || pkg.price || pkg.total_price || 0);
            if (document.getElementById('package_cost')) {
                document.getElementById('package_cost').value = pkgCost ? pkgCost.toFixed(2) : '0.00';
            }
            if (pkg.extra_facilities_amount && document.getElementById('extra_facilities_amount')) {
                document.getElementById('extra_facilities_amount').value = parseFloat(pkg.extra_facilities_amount).toFixed(2);
            }
            if (typeof calcTotal === 'function') {
                calcTotal();
            }

            // Flights
            const flights = pkg.transport_flights || pkg.transportFlights || [];
            if (flights.length > 0) {
                const depFlight = flights[0];
                if (depFlight) {
                    setSelectValueWithFallback(document.querySelector('select[name="departure_airline"]'), depFlight.airline);
                    const depFl = document.querySelector('input[name="departure_flight"]') || document.querySelector('input[name="departure_flight_no"]');
                    if (depFl) depFl.value = depFlight.flight_no || '';
                    const depOrigin = document.querySelector('input[name="departure_origin"]');
                    if (depOrigin) depOrigin.value = depFlight.origin || '';
                    const depDest = document.querySelector('input[name="departure_destination"]');
                    if (depDest) depDest.value = depFlight.destination || '';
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
                    const arrOrigin = document.querySelector('input[name="arrival_origin"]');
                    if (arrOrigin) arrOrigin.value = arrFlight.origin || '';
                    const arrDest = document.querySelector('input[name="arrival_destination"]');
                    if (arrDest) arrDest.value = arrFlight.destination || '';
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

            if (typeof calcTotal === 'function') {
                calcTotal();
            }
        }

        const forClient = document.getElementById('for_client');
        const forCompany = document.getElementById('for_company');
        const clientBlock = document.getElementById('clientBlock');
        const companyBlock = document.getElementById('companyBlock');
        const clientSelectEl = document.getElementById('clientSelect');
        const companySelectEl = document.getElementById('companySelect');
        const personsNote = document.getElementById('personsBookingForNote');

        function isCompanyMode() {
            return forCompany ? forCompany.checked : true;
        }

        function applyBookingForVisibility() {
            if (forClient && forClient.checked) {
                if (clientBlock) clientBlock.classList.remove('d-none');
                if (companyBlock) companyBlock.classList.add('d-none');
                if (personsNote) personsNote.classList.add('d-none');
            } else {
                if (companyBlock) companyBlock.classList.remove('d-none');
                if (clientBlock) clientBlock.classList.add('d-none');
                if (personsNote) personsNote.classList.remove('d-none');
            }

            const firstCard = document.getElementById('person_card_0');
            if (firstCard) {
                const existingDropdownCol = firstCard.querySelector('.person-client-select')?.closest('.col-md-4');
                if (isCompanyMode() && existingDropdownCol) {
                    existingDropdownCol.remove();
                } else if (!isCompanyMode() && !firstCard.querySelector('.person-client-select')) {
                    const row = firstCard.querySelector('.row.g-2');
                    if (row && clientSelectEl) {
                        row.insertAdjacentHTML('afterbegin', `
                    <div class="col-md-4">
                        <label class="form-label" style="font-size:12px;">Select Client (optional)</label>
                        <select class="form-select form-select-sm person-client-select" data-idx="0" onchange="fillPersonFromClient(this, 0)">
                            ${buildClientOptions(clientSelectEl.value)}
                        </select>
                    </div>`);
                    }
                }
            }
        }

        function toggleBookingFor() {
            if (forClient && forClient.checked) {
                if (companySelectEl) companySelectEl.value = '';
            } else {
                if (clientSelectEl) clientSelectEl.value = '';
                if (document.getElementById('fill_passport')) document.getElementById('fill_passport').value = '';
                if (document.getElementById('fill_cnic')) document.getElementById('fill_cnic').value = '';
                if (document.getElementById('fill_phone')) document.getElementById('fill_phone').value = '';
            }
            applyBookingForVisibility();
        }

        if (forClient) forClient.addEventListener('change', toggleBookingFor);
        if (forCompany) forCompany.addEventListener('change', toggleBookingFor);

        applyBookingForVisibility();

        function buildClientOptions(selectedVal = '') {
            let opts = `<option value="">-- Manual Entry --</option>`;
            clientsData.forEach(c => {
                const name = c.name + (c.company_name ? ` (${c.company_name})` : '');
                opts += `<option value="${c.id}"
                    data-passport="${c.passport_number || ''}"
                    data-cnic="${c.cnic || ''}"
                    data-phone="${c.phone || ''}"
                    ${selectedVal == c.id ? 'selected' : ''}>${name}</option>`;
            });
            return opts;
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
            if (targetId === '#tab-flight' && typeof syncFlightPersons === 'function') syncFlightPersons();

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

        if (clientSelectEl) {
            clientSelectEl.addEventListener('change', function() {
                const opt = this.options[this.selectedIndex];
                if (document.getElementById('fill_passport')) document.getElementById('fill_passport').value = opt?.dataset?.passport || '';
                if (document.getElementById('fill_cnic')) document.getElementById('fill_cnic').value = opt?.dataset?.cnic || '';
                if (document.getElementById('fill_phone')) document.getElementById('fill_phone').value = opt?.dataset?.phone || '';

                const firstSel = document.querySelector('.person-client-select[data-idx="0"]');
                if (firstSel && this.value) {
                    firstSel.value = this.value;
                    fillPersonFromClient(firstSel, 0);
                }
            });
        }

        function fillPersonFromClient(sel, idx) {
            const opt = sel.options[sel.selectedIndex];
            const passEl = document.getElementById(`person_passport_${idx}`);
            const cnicEl = document.getElementById(`person_cnic_${idx}`);
            const phoneEl = document.getElementById(`person_phone_${idx}`);
            const nameEl = document.getElementById(`person_name_${idx}`);
            if (passEl) passEl.value = opt.dataset.passport || '';
            if (cnicEl) cnicEl.value = opt.dataset.cnic || '';
            if (phoneEl) phoneEl.value = opt.dataset.phone || '';
            const c = clientsData.find(x => x.id == sel.value);
            if (c && nameEl) nameEl.value = c.name;
        }
        function rebuildPersonsList(newPax) {
            const container = document.getElementById('personsList');
            const currentCards = container.querySelectorAll('.person-card');
            const currentCount = currentCards.length;

            if (newPax < currentCount) {
                for (let i = currentCount - 1; i >= newPax; i--) {
                    const card = document.getElementById('person_card_' + i);
                    if (card) card.remove();
                }
                return;
            }

            for (let i = currentCount; i < newPax; i++) {
                container.insertAdjacentHTML('beforeend', `
                    <div class="person-card border rounded p-3 mb-3 bg-white shadow-sm" id="person_card_${i}">
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                            <strong class="text-primary fs-14">
                                <i class="mdi mdi-account-circle me-1"></i> Passenger ${i + 1}
                            </strong>
                            <span class="badge bg-soft-info text-info">Pax #${i + 1}</span>
                        </div>

                        {{-- 1. Primary Personal & Passport Info --}}
                        <h6 class="text-secondary fw-bold fs-12 mb-2"><i class="mdi mdi-card-account-details-outline me-1"></i> Personal & Passport Details</h6>
                        <div class="row g-2 mb-3">
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Given Name (Passport) <span class="text-danger">*</span></label>
                                <input type="text" name="persons[${i}][given_name]" id="person_given_name_${i}"
                                    class="form-control form-control-sm" placeholder="Given Name" oninput="updatePersonFullName(${i})" autocomplete="off" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Surname (Passport) <span class="text-danger">*</span></label>
                                <input type="text" name="persons[${i}][surname]" id="person_surname_${i}"
                                    class="form-control form-control-sm" placeholder="Surname" oninput="updatePersonFullName(${i})" autocomplete="off" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Full Name</label>
                                <input type="text" name="persons[${i}][full_name]" id="person_name_${i}"
                                    class="form-control form-control-sm" placeholder="Full Name" autocomplete="off">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Father / Husband Name</label>
                                <input type="text" name="persons[${i}][father_name]" id="person_father_name_${i}"
                                    class="form-control form-control-sm" placeholder="Father or Husband Name" autocomplete="off">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Passport # <span class="text-danger">*</span></label>
                                <input type="text" name="persons[${i}][passport_number]" id="person_passport_${i}"
                                    class="form-control form-control-sm" placeholder="Passport #" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Passport Type</label>
                                <select name="persons[${i}][passport_type]" id="person_passport_type_${i}" class="form-select form-select-sm">
                                    <option value="P">Ordinary (P)</option>
                                    <option value="S">Official (S)</option>
                                    <option value="D">Diplomatic (D)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Passport Issue Date</label>
                                <input type="date" name="persons[${i}][passport_issue_date]" id="person_passport_issue_${i}"
                                    class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Passport Expiry Date <span class="text-danger">*</span></label>
                                <input type="date" name="persons[${i}][passport_expiry_date]" id="person_passport_expiry_${i}"
                                    class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Date of Birth <span class="text-danger">*</span></label>
                                <input type="date" name="persons[${i}][dob]" id="person_dob_${i}"
                                    class="form-control form-control-sm" onchange="updatePersonAge(${i})" oninput="updatePersonAge(${i})" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Age <small class="text-muted">(Auto)</small></label>
                                <input type="text" id="person_age_${i}"
                                    class="form-control form-control-sm bg-light fw-bold text-primary"
                                    placeholder="Auto Calculated" readonly tabindex="-1">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Gender</label>
                                <select name="persons[${i}][gender]" id="person_gender_${i}" class="form-select form-select-sm">
                                    <option value="">-- Select --</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Marital Status</label>
                                <select name="persons[${i}][marital_status]" id="person_marital_status_${i}" class="form-select form-select-sm">
                                    <option value="Married">Married</option>
                                    <option value="Single">Single</option>
                                    <option value="Divorced">Divorced</option>
                                    <option value="Widowed">Widowed</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">CNIC / B-Form</label>
                                <input type="text" name="persons[${i}][cnic]" id="person_cnic_${i}"
                                    class="form-control form-control-sm" placeholder="XXXXX-XXXXXXX-X">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Blood Group</label>
                                <select name="persons[${i}][blood_group]" id="person_blood_group_${i}" class="form-select form-select-sm">
                                    <option value="">-- Select --</option>
                                    <option value="A+">A+</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B-">B-</option>
                                    <option value="O+">O+</option>
                                    <option value="O-">O-</option>
                                    <option value="AB+">AB+</option>
                                    <option value="AB-">AB-</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Fiqa</label>
                                <select name="persons[${i}][fiqa]" id="person_fiqa_${i}" class="form-select form-select-sm">
                                    <option value="Sunni">Sunni</option>
                                    <option value="Shia">Shia</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" style="font-size:12px;">Hajj Application #</label>
                                <input type="text" name="persons[${i}][hajj_app_no]" id="person_hajj_app_no_${i}"
                                    class="form-control form-control-sm" placeholder="e.g. HA-123456"
                                    {{ $booking->status === 'approved' ? 'readonly style=background:#e9ecef;' : '' }}>
                                @if ($booking->status === 'approved')
                                    <small class="text-muted" style="font-size:10px;"><i class="mdi mdi-lock me-1"></i>Locked on Approved</small>
                                @endif
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" style="font-size:12px;">Phone / Mobile</label>
                                <input type="text" name="persons[${i}][phone]" id="person_phone_${i}"
                                    class="form-control form-control-sm" placeholder="+92 300 0000000">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" style="font-size:12px;">WhatsApp Number</label>
                                <input type="text" name="persons[${i}][whatsapp_number]" id="person_whatsapp_${i}"
                                    class="form-control form-control-sm" placeholder="+92 300 0000000">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" style="font-size:12px;">Email Address</label>
                                <input type="email" name="persons[${i}][email]" id="person_email_${i}"
                                    class="form-control form-control-sm" placeholder="email@example.com">
                            </div>
                        </div>

                        {{-- 2. Address & Location Details --}}
                        <div class="border-top pt-3 mt-2 mb-3">
                            <h6 class="text-secondary fw-bold fs-12 mb-2"><i class="mdi mdi-map-marker-radius-outline me-1"></i> Address & Location Details</h6>
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <label class="form-label" style="font-size:12px;">Province</label>
                                    <input type="text" name="persons[${i}][province]" id="person_province_${i}"
                                        class="form-control form-control-sm" placeholder="e.g. Punjab / Sindh">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" style="font-size:12px;">District</label>
                                    <input type="text" name="persons[${i}][district]" id="person_district_${i}"
                                        class="form-control form-control-sm" placeholder="e.g. Sargodha / Lahore">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" style="font-size:12px;">Tehsil</label>
                                    <input type="text" name="persons[${i}][tehsil]" id="person_tehsil_${i}"
                                        class="form-control form-control-sm" placeholder="e.g. Bhalwal">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" style="font-size:12px;">City</label>
                                    <input type="text" name="persons[${i}][city]" id="person_city_${i}"
                                        class="form-control form-control-sm" placeholder="e.g. Lahore / Karachi">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" style="font-size:12px;">Residential Address</label>
                                    <input type="text" name="persons[${i}][residential_address]" id="person_res_address_${i}"
                                        class="form-control form-control-sm" placeholder="Complete residential address">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" style="font-size:12px;">Postal Address</label>
                                    <input type="text" name="persons[${i}][postal_address]" id="person_post_address_${i}"
                                        class="form-control form-control-sm" placeholder="Complete postal / mailing address">
                                </div>
                            </div>
                        </div>

                        {{-- 3. Nominee / Next of Kin Details --}}
                        <div class="border-top pt-3 mt-2 mb-3">
                            <h6 class="text-secondary fw-bold fs-12 mb-2"><i class="mdi mdi-account-alert-outline me-1"></i> Nominee / Next of Kin Details</h6>
                            <div class="row g-2">
                                <div class="col-md-3">
                                    <label class="form-label" style="font-size:12px;">Nominee Name</label>
                                    <input type="text" name="persons[${i}][nominee_name]" id="person_nominee_name_${i}"
                                        class="form-control form-control-sm" placeholder="Nominee full name">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" style="font-size:12px;">Relation with Haji</label>
                                    <input type="text" name="persons[${i}][nominee_relation]" id="person_nominee_relation_${i}"
                                        class="form-control form-control-sm" placeholder="e.g. Son / Wife / Brother">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" style="font-size:12px;">Nominee CNIC</label>
                                    <input type="text" name="persons[${i}][nominee_cnic]" id="person_nominee_cnic_${i}"
                                        class="form-control form-control-sm" placeholder="XXXXX-XXXXXXX-X">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" style="font-size:12px;">Nominee Mobile #</label>
                                    <input type="text" name="persons[${i}][nominee_mobile]" id="person_nominee_mobile_${i}"
                                        class="form-control form-control-sm" placeholder="+92 300 0000000">
                                </div>
                            </div>
                        </div>

                        {{-- 4. Bank Account / IBAN Details --}}
                        <div class="border-top pt-3 mt-2 mb-3">
                            <h6 class="text-secondary fw-bold fs-12 mb-2"><i class="mdi mdi-bank me-1"></i> Bank Account / IBAN Details</h6>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label" style="font-size:12px;">Bank Name</label>
                                    <input type="text" name="persons[${i}][bank_name]" id="person_bank_name_${i}"
                                        class="form-control form-control-sm" placeholder="e.g. Meezan Bank / HBL / UBL">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" style="font-size:12px;">Account Number / Title</label>
                                    <input type="text" name="persons[${i}][account_number]" id="person_account_number_${i}"
                                        class="form-control form-control-sm" placeholder="Account Number or Title">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" style="font-size:12px;">IBAN Number</label>
                                    <input type="text" name="persons[${i}][iban]" id="person_iban_${i}"
                                        class="form-control form-control-sm" placeholder="e.g. PK33UNIL0109000203086476">
                                </div>
                            </div>
                        </div>

                        {{-- 5. Passenger Documents --}}
                        <div class="border-top pt-3 mt-2">
                            <strong class="text-secondary d-block mb-2" style="font-size:12px;">
                                <i class="mdi mdi-file-document-multiple-outline me-1"></i> Documents & Photographs (Optional)
                            </strong>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label" style="font-size:11px;">CNIC Front</label>
                                    <input type="file" name="persons[${i}][cnic_front]" class="form-control form-control-sm" accept="image/*,.pdf">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" style="font-size:11px;">CNIC Back</label>
                                    <input type="file" name="persons[${i}][cnic_back]" class="form-control form-control-sm" accept="image/*,.pdf">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" style="font-size:11px;">Passport First Page</label>
                                    <input type="file" name="persons[${i}][passport_photo]" class="form-control form-control-sm" accept="image/*,.pdf">
                                </div>
                                <div class="col-md-6 mt-2">
                                    <label class="form-label" style="font-size:11px;">Picture of Haji <span class="text-danger">*</span></label>
                                    <input type="file" name="persons[${i}][photo]" class="form-control form-control-sm" accept="image/*,.pdf" required>
                                </div>
                                <div class="col-md-6 mt-2">
                                    <label class="form-label" style="font-size:11px;">Medical Fitness Certificate</label>
                                    <input type="file" name="persons[${i}][medical_certificate]" class="form-control form-control-sm" accept="image/*,.pdf">
                                </div>
                            </div>
                        </div>
                    </div>
                `);
            }
        }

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
                        <label class="form-label" style="font-size:12px;">Company</label>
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

            cards = list.querySelectorAll('.visa-card');
            cards.forEach((card, idx) => {
                if (idx < pax) {
                    const surname = document.getElementById(`person_surname_${idx}`)?.value || '';
                    const givenName = document.getElementById(`person_given_name_${idx}`)?.value || '';
                    const personName = (givenName + ' ' + surname).trim() || document.getElementById(`person_name_${idx}`)?.value || '';
                    const personPass = document.getElementById(`person_passport_${idx}`)?.value || '';
                    const personDob = document.getElementById(`person_dob_${idx}`)?.value || '';

                    const passInput = card.querySelector(`input[name="visas[${idx}][passport_number]"]`);
                    const nameInput = card.querySelector(`input[name="visas[${idx}][given_name]"]`);
                    const dobInput  = card.querySelector(`input[name="visas[${idx}][date_of_birth]"]`);
                    const titleEl   = card.querySelector('.visa-title');

                    if (passInput && (!passInput.value || passInput.dataset.autoSynced === 'true')) {
                        if (personPass) {
                            passInput.value = personPass;
                            passInput.dataset.autoSynced = 'true';
                        }
                    }
                    if (nameInput && (!nameInput.value || nameInput.dataset.autoSynced === 'true')) {
                        if (personName) {
                            nameInput.value = personName;
                            nameInput.dataset.autoSynced = 'true';
                        }
                    }
                    if (dobInput && (!dobInput.value || dobInput.dataset.autoSynced === 'true')) {
                        if (personDob) {
                            dobInput.value = personDob;
                            dobInput.dataset.autoSynced = 'true';
                        }
                    }
                    if (titleEl) {
                        const displayName = nameInput?.value || personName || `Passenger ${idx + 1}`;
                        titleEl.innerHTML = `<i class="mdi mdi-passport me-1"></i> Visa ${idx + 1}: ${displayName}`;
                    }
                }
            });
        }

        function rebuildVisasList(newPax) {
            syncVisas();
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

        document.getElementById('no_of_pax')?.addEventListener('input', function() {
            const val = parseInt(this.value);
            if (val >= 1) {
                rebuildPersonsList(val);
                rebuildVisasList(val);
            }
            calcTotal();
        });

        function calcTotal() {
            const pax = parseInt(document.getElementById('no_of_pax')?.value) || 1;
            const pkg = parseFloat(document.getElementById('package_cost')?.value) || 0;
            const extra = parseFloat(document.getElementById('extra_facilities_amount')?.value || 0);
            const discount = parseFloat(document.getElementById('discount')?.value || 0);
            
            const paymentRows = document.querySelectorAll('.payment-amount');
            let received = 0;
            if (paymentRows.length > 0) {
                paymentRows.forEach(el => {
                    const val = parseFloat(el.value) || 0;
                    received += val;
                });
                if (document.getElementById('total_received')) {
                    document.getElementById('total_received').value = received.toFixed(2);
                }
            } else {
                received = 0;
                if (document.getElementById('total_received')) {
                    document.getElementById('total_received').value = '0.00';
                }
            }

            const pkgTotal = pkg * pax;
            const total = Math.max(0, pkgTotal + extra - discount);
            const balance = total - received;

            if (document.getElementById('total_amount')) document.getElementById('total_amount').value = total.toFixed(2);
            if (document.getElementById('balance')) document.getElementById('balance').value = balance.toFixed(2);
            if (document.getElementById('balance_display')) {
                const absBal = Math.abs(balance).toLocaleString('en-US', {minimumFractionDigits: 0, maximumFractionDigits: 0});
                document.getElementById('balance_display').value = balance === 0 ? '0' : (balance < 0 ? '+' + absBal : absBal);
            }
            const badge = document.getElementById('balance_badge');
            if (badge) {
                if (balance > 0) {
                    badge.className = 'badge bg-danger ms-1';
                    badge.textContent = 'Due';
                } else if (balance < 0) {
                    badge.className = 'badge bg-success ms-1';
                    badge.textContent = 'Advance';
                } else {
                    badge.className = 'badge bg-success ms-1';
                    badge.textContent = 'Clear';
                }
            }

            if (document.getElementById('bar_pax')) document.getElementById('bar_pax').textContent = pax;
            if (document.getElementById('bar_adult')) document.getElementById('bar_adult').textContent = pkgTotal.toFixed(2);
            if (document.getElementById('bar_extra')) document.getElementById('bar_extra').textContent = extra.toFixed(2);
            if (document.getElementById('bar_discount')) document.getElementById('bar_discount').textContent = discount.toFixed(2);
            if (document.getElementById('bar_total')) document.getElementById('bar_total').textContent = total.toFixed(2);
            if (document.getElementById('bar_balance')) document.getElementById('bar_balance').textContent = balance.toFixed(2);

            if (document.getElementById('sum_pax')) document.getElementById('sum_pax').textContent = pax;
            if (document.getElementById('sum_pkg')) document.getElementById('sum_pkg').textContent = pkgTotal.toFixed(2);
            if (document.getElementById('sum_extra')) document.getElementById('sum_extra').textContent = extra.toFixed(2);
            if (document.getElementById('sum_discount')) document.getElementById('sum_discount').textContent = discount.toFixed(2);
            if (document.getElementById('sum_total')) document.getElementById('sum_total').textContent = total.toFixed(2);
        }

        document.addEventListener('click', function(e) {
            if (e.target && (e.target.id === 'addHotel' || e.target.closest('#addHotel'))) {
                e.preventDefault();
                const list = document.getElementById('hotelsList');
                if (!list) return;
                const idx = list.querySelectorAll('.hotel-block').length;
                list.insertAdjacentHTML('beforeend', `
                    <div class="hotel-block border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <h6 class="text-primary mb-0">Additional Hotel Option</h6>
                            <button type="button" class="btn btn-outline-danger btn-sm remove-hotel"><i class="mdi mdi-close"></i> Remove</button>
                        </div>
                        <input type="hidden" name="hotels[${idx}][location]" value="other">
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
                            <div class="col-md-3">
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
                            <div class="col-md-6">
                                <label class="form-label">Hotel Voucher / Booking Confirmation</label>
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
                    <div class="route-block border rounded p-3 mb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">Route ${idx + 1}</span>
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

            // Payment Add Button
            if (e.target && (e.target.id === 'addPaymentBtn' || e.target.closest('#addPaymentBtn'))) {
                e.preventDefault();
                const list = document.getElementById('paymentsList');
                if (!list) return;
                const rows = list.querySelectorAll('.payment-row');
                const newIdx = rows.length;
                const todayStr = new Date().toISOString().split('T')[0];

                const rowHtml = `
                    <div class="payment-row border rounded p-3 mb-3 bg-light position-relative shadow-sm">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                            <span class="fw-bold text-dark payment-badge-title" style="font-size: 13px;">
                                <i class="mdi mdi-receipt me-1 text-primary"></i> Payment #${newIdx + 1}
                            </span>
                            <button type="button" class="btn btn-outline-danger btn-sm remove-payment py-0 px-2" style="font-size:12px;">
                                <i class="mdi mdi-trash-can-outline me-1"></i> Remove
                            </button>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Amount (PKR) <span class="text-danger">*</span></label>
                                <input type="number" name="payments[${newIdx}][amount]" class="form-control form-control-sm payment-amount calc" placeholder="0.00" step="0.01">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Payment Mode</label>
                                <select name="payments[${newIdx}][payment_type]" class="form-select form-select-sm">
                                    <option value="cash">Cash</option>
                                    <option value="bank_transfer">Online / Bank Transfer</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="online">Online</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Payment Date</label>
                                <input type="date" name="payments[${newIdx}][payment_date]" class="form-control form-control-sm" value="${todayStr}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Receipt / Ref #</label>
                                <input type="text" name="payments[${newIdx}][reference_number]" class="form-control form-control-sm" placeholder="e.g. REC-10293">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Proof of Payment <small class="text-muted">(PDF / Image)</small></label>
                                <input type="file" name="payments[${newIdx}][proof_of_payment]" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Notes / Remarks</label>
                                <input type="text" name="payments[${newIdx}][notes]" class="form-control form-control-sm" placeholder="e.g. Partial Payment / Installment">
                            </div>
                        </div>
                    </div>
                `;
                list.insertAdjacentHTML('beforeend', rowHtml);
                updatePaymentRowLabels();
                calcTotal();
            }

            // Payment Remove Button
            if (e.target && (e.target.classList.contains('remove-payment') || e.target.closest('.remove-payment'))) {
                e.preventDefault();
                const row = e.target.closest('.payment-row');
                if (row) {
                    row.remove();
                    updatePaymentRowLabels();
                    calcTotal();
                }
            }
        });

        function updatePaymentRowLabels() {
            const list = document.getElementById('paymentsList');
            if (!list) return;
            const rows = list.querySelectorAll('.payment-row');
            const alertEl = document.getElementById('noPaymentsAlert');
            if (alertEl) {
                alertEl.style.display = rows.length === 0 ? 'block' : 'none';
            }
            rows.forEach((r, idx) => {
                const titleEl = r.querySelector('.payment-badge-title');
                if (titleEl) titleEl.innerHTML = `<i class="mdi mdi-receipt me-1 text-primary"></i> Payment #${idx + 1}`;
                const removeBtn = r.querySelector('.remove-payment');
                if (removeBtn) {
                    removeBtn.style.display = 'inline-block';
                }
            });
        }

        document.addEventListener('input', function(e) {
            if (e.target && (e.target.classList.contains('payment-amount') || e.target.classList.contains('calc') || e.target.id === 'package_cost' || e.target.id === 'extra_facilities_amount' || e.target.id === 'discount')) {
                calcTotal();
            }
        });

        document.addEventListener('change', function(e) {
            if (e.target && (e.target.classList.contains('payment-amount') || e.target.classList.contains('calc') || e.target.id === 'package_cost' || e.target.id === 'extra_facilities_amount' || e.target.id === 'discount')) {
                calcTotal();
            }
        });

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

        function initBookingEdit() {
            const initialPax = parseInt(document.getElementById('no_of_pax')?.value) || 1;
            rebuildPersonsList(initialPax);
            rebuildVisasList(initialPax);
            refreshAllHotelSharingStates();
            calcTotal();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initBookingEdit);
        } else {
            initBookingEdit();
        }

        // ---- Hotel Check In / Check Out / Nights Auto Calculation ----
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
                if (e.target.classList.contains('is-invalid')) {
                    e.target.classList.remove('is-invalid');
                }
            });
            document.addEventListener('change', function(e) {
                handleHotelDateCalc(e.target);
                if (e.target.classList.contains('is-invalid')) {
                    e.target.classList.remove('is-invalid');
                }
            });

            // Form Submit Validation Pop-up
            const formEl = document.getElementById('bookingForm');
            if (formEl) {
                formEl.addEventListener('submit', function(e) {
                    const missing = [];

                    // 1. Package Tab validation
                    const pkgEl = document.getElementById('packageSelect');
                    if (!pkgEl || !pkgEl.value) {
                        missing.push({ tab: '#tab-package', tabName: 'Package', fieldName: 'Select Package', element: pkgEl });
                    }

                    // 2. Persons Tab validation
                    const personCards = document.querySelectorAll('.person-card');
                    personCards.forEach((card, idx) => {
                        const paxNum = idx + 1;
                        const reqFields = [
                            { id: `person_surname_${idx}`, name: `Passenger ${paxNum} Surname` },
                            { id: `person_given_name_${idx}`, name: `Passenger ${paxNum} Given Name` },
                            { id: `person_passport_${idx}`, name: `Passenger ${paxNum} Passport #` },
                            { id: `person_passport_expiry_${idx}`, name: `Passenger ${paxNum} Passport Expiry Date` },
                            { id: `person_dob_${idx}`, name: `Passenger ${paxNum} Date of Birth` },
                        ];

                        reqFields.forEach(item => {
                            const el = document.getElementById(item.id);
                            if (el && !el.value.trim()) {
                                missing.push({ tab: '#tab-persons', tabName: 'Persons', fieldName: item.name, element: el });
                            }
                        });

                        // Validate Picture of Haji (Photo)
                        const photoEl = card.querySelector(`input[name="persons[${idx}][photo]"]`);
                        const oldPhotoEl = card.querySelector(`input[name="persons[${idx}][old_photo]"]`);
                        const hasPhoto = (photoEl && photoEl.files && photoEl.files.length > 0) || (oldPhotoEl && oldPhotoEl.value.trim());
                        if (photoEl && !hasPhoto) {
                            missing.push({ tab: '#tab-persons', tabName: 'Persons', fieldName: `Passenger ${paxNum} Picture of Haji`, element: photoEl });
                        }
                    });

                    if (missing.length > 0) {
                        e.preventDefault();

                        let errorHtml = '<ul style="text-align:left; font-size:13px; max-height:220px; overflow-y:auto; margin-top:10px; padding-left:20px;">';
                        missing.forEach(m => {
                            errorHtml += `<li class="text-danger mb-1"><strong>[${m.tabName} Tab]</strong> ${m.fieldName} is required</li>`;
                        });
                        errorHtml += '</ul>';

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Validation Alert!',
                                html: `<p style="font-size:14px; margin-bottom:5px;">Please fill in the following required fields before submitting:</p>${errorHtml}`,
                                confirmButtonText: 'Fix Missing Fields',
                                confirmButtonColor: '#142132'
                            }).then(() => {
                                const first = missing[0];
                                const tabLink = document.querySelector(`a[href="${first.tab}"]`);
                                if (tabLink) tabLink.click();
                                setTimeout(() => {
                                    if (first.element) {
                                        first.element.classList.add('is-invalid');
                                        first.element.focus();
                                    }
                                }, 300);
                            });
                        } else {
                            alert('Please fill all required fields:\n' + missing.map(m => `[${m.tabName}] ${m.fieldName}`).join('\n'));
                            const first = missing[0];
                            const tabLink = document.querySelector(`a[href="${first.tab}"]`);
                            if (tabLink) tabLink.click();
                            if (first.element) {
                                first.element.classList.add('is-invalid');
                                first.element.focus();
                            }
                        }
                    }
                });
            }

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

        // Age & Full Name calculation helpers in global scope
        function calculateAge(dobString) {
            if (!dobString) return '';
            const dob = new Date(dobString);
            if (isNaN(dob.getTime())) return '';
            const today = new Date();
            let age = today.getFullYear() - dob.getFullYear();
            const m = today.getMonth() - dob.getMonth();
            if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) {
                age--;
            }
            return age >= 0 ? age + ' Years' : '';
        }

        function updatePersonAge(idx) {
            const dobEl = document.getElementById(`person_dob_${idx}`);
            const ageEl = document.getElementById(`person_age_${idx}`);
            if (dobEl && ageEl) {
                ageEl.value = calculateAge(dobEl.value);
            }
        }

        function updatePersonFullName(idx) {
            const givenEl = document.getElementById(`person_given_name_${idx}`);
            const surnameEl = document.getElementById(`person_surname_${idx}`);
            const nameEl = document.getElementById(`person_name_${idx}`);
            if (nameEl) {
                const full = [givenEl?.value?.trim(), surnameEl?.value?.trim()].filter(Boolean).join(' ');
                nameEl.value = full;
            }
        }

        function updateSelectedCompanyQuota(selectEl) {
            const badgeDiv = document.getElementById('companyQuotaBadge');
            const textSpan = document.getElementById('companyQuotaText');
            if (!badgeDiv || !textSpan || !selectEl) return;
            const opt = selectEl.options[selectEl.selectedIndex];
            if (opt && opt.value && opt.hasAttribute('data-allocated')) {
                const allocated = opt.getAttribute('data-allocated') || 0;
                const booked = opt.getAttribute('data-booked') || 0;
                const remaining = opt.getAttribute('data-remaining') || 0;
                textSpan.innerHTML = `Created Quota: <strong>${allocated}</strong> | Booked: <strong class="text-warning">${booked}</strong> | Remaining: <strong class="text-success">${remaining}</strong>`;
                badgeDiv.style.display = 'block';
            } else {
                badgeDiv.style.display = 'none';
            }
        }

        // CNIC Real-time standard formatting (XXXXX-XXXXXXX-X)
        document.addEventListener('input', function(e) {
            if (e.target && (e.target.name?.includes('cnic') || e.target.id?.includes('cnic'))) {
                let val = e.target.value.replace(/\D/g, '');
                if (val.length > 13) val = val.substring(0, 13);
                let formatted = '';
                if (val.length > 5) {
                    formatted += val.substring(0, 5) + '-';
                    if (val.length > 12) {
                        formatted += val.substring(5, 12) + '-' + val.substring(12);
                    } else {
                        formatted += val.substring(5);
                    }
                } else {
                    formatted = val;
                }
                e.target.value = formatted;
            }
        });

        // Double submit protection
        document.addEventListener('DOMContentLoaded', function() {
            const bookingForm = document.getElementById('bookingForm') || document.querySelector('form[action*="booking"]');
            if (bookingForm) {
                let isSubmitting = false;
                bookingForm.addEventListener('submit', function(e) {
                    if (isSubmitting) {
                        e.preventDefault();
                        return false;
                    }
                    const btn = document.getElementById('btnUpdateBooking');
                    if (btn) {
                        isSubmitting = true;
                        btn.disabled = true;
                        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Updating Booking...`;
                    }
                });
            }

            const compSelect = document.getElementById('companySelect');
            if (compSelect) {
                updateSelectedCompanyQuota(compSelect);
            }

            document.querySelectorAll('[id^="person_dob_"]').forEach(function(el) {
                const idParts = el.id.split('_');
                const idx = idParts[idParts.length - 1];
                updatePersonAge(idx);
            });
        });
    </script>
@endsection
