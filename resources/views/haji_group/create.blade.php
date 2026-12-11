@extends('layout.master')
@section('title', 'Create ' . ucfirst($groupType ?? 'Haji') . ' Group')

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            @php
                $typeTitles = [
                    'flight'  => ['title' => 'Create Flight Group', 'icon' => 'mdi-airplane', 'color' => 'info', 'desc' => 'Group pilgrims together and assign flight & PNR details.'],
                    'bus'     => ['title' => 'Create Bus / Vehicle Group', 'icon' => 'mdi-bus', 'color' => 'primary', 'desc' => 'Group pilgrims together for bus seating & vehicle allocation.'],
                    'hotel'   => ['title' => 'Create Hotel Rooming Group', 'icon' => 'mdi-hotel', 'color' => 'success', 'desc' => 'Group pilgrims together for hotel accommodation & rooming list.'],
                    'route'   => ['title' => 'Create Travel Route Group', 'icon' => 'mdi-map-marker-path', 'color' => 'warning', 'desc' => 'Group pilgrims together for travel routes & itinerary schedule.'],
                    'general' => ['title' => 'Create Haji Pilgrim Group', 'icon' => 'mdi-account-group', 'color' => 'dark', 'desc' => 'Create general pilgrim group for all resource allocations.']
                ];
                $currentMeta = $typeTitles[$groupType] ?? $typeTitles['general'];
            @endphp

            <div class="d-flex justify-content-between align-items-center mb-3 mt-2">
                <div>
                    <h4 class="fs-18 fw-semibold mb-1 text-{{ $currentMeta['color'] }}">
                        <i class="mdi {{ $currentMeta['icon'] }} me-1"></i> {{ $currentMeta['title'] }}
                    </h4>
                    <p class="text-muted fs-13 mb-0">
                        {{ $currentMeta['desc'] }}
                    </p>
                </div>
                <div>
                    <a href="{{ route('haji-group.index', ['type' => $groupType]) }}" class="btn btn-secondary btn-sm">
                        <i class="mdi mdi-arrow-left me-1"></i> Back to Groups
                    </a>
                </div>
            </div>

            <!-- Group Type Navigation Tabs -->
            <div class="row mb-3">
                <div class="col-12">
                    <ul class="nav nav-pills nav-justified bg-light p-1 rounded border">
                        <li class="nav-item">
                            <a class="nav-link {{ $groupType === 'flight' ? 'active bg-info text-white' : 'text-dark' }} py-1 fs-13 fw-semibold" 
                               href="{{ route('haji-group.create', ['type' => 'flight']) }}">
                                <i class="mdi mdi-airplane me-1"></i> Flight Group
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $groupType === 'bus' ? 'active bg-primary text-white' : 'text-dark' }} py-1 fs-13 fw-semibold" 
                               href="{{ route('haji-group.create', ['type' => 'bus']) }}">
                                <i class="mdi mdi-bus me-1"></i> Bus Group
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $groupType === 'hotel' ? 'active bg-success text-white' : 'text-dark' }} py-1 fs-13 fw-semibold" 
                               href="{{ route('haji-group.create', ['type' => 'hotel']) }}">
                                <i class="mdi mdi-hotel me-1"></i> Hotel Group
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $groupType === 'route' ? 'active bg-warning text-white' : 'text-dark' }} py-1 fs-13 fw-semibold" 
                               href="{{ route('haji-group.create', ['type' => 'route']) }}">
                                <i class="mdi mdi-map-marker-path me-1"></i> Route Group
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $groupType === 'general' ? 'active bg-dark text-white' : 'text-dark' }} py-1 fs-13 fw-semibold" 
                               href="{{ route('haji-group.create', ['type' => 'general']) }}">
                                <i class="mdi mdi-account-group me-1"></i> General / All
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            @if($errors->any())
                <div class="alert alert-danger fs-13">
                    <ul class="mb-0">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('haji-group.store') }}" method="POST" id="hajiGroupCreateForm">
                @csrf
                <input type="hidden" name="group_type" value="{{ $groupType }}">

                <!-- Section 1: Basic Group Info -->
                <div class="card mb-3 border-0 shadow-sm">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="fs-15 fw-semibold text-primary mb-0">
                            <i class="mdi mdi-information-outline me-1"></i> 1. Basic Group Details
                        </h5>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            <div class="{{ $groupType === 'hotel' ? 'col-md-12' : 'col-md-6' }}">
                                <label class="form-label fs-13 fw-semibold text-primary">
                                    Group Name <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="group_name" class="form-control form-control-sm border-primary fw-semibold"
                                    placeholder="e.g. {{ ucfirst($groupType) }} Group Alpha - 2026" required value="{{ old('group_name') }}">
                            </div>

                            @if($groupType !== 'hotel')
                                <div class="col-md-3">
                                    <label class="form-label fs-13 fw-semibold">Group Leader Name</label>
                                    <input type="text" name="leader_name" class="form-control form-control-sm"
                                        placeholder="e.g. Haji Muhammad Ali" value="{{ old('leader_name') }}">
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fs-13 fw-semibold">Leader Mobile Number</label>
                                    <input type="text" name="leader_phone" class="form-control form-control-sm"
                                        placeholder="+92 300 1234567" value="{{ old('leader_phone') }}">
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Section 2: Dedicated Resource Allocation -->
                <div class="card mb-3 border-0 shadow-sm">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="fs-15 fw-semibold text-primary mb-0">
                            <i class="mdi {{ $currentMeta['icon'] }} me-1"></i> 2. {{ ucfirst($groupType) }} Resource Allocation
                        </h5>
                    </div>
                    <div class="card-body p-3">

                        @if($groupType === 'flight' || $groupType === 'general')
                            <!-- Flight Allocations -->
                            <div class="row g-3 {{ $groupType === 'general' ? 'mb-3 pb-3 border-bottom' : '' }}">
                                <div class="col-12">
                                    <span class="badge bg-soft-info text-info fs-12 fw-semibold mb-2">
                                        <i class="mdi mdi-airplane me-1"></i> Flight Details
                                    </span>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fs-13 fw-semibold text-dark"><i class="mdi mdi-airplane me-1 text-info"></i> Airline</label>
                                    <select name="airline_id" class="form-select form-select-sm">
                                        <option value="">-- Select Airline --</option>
                                        @foreach($airlines as $a)
                                            <option value="{{ $a->id }}" {{ old('airline_id') == $a->id ? 'selected' : '' }}>
                                                {{ $a->name }} ({{ $a->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fs-13 fw-semibold">Flight Number</label>
                                    <input type="text" name="flight_number" class="form-control form-control-sm"
                                        placeholder="e.g. SV-738 / PK-741" value="{{ old('flight_number') }}">
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fs-13 fw-semibold">PNR Reference</label>
                                    <input type="text" name="pnr" class="form-control form-control-sm fw-bold text-uppercase"
                                        placeholder="e.g. PNR9821" value="{{ old('pnr') }}">
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fs-13 fw-semibold">Flight Date</label>
                                    <input type="text" name="flight_date" class="form-control form-control-sm flatpickr-date"
                                        placeholder="YYYY-MM-DD" value="{{ old('flight_date') }}">
                                </div>
                            </div>
                        @endif

                        @if($groupType === 'bus' || $groupType === 'general')
                            <!-- Bus / Vehicle Allocations -->
                            <div class="row g-3 {{ $groupType === 'general' ? 'mb-3 pb-3 border-bottom' : '' }}">
                                <div class="col-12">
                                    <span class="badge bg-soft-primary text-primary fs-12 fw-semibold mb-2">
                                        <i class="mdi mdi-bus me-1"></i> Bus & Vehicle Details
                                    </span>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fs-13 fw-semibold text-dark"><i class="mdi mdi-bus me-1 text-primary"></i> Vehicle / Transport Model</label>
                                    <select name="vehicle_id" id="vehicleSelect" class="form-select form-select-sm">
                                        <option value="">-- Select Bus / Vehicle --</option>
                                        @foreach($vehicles as $v)
                                            <option value="{{ $v->id }}" {{ old('vehicle_id') == $v->id ? 'selected' : '' }}>
                                                {{ $v->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fs-13 fw-semibold">Bus Identifier / Plate #</label>
                                    <input type="text" name="bus_name" class="form-control form-control-sm"
                                        placeholder="e.g. Bus # 104 - SAPTCO" value="{{ old('bus_name') }}">
                                </div>
                            </div>
                        @endif

                        @if($groupType === 'hotel' || $groupType === 'general')
                            <!-- Hotel Accommodation -->
                            <div class="row g-3 {{ $groupType === 'general' ? 'mb-3 pb-3 border-bottom' : '' }}">
                                <div class="col-12">
                                    <span class="badge bg-soft-success text-success fs-12 fw-semibold mb-2">
                                        <i class="mdi mdi-hotel me-1"></i> Hotel & Rooming Details
                                    </span>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fs-13 fw-semibold text-dark"><i class="mdi mdi-hotel me-1 text-success"></i> Hotel Accommodation</label>
                                    <select name="hotel_accommodation_id" id="hotelAccommodationSelect" class="form-select form-select-sm select2">
                                        <option value="">-- Select Hotel Accommodation --</option>
                                        @foreach($hotelAccommodations as $ha)
                                            <option value="{{ $ha->id }}"
                                                data-type="{{ $ha->accommodation_type }}"
                                                data-city="{{ $ha->city_display }}"
                                                data-floor="{{ $ha->floor_no }}"
                                                data-room="{{ $ha->room_no }}"
                                                {{ old('hotel_accommodation_id', old('hotel_id')) == $ha->id ? 'selected' : '' }}>
                                                {{ $ha->hotel_name }} ({{ $ha->city_display }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fs-13 fw-semibold">Target Room Type / Sharing Bed Requirement</label>
                                    <select name="room_type" class="form-select form-select-sm">
                                        <option value="">-- Select Room Type --</option>
                                        <option value="Sharing (Male)" {{ old('room_type') == 'Sharing (Male)' ? 'selected' : '' }}>Sharing (Male Bed Allocation)</option>
                                        <option value="Sharing (Female)" {{ old('room_type') == 'Sharing (Female)' ? 'selected' : '' }}>Sharing (Female Bed Allocation)</option>
                                        <option value="Double Room (Family)" {{ old('room_type') == 'Double Room (Family)' ? 'selected' : '' }}>Double Room (2 Persons / Family)</option>
                                        <option value="Triple Room" {{ old('room_type') == 'Triple Room' ? 'selected' : '' }}>Triple Room (3 Beds)</option>
                                        <option value="Quad Room" {{ old('room_type') == 'Quad Room' ? 'selected' : '' }}>Quad Room (4 Beds)</option>
                                        <option value="Quint Room" {{ old('room_type') == 'Quint Room' ? 'selected' : '' }}>Quint Room (5 Beds)</option>
                                    </select>
                                </div>

                                <!-- Auto-populated Hotel Details -->
                                <div class="col-md-3">
                                    <label class="form-label fs-13 fw-semibold text-dark">Accomodation Type</label>
                                    <input type="text" name="accommodation_type" id="hotelAccommodationType" class="form-control form-control-sm bg-light"
                                        placeholder="Accomodation Type" readonly value="{{ old('accommodation_type') }}">
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fs-13 fw-semibold text-dark">City</label>
                                    <input type="text" name="city_name" id="hotelCity" class="form-control form-control-sm bg-light"
                                        placeholder="City" readonly value="{{ old('city_name') }}">
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fs-13 fw-semibold text-dark">Floor no</label>
                                    <input type="text" name="floor_no" id="hotelFloorNo" class="form-control form-control-sm bg-light"
                                        placeholder="Floor no" readonly value="{{ old('floor_no') }}">
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label fs-13 fw-semibold text-dark">room no</label>
                                    <input type="text" name="room_no" id="hotelRoomNo" class="form-control form-control-sm bg-light"
                                        placeholder="room no" readonly value="{{ old('room_no') }}">
                                </div>
                            </div>
                        @endif

                        @if($groupType === 'route' || $groupType === 'general')
                            <!-- Travel Route & Itinerary -->
                            <div class="row g-3">
                                <div class="col-12">
                                    <span class="badge bg-soft-warning text-warning fs-12 fw-semibold mb-2">
                                        <i class="mdi mdi-map-marker-path me-1"></i> Route & Schedule Details
                                    </span>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fs-13 fw-semibold"><i class="mdi mdi-map-marker-path me-1 text-warning"></i> Bus Route Sector</label>
                                    <select name="route_id" class="form-select form-select-sm">
                                        <option value="">-- Select Bus Route --</option>
                                        @foreach($routes as $r)
                                            <option value="{{ $r->id }}" {{ old('route_id') == $r->id ? 'selected' : '' }}>
                                                {{ $r->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fs-13 fw-semibold"><i class="mdi mdi-map me-1 text-primary"></i> Travel Itinerary Schedule</label>
                                    <select name="travel_route_id" class="form-select form-select-sm">
                                        <option value="">-- Select Travel Itinerary --</option>
                                        @foreach($travelRoutes as $tr)
                                            <option value="{{ $tr->id }}" {{ old('travel_route_id') == $tr->id ? 'selected' : '' }}>
                                                {{ $tr->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif

                    </div>
                </div>

                <!-- Section 3: Select Pilgrims / Hajis -->
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="fs-15 fw-semibold text-primary mb-0 d-inline-block">
                                <i class="mdi mdi-account-multiple-plus me-1"></i> 3. Select Pilgrims for {{ ucfirst($groupType) }} Group
                            </h5>
                            <span id="selectedCountBadge" class="badge bg-primary fs-12 ms-2">Selected: 0</span>
                            <br><span class="fs-12 text-muted">Search by any column (Haji name, passport, CNIC, gender, booking #, company) or use filters.</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <div class="input-group input-group-sm" style="width: 320px;">
                                <span class="input-group-text bg-light border-end-0"><i class="mdi mdi-magnify text-primary"></i></span>
                                <input type="text" id="searchPilgrimsInput" class="form-control border-start-0" placeholder="Search any column (name, passport, male, female, cnic)...">
                                <button type="button" id="clearSearchBtn" class="btn btn-outline-secondary border-start-0 d-none" title="Clear search">
                                    <i class="mdi mdi-close"></i>
                                </button>
                            </div>
                            <div class="form-check ms-1">
                                <input class="form-check-input" type="checkbox" id="selectAllPage">
                                <label class="form-check-label fw-bold fs-13 text-primary" for="selectAllPage" title="Select/Deselect visible rows on this page">
                                    Select Page
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="card-body p-3">
                        <!-- Hidden inputs container for preserved selected pilgrim IDs -->
                        <div id="selectedPilgrimsHiddenInputs"></div>

                        <div class="position-relative">
                            <!-- Loading overlay -->
                            <div id="pilgrimsLoading" class="position-absolute top-0 start-0 w-100 h-100 bg-white bg-opacity-75 d-flex align-items-center justify-content-center d-none" style="z-index: 10; min-height: 200px;">
                                <div class="text-center">
                                    <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
                                    <span class="ms-2 fs-13 fw-semibold text-primary">Loading pilgrims...</span>
                                </div>
                            </div>

                            <div class="table-responsive" style="min-height: 250px; max-height: 480px; overflow-y: auto;">
                                <table class="table table-sm table-hover align-middle fs-13 mb-0" id="pilgrimsTable">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th style="width: 45px;" class="text-center">Select</th>
                                            <th>Booking #</th>
                                            <th>Haji Full Name</th>
                                            <th>CNIC / B-Form</th>
                                            <th>Passport #</th>
                                            <th>Gender</th>
                                            <th>Phone</th>
                                            <th>Company / Client</th>
                                        </tr>
                                    </thead>
                                    <tbody id="pilgrimsTableBody">
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted">
                                                Loading pilgrims data...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Pagination bar -->
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-2 border-top">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fs-12 text-muted" id="paginationInfo">Showing 0 to 0 of 0 pilgrims</span>
                                <select id="perPageSelect" class="form-select form-select-sm" style="width: 90px;">
                                    <option value="15">15 / pg</option>
                                    <option value="25" selected>25 / pg</option>
                                    <option value="50">50 / pg</option>
                                    <option value="100">100 / pg</option>
                                </select>
                            </div>
                            <nav aria-label="Pilgrim pagination">
                                <ul class="pagination pagination-sm mb-0" id="paginationControls">
                                    <!-- Rendered dynamically -->
                                </ul>
                            </nav>
                        </div>

                        <div class="mt-4 pt-2 border-top d-flex justify-content-between align-items-center">
                            <a href="{{ route('haji-group.index', ['type' => $groupType]) }}" class="btn btn-secondary btn-sm px-3">Cancel</a>
                            <button type="submit" id="submitBtn" class="btn btn-success btn-sm px-4 fw-semibold">
                                <i class="mdi mdi-check-circle me-1"></i> Save & Create {{ ucfirst($groupType) }} Group
                            </button>
                        </div>
                    </div>
                </div>

            </form>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        flatpickr(".flatpickr-date", {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "m/d/Y",
            allowInput: true
        });

        // Set of selected person IDs (persists across searches & pages)
        const selectedPersonIds = new Set();
        let currentPage = 1;
        let lastPage = 1;
        let searchTimeout = null;

        const countBadge = document.getElementById('selectedCountBadge');
        const hiddenInputsContainer = document.getElementById('selectedPilgrimsHiddenInputs');
        const tableBody = document.getElementById('pilgrimsTableBody');
        const loadingEl = document.getElementById('pilgrimsLoading');
        const searchInput = document.getElementById('searchPilgrimsInput');
        const clearSearchBtn = document.getElementById('clearSearchBtn');
        const perPageSelect = document.getElementById('perPageSelect');
        const selectAllPage = document.getElementById('selectAllPage');
        const paginationInfo = document.getElementById('paginationInfo');
        const paginationControls = document.getElementById('paginationControls');

        function updateSelectedState() {
            const count = selectedPersonIds.size;
            if (countBadge) {
                countBadge.textContent = `Selected: ${count}`;
                countBadge.className = count > 0 ? 'badge bg-success fs-12 ms-2 fw-semibold' : 'badge bg-primary fs-12 ms-2';
            }

            // Sync hidden inputs so form submission sends all selected IDs across all pages
            if (hiddenInputsContainer) {
                let html = '';
                selectedPersonIds.forEach(id => {
                    html += `<input type="hidden" name="person_ids[]" value="${id}">`;
                });
                hiddenInputsContainer.innerHTML = html;
            }

            // Update selectAllPage checkbox state based on visible page checkboxes
            updateSelectAllPageState();
        }

        function updateSelectAllPageState() {
            if (!selectAllPage) return;
            const pageCbs = document.querySelectorAll('.person-checkbox');
            if (pageCbs.length === 0) {
                selectAllPage.checked = false;
                selectAllPage.indeterminate = false;
                return;
            }
            let checkedCount = 0;
            pageCbs.forEach(cb => {
                if (cb.checked) checkedCount++;
            });
            selectAllPage.checked = checkedCount === pageCbs.length;
            selectAllPage.indeterminate = checkedCount > 0 && checkedCount < pageCbs.length;
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function fetchPilgrims(page = 1) {
            currentPage = page;
            if (loadingEl) loadingEl.classList.remove('d-none');

            const search = searchInput ? searchInput.value.trim() : '';
            const perPage = perPageSelect ? perPageSelect.value : 25;

            const url = new URL("{{ route('haji-group.search-pilgrims') }}", window.location.origin);
            url.searchParams.set('page', page);
            url.searchParams.set('per_page', perPage);
            if (search) url.searchParams.set('search', search);

            fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(res => {
                if (!res.ok) throw new Error('Failed to load pilgrims');
                return res.json();
            })
            .then(res => {
                renderTable(res.data || []);
                lastPage = res.last_page || 1;
                renderPagination(res);
            })
            .catch(err => {
                console.error(err);
                if (tableBody) {
                    tableBody.innerHTML = `<tr><td colspan="8" class="text-center text-danger py-4"><i class="mdi mdi-alert-circle me-1"></i> Error loading pilgrims. Please try again.</td></tr>`;
                }
            })
            .finally(() => {
                if (loadingEl) loadingEl.classList.add('d-none');
            });
        }

        function renderTable(pilgrims) {
            if (!tableBody) return;

            if (pilgrims.length === 0) {
                tableBody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted"><i class="mdi mdi-information-outline me-1"></i> No matching pilgrims found.</td></tr>`;
                updateSelectAllPageState();
                return;
            }

            let html = '';
            pilgrims.forEach(p => {
                const isChecked = selectedPersonIds.has(String(p.id)) || selectedPersonIds.has(p.id);
                const fullName = p.full_name || ((p.given_name || '') + ' ' + (p.surname || '')).trim() || '-';
                const cnic = p.cnic || p.booking_cnic || '-';
                const passport = p.passport_number || p.booking_passport || '-';
                const gender = (p.gender || 'MALE').toUpperCase();
                const isFemale = gender === 'FEMALE';
                const badgeClass = isFemale ? 'bg-soft-danger text-danger' : 'bg-soft-primary text-primary';
                const companyOrClient = p.client_name || p.company_name || '-';
                const phone = p.phone || '-';

                html += `
                    <tr class="pilgrim-row ${isChecked ? 'table-active' : ''}">
                        <td class="text-center">
                            <input type="checkbox" value="${p.id}" class="form-check-input person-checkbox" ${isChecked ? 'checked' : ''}>
                        </td>
                        <td>
                            <span class="fw-semibold text-primary">${escapeHtml(p.booking_number || ('#BK-' + p.booking_id))}</span>
                        </td>
                        <td><strong>${escapeHtml(fullName)}</strong></td>
                        <td>${escapeHtml(cnic)}</td>
                        <td><span class="fw-semibold">${escapeHtml(passport)}</span></td>
                        <td>
                            <span class="badge ${badgeClass} fs-11">${gender === 'FEMALE' ? 'Female' : 'Male'}</span>
                        </td>
                        <td>${escapeHtml(phone)}</td>
                        <td>${escapeHtml(companyOrClient)}</td>
                    </tr>
                `;
            });

            tableBody.innerHTML = html;

            // Attach checkbox handlers
            tableBody.querySelectorAll('.person-checkbox').forEach(cb => {
                cb.addEventListener('change', function () {
                    const row = this.closest('tr');
                    if (this.checked) {
                        selectedPersonIds.add(this.value);
                        if (row) row.classList.add('table-active');
                    } else {
                        selectedPersonIds.delete(this.value);
                        if (row) row.classList.remove('table-active');
                    }
                    updateSelectedState();
                });
            });

            updateSelectAllPageState();
        }

        function renderPagination(res) {
            const from = res.from || 0;
            const to = res.to || 0;
            const total = res.total || 0;

            if (paginationInfo) {
                paginationInfo.textContent = total > 0 
                    ? `Showing ${from} to ${to} of ${total} pilgrims` 
                    : `Showing 0 pilgrims`;
            }

            if (!paginationControls) return;

            let html = '';
            const cur = res.current_page;
            const last = res.last_page;

            // Previous button
            html += `
                <li class="page-item ${cur <= 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-page="${cur - 1}">&laquo; Prev</a>
                </li>
            `;

            // Calculate start and end pages
            let start = Math.max(1, cur - 2);
            let end = Math.min(last, cur + 2);

            if (start > 1) {
                html += `<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>`;
                if (start > 2) {
                    html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                }
            }

            for (let i = start; i <= end; i++) {
                html += `
                    <li class="page-item ${i === cur ? 'active' : ''}">
                        <a class="page-link" href="#" data-page="${i}">${i}</a>
                    </li>
                `;
            }

            if (end < last) {
                if (end < last - 1) {
                    html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                }
                html += `<li class="page-item"><a class="page-link" href="#" data-page="${last}">${last}</a></li>`;
            }

            // Next button
            html += `
                <li class="page-item ${cur >= last ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-page="${cur + 1}">Next &raquo;</a>
                </li>
            `;

            paginationControls.innerHTML = html;

            paginationControls.querySelectorAll('a.page-link').forEach(link => {
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    const page = parseInt(this.getAttribute('data-page'));
                    if (page && page >= 1 && page <= last && page !== cur) {
                        fetchPilgrims(page);
                    }
                });
            });
        }

        // Live Search Input with 300ms debounce
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                const val = this.value.trim();
                if (clearSearchBtn) {
                    if (val) {
                        clearSearchBtn.classList.remove('d-none');
                    } else {
                        clearSearchBtn.classList.add('d-none');
                    }
                }
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    fetchPilgrims(1);
                }, 300);
            });
        }

        if (clearSearchBtn) {
            clearSearchBtn.addEventListener('click', function () {
                if (searchInput) {
                    searchInput.value = '';
                    clearSearchBtn.classList.add('d-none');
                    fetchPilgrims(1);
                }
            });
        }

        if (perPageSelect) {
            perPageSelect.addEventListener('change', function () {
                fetchPilgrims(1);
            });
        }

        // Select All Page checkboxes
        if (selectAllPage) {
            selectAllPage.addEventListener('change', function () {
                const pageCbs = document.querySelectorAll('.person-checkbox');
                pageCbs.forEach(cb => {
                    cb.checked = selectAllPage.checked;
                    const row = cb.closest('tr');
                    if (selectAllPage.checked) {
                        selectedPersonIds.add(cb.value);
                        if (row) row.classList.add('table-active');
                    } else {
                        selectedPersonIds.delete(cb.value);
                        if (row) row.classList.remove('table-active');
                    }
                });
                updateSelectedState();
            });
        }

        // Hotel fields updater
        const hotelSelect = document.getElementById('hotelAccommodationSelect');
        if (hotelSelect) {
            function updateHotelFields() {
                const opt = hotelSelect.options[hotelSelect.selectedIndex];
                if (opt && opt.value) {
                    document.getElementById('hotelAccommodationType').value = opt.getAttribute('data-type') || '';
                    document.getElementById('hotelCity').value = opt.getAttribute('data-city') || '';
                    document.getElementById('hotelFloorNo').value = opt.getAttribute('data-floor') || '';
                    document.getElementById('hotelRoomNo').value = opt.getAttribute('data-room') || '';
                } else {
                    document.getElementById('hotelAccommodationType').value = '';
                    document.getElementById('hotelCity').value = '';
                    document.getElementById('hotelFloorNo').value = '';
                    document.getElementById('hotelRoomNo').value = '';
                }
            }
            hotelSelect.addEventListener('change', updateHotelFields);
            if (typeof $ !== 'undefined') {
                $(hotelSelect).on('select2:select select2:clear change', updateHotelFields);
            }
            if (hotelSelect.value) {
                updateHotelFields();
            }
        }

        // Initial load
        fetchPilgrims(1);
        updateSelectedState();
    });
</script>
@endsection
