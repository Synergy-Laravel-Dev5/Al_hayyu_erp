@extends('layout.master')
@section('title', 'Room Allocation Hub - Haji Groups & Hotel Accommodations')

@section('content')
<style>
    .allocation-hotel-badge {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.5px;
    }
    .room-card-box {
        border-radius: 8px;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        border: 1.5px solid #e2e8f0;
    }
    .room-card-box:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .room-card-box.full-room {
        border-color: #cbd5e1;
        background-color: #f8fafc;
    }
    .room-card-box.available-room {
        border-color: #86efac;
        background-color: #ffffff;
    }
    .room-card-box.overbooked-room {
        border-color: #fca5a5;
        background-color: #fef2f2;
    }
    .room-pill-bed {
        font-size: 11px;
        padding: 4px 6px;
        border-radius: 4px;
        background: #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 3px;
    }
    .gender-male {
        color: #1e40af;
        font-weight: 700;
    }
    .gender-female {
        color: #be185d;
        font-weight: 700;
    }
    .gender-badge-male {
        background-color: #dbeafe;
        color: #1e40af;
    }
    .gender-badge-female {
        background-color: #fce7f3;
        color: #be185d;
    }
    .gender-badge-family {
        background-color: #dcfce7;
        color: #15803d;
    }
    .unallocated-scroll {
        max-height: 560px;
        overflow-y: auto;
    }
    .rooms-grid-scroll {
        max-height: 750px;
        overflow-y: auto;
    }
    .family-unit-box {
        border-left: 3px solid #10b981;
        background-color: #f0fdf4;
        border-radius: 4px;
        padding: 6px 8px;
        margin-bottom: 6px;
    }
</style>

