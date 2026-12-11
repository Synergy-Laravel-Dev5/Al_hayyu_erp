@extends('account.layout.master')
@section('page_title', 'Create HGO Request')
@section('main_section')
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card shadow-sm rounded-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="card-title fs-4 fw-semibold text-primary">
                    <i class="fa fa-plus-circle me-2"></i> Create HGO Request
                </h3>
                <a href="{{ route('account.hgo-requests.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fa fa-arrow-left me-1"></i> Back to List
                </a>
            </div>
            <hr>

            <!-- Navigation Tabs -->
            <div class="nav nav-pills mb-4 gap-2" id="requestCreateTabs" role="tablist">
                <button class="btn btn-outline-primary active px-4 py-2" id="hotel-tab" data-bs-toggle="pill"
                    data-bs-target="#hotelPane" type="button" role="tab">
                    <i class="fa fa-hotel me-1"></i> Hotel
                </button>

                <button class="btn btn-outline-primary px-4 py-2" id="transport-tab" data-bs-toggle="pill"
                    data-bs-target="#transportPane" type="button" role="tab">
                    <i class="fa fa-bus me-1"></i> Transportation
                </button>

                <button class="btn btn-outline-primary px-4 py-2" id="food-tab" data-bs-toggle="pill"
                    data-bs-target="#foodPane" type="button" role="tab">
                    <i class="fa fa-utensils me-1"></i> Food
                </button>
            </div>

            <div class="tab-content">
                <!-- ========================= TAB 1: HOTEL ========================= -->
                <div class="tab-pane fade show active" id="hotelPane" role="tabpanel">
                    <div class="card border border-primary-subtle bg-light-subtle mb-0">
                        <div class="card-header bg-primary text-white py-2">
                            <h5 class="card-title mb-0 fs-6 text-white"><i class="fa fa-hotel me-2"></i>Hotel Form</h5>
                        </div>
                        <div class="card-body p-4">
                            <form action="{{ route('account.hgo-requests.hotel.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="row">
                                    <!-- HGO (Selected / Readonly) -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="hotel_user_name" class="form-label fw-semibold">HGO</label>
                                        <input type="text" id="hotel_user_name" class="form-control bg-light"
                                            value="{{ Auth::guard('account')->user()->name }}" readonly>
                                    </div>

                                    <!-- Hotel Name -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="hotel_name" class="form-label fw-semibold">Hotel Name <span class="text-danger">*</span></label>
                                        <input type="text" name="hotel_name" id="hotel_name" class="form-control"
                                            placeholder="Enter Hotel Name" value="{{ old('hotel_name') }}" required>
                                    </div>

                                    <!-- City Dropdown -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="hotel_location" class="form-label fw-semibold">City <span class="text-danger">*</span></label>
                                        <select name="location" id="hotel_location" class="form-select" required>
                                            <option value="">Select City</option>
                                            <option value="Makkah" {{ old('location') == 'Makkah' ? 'selected' : '' }}>Makkah</option>
                                            <option value="Madina" {{ old('location') == 'Madina' ? 'selected' : '' }}>Madina</option>
                                            <option value="Azizia" {{ old('location') == 'Azizia' ? 'selected' : '' }}>Azizia</option>
                                        </select>
                                    </div>

                                    <!-- Tasree Number / Tasni No. -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="tasree_number" class="form-label fw-semibold">Tasree Number / Tasneef Number</label>
                                        <input type="text" name="tasree_number" id="tasree_number" class="form-control"
                                            placeholder="Enter Tasree Number / Tasneef Number" value="{{ old('tasree_number') }}">
                                    </div>

                                    <!-- Level Dropdown -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="level" class="form-label fw-semibold">Level</label>
                                        <select name="level" id="level" class="form-select">
                                            <option value="">Select Level</option>
                                            <option value="1" {{ old('level') == '1' ? 'selected' : '' }}>1</option>
                                            <option value="2" {{ old('level') == '2' ? 'selected' : '' }}>2</option>
                                            <option value="3" {{ old('level') == '3' ? 'selected' : '' }}>3</option>
                                        </select>
                                    </div>

                                    <!-- Hotel Category Dropdown -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="hotel_category" class="form-label fw-semibold">Hotel Category</label>
                                        <select name="hotel_category" id="hotel_category" class="form-select">
                                            <option value="">Select Category</option>
                                            <option value="1 Star" {{ old('hotel_category') == '1 Star' ? 'selected' : '' }}>1 Star</option>
                                            <option value="2 Star" {{ old('hotel_category') == '2 Star' ? 'selected' : '' }}>2 Star</option>
                                            <option value="3 Star" {{ old('hotel_category') == '3 Star' ? 'selected' : '' }}>3 Star</option>
                                            <option value="4 Star" {{ old('hotel_category') == '4 Star' ? 'selected' : '' }}>4 Star</option>
                                            <option value="5 Star" {{ old('hotel_category') == '5 Star' ? 'selected' : '' }}>5 Star</option>
                                        </select>
                                    </div>

                                    <!-- Hotel Owner Name -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="hotel_owner_name" class="form-label fw-semibold">Hotel Owner Name</label>
                                        <input type="text" name="owner_name" id="hotel_owner_name" class="form-control"
                                            placeholder="Enter Owner Name" value="{{ old('owner_name') }}">
                                    </div>

                                    <!-- Hotel Address -->
                                    <div class="col-md-8 col-sm-12 mb-3">
                                        <label for="hotel_address" class="form-label fw-semibold">Hotel Address</label>
                                        <input type="text" name="hotel_address" id="hotel_address" class="form-control"
                                            placeholder="Enter Hotel Address" value="{{ old('hotel_address') }}">
                                    </div>

                                    <!-- Rate With Tax -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="rate_with_tax" class="form-label fw-semibold">Rate With Tax</label>
                                        <input type="number" step="0.01" name="rate_with_tax" id="rate_with_tax" class="form-control"
                                            placeholder="Enter Rate With Tax" value="{{ old('rate_with_tax') }}">
                                    </div>

                                    <!-- Rate Without Tax -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="rate_without_tax" class="form-label fw-semibold">Rate Without Tax</label>
                                        <input type="number" step="0.01" name="rate_without_tax" id="rate_without_tax" class="form-control"
                                            placeholder="Enter Rate Without Tax" value="{{ old('rate_without_tax') }}">
                                    </div>

                                    <!-- No. of Hujjaj -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="no_of_hujjaj" class="form-label fw-semibold">No. of Hujjaj</label>
                                        <input type="number" name="no_of_hujjaj" id="no_of_hujjaj" class="form-control"
                                            placeholder="Enter No. of Hujjaj" min="1" value="{{ old('no_of_hujjaj') }}">
                                    </div>

                                    <!-- No. of Rooms -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="no_of_rooms" class="form-label fw-semibold">No. of Rooms</label>
                                        <input type="number" name="no_of_rooms" id="no_of_rooms" class="form-control"
                                            placeholder="Enter No. of Rooms" min="1" value="{{ old('no_of_rooms') }}">
                                    </div>

                                    <!-- Check-in Date -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="check_in_date" class="form-label fw-semibold">Check-in Date</label>
                                        <input type="date" name="check_in_date" id="check_in_date" class="form-control"
                                            value="{{ old('check_in_date') }}">
                                    </div>

                                    <!-- Check-in Time -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="check_in_time" class="form-label fw-semibold">Check-in Time</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fa fa-clock"></i></span>
                                            <input type="text" name="check_in_time" id="check_in_time" class="form-control timepicker-24"
                                                placeholder="HH:mm (e.g. 14:00)" value="{{ old('check_in_time') }}">
                                        </div>
                                    </div>

                                    <!-- Check-out Date -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="check_out_date" class="form-label fw-semibold">Check-out Date</label>
                                        <input type="date" name="check_out_date" id="check_out_date" class="form-control"
                                            value="{{ old('check_out_date') }}">
                                    </div>

                                    <!-- Check-out Time -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="check_out_time" class="form-label fw-semibold">Check-out Time</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fa fa-clock"></i></span>
                                            <input type="text" name="check_out_time" id="check_out_time" class="form-control timepicker-24"
                                                placeholder="HH:mm (e.g. 12:00)" value="{{ old('check_out_time') }}">
                                        </div>
                                    </div>

                                    <!-- Room Type (Multi-select) -->
                                    <div class="col-md-6 col-sm-12 mb-3">
                                        <label for="room_type" class="form-label fw-semibold">Room Type (Multi-Select)</label>
                                        <select name="room_type[]" id="room_type" class="form-select select2" multiple="multiple" data-placeholder="Select Room Type(s)">
                                            <option value="Single" {{ is_array(old('room_type')) && in_array('Single', old('room_type')) ? 'selected' : '' }}>Single</option>
                                            <option value="Double" {{ is_array(old('room_type')) && in_array('Double', old('room_type')) ? 'selected' : '' }}>Double</option>
                                            <option value="Triple" {{ is_array(old('room_type')) && in_array('Triple', old('room_type')) ? 'selected' : '' }}>Triple</option>
                                            <option value="Quad" {{ is_array(old('room_type')) && in_array('Quad', old('room_type')) ? 'selected' : '' }}>Quad</option>
                                            <option value="Quint" {{ is_array(old('room_type')) && in_array('Quint', old('room_type')) ? 'selected' : '' }}>Quint</option>
                                            <option value="Sharing" {{ is_array(old('room_type')) && in_array('Sharing', old('room_type')) ? 'selected' : '' }}>Sharing</option>
                                        </select>
                                    </div>

                                    <!-- Dynamic Room Type Counts Container -->
                                    <div class="col-12 mb-3" id="room_counts_container" style="display: none;">
                                        <div class="card border border-info-subtle bg-info-subtle p-3 rounded-3 mb-0">
                                            <h6 class="fw-bold text-dark mb-2"><i class="fa fa-bed me-1 text-primary"></i> Specify Quantity / Count for Selected Room Types:</h6>
                                            <div class="row g-2" id="room_counts_inputs">
                                                <!-- Dynamic Inputs inserted via JS -->
                                            </div>
                                        </div>
                                    </div>

                                    <!-- No. of Days -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="no_of_days" class="form-label fw-semibold">No. of Days</label>
                                        <input type="number" name="no_of_days" id="no_of_days" class="form-control"
                                            placeholder="Enter No. of Days" min="1" value="{{ old('no_of_days') }}">
                                    </div>

                                    <!-- Phone # Owner Hotel -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="owner_phone" class="form-label fw-semibold">Phone # Owner Hotel</label>
                                        <input type="text" name="owner_phone" id="owner_phone" class="form-control"
                                            placeholder="Enter Phone Number" value="{{ old('owner_phone') }}">
                                    </div>

                                    <!-- File Attachment -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="hotel_attachment" class="form-label fw-semibold">File Attachment</label>
                                        <input type="file" name="attachment" id="hotel_attachment" class="form-control"
                                            accept=".jpeg,.png,.jpg,.pdf,.doc,.docx,.xlsx,.xls,.csv">
                                    </div>

                                    <!-- Remarks (Textarea) -->
                                    <div class="col-md-4 col-sm-12 mb-3">
                                        <label for="hotel_remarks" class="form-label fw-semibold">Remarks</label>
                                        <textarea name="remarks" id="hotel_remarks" class="form-control" rows="1"
                                            placeholder="Enter Remarks">{{ old('remarks') }}</textarea>
                                    </div>
                                </div>

                                <div class="col-12 mt-3 text-end">
                                    <button class="btn btn-primary px-4 shadow-sm" type="submit">
                                        <i class="fa fa-save me-1"></i> Save Hotel Request
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- ========================= TAB 2: TRANSPORTATION ========================= -->
                <div class="tab-pane fade" id="transportPane" role="tabpanel">
                    <div class="card border border-primary-subtle bg-light-subtle mb-0">
                        <div class="card-header bg-primary text-white py-2">
                            <h5 class="card-title mb-0 fs-6 text-white"><i class="fa fa-bus me-2"></i>Transportation Form</h5>
                        </div>
                        <div class="card-body p-4">
                            <form action="{{ route('account.hgo-requests.transport.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="row">
                                    <!-- HGO (Selected / Readonly) -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="trans_user_name" class="form-label fw-semibold">HGO</label>
                                        <input type="text" id="trans_user_name" class="form-control bg-light"
                                            value="{{ Auth::guard('account')->user()->name }}" readonly>
                                    </div>

                                    <!-- Transport Type -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="transport_type" class="form-label fw-semibold">Transport Type — Bus / Coaster <span class="text-danger">*</span></label>
                                        <input type="text" name="transport_type" id="transport_type" class="form-control"
                                            placeholder="Enter Transport Type (e.g. Bus, Coaster, Car, Van)" value="{{ old('transport_type') }}" required>
                                    </div>

                                    <!-- City Dropdown -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="trans_location" class="form-label fw-semibold">City</label>
                                        <select name="location" id="trans_location" class="form-select">
                                            <option value="">Select City</option>
                                            <option value="Makkah" {{ old('location') == 'Makkah' ? 'selected' : '' }}>Makkah</option>
                                            <option value="Madina" {{ old('location') == 'Madina' ? 'selected' : '' }}>Madina</option>
                                            <option value="Azizia" {{ old('location') == 'Azizia' ? 'selected' : '' }}>Azizia</option>
                                        </select>
                                    </div>

                                    <!-- Company Name -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="trans_company_name" class="form-label fw-semibold">Company Name</label>
                                        <input type="text" name="company_name" id="trans_company_name" class="form-control"
                                            placeholder="Enter Company Name" value="{{ old('company_name') }}">
                                    </div>

                                    <!-- License No. -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="trans_license_no" class="form-label fw-semibold">License No.</label>
                                        <input type="text" name="license_no" id="trans_license_no" class="form-control"
                                            placeholder="Enter License No." value="{{ old('license_no') }}">
                                    </div>

                                    <!-- Owner Name -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="trans_owner_name" class="form-label fw-semibold">Owner Name</label>
                                        <input type="text" name="owner_name" id="trans_owner_name" class="form-control"
                                            placeholder="Enter Owner Name" value="{{ old('owner_name') }}">
                                    </div>

                                    <!-- Rate With Tax -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="trans_rate_with_tax" class="form-label fw-semibold">Rate With Tax</label>
                                        <input type="number" step="0.01" name="rate_with_tax" id="trans_rate_with_tax" class="form-control"
                                            placeholder="Enter Rate With Tax" value="{{ old('rate_with_tax') }}">
                                    </div>

                                    <!-- Rate Without Tax -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="trans_rate_without_tax" class="form-label fw-semibold">Rate Without Tax</label>
                                        <input type="number" step="0.01" name="rate_without_tax" id="trans_rate_without_tax" class="form-control"
                                            placeholder="Enter Rate Without Tax" value="{{ old('rate_without_tax') }}">
                                    </div>

                                    <!-- Route / From – To (Multi-Select) -->
                                    <div class="col-md-6 col-sm-6 mb-3">
                                        <label for="transport_route" class="form-label fw-semibold">Route / From – To (Multi-Select)</label>
                                        <select name="route[]" id="transport_route" class="form-select select2" multiple="multiple" data-placeholder="Select Route(s)">
                                            <option value="MAK-MED-MAK-Mashaer-MAK-JED AIRPORT" {{ (is_array(old('route')) && in_array('MAK-MED-MAK-Mashaer-MAK-JED AIRPORT', old('route'))) ? 'selected' : '' }}>MAK-MED-MAK-Mashaer-MAK-JED AIRPORT</option>
                                            <option value="MAK-Mashaer-MAK-MED-MED AIRPORT" {{ (is_array(old('route')) && in_array('MAK-Mashaer-MAK-MED-MED AIRPORT', old('route'))) ? 'selected' : '' }}>MAK-Mashaer-MAK-MED-MED AIRPORT</option>
                                            <option value="MED-MAK-Mashaer-MAK-JED AIRPORT" {{ (is_array(old('route')) && in_array('MED-MAK-Mashaer-MAK-JED AIRPORT', old('route'))) ? 'selected' : '' }}>MED-MAK-Mashaer-MAK-JED AIRPORT</option>
                                            <option value="MAK-MED-MAK-JED AIRPORT" {{ (is_array(old('route')) && in_array('MAK-MED-MAK-JED AIRPORT', old('route'))) ? 'selected' : '' }}>MAK-MED-MAK-JED AIRPORT</option>
                                            <option value="MED-MAK-JED AIRPORT" {{ (is_array(old('route')) && in_array('MED-MAK-JED AIRPORT', old('route'))) ? 'selected' : '' }}>MED-MAK-JED AIRPORT</option>
                                            <option value="MAK-MED-JED AIRPORT" {{ (is_array(old('route')) && in_array('MAK-MED-JED AIRPORT', old('route'))) ? 'selected' : '' }}>MAK-MED-JED AIRPORT</option>
                                            <option value="MAK-MED-MED AIRPORT" {{ (is_array(old('route')) && in_array('MAK-MED-MED AIRPORT', old('route'))) ? 'selected' : '' }}>MAK-MED-MED AIRPORT</option>
                                            <option value="MAK-Mashaer-MAK-MED-JED AIRPORT" {{ (is_array(old('route')) && in_array('MAK-Mashaer-MAK-MED-JED AIRPORT', old('route'))) ? 'selected' : '' }}>MAK-Mashaer-MAK-MED-JED AIRPORT</option>
                                        </select>
                                    </div>

                                    <!-- Travel Date -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="travel_date" class="form-label fw-semibold">Travel Date</label>
                                        <input type="date" name="travel_date" id="travel_date" class="form-control"
                                            value="{{ old('travel_date') }}">
                                    </div>

                                    <!-- Pickup Location -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="pickup_location" class="form-label fw-semibold">Pickup Location</label>
                                        <input type="text" name="pickup_location" id="pickup_location" class="form-control"
                                            placeholder="Enter Pickup Location" value="{{ old('pickup_location') }}">
                                    </div>

                                    <!-- Drop-off Location -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="dropoff_location" class="form-label fw-semibold">Drop-off Location</label>
                                        <input type="text" name="dropoff_location" id="dropoff_location" class="form-control"
                                            placeholder="Enter Drop-off Location" value="{{ old('dropoff_location') }}">
                                    </div>

                                    <!-- No. of Passengers -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="no_of_passengers" class="form-label fw-semibold">No. of Passengers</label>
                                        <input type="number" name="no_of_passengers" id="no_of_passengers" class="form-control"
                                            placeholder="Enter No. of Passengers" min="1" value="{{ old('no_of_passengers') }}">
                                    </div>

                                    <!-- Phone # Transport Shirka -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="shirka_phone" class="form-label fw-semibold">Phone # Transport Shirka</label>
                                        <input type="text" name="shirka_phone" id="shirka_phone" class="form-control"
                                            placeholder="Enter Phone Number" value="{{ old('shirka_phone') }}">
                                    </div>

                                    <!-- File Attachment -->
                                    <div class="col-md-6 col-sm-6 mb-3">
                                        <label for="trans_attachment" class="form-label fw-semibold">File Attachment</label>
                                        <input type="file" name="attachment" id="trans_attachment" class="form-control"
                                            accept=".jpeg,.png,.jpg,.pdf,.doc,.docx,.xlsx,.xls,.csv">
                                    </div>

                                    <!-- Remarks (Textarea) -->
                                    <div class="col-md-12 col-sm-12 mb-3">
                                        <label for="trans_remarks" class="form-label fw-semibold">Remarks</label>
                                        <textarea name="remarks" id="trans_remarks" class="form-control" rows="2"
                                            placeholder="Enter Remarks">{{ old('remarks') }}</textarea>
                                    </div>
                                </div>

                                <div class="col-12 mt-3 text-end">
                                    <button class="btn btn-primary px-4 shadow-sm" type="submit">
                                        <i class="fa fa-save me-1"></i> Save Transportation Request
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- ========================= TAB 3: FOOD ========================= -->
                <div class="tab-pane fade" id="foodPane" role="tabpanel">
                    <div class="card border border-primary-subtle bg-light-subtle mb-0">
                        <div class="card-header bg-primary text-white py-2">
                            <h5 class="card-title mb-0 fs-6 text-white"><i class="fa fa-utensils me-2"></i>Food Form</h5>
                        </div>
                        <div class="card-body p-4">
                            <form action="{{ route('account.hgo-requests.food.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="row">
                                    <!-- HGO (Selected / Readonly) -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="food_user_name" class="form-label fw-semibold">HGO</label>
                                        <input type="text" id="food_user_name" class="form-control bg-light"
                                            value="{{ Auth::guard('account')->user()->name }}" readonly>
                                    </div>

                                    <!-- Meal Type Dropdown (Multi-Select) -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="meal_type" class="form-label fw-semibold">Meal Type — Breakfast / Lunch / Dinner (Multi-Select) <span class="text-danger">*</span></label>
                                        <select name="meal_type[]" id="meal_type" class="form-select select2" multiple="multiple" data-placeholder="Select Meal Type(s)">
                                            <option value="Breakfast" {{ is_array(old('meal_type')) && in_array('Breakfast', old('meal_type')) ? 'selected' : '' }}>Breakfast</option>
                                            <option value="Lunch" {{ is_array(old('meal_type')) && in_array('Lunch', old('meal_type')) ? 'selected' : '' }}>Lunch</option>
                                            <option value="Dinner" {{ is_array(old('meal_type')) && in_array('Dinner', old('meal_type')) ? 'selected' : '' }}>Dinner</option>
                                            <option value="Full Board (3 Meals)" {{ is_array(old('meal_type')) && in_array('Full Board (3 Meals)', old('meal_type')) ? 'selected' : '' }}>Full Board (3 Meals)</option>
                                            <option value="Double Dish 3 Time" {{ is_array(old('meal_type')) && in_array('Double Dish 3 Time', old('meal_type')) ? 'selected' : '' }}>Double Dish 3 Time</option>
                                            <option value="Half Board" {{ is_array(old('meal_type')) && in_array('Half Board', old('meal_type')) ? 'selected' : '' }}>Half Board</option>
                                        </select>
                                    </div>

                                    <!-- City Dropdown -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="food_location" class="form-label fw-semibold">City</label>
                                        <select name="location" id="food_location" class="form-select">
                                            <option value="">Select City</option>
                                            <option value="Makkah" {{ old('location') == 'Makkah' ? 'selected' : '' }}>Makkah</option>
                                            <option value="Madina" {{ old('location') == 'Madina' ? 'selected' : '' }}>Madina</option>
                                            <option value="Azizia" {{ old('location') == 'Azizia' ? 'selected' : '' }}>Azizia</option>
                                        </select>
                                    </div>

                                    <!-- Company Name -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="food_company_name" class="form-label fw-semibold">Company Name</label>
                                        <input type="text" name="company_name" id="food_company_name" class="form-control"
                                            placeholder="Enter Company Name" value="{{ old('company_name') }}">
                                    </div>

                                    <!-- License No. -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="food_license_no" class="form-label fw-semibold">License No.</label>
                                        <input type="text" name="license_no" id="food_license_no" class="form-control"
                                            placeholder="Enter License No." value="{{ old('license_no') }}">
                                    </div>

                                    <!-- Hotel Name -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="food_hotel_name" class="form-label fw-semibold">Hotel Name</label>
                                        <input type="text" name="hotel_name" id="food_hotel_name" class="form-control"
                                            placeholder="Enter Hotel Name" value="{{ old('hotel_name') }}">
                                    </div>

                                    <!-- Rate With Tax -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="food_rate_with_tax" class="form-label fw-semibold">Rate With Tax</label>
                                        <input type="number" step="0.01" name="rate_with_tax" id="food_rate_with_tax" class="form-control"
                                            placeholder="Enter Rate With Tax" value="{{ old('rate_with_tax') }}">
                                    </div>

                                    <!-- Rate Without Tax -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="food_rate_without_tax" class="form-label fw-semibold">Rate Without Tax</label>
                                        <input type="number" step="0.01" name="rate_without_tax" id="food_rate_without_tax" class="form-control"
                                            placeholder="Enter Rate Without Tax" value="{{ old('rate_without_tax') }}">
                                    </div>

                                    <!-- Start Date -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="food_start_date" class="form-label fw-semibold">Start Date</label>
                                        <input type="date" name="start_date" id="food_start_date" class="form-control"
                                            value="{{ old('start_date') }}">
                                    </div>

                                    <!-- End Date -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="food_end_date" class="form-label fw-semibold">End Date</label>
                                        <input type="date" name="end_date" id="food_end_date" class="form-control"
                                            value="{{ old('end_date') }}">
                                    </div>

                                    <!-- No. of Persons -->
                                    <div class="col-md-3 col-sm-6 mb-3">
                                        <label for="no_of_persons" class="form-label fw-semibold">No. of Persons</label>
                                        <input type="number" name="no_of_persons" id="no_of_persons" class="form-control"
                                            placeholder="Enter No. of Persons" min="1" value="{{ old('no_of_persons') }}">
                                    </div>

                                    <!-- Phone # Kitchen Owner -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="kitchen_owner_phone" class="form-label fw-semibold">Phone # Kitchen Owner</label>
                                        <input type="text" name="kitchen_owner_phone" id="kitchen_owner_phone" class="form-control"
                                            placeholder="Enter Phone Number" value="{{ old('kitchen_owner_phone') }}">
                                    </div>

                                    <!-- File Attachment -->
                                    <div class="col-md-4 col-sm-6 mb-3">
                                        <label for="food_attachment" class="form-label fw-semibold">File Attachment</label>
                                        <input type="file" name="attachment" id="food_attachment" class="form-control"
                                            accept=".jpeg,.png,.jpg,.pdf,.doc,.docx,.xlsx,.xls,.csv">
                                    </div>

                                    <!-- Remarks (Textarea) -->
                                    <div class="col-md-4 col-sm-12 mb-3">
                                        <label for="food_remarks" class="form-label fw-semibold">Remarks</label>
                                        <textarea name="remarks" id="food_remarks" class="form-control" rows="1"
                                            placeholder="Enter Remarks">{{ old('remarks') }}</textarea>
                                    </div>

                                    <!-- Menu / Meal Details (Textarea) -->
                                    <div class="col-md-12 col-sm-12 mb-3">
                                        <label for="menu_details" class="form-label fw-semibold">Menu / Meal Details</label>
                                        <textarea name="menu_details" id="menu_details" class="form-control" rows="2"
                                            placeholder="Enter Menu / Meal Details">{{ old('menu_details') }}</textarea>
                                    </div>
                                </div>

                                <div class="col-12 mt-3 text-end">
                                    <button class="btn btn-primary px-4 shadow-sm" type="submit">
                                        <i class="fa fa-save me-1"></i> Save Food Request
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Flatpickr CSS & JS for Strict 24-Hour Timepicker -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <script>
        $(document).ready(function() {
            // Initialize 24-hour Flatpickr Timepicker (strictly 24-hours, NO AM/PM)
            flatpickr(".timepicker-24", {
                enableTime: true,
                noCalendar: true,
                dateFormat: "H:i",
                time_24hr: true,
                minuteIncrement: 5,
                allowInput: true
            });

            // Initialize Select2 for multi-select
            if ($.fn.select2) {
                $('#room_type').select2({
                    placeholder: "Select Room Type(s)",
                    allowClear: true,
                    width: '100%'
                });
                $('#transport_route').select2({
                    placeholder: "Select Route(s)",
                    allowClear: true,
                    width: '100%'
                });
                $('#meal_type').select2({
                    placeholder: "Select Meal Type(s)",
                    allowClear: true,
                    width: '100%'
                });
            }

            // Handle Dynamic Room Type Count Inputs
            function updateRoomCounts() {
                var selectedTypes = $('#room_type').val() || [];
                var container = $('#room_counts_container');
                var inputsDiv = $('#room_counts_inputs');

                if (selectedTypes.length === 0) {
                    container.slideUp();
                    inputsDiv.empty();
                    return;
                }

                // Preserve existing entered values
                var existingValues = {};
                $('.room-count-input').each(function() {
                    var type = $(this).data('type');
                    existingValues[type] = $(this).val();
                });

                inputsDiv.empty();

                selectedTypes.forEach(function(type) {
                    var currentVal = existingValues[type] || '1';
                    var col = $(`
                        <div class="col-md-3 col-sm-6 mb-2">
                            <label class="form-label mb-1 fs-7 fw-semibold text-dark">
                                <span class="badge bg-primary me-1">${type}</span> Quantity / Count <span class="text-danger">*</span>
                            </label>
                            <input type="number" 
                                   name="room_type_counts[${type}]" 
                                   class="form-control form-control-sm room-count-input" 
                                   data-type="${type}" 
                                   value="${currentVal}" 
                                   min="1" 
                                   placeholder="Count for ${type}" 
                                   required>
                        </div>
                    `);
                    inputsDiv.append(col);
                });

                container.slideDown();
                recalcTotalRooms();
            }

            function recalcTotalRooms() {
                var total = 0;
                $('.room-count-input').each(function() {
                    var val = parseInt($(this).val()) || 0;
                    total += val;
                });
                if (total > 0) {
                    $('#no_of_rooms').val(total);
                }
            }

            $('#room_type').on('change', function() {
                updateRoomCounts();
            });

            $(document).on('input change', '.room-count-input', function() {
                recalcTotalRooms();
            });

            // If old inputs exist on load
            if ($('#room_type').val() && $('#room_type').val().length > 0) {
                updateRoomCounts();
            }

            // Sync Check-in Date with Check-out Date
            $('#check_in_date').on('change', function() {
                var checkInVal = $(this).val();
                if (checkInVal) {
                    $('#check_out_date').val(checkInVal);
                    $('#check_out_date').attr('min', checkInVal);
                }
            });

            // Sync Food Start Date with End Date
            $('#food_start_date').on('change', function() {
                var startVal = $(this).val();
                if (startVal) {
                    $('#food_end_date').val(startVal);
                    $('#food_end_date').attr('min', startVal);
                }
            });
        });
    </script>
@endsection
