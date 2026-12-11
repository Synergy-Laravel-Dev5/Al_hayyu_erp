@extends('account.layout.master')
@section('main_section')
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif


    <div class="col-lg-12 col-md-12">
        <div class="card">
            <div class="card-header border-bottom-0">
                <h3 class="card-title">Update HGO Documents </h3>
            </div>
            <div class="card-body pb-2">
                <div class="nav nav-pills mb-3 gap-2" id="documentTabs" role="tablist">

                    <button class="btn btn-outline-primary active" id="doc1-tab" data-bs-toggle="pill"
                        data-bs-target="#doc1" type="button" role="tab">
                        Accommodation
                    </button>

                    <button class="btn btn-outline-primary" id="doc2-tab" data-bs-toggle="pill" data-bs-target="#doc2"
                        type="button" role="tab">
                        Transportation
                    </button>

                    <button class="btn btn-outline-primary" id="doc3-tab" data-bs-toggle="pill" data-bs-target="#doc3"
                        type="button" role="tab">
                        Food
                    </button>

                    <button class="btn btn-outline-primary" id="doc5-tab" data-bs-toggle="pill" data-bs-target="#doc5"
                        type="button" role="tab">
                        Roza Permit
                    </button>

                    <button class="btn btn-outline-primary" id="doc6-tab" data-bs-toggle="pill" data-bs-target="#doc6"
                        type="button" role="tab">
                        Zamzam
                    </button>

                    <button class="btn btn-outline-primary" id="doc7-tab" data-bs-toggle="pill" data-bs-target="#doc7"
                        type="button" role="tab">
                        Qurbani
                    </button>

                    <button class="btn btn-outline-primary" id="doc8-tab" data-bs-toggle="pill" data-bs-target="#doc8"
                        type="button" role="tab">
                        Zone Camp
                    </button>

                    <button class="btn btn-outline-primary" id="doc4-tab" data-bs-toggle="pill" data-bs-target="#doc4"
                        type="button" role="tab">
                        Other Documents
                    </button>

                </div>
                <form action="{{ route('account.hgo_document.update', [$user_id ?? ($accommodation->user_id ?? 0), $hajj_season_id ?? ($accommodation->hajj_season_id ?? ($accommodation->hajj_year ?? 0))]) }}"
                    method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="tab-content">

                        {{-- Accommodation Tab --}}
                        <div class="tab-pane fade show active" id="doc1" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">
                                    {{ isset($accommodation) ? 'Edit Accommodation' : 'Create Accommodation' }}</h3>

                                <div class="row">

                                    {{-- HGO Select --}}
                                    <div class="col-6 mb-3">
                                        <label for="user_id" class="form-label">HGO</label>
                                        <select name="user_id" class="form-select" id="user_id">
                                            <option value="">Select HGO</option>
                                            @if (Auth::guard('account')->user()->role_id == 2)
                                                <option value="{{ Auth::guard('account')->user()->id }}"
                                                    {{ isset($accommodation) && $accommodation->user_id == Auth::guard('account')->user()->id ? 'selected' : '' }}>
                                                    {{ Auth::guard('account')->user()->name }}
                                                </option>
                                            @else
                                                @foreach ($agents as $agent)
                                                    <option value="{{ $agent->id }}"
                                                        {{ isset($accommodation) && $accommodation->user_id == $agent->id ? 'selected' : '' }}>
                                                        {{ $agent->name }}
                                                    </option>
                                                @endforeach
                                            @endif
                                        </select>
                                        @error('user_id')
                                            <span class="text-danger">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    {{-- Hajj Season --}}
                                    <div class="col-md-6 mb-3">
                                        <label for="hajj_season_id" class="form-label">Hajj Season</label>
                                        <select name="hajj_season_id" class="form-select" id="hajj_season_id">
                                            <option value="">Select Hajj Season</option>
                                            @foreach ($seasons as $season)
                                                <option value="{{ $season->id }}"
                                                    {{ (old('hajj_season_id', $selectedSeasonId) == $season->id) ? 'selected' : '' }}>
                                                    {{ $season->name }} ({{ $season->year }})
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('hajj_season_id')
                                            <span class="text-danger">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    @php
                                        $files = [
                                            'azizia_agreement' => 'Azizia Hotel Agreement',
                                            'azizia_voucher' => 'Azizia Hotel Voucher',
                                            'makkah_agreement' => 'Makkah Hotel Agreement',
                                            'makkah_voucher' => 'Makkah Hotel Voucher',
                                            'madina_agreement' => 'Madina Hotel Agreement',
                                            'madina_voucher' => 'Madina Hotel Voucher',
                                        ];
                                    @endphp

                                    @foreach ($files as $key => $label)
                                        @php
                                            $hasOldFile = isset($accommodation->$key) && $accommodation->$key != '';
                                            // Dark green border if old file exists
                                            $inputStyle = $hasOldFile ? 'border: 2px solid #006400;background-color: #0064003b;' : '';
                                        @endphp
                                        <div class="col-6 mb-3">
                                            <label class="form-label">{{ $label }}</label>
                                            <input type="file" name="accommodation[{{ $key }}]"
                                                class="form-control file-input" style="{{ $inputStyle }}">
                                            <div class="file-preview mt-2"></div>

                                            @if ($hasOldFile)
                                                @php
                                                    $filePath = asset(
                                                        'assets/accommodation_document/' . $accommodation->$key,
                                                    );
                                                    $extension = pathinfo($accommodation->$key, PATHINFO_EXTENSION);
                                                @endphp
                                                <div class="file-preview mt-2">
                                                    @if (in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif']))
                                                        <img src="{{ $filePath }}" alt="{{ $label }}"
                                                            class="img-fluid mt-1" style="max-height:80px;">
                                                    @else
                                                        <a href="{{ $filePath }}"
                                                            target="_blank">{{ basename($accommodation->$key) }}</a>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach


                                </div>

                                {{-- Submit Button --}}
                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary" type="submit">
                                        {{ isset($accommodation) ? 'Update' : 'Save' }}
                                    </button>
                                </div>

                            </div>
                        </div>
                        {{-- End Accommodation Tab --}}

                        {{-- Transportation --}}
                        <div class="tab-pane fade" id="doc2" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">Edit Transportation</h3>
                                <div class="row">
                                    @php
                                        $transFiles = [
                                            'makkah_madina_makkah_agreement' => 'Makkah To Madina & Madina To Makkah Agreement',
                                            'makkah_madina_makkah_voucher' => 'Makkah To Madina & Madina To Makkah Voucher',
                                            'madina_makkah_madina_agreement' => 'Madina To Makkah & Makkah To Madina Agreement',
                                            'madina_makkah_madina_voucher' => 'Madina To Makkah & Makkah To Madina Voucher',
                                            'jeddah_agreement' => 'Jeddah Airport to Makkah Hotel Agreement',
                                            'jeddah_voucher' => 'Jeddah Airport to Makkah Hotel Voucher',
                                            'makkah_agreement' => 'Makkah to Madina Agreement',
                                            'makkah_voucher' => 'Makkah to Madina Voucher',
                                            'madina_agreement' => 'Madina to Makkah Agreement',
                                            'madina_voucher' => 'Madina to Makkah Voucher',
                                            'madina_airport_agreement' => 'Madina Airport to Madina Hotel Agreement',
                                            'madina_airport_voucher' => 'Madina Airport to Madina Hotel Voucher',
                                            'makkah_hotel_agreement' => 'Makkah Hotel to Jeddah Airport Agreement',
                                            'makkah_hotel_voucher' => 'Makkah Hotel to Jeddah Airport Voucher',
                                            'madina_hotel_agreement' => 'Madina Hotel to Jeddah Airport Agreement',
                                            'madina_hotel_voucher' => 'Madina Hotel to Jeddah Airport Voucher',
                                            'mashaer_agreement' => 'Mashaer Transport Agreement',
                                            'mashaer_voucher' => 'Mashaer Transport Voucher',
                                        ];
                                    @endphp

                                    @foreach ($transFiles as $key => $label)
                                        @php
                                            $hasOldFile = isset($transportation->$key) && $transportation->$key != '';
                                            $inputStyle = $hasOldFile ? 'border: 2px solid #006400;background-color: #0064003b;' : '';
                                        @endphp

                                        <div class="col-6 mb-3">
                                            <label class="form-label">{{ $label }}</label>
                                            <input type="file" name="transportation[{{ $key }}]"
                                                class="form-control file-input" style="{{ $inputStyle }}">
                                                <div class="file-preview mt-2"></div>

                                            @if ($hasOldFile)
                                                @php
                                                    $filePath = asset(
                                                        'assets/transportation_document/' .
                                                            $transportation->$key,
                                                    );
                                                    $extension = pathinfo($transportation->$key, PATHINFO_EXTENSION);
                                                @endphp
                                                <div class="file-preview mt-2">
                                                    @if (in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif']))
                                                        <img src="{{ $filePath }}" alt="{{ $label }}"
                                                            class="img-fluid mt-1" style="max-height:80px;">
                                                    @else
                                                        <a href="{{ $filePath }}"
                                                            target="_blank">{{ basename($transportation->$key) }}</a>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary" type="submit">Save</button>
                                </div>
                            </div>
                        </div>
                        {{-- Transportation --}}

                        {{-- Food --}}
                        <div class="tab-pane fade" id="doc3" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">{{ isset($food) ? 'Edit Food' : 'Create Food' }}</h3>
                                <div class="row">
                                    @php
                                        $foodFiles = [
                                            'azizia_agreement' => 'Azizia Food Agreement',
                                            'azizia_voucher' => 'Azizia Food Voucher',
                                            'makkah_agreement' => 'Makkah Food Agreement',
                                            'makkah_voucher' => 'Makkah Food Voucher',
                                            'madina_agreement' => 'Madina Food Agreement',
                                            'madina_voucher' => 'Madina Food Voucher',
                                        ];
                                    @endphp

                                    @foreach ($foodFiles as $key => $label)
                                        @php
                                            $hasOldFile = isset($food->$key) && $food->$key != '';
                                            $inputStyle = $hasOldFile ? 'border: 2px solid #006400;background-color: #0064003b;' : '';
                                        @endphp

                                        <div class="col-6 mb-3">
                                            <label class="form-label">{{ $label }}</label>
                                            <input type="file" name="food[{{ $key }}]"
                                                class="form-control file-input" style="{{ $inputStyle }}">
                                                <div class="file-preview mt-2"></div>

                                            @if ($hasOldFile)
                                                @php
                                                    $filePath = asset('assets/food_document/' . $food->$key);
                                                    $extension = pathinfo($food->$key, PATHINFO_EXTENSION);
                                                @endphp
                                                <div class="file-preview mt-2">
                                                    @if (in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif']))
                                                        <img src="{{ $filePath }}" alt="{{ $label }}"
                                                            class="img-fluid mt-1" style="max-height:80px;">
                                                    @else
                                                        <a href="{{ $filePath }}"
                                                            target="_blank">{{ basename($food->$key) }}</a>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary"
                                        type="submit">{{ isset($food) ? 'Update' : 'Save' }}</button>
                                </div>
                            </div>
                        </div>
                        {{-- Food --}}

                        {{-- Roza Permit --}}
                        <div class="tab-pane fade" id="doc5" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">
                                    {{ isset($other) ? 'Edit Roza Permit' : 'Create Roza Permit' }}</h3>
                                <div class="row">
                                    @php
                                        $rozaFiles = [
                                            'roza_permit_agreement' => 'Roza Permit (Riaz-ul-Jannah) Agreement',
                                            'roza_permit_voucher' => 'Roza Permit (Riaz-ul-Jannah) Voucher',
                                        ];
                                    @endphp

                                    @foreach ($rozaFiles as $key => $label)
                                        @php
                                            $hasOldFile = isset($other->$key) && $other->$key != '';
                                            $inputStyle = $hasOldFile ? 'border: 2px solid #006400;background-color: #0064003b;' : '';
                                        @endphp

                                        <div class="col-6 mb-3">
                                            <label class="form-label">{{ $label }}</label>
                                            <input type="file" name="other[{{ $key }}]"
                                                class="form-control file-input" style="{{ $inputStyle }}">
                                                <div class="file-preview mt-2"></div>

                                            @if ($hasOldFile)
                                                @php
                                                    $filePath = asset('assets/other_documents/' . $other->$key);
                                                    $extension = pathinfo($other->$key, PATHINFO_EXTENSION);
                                                @endphp
                                                <div class="file-preview mt-2">
                                                    @if (in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif']))
                                                        <img src="{{ $filePath }}" alt="{{ $label }}"
                                                            class="img-fluid mt-1" style="max-height:80px;">
                                                    @else
                                                        <a href="{{ $filePath }}"
                                                            target="_blank">{{ basename($other->$key) }}</a>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary"
                                        type="submit">{{ isset($other) ? 'Update' : 'Save' }}</button>
                                </div>
                            </div>
                        </div>
                        {{-- Roza Permit --}}

                        {{-- Zamzam --}}
                        <div class="tab-pane fade" id="doc6" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">{{ isset($other) ? 'Edit Zamzam' : 'Create Zamzam' }}</h3>
                                <div class="row">
                                    @php
                                        $zamzamFiles = [
                                            'zamzam_agreement' => 'Zamzam Agreement',
                                            'zamzam_voucher' => 'Zamzam Voucher',
                                        ];
                                    @endphp

                                    @foreach ($zamzamFiles as $key => $label)
                                        @php
                                            $hasOldFile = isset($other->$key) && $other->$key != '';
                                            $inputStyle = $hasOldFile ? 'border: 2px solid #006400;background-color: #0064003b;' : '';
                                        @endphp

                                        <div class="col-6 mb-3">
                                            <label class="form-label">{{ $label }}</label>
                                            <input type="file" name="other[{{ $key }}]"
                                                class="form-control file-input" style="{{ $inputStyle }}">
                                                <div class="file-preview mt-2"></div>

                                            @if ($hasOldFile)
                                                @php
                                                    $filePath = asset('assets/other_documents/' . $other->$key);
                                                    $extension = pathinfo($other->$key, PATHINFO_EXTENSION);
                                                @endphp
                                                <div class="file-preview mt-2">
                                                    @if (in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif']))
                                                        <img src="{{ $filePath }}" alt="{{ $label }}"
                                                            class="img-fluid mt-1" style="max-height:80px;">
                                                    @else
                                                        <a href="{{ $filePath }}"
                                                            target="_blank">{{ basename($other->$key) }}</a>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary"
                                        type="submit">{{ isset($other) ? 'Update' : 'Save' }}</button>
                                </div>
                            </div>
                        </div>
                        {{-- Zamzam --}}

                        {{-- Qurbani --}}
                        <div class="tab-pane fade" id="doc7" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">{{ isset($other) ? 'Edit Qurbani' : 'Create Qurbani' }}</h3>
                                <div class="row">
                                    @php
                                        $qurbaniFiles = [
                                            'qurbani_agreement' => 'Qurbani Agreement',
                                            'qurbani_voucher' => 'Qurbani Voucher',
                                        ];
                                    @endphp

                                    @foreach ($qurbaniFiles as $key => $label)
                                        @php
                                            $hasOldFile = isset($other->$key) && $other->$key != '';
                                            $inputStyle = $hasOldFile ? 'border: 2px solid #006400;background-color: #0064003b;' : '';
                                        @endphp

                                        <div class="col-6 mb-3">
                                            <label class="form-label">{{ $label }}</label>
                                            <input type="file" name="other[{{ $key }}]"
                                                class="form-control file-input" style="{{ $inputStyle }}">
                                                <div class="file-preview mt-2"></div>

                                            @if ($hasOldFile)
                                                @php
                                                    $filePath = asset('assets/other_documents/' . $other->$key);
                                                    $extension = pathinfo($other->$key, PATHINFO_EXTENSION);
                                                @endphp
                                                <div class="file-preview mt-2">
                                                    @if (in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif']))
                                                        <img src="{{ $filePath }}" alt="{{ $label }}"
                                                            class="img-fluid mt-1" style="max-height:80px;">
                                                    @else
                                                        <a href="{{ $filePath }}"
                                                            target="_blank">{{ basename($other->$key) }}</a>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary"
                                        type="submit">{{ isset($other) ? 'Update' : 'Save' }}</button>
                                </div>
                            </div>
                        </div>
                        {{-- Qurbani --}}

                        {{-- Zone Camp --}}
                        <div class="tab-pane fade" id="doc8" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">{{ isset($zone) ? 'Edit Zone Camp' : 'Create Zone Camp' }}
                                </h3>
                                <div class="row">
                                    @php
                                        $zoneCampFiles = [
                                            'zone_camp_agreement_1' => 'Zone Camp Agreement 1',
                                            'zone_camp_voucher_1' => 'Zone Camp  Voucher 1',
                                            'zone_camp_agreement_2' => 'Zone Camp Agreement 2',
                                            'zone_camp_voucher_2' => 'Zone Camp  Voucher 2',
                                            'zone_camp_agreement_3' => 'Zone Camp Agreement 3',
                                            'zone_camp_voucher_3' => 'Zone Camp  Voucher 3',
                                            'zone_camp_agreement_4' => 'Zone Camp Agreement 4',
                                            'zone_camp_voucher_4' => 'Zone Camp  Voucher 4',
                                            'zone_camp_agreement_5' => 'Zone Camp Agreement 5',
                                            'zone_camp_voucher_5' => 'Zone Camp  Voucher 5',
                                        ];
                                    @endphp

                                    @foreach ($zoneCampFiles as $key => $label)
                                        @php
                                            $hasOldFile = isset($zone->$key) && $zone->$key != '';
                                            $inputStyle = $hasOldFile ? 'border: 2px solid #006400;background-color: #0064003b;' : '';
                                        @endphp

                                        <div class="col-6 mb-3">
                                            <label class="form-label">{{ $label }}</label>
                                            <input type="file" name="zone[{{ $key }}]"
                                                class="form-control file-input" style="{{ $inputStyle }}">
                                                <div class="file-preview mt-2"></div>

                                            @if ($hasOldFile)
                                                @php
                                                    $filePath = asset('assets/zone_documents/' . $zone->$key);
                                                    $extension = pathinfo($zone->$key, PATHINFO_EXTENSION);
                                                @endphp
                                                <div class="file-preview mt-2">
                                                    @if (in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif']))
                                                        <img src="{{ $filePath }}" alt="{{ $label }}"
                                                            class="img-fluid mt-1" style="max-height:80px;">
                                                    @else
                                                        <a href="{{ $filePath }}"
                                                            target="_blank">{{ basename($zone->$key) }}</a>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary"
                                        type="submit">{{ isset($other) ? 'Update' : 'Save' }}</button>
                                </div>
                            </div>
                        </div>
                        {{-- Zone Camp --}}

                        {{-- Other Documents --}}
                        <div class="tab-pane fade" id="doc4" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">
                                    {{ isset($other) ? 'Edit Other Documents' : 'Create Other Documents' }}</h3>
                                <div class="row">

                                    @php
                                        $otherFiles = [
                                            'spc_charges_agreement' => 'SPC Charges Agreement',
                                            'spc_charges_voucher' => 'SPC Charges Voucher',
                                            'rawdah_permits_agreement' => 'Maktab Agreement',
                                            'rawdah_permits_voucher' => 'Maktab Voucher',
                                            'visa_fee_agreement' => 'Visa Fee Agreement',
                                            'visa_fee_voucher' => 'Visa Fee Voucher',
                                            'ziarat_agreement' => 'Ziarat Agreement',
                                            'ziarat_voucher' => 'Ziarat Voucher',
                                            'others_custom_agreement' => 'Others (Custom) Agreement',
                                            'others_custom_voucher' => 'Others (Custom) Voucher',
                                        ];
                                    @endphp

                                    @foreach ($otherFiles as $key => $label)
                                        @php
                                            $hasOldFile = isset($other->$key) && $other->$key != '';
                                            $inputStyle = $hasOldFile ? 'border: 2px solid #006400;background-color: #0064003b;' : '';
                                        @endphp

                                        <div class="col-6 mb-3">
                                            <label class="form-label">{{ $label }}</label>
                                            <input type="file" name="other[{{ $key }}]"
                                                class="form-control file-input" style="{{ $inputStyle }}">
                                                <div class="file-preview mt-2"></div>

                                            @if ($hasOldFile)
                                                @php
                                                    $filePath = asset('assets/other_documents/' . $other->$key);
                                                    $extension = pathinfo($other->$key, PATHINFO_EXTENSION);
                                                @endphp
                                                <div class="file-preview mt-2">
                                                    @if (in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif']))
                                                        <img src="{{ $filePath }}" alt="{{ $label }}"
                                                            class="img-fluid mt-1" style="max-height:80px;">
                                                    @else
                                                        <a href="{{ $filePath }}"
                                                            target="_blank">{{ basename($other->$key) }}</a>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach

                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary"
                                        type="submit">{{ isset($other) ? 'Update All Documents' : 'Save All Documents' }}</button>
                                </div>
                            </div>
                        </div>
                        {{-- Other Documents --}}


                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('change', function(e) {

            if (!e.target.classList.contains('file-input')) return;

            let input = e.target;
            let preview = input.nextElementSibling;

            preview.innerHTML = "";

            if (!input.files || !input.files[0]) return;

            let file = input.files[0];
            let fileType = file.type;

            // PDF preview
            if (fileType === "application/pdf") {
                let url = URL.createObjectURL(file);
                preview.innerHTML = `
            <iframe src="${url}" width="100%" height="100" style="border:1px solid #ccc;"></iframe>
        `;
            }
            // Image preview
            else if (fileType.startsWith("image/")) {
                let reader = new FileReader();
                reader.onload = function() {
                    preview.innerHTML =
                        `<img src="${reader.result}" style="max-width:100px;height:70px;border:1px solid #ccc;">`;
                };
                reader.readAsDataURL(file);
            }
            // Other files
            else {
                preview.innerHTML = `<span class="text-muted">${file.name}</span>`;
            }

        });
    </script>

@endsection
