@extends('layout.master')

@section('title', 'Edit Hotel Accommodation Detail')
@section('header-title', 'Hotel Accommodation Detail')

@push('css')
<style>
    /* Room number input: number field styling and hidden caret until typing */
    .room-number-input {
        caret-color: transparent !important;
        -moz-appearance: textfield;
    }
    .room-number-input.has-value,
    .room-number-input:not(:placeholder-shown) {
        caret-color: auto !important;
    }
    .room-number-input::-webkit-outer-spin-button,
    .room-number-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .floor-block {
        transition: all 0.2s ease-in-out;
    }
</style>
@endpush

@section('content')
<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <!-- PAGE TITLE -->
            <div class="py-3 d-flex align-items-center justify-content-between">
                <div>
                    <h4 class="fs-18 fw-semibold m-0 text-primary">
                        <i class="mdi mdi-pencil-outline me-1"></i> Edit Hotel Accommodation Detail
                    </h4>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('hotel-accommodation.show', $accommodation->id) }}" class="btn btn-outline-info btn-sm">
                        <i class="mdi mdi-eye me-1"></i> View Details
                    </a>
                    <a href="{{ route('hotel-accommodation.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="mdi mdi-arrow-left me-1"></i> Back to List
                    </a>
                </div>
            </div>

            <!-- VALIDATION ERRORS -->
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show fs-13" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form action="{{ route('hotel-accommodation.update', $accommodation->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body p-4">
                        <div class="row g-3">

                            <!-- 1) Hotel Name -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold fs-13">Hotel Name <span class="text-danger">*</span></label>
                                <input type="text" name="hotel_name" value="{{ old('hotel_name', $accommodation->hotel_name) }}"
                                    class="form-control @error('hotel_name') is-invalid @enderror"
                                    placeholder="Enter Hotel Name" required>
                                @error('hotel_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- 2) Accommodation Type -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold fs-13">Accommodation Type <span class="text-danger">*</span></label>
                                <select name="accommodation_type" class="form-select @error('accommodation_type') is-invalid @enderror" required>
                                    <option value="Hotel" {{ old('accommodation_type', $accommodation->accommodation_type) == 'Hotel' ? 'selected' : '' }}>Hotel</option>
                                    <option value="Building" {{ old('accommodation_type', $accommodation->accommodation_type) == 'Building' ? 'selected' : '' }}>Building</option>
                                </select>
                                @error('accommodation_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- 3) Address -->
                            <div class="col-md-12">
                                <label class="form-label fw-semibold fs-13">Address</label>
                                <textarea name="address" rows="2" class="form-control @error('address') is-invalid @enderror"
                                    placeholder="Enter Address">{{ old('address', $accommodation->address) }}</textarea>
                                @error('address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- 4) City -->
                            <div class="col-md-4">
                                <label class="form-label fw-semibold fs-13">City</label>
                                <select name="city_id" class="form-select select2 @error('city_id') is-invalid @enderror">
                                    <option value="">-- Select City --</option>
                                    @foreach($saudiCities as $sc)
                                        <option value="{{ $sc->id }}" {{ old('city_id', $accommodation->city_id) == $sc->id ? 'selected' : '' }}>
                                            {{ $sc->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('city_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- 5) Concern Person -->
                            <div class="col-md-4">
                                <label class="form-label fw-semibold fs-13">Concern Person</label>
                                <input type="text" name="concern_person" value="{{ old('concern_person', $accommodation->concern_person) }}"
                                    class="form-control @error('concern_person') is-invalid @enderror"
                                    placeholder="Enter Concern Person">
                                @error('concern_person')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- 6) Contact No -->
                            <div class="col-md-4">
                                <label class="form-label fw-semibold fs-13">Contact No</label>
                                <input type="text" name="contact_no" value="{{ old('contact_no', $accommodation->contact_no) }}"
                                    class="form-control @error('contact_no') is-invalid @enderror"
                                    placeholder="Enter Contact No">
                                @error('contact_no')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>

                        <!-- Floors & Room Numbers Section -->
                        <div class="mt-4 pt-2 border-top">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div>
                                    <h5 class="fs-15 fw-bold text-dark mb-0">
                                        <i class="mdi mdi-layers-outline me-1 text-primary"></i> Floor & Room Allocation
                                    </h5>
                                    <small class="text-muted">Configure floors, room types, and individual room numbers.</small>
                                </div>
                                <button type="button" id="btnAddFloor" class="btn btn-sm btn-primary">
                                    <i class="mdi mdi-plus-circle me-1"></i> Add More Floor
                                </button>
                            </div>

                            <div id="floorsContainer" class="d-flex flex-column gap-3"></div>
                        </div>

                        <div class="row g-3 mt-1">
                            <!-- 10) Google Map Link -->
                            <div class="col-md-12">
                                <label class="form-label fw-semibold fs-13">Google Map Link</label>
                                <input type="url" name="google_map_link" value="{{ old('google_map_link', $accommodation->google_map_link) }}"
                                    class="form-control @error('google_map_link') is-invalid @enderror"
                                    placeholder="Enter Google Map Link">
                                @error('google_map_link')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        </div>

                        <hr class="my-4">

                        <!-- 10) File uploads -->
                        <h5 class="fs-15 fw-semibold mb-3 text-dark">File uploads</h5>

                        <div class="row g-3">
                            <!-- 1- Hotel/ Accommodation Agreement -->
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold fs-13 mb-0">1- Hotel/ Accommodation Agreement</label>
                                    @if($accommodation->agreement_file)
                                        <a href="{{ asset($accommodation->agreement_file) }}" target="_blank" class="badge bg-soft-success text-success text-decoration-none">
                                            <i class="mdi mdi-eye me-1"></i> View Current
                                        </a>
                                    @endif
                                </div>
                                <input type="file" name="agreement_file" class="form-control file-preview-input @error('agreement_file') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" data-preview-id="preview-agreement">
                                @error('agreement_file')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div id="preview-agreement" class="file-preview-box mt-2 d-none"></div>
                            </div>

                            <!-- 2- Tasreeh ( License) -->
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold fs-13 mb-0">2- Tasreeh ( License)</label>
                                    @if($accommodation->tasreeh_file)
                                        <a href="{{ asset($accommodation->tasreeh_file) }}" target="_blank" class="badge bg-soft-success text-success text-decoration-none">
                                            <i class="mdi mdi-eye me-1"></i> View Current
                                        </a>
                                    @endif
                                </div>
                                <input type="file" name="tasreeh_file" class="form-control file-preview-input @error('tasreeh_file') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" data-preview-id="preview-tasreeh">
                                @error('tasreeh_file')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div id="preview-tasreeh" class="file-preview-box mt-2 d-none"></div>
                            </div>

                            <!-- 3- Tasneef ( License) -->
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold fs-13 mb-0">3- Tasneef ( License)</label>
                                    @if($accommodation->tasneef_file)
                                        <a href="{{ asset($accommodation->tasneef_file) }}" target="_blank" class="badge bg-soft-success text-success text-decoration-none">
                                            <i class="mdi mdi-eye me-1"></i> View Current
                                        </a>
                                    @endif
                                </div>
                                <input type="file" name="tasneef_file" class="form-control file-preview-input @error('tasneef_file') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" data-preview-id="preview-tasneef">
                                @error('tasneef_file')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div id="preview-tasneef" class="file-preview-box mt-2 d-none"></div>
                            </div>

                            <!-- 4- Curukey ( Room Plan of Hotel/Building) -->
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold fs-13 mb-0">4- Curukey ( Room Plan of Hotel/Building)</label>
                                    @if($accommodation->curukey_file)
                                        <a href="{{ asset($accommodation->curukey_file) }}" target="_blank" class="badge bg-soft-success text-success text-decoration-none">
                                            <i class="mdi mdi-eye me-1"></i> View Current
                                        </a>
                                    @endif
                                </div>
                                <input type="file" name="curukey_file" class="form-control file-preview-input @error('curukey_file') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" data-preview-id="preview-curukey">
                                @error('curukey_file')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div id="preview-curukey" class="file-preview-box mt-2 d-none"></div>
                            </div>

                            <!-- 5- Hotel Card -->
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold fs-13 mb-0">5- Hotel Card</label>
                                    @if($accommodation->hotel_card_file)
                                        <a href="{{ asset($accommodation->hotel_card_file) }}" target="_blank" class="badge bg-soft-success text-success text-decoration-none">
                                            <i class="mdi mdi-eye me-1"></i> View Current
                                        </a>
                                    @endif
                                </div>
                                <input type="file" name="hotel_card_file" class="form-control file-preview-input @error('hotel_card_file') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" data-preview-id="preview-hotel-card">
                                @error('hotel_card_file')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div id="preview-hotel-card" class="file-preview-box mt-2 d-none"></div>
                            </div>
                        </div>

                        <div class="mt-4 pt-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-4">
                                Update
                            </button>
                            <a href="{{ route('hotel-accommodation.index') }}" class="btn btn-outline-secondary px-4">
                                Cancel
                            </a>
                        </div>

                    </div>
                </div>

            </form>

        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const roomTypes = @json($roomTypes);
        const floorsContainer = document.getElementById('floorsContainer');
        const btnAddFloor = document.getElementById('btnAddFloor');

        // Initial data if validation error returned old input or existing accommodation
        const oldFloors = @json(old('floors', $accommodation->floor_details ?? []));
        const oldFloorNo = @json(old('floor_no', $accommodation->floor_no ?? ''));
        const oldRoomType = @json(old('room_type', $accommodation->room_type ?? ''));
        const oldNumRooms = @json(old('number_of_rooms', $accommodation->number_of_rooms ?? ''));
        const oldRoomNumbers = @json(old('room_numbers', $accommodation->room_numbers ?? []));

        let floorIndexCounter = 0;

        function buildRoomTypeOptions(selectedType) {
            let options = '<option value="">-- Select Room Type --</option>';
            roomTypes.forEach(rt => {
                const isSelected = (selectedType && selectedType.toString().toLowerCase() === rt.toLowerCase()) ? 'selected' : '';
                options += `<option value="${rt}" ${isSelected}>${rt}</option>`;
            });
            return options;
        }

        function createFloorCard(floorData = {}) {
            const index = floorIndexCounter++;
            const fNo = floorData.floor_no !== undefined ? floorData.floor_no : '';
            const rType = floorData.room_type !== undefined ? floorData.room_type : '';
            const numRooms = floorData.number_of_rooms !== undefined ? floorData.number_of_rooms : '';
            const rNums = Array.isArray(floorData.room_numbers) ? floorData.room_numbers : [];

            const card = document.createElement('div');
            card.className = 'card border border-primary border-opacity-25 shadow-none mb-0 floor-block';
            card.setAttribute('data-floor-index', index);

            card.innerHTML = `
                <div class="card-header bg-light py-2 px-3 d-flex align-items-center justify-content-between">
                    <span class="fs-13 fw-bold text-primary floor-header-title">
                        <i class="mdi mdi-domain me-1"></i> Floor Configuration #<span class="floor-display-number">${index + 1}</span>
                    </span>
                    <button type="button" class="btn btn-xs btn-outline-danger btn-remove-floor" title="Remove Floor">
                        <i class="mdi mdi-trash-can-outline me-1"></i> Remove
                    </button>
                </div>
                <div class="card-body p-3">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold fs-13">Floor No</label>
                            <input type="text" name="floors[${index}][floor_no]" class="form-control"
                                placeholder="Enter Floor No (e.g. 1st Floor, 2, Ground)" value="${String(fNo).replace(/"/g, '&quot;')}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold fs-13">Room Type</label>
                            <select name="floors[${index}][room_type]" class="form-select">
                                ${buildRoomTypeOptions(rType)}
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold fs-13">Number of Rooms</label>
                            <input type="number" name="floors[${index}][number_of_rooms]" min="0" max="100"
                                class="form-control input-num-rooms"
                                placeholder="Enter Number of Rooms (e.g. 5)" value="${numRooms}">
                        </div>

                        <!-- Dynamic Room Numbers -->
                        <div class="col-12 floor-rooms-wrapper" style="display: none;">
                            <div class="p-3 bg-light rounded border">
                                <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                    <span class="fs-13 fw-semibold text-primary">
                                        <i class="mdi mdi-door me-1"></i> Room Numbers
                                    </span>
                                    <span class="badge bg-soft-primary text-primary fs-12 floor-rooms-badge">0 Rooms</span>
                                </div>
                                <div class="row g-2 floor-rooms-container"></div>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            floorsContainer.appendChild(card);
            attachFloorCardEvents(card, index, rNums);
            updateFloorNumbering();
        }

        function attachFloorCardEvents(card, index, prefilledRooms = []) {
            const numRoomsInput = card.querySelector('.input-num-rooms');
            const roomsWrapper = card.querySelector('.floor-rooms-wrapper');
            const roomsContainer = card.querySelector('.floor-rooms-container');
            const roomsBadge = card.querySelector('.floor-rooms-badge');
            const btnRemove = card.querySelector('.btn-remove-floor');

            function renderRooms(count) {
                count = parseInt(count) || 0;
                if (count <= 0) {
                    roomsContainer.innerHTML = '';
                    roomsWrapper.style.display = 'none';
                    if (roomsBadge) roomsBadge.textContent = '0 Rooms';
                    return;
                }

                // Collect existing values to prevent losing them if typing
                const existingInputs = roomsContainer.querySelectorAll('.room-number-input');
                const existingVals = [];
                existingInputs.forEach(inp => existingVals.push(inp.value));

                roomsContainer.innerHTML = '';
                for (let i = 0; i < count; i++) {
                    let val = '';
                    if (existingVals[i] !== undefined) {
                        val = existingVals[i];
                    } else if (prefilledRooms[i] !== undefined) {
                        val = prefilledRooms[i];
                    }

                    const col = document.createElement('div');
                    col.className = 'col-sm-4 col-md-3 col-lg-2';
                    col.innerHTML = `
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white text-muted fs-12 fw-semibold">#${i + 1}</span>
                            <input type="number" name="floors[${index}][room_numbers][]"
                                class="form-control text-center fw-bold room-number-input ${val !== '' ? 'has-value' : ''}"
                                placeholder="Room No" value="${val !== '' ? String(val).replace(/"/g, '&quot;') : ''}">
                        </div>
                    `;
                    roomsContainer.appendChild(col);
                }

                roomsWrapper.style.display = '';
                if (roomsBadge) roomsBadge.textContent = `${count} ${count === 1 ? 'Room' : 'Rooms'}`;
            }

            numRoomsInput.addEventListener('input', function () {
                renderRooms(this.value);
            });
            numRoomsInput.addEventListener('change', function () {
                renderRooms(this.value);
            });

            // Initial render if pre-filled
            if (numRoomsInput.value && parseInt(numRoomsInput.value) > 0) {
                renderRooms(numRoomsInput.value);
            } else if (prefilledRooms && prefilledRooms.length > 0) {
                numRoomsInput.value = prefilledRooms.length;
                renderRooms(prefilledRooms.length);
            }

            btnRemove.addEventListener('click', function () {
                const totalCards = floorsContainer.querySelectorAll('.floor-block').length;
                if (totalCards <= 1) {
                    // Reset single floor instead of deleting
                    card.querySelector('input[name*="[floor_no]"]').value = '';
                    card.querySelector('select[name*="[room_type]"]').value = '';
                    numRoomsInput.value = '';
                    renderRooms(0);
                    return;
                }
                card.remove();
                updateFloorNumbering();
            });
        }

        function updateFloorNumbering() {
            const cards = floorsContainer.querySelectorAll('.floor-block');
            cards.forEach((card, idx) => {
                const disp = card.querySelector('.floor-display-number');
                if (disp) disp.textContent = idx + 1;
                const btnRemove = card.querySelector('.btn-remove-floor');
                if (btnRemove) {
                    btnRemove.style.display = (cards.length > 1) ? '' : 'none';
                }
            });
        }

        // Delegate room number input events to toggle cursor visibility
        document.addEventListener('input', function (e) {
            if (e.target && e.target.classList.contains('room-number-input')) {
                if (e.target.value.trim() !== '') {
                    e.target.classList.add('has-value');
                } else {
                    e.target.classList.remove('has-value');
                }
            }
        });

        btnAddFloor.addEventListener('click', function () {
            createFloorCard();
        });

        // Initialize with old floors if available or default floor
        if (oldFloors && Array.isArray(oldFloors) && oldFloors.length > 0) {
            oldFloors.forEach(fData => createFloorCard(fData));
        } else if (oldFloorNo || oldRoomType || oldNumRooms || (oldRoomNumbers && oldRoomNumbers.length > 0)) {
            createFloorCard({
                floor_no: oldFloorNo,
                room_type: oldRoomType,
                number_of_rooms: oldNumRooms,
                room_numbers: oldRoomNumbers
            });
        } else {
            createFloorCard(); // Default 1st floor
        }

        // File upload previews
        document.querySelectorAll('.file-preview-input').forEach(function (input) {
            input.addEventListener('change', function () {
                const previewId = this.getAttribute('data-preview-id');
                const previewBox = document.getElementById(previewId);
                if (!previewBox) return;

                const file = this.files[0];
                if (!file) {
                    previewBox.innerHTML = '';
                    previewBox.classList.add('d-none');
                    return;
                }

                const fileUrl = URL.createObjectURL(file);
                const fileName = file.name;
                const isImage = file.type.startsWith('image/');
                const isPdf = file.type === 'application/pdf' || fileName.toLowerCase().endsWith('.pdf');

                let html = '<div class="d-flex align-items-center justify-content-between p-2 border rounded bg-white shadow-sm">';
                html += '<div class="d-flex align-items-center gap-2 overflow-hidden">';

                if (isImage) {
                    html += '<img src="' + fileUrl + '" alt="Preview" style="height: 42px; width: 42px; object-fit: cover; border-radius: 4px; border: 1px solid #e2e8f0;">';
                } else if (isPdf) {
                    html += '<div class="d-flex align-items-center justify-content-center bg-danger text-white rounded fs-11 fw-bold" style="width: 42px; height: 42px;">PDF</div>';
                } else {
                    html += '<div class="d-flex align-items-center justify-content-center bg-primary text-white rounded fs-16 text-white" style="width: 42px; height: 42px;"><i class="mdi mdi-file-document-outline"></i></div>';
                }

                html += '<div class="overflow-hidden">';
                html += '<div class="text-truncate fw-semibold fs-12 text-dark" style="max-width: 230px;" title="' + fileName + '">' + fileName + '</div>';
                html += '<small class="text-muted fs-11">' + (file.size / 1024).toFixed(1) + ' KB</small>';
                html += '</div></div>';

                html += '<div>';
                html += '<a href="' + fileUrl + '" target="_blank" class="btn btn-xs btn-outline-primary px-2 py-1 fs-11">';
                html += '<i class="mdi mdi-eye me-1"></i> View';
                html += '</a>';
                html += '</div></div>';

                previewBox.innerHTML = html;
                previewBox.classList.remove('d-none');
            });
        });
    });
</script>
@endsection
