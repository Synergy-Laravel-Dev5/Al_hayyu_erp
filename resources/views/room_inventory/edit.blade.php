@extends('layout.master')
@section('title', 'Edit Room Stock Allotment')

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<style>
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
                        <i class="mdi mdi-pencil me-1"></i> Edit Room Stock Allotment
                    </h4>
                    <p class="text-muted fs-13 mb-0">
                        Update existing inventory stock count, pricing, stay dates, and floor / room numbers.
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

            <form action="{{ route('room-inventory.update', $inventory->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="card mb-3 border-0 shadow-sm">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="fs-15 fw-semibold text-primary mb-0">
                            <i class="mdi mdi-hotel me-1"></i> Hotel Stock Allotment Details
                        </h5>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fs-13 fw-semibold text-primary">Hotel Name <span class="text-danger">*</span></label>
                                <select name="hotel_id" class="form-select form-select-sm" required>
                                    @foreach($hotels as $hotel)
                                        <option value="{{ $hotel->id }}" {{ old('hotel_id', $inventory->hotel_id) == $hotel->id ? 'selected' : '' }}>
                                            {{ $hotel->name }} @if($hotel->city || $hotel->place) ({{ $hotel->city ?? $hotel->place }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fs-13 fw-semibold">Allotment Batch Name</label>
                                <input type="text" name="batch_name" class="form-control form-control-sm"
                                    value="{{ old('batch_name', $inventory->batch_name) }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fs-13 fw-semibold">Supplier / Vendor</label>
                                <select name="supplier_id" class="form-select form-select-sm">
                                    <option value="">-- Direct Hotel / No Supplier --</option>
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}" {{ old('supplier_id', $inventory->supplier_id) == $company->id ? 'selected' : '' }}>
                                            {{ $company->company_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-13 fw-semibold">Room Type <span class="text-danger">*</span></label>
                                <select name="room_type" class="form-select form-select-sm" required id="edit_room_type">
                                    @foreach($roomTypes as $rt)
                                        <option value="{{ $rt }}" {{ old('room_type', $inventory->room_type) == $rt ? 'selected' : '' }}>
                                            {{ $rt }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-13 fw-semibold text-primary">Total Rooms / Beds Stock <span class="text-danger">*</span></label>
                                <input type="number" name="total_rooms" id="edit_total_rooms" class="form-control form-control-sm fw-bold border-primary"
                                    min="0" required value="{{ old('total_rooms', $inventory->total_rooms) }}">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-13 fw-semibold">Room View</label>
                                <select name="room_view" class="form-select form-select-sm">
                                    @foreach(['City View', 'Haram View', 'Kaaba View', 'Partial Haram View', 'Courtyard View'] as $v)
                                        <option value="{{ $v }}" {{ old('room_view', $inventory->room_view) == $v ? 'selected' : '' }}>{{ $v }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-13 fw-semibold">Meal Plan</label>
                                <select name="meal_plan" class="form-select form-select-sm">
                                    @foreach(['Room Only', 'Bed & Breakfast', 'Half Board', 'Full Board', 'Suhoor', 'Iftar Dinner'] as $m)
                                        <option value="{{ $m }}" {{ old('meal_plan', $inventory->meal_plan) == $m ? 'selected' : '' }}>{{ $m }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-12" id="sharingBedsContainer" style="{{ strtolower(old('room_type', $inventory->room_type)) === 'sharing' ? '' : 'display:none;' }}">
                                <div class="row g-2 p-2 border border-info border-opacity-25 rounded bg-light">
                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-semibold text-primary"><i class="mdi mdi-gender-male"></i> Male Beds Stock</label>
                                        <input type="number" name="male_beds" class="form-control form-control-sm text-primary fw-bold"
                                            min="0" value="{{ old('male_beds', $inventory->male_beds) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-semibold text-danger"><i class="mdi mdi-gender-female"></i> Female Beds Stock</label>
                                        <input type="number" name="female_beds" class="form-control form-control-sm text-danger fw-bold"
                                            min="0" value="{{ old('female_beds', $inventory->female_beds) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-semibold text-dark"><i class="mdi mdi-calculator"></i> Total Beds</label>
                                        <input type="number" name="total_beds" class="form-control form-control-sm fw-bold"
                                            min="0" value="{{ old('total_beds', $inventory->total_beds) }}">
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-13 fw-semibold">Check-In Date</label>
                                <input type="text" name="check_in" class="form-control form-control-sm flatpickr-date"
                                    value="{{ old('check_in', $inventory->check_in ? $inventory->check_in->format('Y-m-d') : '') }}">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-13 fw-semibold">Check-Out Date</label>
                                <input type="text" name="check_out" class="form-control form-control-sm flatpickr-date"
                                    value="{{ old('check_out', $inventory->check_out ? $inventory->check_out->format('Y-m-d') : '') }}">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-13 fw-semibold">Status</label>
                                <select name="status" class="form-select form-select-sm">
                                    <option value="active" {{ old('status', $inventory->status) == 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="inactive" {{ old('status', $inventory->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label fs-13 fw-semibold">Notes</label>
                                <input type="text" name="notes" class="form-control form-control-sm"
                                    value="{{ old('notes', $inventory->notes) }}">
                            </div>
                        </div>

                        <!-- Floor & Room Numbers Section -->
                        <div class="mt-4 pt-3 border-top">
                            <div class="card border border-dashed rounded bg-light mb-0">
                                <div class="card-header bg-white py-2 d-flex flex-wrap justify-content-between align-items-center">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fs-13 fw-bold text-primary">
                                            <i class="mdi mdi-door me-1"></i> Floor & Room Numbers Assignment
                                        </span>
                                        <span class="badge bg-soft-primary text-primary fs-11" id="edit_room_badge">{{ $inventory->total_rooms }} Rooms</span>
                                    </div>
                                    <!-- Quick Fill Controls -->
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="fs-11 text-muted me-1"><i class="mdi mdi-lightning-bolt text-warning"></i> Quick Fill:</span>
                                        <input type="text" id="edit_quick_floor" class="form-control form-control-xs text-center" style="width: 85px;" placeholder="Floor (e.g. 2)">
                                        <input type="text" id="edit_quick_start_room" class="form-control form-control-xs text-center" style="width: 105px;" placeholder="Start # (e.g. 201)">
                                        <button type="button" class="btn btn-xs btn-outline-primary" id="btn_edit_quick_fill">
                                            Apply
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body p-2">
                                    <div class="row g-2" id="edit_room_grid">
                                        <!-- Injected via JS -->
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-2 border-top d-flex justify-content-between align-items-center">
                            <a href="{{ route('room-inventory.index') }}" class="btn btn-secondary btn-sm px-3">Cancel</a>
                            <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold">
                                <i class="mdi mdi-check-circle me-1"></i> Update Room Allotment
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

        const rtSelect = document.getElementById('edit_room_type');
        const sharingContainer = document.getElementById('sharingBedsContainer');
        if (rtSelect && sharingContainer) {
            rtSelect.addEventListener('change', function() {
                sharingContainer.style.display = (this.value || '').toLowerCase() === 'sharing' ? '' : 'none';
            });
        }

        const initialDetails = @json(old('room_details', $inventory->room_details ?? []));

        function escapeHtml(text) {
            if (!text) return '';
            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        const grid = document.getElementById('edit_room_grid');
        const badge = document.getElementById('edit_room_badge');
        const totalRoomsInput = document.getElementById('edit_total_rooms');

        function renderEditRooms(count) {
            if (!grid) return;
            count = parseInt(count) || 0;
            if (badge) badge.innerText = count + ' Rooms';

            if (count <= 0) {
                grid.innerHTML = '<div class="col-12 text-center text-muted py-2 fs-12">0 rooms configured.</div>';
                return;
            }

            const existingValues = [];
            grid.querySelectorAll('.room-card-item').forEach((card, idx) => {
                const floorInput = card.querySelector('.input-floor');
                const roomInput = card.querySelector('.input-room');
                existingValues[idx] = {
                    floor: floorInput ? floorInput.value : '',
                    room: roomInput ? roomInput.value : ''
                };
            });

            let html = '';
            for (let i = 0; i < count; i++) {
                let prevFloor = '';
                let prevRoom = '';

                if (existingValues[i] && (existingValues[i].floor !== '' || existingValues[i].room !== '')) {
                    prevFloor = existingValues[i].floor;
                    prevRoom = existingValues[i].room;
                } else if (initialDetails && initialDetails[i]) {
                    prevFloor = initialDetails[i].floor || '';
                    prevRoom = initialDetails[i].room_number || '';
                }

                html += `
                    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 room-card-item" data-index="${i}">
                        <div class="p-2 border rounded bg-white">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fs-11 fw-semibold text-dark">Room #${i + 1}</span>
                            </div>
                            <div class="row g-1">
                                <div class="col-6">
                                    <input type="text" name="room_details[${i}][floor]" 
                                        class="form-control form-control-xs input-floor text-center" 
                                        placeholder="Floor #" value="${escapeHtml(prevFloor)}">
                                </div>
                                <div class="col-6">
                                    <input type="text" name="room_details[${i}][room_number]" 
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

        if (totalRoomsInput) {
            renderEditRooms(totalRoomsInput.value);
            totalRoomsInput.addEventListener('input', function() {
                renderEditRooms(this.value);
            });
            totalRoomsInput.addEventListener('change', function() {
                renderEditRooms(this.value);
            });
        }

        // Quick Fill in Edit
        const btnQuickFill = document.getElementById('btn_edit_quick_fill');
        if (btnQuickFill) {
            btnQuickFill.addEventListener('click', function() {
                const floorVal = (document.getElementById('edit_quick_floor')?.value || '').trim();
                const startRoomStr = (document.getElementById('edit_quick_start_room')?.value || '').trim();
                const startRoomNum = parseInt(startRoomStr);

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
        }
    });
</script>
@endsection
