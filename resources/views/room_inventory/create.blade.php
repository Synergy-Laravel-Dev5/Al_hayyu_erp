@extends('layout.master')
@section('title', 'Add Room Stock Allotment')

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<style>
    .room-input-row {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 14px;
        margin-bottom: 12px;
        transition: all 0.2s ease;
    }
    .room-input-row:hover, .room-input-row:focus-within {
        background: #ffffff;
        border-color: #001030;
        box-shadow: 0 2px 8px rgba(0,16,48,0.06);
    }
    .form-control-xs {
        height: calc(1.5em + 0.35rem + 2px);
        padding: 0.15rem 0.4rem;
        font-size: 0.8rem;
        border-radius: 4px;
    }
    .btn-xs {
        padding: 0.15rem 0.5rem;
        font-size: 0.75rem;
        line-height: 1.3;
        border-radius: 4px;
    }
    .border-dashed {
        border-style: dashed !important;
    }
</style>

<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <div class="d-flex justify-content-between align-items-center mb-3 mt-2">
                <div>
                    <h4 class="fs-18 fw-semibold mb-1 text-primary">
                        <i class="mdi mdi-plus-circle me-1"></i> Add Room Stock Allotment
                    </h4>
                    <p class="text-muted fs-13 mb-0">
                        Add hotel room stock (Double, Triple, Quad, Quint, Sharing with Male/Female beds) for inventory control.
                    </p>
                </div>
                <div>
                    <a href="{{ route('room-inventory.index') }}" class="btn btn-secondary btn-sm">
                        <i class="mdi mdi-arrow-left me-1"></i> Back to Rooming List & Stock
                    </a>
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

            <form action="{{ route('room-inventory.store') }}" method="POST" id="roomStockForm">
                @csrf

                <!-- Card 1: Hotel & Stay Period -->
                <div class="card mb-3 border-0 shadow-sm">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="fs-15 fw-semibold text-primary mb-0">
                            <i class="mdi mdi-hotel me-1"></i> 1. Hotel & Allotment Information
                        </h5>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fs-13 fw-semibold text-primary">
                                    Hotel Name <span class="text-danger">*</span>
                                </label>
                                <select name="hotel_id" class="form-select form-select-sm" required id="hotel_select">
                                    <option value="">-- Select Hotel --</option>
                                    @foreach($hotels as $hotel)
                                        <option value="{{ $hotel->id }}" {{ old('hotel_id') == $hotel->id ? 'selected' : '' }}>
                                            {{ $hotel->name }} @if($hotel->city || $hotel->place) ({{ $hotel->city ?? $hotel->place }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fs-13 fw-semibold">Allotment / Batch Name</label>
                                <input type="text" name="batch_name" class="form-control form-control-sm"
                                    placeholder="e.g. Hajj Allotment 2027, Block Stock"
                                    value="{{ old('batch_name', 'Stock Allotment ' . date('M Y')) }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fs-13 fw-semibold">Supplier / Vendor</label>
                                <select name="supplier_id" class="form-select form-select-sm">
                                    <option value="">-- Direct Hotel / No Supplier --</option>
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}" {{ old('supplier_id') == $company->id ? 'selected' : '' }}>
                                            {{ $company->company_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-13 fw-semibold">Validity / Check-In Date</label>
                                <input type="text" name="check_in" class="form-control form-control-sm flatpickr-date"
                                    placeholder="Y-m-d" value="{{ old('check_in') }}">
                                <small class="text-muted fs-11">Leave blank if open stock</small>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-13 fw-semibold">Validity / Check-Out Date</label>
                                <input type="text" name="check_out" class="form-control form-control-sm flatpickr-date"
                                    placeholder="Y-m-d" value="{{ old('check_out') }}">
                                <small class="text-muted fs-11">Leave blank if open stock</small>
                            </div>

                            <div class="col-md-2">
                                <label class="form-label fs-13 fw-semibold">Currency</label>
                                <select name="currency" class="form-select form-select-sm">
                                    <option value="SAR" selected>SAR (Saudi Riyal)</option>
                                    <option value="PKR">PKR (Pak Rupee)</option>
                                    <option value="USD">USD (US Dollar)</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fs-13 fw-semibold">Notes / Reference</label>
                                <input type="text" name="notes" class="form-control form-control-sm"
                                    placeholder="Optional notes or contract reference" value="{{ old('notes') }}">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Multi-Room Quantities Entry -->
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fs-15 fw-semibold text-primary mb-0">
                                <i class="mdi mdi-bed-double-outline me-1"></i> 2. Room Stock Quantities
                            </h5>
                            <span class="fs-12 text-muted">Enter number of rooms/beds for Double, Triple, Quad, Sharing, etc.</span>
                        </div>
                        <span class="badge bg-soft-info text-info fs-12">
                            Enter '0' or leave blank for room types not in stock
                        </span>
                    </div>

                    <div class="card-body p-3">
                        <div class="row g-2 mb-2 text-muted fs-12 fw-semibold d-none d-md-flex">
                            <div class="col-md-3">Room Type</div>
                            <div class="col-md-3 text-primary">Number of Rooms / Beds (Stock)</div>
                            <div class="col-md-3">Room View</div>
                            <div class="col-md-3">Meal Plan</div>
                        </div>

                        @php
                            $roomTypes = [
                                'Double'  => ['label' => 'Double (2 Bed)', 'default_qty' => '10'],
                                'Triple'  => ['label' => 'Triple (3 Bed)', 'default_qty' => '5'],
                                'Quad'    => ['label' => 'Quad (4 Bed)',   'default_qty' => '10'],
                                'Quint'   => ['label' => 'Quint (5 Bed)',  'default_qty' => '0'],
                                'Single'  => ['label' => 'Single (1 Bed)', 'default_qty' => '0'],
                                'Sharing' => ['label' => 'Sharing (Beds)', 'default_qty' => '0'],
                                'Suite'   => ['label' => 'Suite / Family', 'default_qty' => '0'],
                            ];
                        @endphp

                        @foreach($roomTypes as $type => $info)
                            <div class="room-input-row border-bottom pb-2 mb-2">
                                <div class="row g-2 align-items-center">
                                    <div class="col-md-3">
                                        <span class="fw-bold fs-14 text-dark d-flex align-items-center gap-1">
                                            <i class="mdi mdi-bed me-1 text-primary"></i> {{ $info['label'] }}
                                            @if($type === 'Sharing')
                                                <span class="badge bg-soft-info text-info fs-10">Bed-Wise</span>
                                            @endif
                                        </span>
                                    </div>
                                    <div class="col-md-3">
                                        @if($type === 'Sharing')
                                            <div class="p-2 border rounded bg-light">
                                                <div class="row g-1 text-center mb-1 fs-11 fw-semibold text-muted">
                                                    <div class="col-4 text-primary"><i class="mdi mdi-gender-male"></i> Male Beds</div>
                                                    <div class="col-4 text-danger"><i class="mdi mdi-gender-female"></i> Female Beds</div>
                                                    <div class="col-4 text-dark"><i class="mdi mdi-calculator"></i> Total Beds</div>
                                                </div>
                                                <div class="row g-1">
                                                    <div class="col-4">
                                                        <input type="number" id="sharingMaleBeds" name="sharing_male_beds"
                                                            class="form-control form-control-sm text-center border-primary fw-bold"
                                                            min="0" placeholder="0" value="{{ old('sharing_male_beds', 0) }}">
                                                    </div>
                                                    <div class="col-4">
                                                        <input type="number" id="sharingFemaleBeds" name="sharing_female_beds"
                                                            class="form-control form-control-sm text-center border-danger fw-bold"
                                                            min="0" placeholder="0" value="{{ old('sharing_female_beds', 0) }}">
                                                    </div>
                                                    <div class="col-4">
                                                        <input type="number" id="sharingTotalBeds" name="rooms[Sharing]"
                                                            class="form-control form-control-sm text-center fw-bold bg-white room-qty-input"
                                                            data-type="Sharing"
                                                            min="0" placeholder="0" value="{{ old('rooms.Sharing', 0) }}">
                                                    </div>
                                                </div>
                                                <small class="text-muted d-block mt-1 fs-10 text-center">Auto-sums Male + Female beds</small>
                                            </div>
                                        @else
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-primary text-white"><i class="mdi mdi-numeric"></i></span>
                                                <input type="number" name="rooms[{{ $type }}]"
                                                    class="form-control form-control-sm border-primary fw-bold text-center room-qty-input"
                                                    data-type="{{ $type }}"
                                                    min="0" placeholder="0" value="{{ old('rooms.' . $type, $info['default_qty']) }}">
                                            </div>
                                        @endif
                                    </div>
                                    <div class="col-md-3">
                                        <select name="room_view_{{ $type }}" class="form-select form-select-sm">
                                            <option value="City View">City View</option>
                                            <option value="Haram View">Haram View</option>
                                            <option value="Kaaba View">Kaaba View</option>
                                            <option value="Partial Haram View">Partial Haram View</option>
                                            <option value="Courtyard View">Courtyard View</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <select name="meal_plan_{{ $type }}" class="form-select form-select-sm">
                                            <option value="Room Only">Room Only (RO)</option>
                                            <option value="Bed & Breakfast">Bed & Breakfast (BB)</option>
                                            <option value="Half Board">Half Board (HB)</option>
                                            <option value="Full Board">Full Board (FB)</option>
                                            <option value="Suhoor">Suhoor Included</option>
                                            <option value="Iftar Dinner">Iftar Dinner Included</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Dynamic Room Details (Floor & Room Numbers) -->
                                <div id="room_details_section_{{ $type }}" class="room-details-section mt-2 p-2 bg-white border border-dashed rounded" style="display: none;">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 pb-1 border-bottom">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fs-12 fw-bold text-primary">
                                                <i class="mdi mdi-door me-1"></i> {{ $info['label'] }} - Floor & Room Numbers
                                            </span>
                                            <span class="badge bg-soft-primary text-primary fs-11" id="room_badge_{{ $type }}">0 Rooms</span>
                                        </div>
                                        <!-- Quick Fill Controls -->
                                        <div class="d-flex align-items-center gap-1">
                                            <span class="fs-11 text-muted me-1"><i class="mdi mdi-lightning-bolt text-warning"></i> Quick Fill:</span>
                                            <input type="text" id="quick_floor_{{ $type }}" class="form-control form-control-xs text-center" style="width: 85px;" placeholder="Floor (e.g. 2)">
                                            <input type="text" id="quick_start_room_{{ $type }}" class="form-control form-control-xs text-center" style="width: 105px;" placeholder="Start # (e.g. 201)">
                                            <button type="button" class="btn btn-xs btn-outline-primary btn-quick-fill" data-type="{{ $type }}">
                                                Apply
                                            </button>
                                        </div>
                                    </div>
                                    <div class="row g-2 room-grid" id="room_grid_{{ $type }}">
                                        <!-- Dynamic inputs injected by JS -->
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        <div class="mt-4 pt-2 border-top d-flex justify-content-between align-items-center">
                            <span class="fs-13 text-muted">
                                <i class="mdi mdi-information-outline text-info"></i>
                                Saved room stock will be active and tracked automatically.
                            </span>
                            <div class="d-flex gap-2">
                                <a href="{{ route('room-inventory.index') }}" class="btn btn-secondary btn-sm px-3">Cancel</a>
                                <button type="submit" class="btn btn-success btn-sm px-4 fw-semibold">
                                    <i class="mdi mdi-check-circle me-1"></i> Save Room Stock Allotment
                                </button>
                            </div>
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

        const initialDetails = @json(old('room_details', []));

        function escapeHtml(text) {
            if (!text) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        function renderRoomInputs(type, count) {
            const grid = document.getElementById('room_grid_' + type);
            const section = document.getElementById('room_details_section_' + type);
            const badge = document.getElementById('room_badge_' + type);
            if (!grid || !section) return;

            count = parseInt(count) || 0;
            if (count <= 0) {
                section.style.display = 'none';
                grid.innerHTML = '';
                if (badge) badge.innerText = '0 Rooms';
                return;
            }

            section.style.display = 'block';
            if (badge) badge.innerText = count + (type === 'Sharing' ? ' Beds' : ' Rooms');

            // Store existing input values so user typing is not wiped out
            const existingValues = [];
            const existingCards = grid.querySelectorAll('.room-card-item');
            existingCards.forEach((card, idx) => {
                const floorInput = card.querySelector('.input-floor');
                const roomInput = card.querySelector('.input-room');
                existingValues[idx] = {
                    floor: floorInput ? floorInput.value : '',
                    room: roomInput ? roomInput.value : ''
                };
            });

            // Fallback to initialDetails from server on page load
            const initTypeData = (initialDetails && initialDetails[type]) ? initialDetails[type] : [];

            let html = '';
            for (let i = 0; i < count; i++) {
                let prevFloor = '';
                let prevRoom = '';

                if (existingValues[i] && (existingValues[i].floor !== '' || existingValues[i].room !== '')) {
                    prevFloor = existingValues[i].floor;
                    prevRoom = existingValues[i].room;
                } else if (initTypeData && initTypeData[i]) {
                    prevFloor = initTypeData[i].floor || '';
                    prevRoom = initTypeData[i].room_number || '';
                }

                const labelTitle = (type === 'Sharing') ? `Bed #${i + 1}` : `Room #${i + 1}`;

                html += `
                    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 room-card-item" data-index="${i}">
                        <div class="p-2 border rounded bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fs-11 fw-semibold text-dark">${labelTitle}</span>
                            </div>
                            <div class="row g-1">
                                <div class="col-6">
                                    <input type="text" name="room_details[${type}][${i}][floor]" 
                                        class="form-control form-control-xs input-floor text-center" 
                                        placeholder="Floor #" value="${escapeHtml(prevFloor)}">
                                </div>
                                <div class="col-6">
                                    <input type="text" name="room_details[${type}][${i}][room_number]" 
                                        class="form-control form-control-xs input-room text-center fw-bold" 
                                        placeholder="Room #" value="${escapeHtml(prevRoom)}">
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }
            grid.innerHTML = html;
        }

        // Initialize dynamic inputs for all room types
        document.querySelectorAll('.room-qty-input').forEach(input => {
            const type = input.getAttribute('data-type');
            if (type) {
                renderRoomInputs(type, input.value);

                input.addEventListener('input', function () {
                    renderRoomInputs(type, this.value);
                });
                input.addEventListener('change', function () {
                    renderRoomInputs(type, this.value);
                });
            }
        });

        // Quick Fill functionality
        document.querySelectorAll('.btn-quick-fill').forEach(btn => {
            btn.addEventListener('click', function () {
                const type = this.getAttribute('data-type');
                const floorVal = (document.getElementById('quick_floor_' + type)?.value || '').trim();
                const startRoomStr = (document.getElementById('quick_start_room_' + type)?.value || '').trim();
                const startRoomNum = parseInt(startRoomStr);

                const grid = document.getElementById('room_grid_' + type);
                if (!grid) return;

                const cards = grid.querySelectorAll('.room-card-item');
                cards.forEach((card, idx) => {
                    const floorInput = card.querySelector('.input-floor');
                    const roomInput = card.querySelector('.input-room');
                    if (floorVal && floorInput) {
                        floorInput.value = floorVal;
                    }
                    if (roomInput) {
                        if (!isNaN(startRoomNum)) {
                            roomInput.value = (startRoomNum + idx).toString();
                        } else if (startRoomStr) {
                            roomInput.value = startRoomStr + '-' + (idx + 1);
                        }
                    }
                });
            });
        });

        // Sharing beds auto-sum & dynamic updates
        const mBeds = document.getElementById('sharingMaleBeds');
        const fBeds = document.getElementById('sharingFemaleBeds');
        const tBeds = document.getElementById('sharingTotalBeds');
        if (mBeds && fBeds && tBeds) {
            function updateSharingTotal() {
                const m = parseInt(mBeds.value) || 0;
                const f = parseInt(fBeds.value) || 0;
                tBeds.value = m + f;
                renderRoomInputs('Sharing', tBeds.value);
            }
            mBeds.addEventListener('input', updateSharingTotal);
            fBeds.addEventListener('input', updateSharingTotal);
        }
    });
</script>
@endsection