<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            {{-- Page Header --}}
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 mt-2">
                <div>
                    <h4 class="fs-18 fw-bold mb-1 text-primary">
                        <i class="mdi mdi-door-open me-1"></i> Hotel Room Allocation Workspace
                    </h4>
                    <p class="text-muted fs-13 mb-0">
                        Allocate Haji Pilgrim Groups into Hotel Accommodation floors and rooms with bed capacity & gender protection.
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @if($selectedGroup)
                        <a href="{{ route('haji-group.show', $selectedGroup->id) }}" class="btn btn-outline-info btn-sm">
                            <i class="mdi mdi-account-group me-1"></i> View Group Details
                        </a>
                    @endif
                    @if($selectedHotel)
                        <a href="{{ route('hotel-accommodation.show', $selectedHotel->id) }}" class="btn btn-outline-secondary btn-sm">
                            <i class="mdi mdi-office-building me-1"></i> View Hotel Details
                        </a>
                    @endif
                    <a href="{{ route('room-allocation.index') }}" class="btn btn-light btn-sm" title="Refresh">
                        <i class="mdi mdi-refresh"></i>
                    </a>
                </div>
            </div>

            {{-- Flash Messages --}}
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show fs-13" role="alert">
                    <i class="mdi mdi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if(session('info'))
                <div class="alert alert-info alert-dismissible fade show fs-13" role="alert">
                    <i class="mdi mdi-information me-1"></i> {{ session('info') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show fs-13" role="alert">
                    <i class="mdi mdi-alert-circle me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            {{-- Top Selector Ribbon: Hotel Accommodation & Haji Pilgrim Group --}}
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body p-3">
                    <form method="GET" action="{{ route('room-allocation.index') }}" id="selectionForm">
                        <div class="row g-2 align-items-end">
                            {{-- Hotel Accommodation Selector --}}
                            <div class="col-md-5 col-sm-12">
                                <label class="form-label small fw-bold text-dark mb-1">
                                    <i class="mdi mdi-office-building text-primary me-1"></i> Select Hotel / Building Accommodation:
                                </label>
                                <select name="hotel_accommodation_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                    @forelse($hotelAccommodations as $h)
                                        <option value="{{ $h->id }}" {{ ($selectedHotelId == $h->id) ? 'selected' : '' }}>
                                            {{ $h->hotel_name }} ({{ $h->accommodation_type }} - {{ $h->city_display }}) - {{ $h->number_of_rooms ?: 'Multi' }} Rooms
                                        </option>
                                    @empty
                                        <option value="">-- No Hotel Accommodations Configured --</option>
                                    @endforelse
                                </select>
                            </div>

                            {{-- Haji Pilgrim Group Selector --}}
                            <div class="col-md-5 col-sm-12">
                                <label class="form-label small fw-bold text-dark mb-1">
                                    <i class="mdi mdi-account-group text-success me-1"></i> Select Haji Pilgrim Group:
                                </label>
                                <select name="haji_group_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                    @forelse($hajiGroups as $g)
                                        <option value="{{ $g->id }}" {{ ($selectedGroupId == $g->id) ? 'selected' : '' }}>
                                            {{ $g->group_name }} ({{ $g->persons->count() }} Pilgrims) {{ $g->group_type ? '[' . ucfirst($g->group_type) . ']' : '' }}
                                        </option>
                                    @empty
                                        <option value="">-- No Active Haji Groups Found --</option>
                                    @endforelse
                                </select>
                            </div>

                            <div class="col-md-2 col-sm-12 d-flex gap-1">
                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                                    <i class="mdi mdi-filter me-1"></i> Load Matrix
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            @if($selectedHotel && $selectedGroup)
                @php
                    $unallocatedCount = count($groupData['unallocated']);
                    $allocatedCount = count($groupData['allocated']);
                    $totalGroupPax = $groupData['total_count'];
                    $totalRoomsCount = count($hotelRooms);
                    $totalBedsCapacity = array_sum(array_column($hotelRooms, 'bed_capacity'));
                    $totalBedsOccupied = array_sum(array_column($hotelRooms, 'occupied_count'));
                    $totalBedsAvailable = array_sum(array_column($hotelRooms, 'available_beds'));
                @endphp

                {{-- Statistics Ribbon --}}
                <div class="row g-2 mb-3">
                    <div class="col-md-3 col-6">
                        <div class="card border-0 shadow-sm p-2 bg-white d-flex flex-row align-items-center justify-content-between">
                            <div>
                                <span class="fs-12 text-muted fw-semibold d-block">Group Total Pilgrims</span>
                                <strong class="fs-18 text-dark">{{ $totalGroupPax }} Pax</strong>
                                <small class="text-muted d-block" style="font-size: 11px;">
                                    <span class="gender-male">👨 {{ $groupData['male_count'] }} Men</span> &bull; 
                                    <span class="gender-female">🧕 {{ $groupData['female_count'] }} Women</span>
                                </small>
                            </div>
                            <i class="mdi mdi-account-group fs-28 text-primary opacity-50"></i>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card border-0 shadow-sm p-2 bg-white d-flex flex-row align-items-center justify-content-between">
                            <div>
                                <span class="fs-12 text-muted fw-semibold d-block">Awaiting Room</span>
                                <strong class="fs-18 text-warning">{{ $unallocatedCount }} Pilgrims</strong>
                                <small class="text-muted d-block" style="font-size: 11px;">
                                    {{ count($groupData['families']) }} Family/Booking Units
                                </small>
                            </div>
                            <i class="mdi mdi-clock-alert-outline fs-28 text-warning opacity-50"></i>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card border-0 shadow-sm p-2 bg-white d-flex flex-row align-items-center justify-content-between">
                            <div>
                                <span class="fs-12 text-muted fw-semibold d-block">Allocated Pilgrims</span>
                                <strong class="fs-18 text-success">{{ $allocatedCount }} Pilgrims</strong>
                                <small class="text-muted d-block" style="font-size: 11px;">
                                    In {{ $selectedHotel->hotel_name }}
                                </small>
                            </div>
                            <i class="mdi mdi-check-circle fs-28 text-success opacity-50"></i>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="card border-0 shadow-sm p-2 bg-white d-flex flex-row align-items-center justify-content-between">
                            <div>
                                <span class="fs-12 text-muted fw-semibold d-block">Hotel Bed Capacity</span>
                                <strong class="fs-18 text-info">{{ $totalBedsOccupied }} / {{ $totalBedsCapacity }} Beds</strong>
                                <small class="text-muted d-block" style="font-size: 11px;">
                                    {{ $totalBedsAvailable }} Free Beds in {{ $totalRoomsCount }} Rooms
                                </small>
                            </div>
                            <i class="mdi mdi-bed fs-28 text-info opacity-50"></i>
                        </div>
                    </div>
                </div>

                {{-- Action Bar: Smart Auto-Allocate & Batch Quick Actions --}}
                <div class="card border bg-light shadow-none mb-3">
                    <div class="card-body p-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fs-12 fw-bold text-dark">
                                <i class="mdi mdi-flash text-warning me-1"></i> Smart Allocation Engine:
                            </span>
                            <form action="{{ route('room-allocation.smart-auto-allocate') }}" method="POST" class="d-inline">
                                @csrf
                                <input type="hidden" name="haji_group_id" value="{{ $selectedGroup->id }}">
                                <input type="hidden" name="hotel_accommodation_id" value="{{ $selectedHotel->id }}">
                                <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold shadow-sm"
                                    onclick="return confirm('Run Smart Auto-Allocate? This will automatically place families together in matching rooms and separate solo males and solo females.');">
                                    <i class="mdi mdi-auto-fix me-1"></i> Auto-Allocate Entire Group (Protect Families & Genders)
                                </button>
                            </form>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="fs-12 text-muted">
                                Select pilgrims from the left panel, choose a target room, and click <strong>Assign to Room</strong>.
                            </span>
                        </div>
                    </div>
                </div>

                {{-- WORKSPACE SPLIT: LEFT (Unallocated Pilgrims) & RIGHT (Hotel Rooms & Beds Matrix) --}}
                <div class="row g-3">
                    
                    {{-- LEFT COLUMN: Awaiting Allocation Pilgrims --}}
                    <div class="col-xl-5 col-lg-5 col-12">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <h6 class="fs-14 fw-bold text-dark mb-0">
                                        <i class="mdi mdi-account-clock text-warning me-1"></i> Awaiting Room Allocation
                                        <span class="badge bg-warning text-dark ms-1">{{ $unallocatedCount }}</span>
                                    </h6>
                                    <small class="text-muted" style="font-size: 11px;">From Group: <strong>{{ $selectedGroup->group_name }}</strong></small>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" id="btnSelectAllUnallocated" style="font-size: 11px;">
                                        Select All
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" id="btnDeselectAllUnallocated" style="font-size: 11px;">
                                        Clear
                                    </button>
                                </div>
                            </div>

                            <div class="card-body p-2">
                                {{-- Quick Filter Search inside unallocated --}}
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text bg-light"><i class="mdi mdi-magnify"></i></span>
                                    <input type="text" id="filterPilgrimSearch" class="form-control" placeholder="Search by name, passport, CNIC, or booking #...">
                                </div>

                                {{-- Fast Divide Buttons --}}
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    <button type="button" class="btn btn-xs btn-outline-info quick-select-unalloc" data-gender="all" data-count="2">
                                        + Next 2 (Double)
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-info quick-select-unalloc" data-gender="all" data-count="3">
                                        + Next 3 (Triple)
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-info quick-select-unalloc" data-gender="all" data-count="4">
                                        + Next 4 (Quad)
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-primary quick-select-unalloc" data-gender="Male" data-count="4">
                                        👨 Next 4 Men
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-danger quick-select-unalloc" data-gender="Female" data-count="4">
                                        🧕 Next 4 Women
                                    </button>
                                </div>

                                {{-- Selection Counter & Action Trigger --}}
                                <div class="p-2 bg-primary-subtle border border-primary-subtle rounded mb-2 d-flex justify-content-between align-items-center">
                                    <span class="fs-12 fw-bold text-primary">
                                        <span id="selectedCountBadge">0</span> Pilgrims Selected
                                    </span>
                                    <button type="button" class="btn btn-primary btn-sm px-3 fw-bold" id="btnOpenAssignModal" disabled>
                                        <i class="mdi mdi-door-open me-1"></i> Allocate to Room &rarr;
                                    </button>
                                </div>

                                {{-- Pilgrims List Scroll Area --}}
                                <div class="unallocated-scroll">
                                    @forelse($groupData['unallocated'] as $p)
                                        <div class="card mb-2 p-2 border pilgrim-unallocated-card {{ $p['is_family'] ? 'border-success' : 'border-light-subtle' }}"
                                             data-id="{{ $p['group_person_id'] }}"
                                             data-name="{{ strtolower($p['full_name']) }}"
                                             data-passport="{{ strtolower($p['passport_number']) }}"
                                             data-cnic="{{ strtolower($p['cnic']) }}"
                                             data-booking="{{ strtolower($p['booking_number']) }}"
                                             data-gender="{{ $p['gender'] }}">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <div class="d-flex align-items-center gap-2">
                                                    <input type="checkbox" class="form-check-input unallocated-cb" 
                                                           value="{{ $p['group_person_id'] }}"
                                                           data-name="{{ $p['full_name'] }}"
                                                           data-gender="{{ $p['gender'] }}"
                                                           data-booking="{{ $p['booking_number'] }}">
                                                    <div>
                                                        <div class="fw-bold text-dark fs-13">
                                                            {{ $p['full_name'] }}
                                                            <span class="badge {{ $p['gender'] === 'Female' ? 'gender-badge-female' : 'gender-badge-male' }} ms-1" style="font-size: 10px;">
                                                                {{ $p['gender'] === 'Female' ? '🧕 Female' : '👨 Male' }}
                                                            </span>
                                                        </div>
                                                        <small class="text-muted d-block" style="font-size: 11px;">
                                                            Pass: <strong>{{ $p['passport_number'] }}</strong> &bull; CNIC: {{ $p['cnic'] }}
                                                        </small>
                                                    </div>
                                                </div>
                                                <div class="text-end">
                                                    @if($p['is_family'])
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-1.5 py-0.5" style="font-size: 10px;" title="Belongs to a multi-pax family booking">
                                                            <i class="mdi mdi-account-group me-1"></i>Family ({{ $p['family_count'] }})
                                                        </span>
                                                    @else
                                                        <span class="badge bg-light text-muted border px-1.5 py-0.5" style="font-size: 10px;">
                                                            Solo
                                                        </span>
                                                    @endif
                                                    <small class="d-block text-muted" style="font-size: 10px;">{{ $p['booking_number'] }}</small>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="text-center py-4 text-muted">
                                            <i class="mdi mdi-check-all fs-36 text-success d-block mb-1"></i>
                                            <h6 class="fs-13 fw-bold text-dark">All Pilgrims Allocated!</h6>
                                            <p class="fs-12 mb-0">Every pilgrim in this group currently has a room assigned.</p>
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- RIGHT COLUMN: Hotel Rooms & Current Allocations Matrix --}}
                    <div class="col-xl-7 col-lg-7 col-12">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <h6 class="fs-14 fw-bold text-dark mb-0">
                                        <i class="mdi mdi-home-city text-primary me-1"></i> {{ $selectedHotel->hotel_name }} Rooms & Beds
                                        <span class="badge bg-primary ms-1">{{ count($hotelRooms) }} Rooms</span>
                                    </h6>
                                    <small class="text-muted" style="font-size: 11px;">
                                        {{ $selectedHotel->accommodation_type }} &bull; {{ $selectedHotel->city_display }} &bull; Floor(s): {{ $selectedHotel->floor_no ?: 'Standard' }}
                                    </small>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 11px;">
                                        🟢 Available Beds: <strong>{{ $totalBedsAvailable }}</strong>
                                    </span>
                                </div>
                            </div>

                            <div class="card-body p-3">
                                {{-- Live Room Filter (Floor / Room Type) --}}
                                <div class="row g-2 mb-3">
                                    <div class="col-md-6 col-12">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-light"><i class="mdi mdi-magnify"></i></span>
                                            <input type="text" id="filterRoomNoInput" class="form-control" placeholder="Search Room Number (e.g. 101, 204)...">
                                        </div>
                                    </div>
                                    <div class="col-md-6 col-12">
                                        <select id="filterRoomStatus" class="form-select form-select-sm">
                                            <option value="all">All Rooms (Full, Available, Empty)</option>
                                            <option value="available">🟢 Available Beds Only</option>
                                            <option value="empty">⚪ Completely Empty Rooms</option>
                                            <option value="full">🔵 Fully Occupied Rooms</option>
                                        </select>
                                    </div>
                                </div>

                                {{-- Rooms Grid --}}
                                <div class="rooms-grid-scroll">
                                    <div class="row g-2" id="hotelRoomsContainer">
                                        @forelse($hotelRooms as $rKey => $rm)
                                            @php
                                                $isOver = $rm['is_overbooked'];
                                                $isFull = $rm['is_full'];
                                                $isEmpty = ($rm['occupied_count'] === 0);
                                                
                                                $cardClass = 'available-room';
                                                if ($isOver) $cardClass = 'overbooked-room';
                                                elseif ($isFull) $cardClass = 'full-room';

                                                $badgeStatus = 'bg-success text-white';
                                                if ($isOver) $badgeStatus = 'bg-danger text-white';
                                                elseif ($isFull) $badgeStatus = 'bg-primary text-white';
                                                elseif ($isEmpty) $badgeStatus = 'bg-secondary text-white';

                                                $genderBadge = match(strtolower($rm['room_gender'])) {
                                                    'female' => 'gender-badge-female',
                                                    'male'   => 'gender-badge-male',
                                                    'family', 'mixed / family' => 'gender-badge-family',
                                                    default  => 'bg-light text-dark',
                                                };
                                            @endphp

                                            <div class="col-md-6 col-12 room-item-col"
                                                 data-room="{{ strtolower($rm['room_number']) }}"
                                                 data-floor="{{ strtolower($rm['floor_no']) }}"
                                                 data-type="{{ strtolower($rm['room_type']) }}"
                                                 data-status="{{ $isEmpty ? 'empty' : ($isFull ? 'full' : 'available') }}">
                                                
                                                <div class="card p-2 room-card-box {{ $cardClass }} h-100">
                                                    {{-- Room Header --}}
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <div class="d-flex align-items-center gap-1.5">
                                                            <span class="fs-15 fw-bold text-danger">R{{ $rm['room_number'] }}</span>
                                                            <span class="badge bg-light text-dark border" style="font-size: 10px;">
                                                                F{{ $rm['floor_no'] }}
                                                            </span>
                                                            <span class="badge bg-light text-primary border" style="font-size: 10px;">
                                                                {{ strtoupper($rm['room_type']) }}
                                                            </span>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-1">
                                                            <span class="badge {{ $genderBadge }}" style="font-size: 10px;">
                                                                {{ $rm['room_gender'] }}
                                                            </span>
                                                            <span class="badge {{ $badgeStatus }}" style="font-size: 10px;">
                                                                {{ $rm['occupied_count'] }} / {{ $rm['bed_capacity'] }} Beds
                                                            </span>
                                                        </div>
                                                    </div>

                                                    {{-- Quick Allocate Button for this specific room --}}
                                                    <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                                                        <small class="text-muted" style="font-size: 11px;">
                                                            @if($rm['available_beds'] > 0)
                                                                <strong class="text-success">{{ $rm['available_beds'] }} free bed(s)</strong> available
                                                            @else
                                                                <span class="text-muted">Room Full</span>
                                                            @endif
                                                        </small>
                                                        <button type="button" 
                                                                class="btn btn-xs btn-outline-primary py-0 px-2 btn-room-quick-assign"
                                                                data-room="{{ $rm['room_number'] }}"
                                                                data-floor="{{ $rm['floor_no'] }}"
                                                                data-type="{{ $rm['room_type'] }}"
                                                                data-gender="{{ $rm['room_gender'] }}"
                                                                data-available="{{ $rm['available_beds'] }}"
                                                                title="Allocate selected pilgrims into this room">
                                                            <i class="mdi mdi-plus me-1"></i> Allocate Here
                                                        </button>
                                                    </div>

                                                    {{-- Current Occupants in this Room --}}
                                                    <div class="room-occupants-list" style="min-height: 48px;">
                                                        @forelse($rm['occupants'] as $occ)
                                                            <div class="room-pill-bed">
                                                                <div class="d-flex align-items-center gap-1.5 text-truncate" style="max-width: 82%;">
                                                                    <i class="mdi {{ $occ['gender'] === 'Female' ? 'mdi-account-female text-danger' : 'mdi-account text-primary' }}"></i>
                                                                    <span class="fw-bold text-dark text-truncate" style="font-size: 11px;" title="{{ $occ['name'] }}">
                                                                        {{ $occ['name'] }}
                                                                    </span>
                                                                    @if(!$occ['is_current_group'])
                                                                        <span class="badge bg-secondary-subtle text-secondary" style="font-size: 9px;" title="From {{ $occ['group_name'] }}">
                                                                            {{ $occ['group_name'] }}
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                                <form action="{{ route('room-allocation.unassign') }}" method="POST" class="d-inline" onsubmit="return confirm('Release {{ $occ['name'] }} from Room {{ $rm['room_number'] }}?');">
                                                                    @csrf
                                                                    <input type="hidden" name="group_person_ids[]" value="{{ $occ['group_person_id'] }}">
                                                                    <button type="submit" class="btn btn-xs btn-link text-danger p-0 m-0" title="Unassign" style="line-height: 1;">
                                                                        &times;
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        @empty
                                                            <div class="text-center text-muted py-1" style="font-size: 11px;">
                                                                <em>(Empty Room - Ready for Assignment)</em>
                                                            </div>
                                                        @endforelse
                                                    </div>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="col-12 text-center py-5 text-muted">
                                                <i class="mdi mdi-home-outline fs-36 text-muted d-block mb-1"></i>
                                                <h6>No rooms configured for {{ $selectedHotel->hotel_name }}.</h6>
                                                <p class="fs-12">Edit this Hotel Accommodation to add floor details and room numbers.</p>
                                                <a href="{{ route('hotel-accommodation.edit', $selectedHotel->id) }}" class="btn btn-primary btn-sm">
                                                    <i class="mdi mdi-pencil me-1"></i> Configure Rooms & Floors
                                                </a>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            @else
                {{-- No selection state --}}
                <div class="card shadow-sm border-0 py-5 text-center">
                    <div class="card-body">
                        <i class="mdi mdi-door-sliding fs-48 text-primary opacity-50 mb-2"></i>
                        <h5 class="fw-bold text-dark">Please select a Hotel Accommodation and a Haji Pilgrim Group</h5>
                        <p class="text-muted fs-13">Choose a hotel and group from the dropdown selectors above to begin allocating rooms.</p>
                    </div>
                </div>
            @endif

        </div>
    </div>
