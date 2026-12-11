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
                <h3 class="card-title">Create HGO Documents </h3>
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
                <form action="{{ route('account.accommodation_document.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="tab-content">

                        {{-- Accommodation --}}
                        <div class="tab-pane fade show active" id="doc1" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">Create Accommodation</h3>

                                <div class="row">

                                    <div class="col-6 mb-3">
                                        <label for="user_id" class="form-label">HGO</label>
                                        <select name="user_id" class="form-select" id="user_id">
                                            <option value="">Select HGO</option>
                                            @if (Auth::guard('account')->user()->role_id == 2)
                                                <option value="{{ Auth::guard('account')->user()->id }}">{{ Auth::guard('account')->user()->name }}</option>
                                            @else
                                                @foreach ($agents as $agent)
                                                    <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                        @error('user_id')
                                            <span class="text-danger">{{ $message }}</span>
                                        @enderror
                                    </div>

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

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Azizia Hotel Agreement</label>
                                        <input type="file" name="accommodation[azizia_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Azizia Hotel Voucher</label>
                                        <input type="file" name="accommodation[azizia_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Makkah Hotel Agreement</label>
                                        <input type="file" name="accommodation[makkah_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Makkah Hotel Voucher</label>
                                        <input type="file" name="accommodation[makkah_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Madina Hotel Agreement</label>
                                        <input type="file" name="accommodation[madina_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Madina Hotel Voucher</label>
                                        <input type="file" name="accommodation[madina_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>


                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary" type="submit">Save</button>
                                </div>
                                {{-- </form> --}}
                            </div>
                        </div>
                        {{-- Accommodation --}}

                        {{-- Transportation --}}
                        <div class="tab-pane fade" id="doc2" role="tabpanel">

                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">Create Transportation</h3>
                                {{-- <form action="{{ route('transportationdocument.store') }}" method="POST" enctype="multipart/form-data" class="row">
                                @csrf --}}

                                <div class="row">

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Makkah To Madina & Madina To Makkah
                                            Agreement</label>
                                        <input type="file" name="transportation[makkah_madina_makkah_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Makkah To Madina & Madina To Makkah
                                            Voucher</label>
                                        <input type="file" name="transportation[makkah_madina_makkah_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Madina To Makkah & Makkah To Madina
                                            Agreement</label>
                                        <input type="file" name="transportation[madina_makkah_madina_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Madina To Makkah & Makkah To Madina
                                            Voucher</label>
                                        <input type="file" name="transportation[madina_makkah_madina_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Jeddah Airport to Makkah Hotel
                                            Agreement</label>
                                        <input type="file" name="transportation[jeddah_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Jeddah Airport to Makkah Hotel
                                            Voucher</label>
                                        <input type="file" name="transportation[jeddah_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Makkah to Madina Agreement</label>
                                        <input type="file" name="transportation[makkah_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Makkah to Madina Voucher</label>
                                        <input type="file" name="transportation[makkah_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Madina to Makkah Agreement</label>
                                        <input type="file" name="transportation[madina_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Madina to Makkah Voucher</label>
                                        <input type="file" name="transportation[madina_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Madina Airport to Madina Hotel
                                            Agreement</label>
                                        <input type="file" name="transportation[madina_airport_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Madina Airport to Madina Hotel
                                            Voucher</label>
                                        <input type="file" name="transportation[madina_airport_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Makkah Hotel to Jeddah Airport
                                            Agreement</label>
                                        <input type="file" name="transportation[makkah_hotel_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Makkah Hotel to Jeddah Airport
                                            Voucher</label>
                                        <input type="file" name="transportation[makkah_hotel_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Madina Hotel to Jeddah Airport
                                            Agreement</label>
                                        <input type="file" name="transportation[madina_hotel_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Madina Hotel to Jeddah Airport
                                            Voucher</label>
                                        <input type="file" name="transportation[madina_hotel_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Mashaer Transport Agreement</label>
                                        <input type="file" name="transportation[mashaer_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Mashaer Transport Voucher</label>
                                        <input type="file" name="transportation[mashaer_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>


                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary" type="submit">Save</button>
                                </div>
                                {{-- </form> --}}
                            </div>
                        </div>
                        {{-- Transportation --}}

                        {{-- Food --}}
                        <div class="tab-pane fade" id="doc3" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">Create Food</h3>
                                <div class="row">

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Azizia Food Agreement</label>
                                        <input type="file" name="food[azizia_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Azizia Food Voucher</label>
                                        <input type="file" name="food[azizia_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Makkah Food Agreement</label>
                                        <input type="file" name="food[makkah_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Makkah Food Voucher</label>
                                        <input type="file" name="food[makkah_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Madina Food Agreement</label>
                                        <input type="file" name="food[madina_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Madina Food Voucher</label>
                                        <input type="file" name="food[madina_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>


                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary" type="submit">Save</button>
                                </div>
                                {{-- </form> --}}
                            </div>
                        </div>
                        {{-- Food --}}

                        {{-- Roza Permit --}}
                        <div class="tab-pane fade" id="doc5" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">Create Roza Permit</h3>
                                <div class="row">
                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Roza Permit (Riaz-ul-Jannah)
                                            Agreement</label>
                                        <input type="file" name="other[roza_permit_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Roza Permit (Riaz-ul-Jannah)
                                            Voucher</label>
                                        <input type="file" name="other[roza_permit_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary" type="submit">Save</button>
                                </div>
                            </div>
                        </div>
                        {{-- Roza Permit --}}


                         {{-- Zamzam --}}
                        <div class="tab-pane fade" id="doc6" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">Create Zamzam</h3>
                                <div class="row">
                                    
                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Zamzam Agreement</label>
                                        <input type="file" name="other[zamzam_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Zamzam Voucher</label>
                                        <input type="file" name="other[zamzam_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>


                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary" type="submit">Save</button>
                                </div>
                            </div>
                        </div>
                        {{-- Zamzam --}}



                         {{-- Qurbani --}}
                        <div class="tab-pane fade" id="doc7" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">Create Qurbani</h3>
                                <div class="row">
                                     <div class="col-6 mb-3">
                                        <label for="" class="form-label">Qurbani Agreement</label>
                                        <input type="file" name="other[qurbani_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Qurbani Voucher</label>
                                        <input type="file" name="other[qurbani_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>



                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary" type="submit">Save</button>
                                </div>
                            </div>
                        </div>
                        {{-- Qurbani --}}


                        {{-- Zone Camp --}}
                        <div class="tab-pane fade" id="doc8" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">Create Zone Camp</h3>
                                <div class="row">
                                     <div class="col-6 mb-3">
                                        <label for="" class="form-label">Zone Agreement 1</label>
                                        <input type="file" name="zone[zone_camp_agreement_1]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Zone Voucher 1</label>
                                        <input type="file" name="zone[zone_camp_voucher_1]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Zone Agreement 2</label>
                                        <input type="file" name="zone[zone_camp_agreement_2]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Zone Voucher 2</label>
                                        <input type="file" name="zone[zone_camp_voucher_2]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Zone Agreement 3</label>
                                        <input type="file" name="zone[zone_camp_agreement_3]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Zone Voucher 3</label>
                                        <input type="file" name="zone[zone_camp_voucher_3]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Zone Agreement 4</label>
                                        <input type="file" name="zone[zone_camp_agreement_4]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Zone Voucher 4</label>
                                        <input type="file" name="zone[zone_camp_voucher_4]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Zone Agreement 5</label>
                                        <input type="file" name="zone[zone_camp_agreement_5]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Zone Voucher 5</label>
                                        <input type="file" name="zone[zone_camp_voucher_5]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>


                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary" type="submit">Save</button>
                                </div>
                            </div>
                        </div>
                        {{-- Zone Camp --}}


                        {{-- Other Documents --}}
                        <div class="tab-pane fade" id="doc4" role="tabpanel">
                            <div class="card-body pb-2">
                                <h3 class="card-title mb-3">Create Other Documents</h3>
                                <div class="row">
                                    
                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">SPC Charges Agreement</label>
                                        <input type="file" name="other[spc_charges_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">SPC Charges Voucher</label>
                                        <input type="file" name="other[spc_charges_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>


                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Maktab Agreement</label>
                                        <input type="file" name="other[rawdah_permits_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Maktab Voucher</label>
                                        <input type="file" name="other[rawdah_permits_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>


                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Visa Fee Agreement</label>
                                        <input type="file" name="other[visa_fee_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Visa Fee Voucher</label>
                                        <input type="file" name="other[visa_fee_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Ziarat Agreement</label>
                                        <input type="file" name="other[ziarat_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Ziarat Voucher</label>
                                        <input type="file" name="other[ziarat_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Others (Custom) Agreement</label>
                                        <input type="file" name="other[others_custom_agreement]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>

                                    <div class="col-6 mb-3">
                                        <label for="" class="form-label">Others (Custom) Voucher</label>
                                        <input type="file" name="other[others_custom_voucher]"
                                            class="form-control file-input">
                                        <div class="file-preview mt-2"></div>
                                    </div>


                                </div>

                                <div class="col-12 mt-4 text-end pt-2">
                                    <button class="btn btn-primary" type="submit">Save All Documents</button>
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