</div>

{{-- MODAL: Assign Selected Pilgrims to Room --}}
<div class="modal fade" id="modalAssignRoom" tabindex="-1" aria-labelledby="modalAssignRoomLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('room-allocation.assign') }}" method="POST" id="formAssignRoom">
                @csrf
                <input type="hidden" name="haji_group_id" value="{{ $selectedGroup->id ?? '' }}">
                <input type="hidden" name="hotel_accommodation_id" value="{{ $selectedHotel->id ?? '' }}">
                
                {{-- Dynamic container for selected pilgrim checkbox IDs --}}
                <div id="modalSelectedPilgrimInputs"></div>

                <div class="modal-header bg-primary text-white py-2 px-3">
                    <h5 class="modal-title fs-15 fw-bold" id="modalAssignRoomLabel">
                        <i class="mdi mdi-door-open me-1"></i> Allocate Pilgrims to Room
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-3">
                    {{-- Summary of Selection --}}
                    <div class="p-2 bg-light border rounded mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fs-12 fw-bold text-dark">Selected Pilgrims:</span>
                            <span class="badge bg-primary" id="modalSummaryCount">0 Selected</span>
                        </div>
                        <div id="modalPilgrimsPills" class="d-flex flex-wrap gap-1" style="max-height: 80px; overflow-y: auto;">
                            <!-- Pills inserted dynamically -->
                        </div>
                    </div>

                    <div class="row g-2">
                        {{-- Target Room Number --}}
                        <div class="col-md-6 col-12">
                            <label class="form-label small fw-bold text-dark mb-1">
                                Room Number <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="room_number" id="modalInputRoomNumber" class="form-control fw-bold fs-15 text-danger" placeholder="e.g. 101, 204" required>
                        </div>

                        {{-- Floor Number --}}
                        <div class="col-md-6 col-12">
                            <label class="form-label small fw-bold text-dark mb-1">
                                Floor Number
                            </label>
                            <input type="text" name="floor_no" id="modalInputFloorNo" class="form-control" placeholder="e.g. 1, 2, 3">
                        </div>

                        {{-- Room Type --}}
                        <div class="col-md-6 col-12">
                            <label class="form-label small fw-bold text-dark mb-1">
                                Room Type
                            </label>
                            <select name="room_type" id="modalSelectRoomType" class="form-select form-select-sm">
                                <option value="Double">Double (2 Beds)</option>
                                <option value="Triple">Triple (3 Beds)</option>
                                <option value="Quad" selected>Quad (4 Beds)</option>
                                <option value="Quint">Quint (5 Beds)</option>
                                <option value="Sharing">Sharing (6 Beds)</option>
                                <option value="Single">Single (1 Bed)</option>
                                <option value="Suite">Suite</option>
                            </select>
                        </div>

                        {{-- Room Gender Designation --}}
                        <div class="col-md-6 col-12">
                            <label class="form-label small fw-bold text-dark mb-1">
                                Room Gender
                            </label>
                            <select name="room_gender" id="modalSelectRoomGender" class="form-select form-select-sm">
                                <option value="Any">Any / Mixed</option>
                                <option value="Male">Male (Men Only)</option>
                                <option value="Female">Female (Women Only)</option>
                                <option value="Family">Family / Couple</option>
                            </select>
                        </div>

                        {{-- Allocation Notes --}}
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-muted mb-1">Notes / Instructions (Optional)</label>
                            <input type="text" name="allocation_notes" class="form-control form-control-sm" placeholder="e.g. Near elevator, ground floor requested...">
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">
                        <i class="mdi mdi-check-all me-1"></i> Confirm Room Allocation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const unallocatedCheckboxes = document.querySelectorAll('.unallocated-cb');
    const selectedCountBadge = document.getElementById('selectedCountBadge');
    const btnOpenAssignModal = document.getElementById('btnOpenAssignModal');
    const modalEl = document.getElementById('modalAssignRoom');
    const modalAssignRoom = modalEl ? new bootstrap.Modal(modalEl) : null;
    const modalSelectedPilgrimInputs = document.getElementById('modalSelectedPilgrimInputs');
    const modalSummaryCount = document.getElementById('modalSummaryCount');
    const modalPilgrimsPills = document.getElementById('modalPilgrimsPills');

    const modalInputRoomNumber = document.getElementById('modalInputRoomNumber');
    const modalInputFloorNo = document.getElementById('modalInputFloorNo');
    const modalSelectRoomType = document.getElementById('modalSelectRoomType');
    const modalSelectRoomGender = document.getElementById('modalSelectRoomGender');

    function updateSelectionState() {
        const checked = Array.from(unallocatedCheckboxes).filter(cb => cb.checked);
        const count = checked.length;
        if (selectedCountBadge) selectedCountBadge.textContent = count;
        if (btnOpenAssignModal) btnOpenAssignModal.disabled = (count === 0);
    }

    unallocatedCheckboxes.forEach(cb => {
        cb.addEventListener('change', updateSelectionState);
    });

    // Select All / Deselect All
    const btnSelectAll = document.getElementById('btnSelectAllUnallocated');
    const btnDeselectAll = document.getElementById('btnDeselectAllUnallocated');

    if (btnSelectAll) {
        btnSelectAll.addEventListener('click', function () {
            unallocatedCheckboxes.forEach(cb => {
                const card = cb.closest('.pilgrim-unallocated-card');
                if (card && !card.classList.contains('d-none')) {
                    cb.checked = true;
                }
            });
            updateSelectionState();
        });
    }

    if (btnDeselectAll) {
        btnDeselectAll.addEventListener('click', function () {
            unallocatedCheckboxes.forEach(cb => cb.checked = false);
            updateSelectionState();
        });
    }

    // Quick Select (e.g. Next 2, Next 4 Men, Next 4 Women)
    document.querySelectorAll('.quick-select-unalloc').forEach(btn => {
        btn.addEventListener('click', function () {
            const targetGender = this.dataset.gender;
            const targetCount = parseInt(this.dataset.count, 10);
            let selected = 0;

            // Deselect all first
            unallocatedCheckboxes.forEach(cb => cb.checked = false);

            for (let cb of unallocatedCheckboxes) {
                const card = cb.closest('.pilgrim-unallocated-card');
                if (card && card.classList.contains('d-none')) continue;

                const g = cb.dataset.gender;
                if (targetGender === 'all' || g.toLowerCase() === targetGender.toLowerCase()) {
                    cb.checked = true;
                    selected++;
                    if (selected >= targetCount) break;
                }
            }
            updateSelectionState();
        });
    });

    // Live search filter inside unallocated pilgrims
    const filterPilgrimSearch = document.getElementById('filterPilgrimSearch');
    if (filterPilgrimSearch) {
        filterPilgrimSearch.addEventListener('input', function () {
            const val = this.value.trim().toLowerCase();
            document.querySelectorAll('.pilgrim-unallocated-card').forEach(card => {
                const matchName = (card.dataset.name || '').includes(val);
                const matchPass = (card.dataset.passport || '').includes(val);
                const matchCnic = (card.dataset.cnic || '').includes(val);
                const matchBk = (card.dataset.booking || '').includes(val);
                if (val === '' || matchName || matchPass || matchCnic || matchBk) {
                    card.classList.remove('d-none');
                } else {
                    card.classList.add('d-none');
                }
            });
        });
    }

    // Live search filter inside hotel rooms
    const filterRoomNoInput = document.getElementById('filterRoomNoInput');
    const filterRoomStatus = document.getElementById('filterRoomStatus');

    function filterRooms() {
        const val = filterRoomNoInput ? filterRoomNoInput.value.trim().toLowerCase() : '';
        const statusVal = filterRoomStatus ? filterRoomStatus.value : 'all';

        document.querySelectorAll('.room-item-col').forEach(col => {
            const roomNo = col.dataset.room || '';
            const rStatus = col.dataset.status || '';

            let matchesSearch = (val === '' || roomNo.includes(val));
            let matchesStatus = true;

            if (statusVal === 'available') {
                matchesStatus = (rStatus === 'available' || rStatus === 'empty');
            } else if (statusVal === 'empty') {
                matchesStatus = (rStatus === 'empty');
            } else if (statusVal === 'full') {
                matchesStatus = (rStatus === 'full');
            }

            if (matchesSearch && matchesStatus) {
                col.classList.remove('d-none');
            } else {
                col.classList.add('d-none');
            }
        });
    }

    if (filterRoomNoInput) filterRoomNoInput.addEventListener('input', filterRooms);
    if (filterRoomStatus) filterRoomStatus.addEventListener('change', filterRooms);

    // Open Modal from Selected Pilgrims
    if (btnOpenAssignModal) {
        btnOpenAssignModal.addEventListener('click', function () {
            openAssignModalForSelected();
        });
    }

    // Quick Assign Button on specific Room Card ("Allocate Here")
    document.querySelectorAll('.btn-room-quick-assign').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const rNum = this.dataset.room;
            const fNo = this.dataset.floor;
            const rType = this.dataset.type;
            const rGender = this.dataset.gender;
            const availBeds = parseInt(this.dataset.available, 10) || 2;

            // If user hasn't selected pilgrims yet, automatically auto-select the next available pilgrims to fill this room
            let checked = Array.from(unallocatedCheckboxes).filter(cb => cb.checked);
            if (checked.length === 0) {
                // Auto check up to availBeds matching room gender if possible
                let picked = 0;
                for (let cb of unallocatedCheckboxes) {
                    const card = cb.closest('.pilgrim-unallocated-card');
                    if (card && card.classList.contains('d-none')) continue;
                    
                    const g = cb.dataset.gender;
                    if (!rGender || rGender === 'Any' || rGender.toLowerCase() === 'family' || g.toLowerCase() === rGender.toLowerCase()) {
                        cb.checked = true;
                        picked++;
                        if (picked >= availBeds) break;
                    }
                }
                // If gender matching didn't find enough, pick any first unallocated
                if (picked === 0) {
                    for (let cb of unallocatedCheckboxes) {
                        const card = cb.closest('.pilgrim-unallocated-card');
                        if (card && card.classList.contains('d-none')) continue;
                        cb.checked = true;
                        picked++;
                        if (picked >= availBeds) break;
                    }
                }
                updateSelectionState();
            }

            // Prefill modal
            if (modalInputRoomNumber) modalInputRoomNumber.value = rNum;
            if (modalInputFloorNo) modalInputFloorNo.value = fNo;
            if (modalSelectRoomType) modalSelectRoomType.value = rType;
            if (modalSelectRoomGender && rGender && rGender !== 'Any') {
                modalSelectRoomGender.value = rGender;
            }

            openAssignModalForSelected();
        });
    });

    function openAssignModalForSelected() {
        const checked = Array.from(unallocatedCheckboxes).filter(cb => cb.checked);
        if (checked.length === 0) {
            alert('Please select at least one pilgrim from the left panel to allocate.');
            return;
        }

        if (modalSelectedPilgrimInputs) modalSelectedPilgrimInputs.innerHTML = '';
        if (modalPilgrimsPills) modalPilgrimsPills.innerHTML = '';
        if (modalSummaryCount) modalSummaryCount.textContent = checked.length + ' Selected';

        let males = 0;
        let females = 0;

        checked.forEach(cb => {
            // Hidden input
            if (modalSelectedPilgrimInputs) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'group_person_ids[]';
                input.value = cb.value;
                modalSelectedPilgrimInputs.appendChild(input);
            }

            // Pill
            const g = cb.dataset.gender;
            if (g === 'Female') females++; else males++;

            if (modalPilgrimsPills) {
                const pill = document.createElement('span');
                pill.className = 'badge ' + (g === 'Female' ? 'gender-badge-female' : 'gender-badge-male');
                pill.style.fontSize = '11px';
                pill.textContent = cb.dataset.name + ' (' + g + ')';
                modalPilgrimsPills.appendChild(pill);
            }
        });

        // Smart Suggest Gender Designation if not prefilled
        if (modalSelectRoomGender && (!modalSelectRoomGender.value || modalSelectRoomGender.value === 'Any')) {
            if (males > 0 && females > 0) {
                modalSelectRoomGender.value = 'Family';
            } else if (females > 0 && males === 0) {
                modalSelectRoomGender.value = 'Female';
            } else if (males > 0 && females === 0) {
                modalSelectRoomGender.value = 'Male';
            }
        }

        if (modalAssignRoom) {
            modalAssignRoom.show();
        } else {
            $('#modalAssignRoom').modal('show');
        }
    }
});
</script>

@endsection
