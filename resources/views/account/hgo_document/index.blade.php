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

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title fs-4 fw-semibold">HGO Documents</h3>
                        <div>
                            @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                <a href="{{ route('account.hgo_document.create') }}"
                                    class="btn btn-primary waves-effect waves-light">
                                    Add Documents
                                </a>
                            @endif

                        </div>
                    </div>
                    <hr>
                    <br>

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
                    <div class="tab-content">

                        {{-- Accommodation --}}
                        <div class="tab-pane fade show active" id="doc1" role="tabpanel">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h3 class="card-title fs-4 fw-semibold">Accommodation</h3>

                                </div>
                                <br>
                                <table id="datatable1" class="table table-bordered dt-responsive  nowrap w-100">
                                    <thead>
                                        <tr>
                                            <th>S.No</th>
                                            <th>HGO</th>
                                            <th>Hajj Year</th>
                                            <th>Azizia Hotel Agreement</th>
                                            <th>Azizia Hotel Voucher</th>
                                            <th>Makkah Hotel Agreement</th>
                                            <th>Makkah Hotel Voucher</th>
                                            <th>Madina Hotel Agreement</th>
                                            <th>Madina Hotel Voucher</th>
                                            @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                            <th>Action</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($accommodation_documents as $document)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $document->user->name ?? 'N/A' }}</td>
                                                <td>{{ $document->hajj_year ?? 'N/A' }}</td>
                                                <td>
                                                    @if ($document->azizia_agreement)
                                                        <a href="{{ asset('assets/accommodation_document/' . $document->azizia_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($document->azizia_voucher)
                                                        <a href="{{ asset('assets/accommodation_document/' . $document->azizia_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($document->makkah_agreement)
                                                        <a href="{{ asset('assets/accommodation_document/' . $document->makkah_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($document->makkah_voucher)
                                                        <a href="{{ asset('assets/accommodation_document/' . $document->makkah_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($document->madina_agreement)
                                                        <a href="{{ asset('assets/accommodation_document/' . $document->madina_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($document->madina_voucher)
                                                        <a href="{{ asset('assets/accommodation_document/' . $document->madina_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                                <td>
                                                    <a href="{{ route('account.hgo_document.edit', [$document->user_id, $document->hajj_season_id ?? $document->hajj_year]) }}"
                                                        class="btn btn-sm btn-outline-success" title="Edit"><i class="mdi mdi-pencil"></i>
                                                    </a>

                                                     <form action="{{ route('account.hgo_document.destroy', [$document->user_id, $document->hajj_season_id ?? $document->hajj_year]) }}"
          method="POST" class="d-inline"
          onsubmit="return confirm('Are you sure you want to delete this accommodation document?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger btn-sm" title="Delete">
            <i class="fa fa-trash"></i>
        </button>
    </form>
                                                </td>
                                                @endif


                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- Transportation --}}
                        <div class="tab-pane fade" id="doc2" role="tabpanel">
                            {{-- <h1>Transportation</h1> --}}
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h3 class="card-title fs-4 fw-semibold">Transportation</h3>

                                </div>
                                <br>
                                <table id="datatable2" class="table table-bordered dt-responsive  nowrap w-100">
                                    <thead>
                                        <tr>
                                            <th>S.No</th>
                                            <th>HGO</th>
                                            <th>Hajj Year</th>
                                            <th>Makkah To Madina & Madina To Makkah Agreement</th>
                                            <th>Makkah To Madina & Madina To Makkah Voucher</th>
                                            <th>Madina To Makkah & Makkah To Madina Agreement</th>
                                            <th>Madina To Makkah & Makkah To Madina Voucher</th>
                                            <th>Jeddah Airport to Makkah Hotel Agreement</th>
                                            <th>Jeddah Airport to Makkah Hotel Voucher</th>
                                            <th>Makkah to Madina Agreement</th>
                                            <th>Makkah to Madina Voucher</th>
                                            <th>Madina to Makkah Agreement</th>
                                            <th>Madina to Makkah Voucher</th>
                                            <th>Madina Airport to Madina Hotel Agreement</th>
                                            <th>Madina Airport to Madina Hotel Voucher</th>
                                            <th>Makkah Hotel to Jeddah Airport Agreement</th>
                                            <th>Makkah Hotel to Jeddah Airport Voucher</th>
                                            <th>Madina Hotel to Jeddah Airport Agreement</th>
                                            <th>Madina Hotel to Jeddah Airport Voucher</th>
                                            <th>Mashaer Transport Agreement</th>
                                            <th>Mashaer Transport Voucher</th>
                                            @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                            <th>Action</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($transportation_documents as $document)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $document->user->name ?? 'N/A' }}</td>
                                                <td>{{ $document->hajj_year ?? 'N/A' }}</td>

                                                <td>
                                                    @if ($document->makkah_madina_makkah_agreement)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->makkah_madina_makkah_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->makkah_madina_makkah_voucher)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->makkah_madina_makkah_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->madina_makkah_madina_agreement)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->madina_makkah_madina_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->madina_makkah_madina_voucher)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->madina_makkah_madina_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>


                                                <td>
                                                    @if ($document->jeddah_agreement)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->jeddah_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->jeddah_voucher)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->jeddah_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->makkah_agreement)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->makkah_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->makkah_voucher)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->makkah_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->madina_agreement)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->madina_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->madina_voucher)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->madina_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->madina_airport_agreement)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->madina_airport_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->madina_airport_voucher)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->madina_airport_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>


                                                <td>
                                                    @if ($document->makkah_hotel_agreement)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->makkah_hotel_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->makkah_hotel_voucher)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->makkah_hotel_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->madina_hotel_agreement)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->madina_hotel_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->madina_hotel_voucher)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->madina_hotel_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->mashaer_agreement)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->mashaer_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->mashaer_voucher)
                                                        <a href="{{ asset('assets/transportation_document/' . $document->mashaer_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                                <td>
                                                    <a href="{{ route('account.hgo_document.edit', [$document->user_id, $document->hajj_season_id ?? $document->hajj_year]) }}"
                                                        class="btn btn-sm btn-outline-success" title="Edit"><i class="mdi mdi-pencil"></i>
                                                    </a>
                                                </td>
                                                @endif

                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- food --}}
                        <div class="tab-pane fade" id="doc3" role="tabpanel">
                            {{-- <h1>Food</h1> --}}
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h3 class="card-title fs-4 fw-semibold">Food</h3>

                                </div>
                                <br>
                                <table id="datatable3" class="table table-bordered dt-responsive  nowrap w-100">
                                    <thead>
                                        <tr>
                                            <th>S.No</th>
                                            <th>HGO</th>
                                            <th>Hajj Year</th>
                                            <th>Azizia Food Agreement</th>
                                            <th>Azizia Food Voucher</th>
                                            <th>Makkah Food Agreement</th>
                                            <th>Makkah Food Voucher</th>
                                            <th>Madina Food Agreement</th>
                                            <th>Madina Food Voucher</th>
                                            @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                            <th>Action</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($food_documents as $document)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $document->user->name ?? 'N/A' }}</td>
                                                <td>{{ $document->hajj_year ?? 'N/A' }}</td>
                                                <td>
                                                    @if ($document->azizia_agreement)
                                                        <a href="{{ asset('assets/food_document/' . $document->azizia_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($document->azizia_voucher)
                                                        <a href="{{ asset('assets/food_document/' . $document->azizia_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($document->makkah_agreement)
                                                        <a href="{{ asset('assets/food_document/' . $document->makkah_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($document->makkah_voucher)
                                                        <a href="{{ asset('assets/food_document/' . $document->makkah_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($document->madina_agreement)
                                                        <a href="{{ asset('assets/food_document/' . $document->madina_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($document->madina_voucher)
                                                        <a href="{{ asset('assets/food_document/' . $document->madina_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                                <td>
                                                    <a href="{{ route('account.hgo_document.edit', [$document->user_id, $document->hajj_season_id ?? $document->hajj_year]) }}"
                                                        class="btn btn-sm btn-outline-success" title="Edit"><i class="mdi mdi-pencil"></i>
                                                    </a>
                                                     <form action="{{ route('account.hgo_document.destroy', [$document->user_id, $document->hajj_season_id ?? $document->hajj_year]) }}"
                                                                    method="POST" class="mb-0"
                                                                    onsubmit="return confirm('Are you sure you want to delete this document?');">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit" class="btn btn-danger btn-sm rounded-pill px-2" title="Delete">
                                                                        <i class="fa fa-trash"></i>
                                                                    </button>
                                                                </form>
                                                </td>
                                                @endif

                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- roza --}}
                        <div class="tab-pane fade" id="doc5" role="tabpanel">
                            {{-- <h1>Other Documents</h1> --}}
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h3 class="card-title fs-4 fw-semibold">Roza Permit</h3>

                                </div>
                                <br>
                                <table id="datatable6" class="table table-bordered dt-responsive  nowrap w-100">
                                    <thead>
                                        <tr>
                                            <th>S.No</th>
                                            <th>HGO</th>
                                            <th>Hajj Year</th>
                                            <th>Roza Permit Agreement</th>
                                            <th>Roza Permit Voucher</th>
                                            @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                            <th>Action</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($other_documents as $document)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $document->user->name ?? 'N/A' }}</td>
                                                <td>{{ $document->hajj_year ?? 'N/A' }}</td>

                                                <td>
                                                    @if ($document->roza_permit_agreement)
                                                        <a href="{{ asset('assets/other_documents/' . $document->roza_permit_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->roza_permit_voucher)
                                                        <a href="{{ asset('assets/other_documents/' . $document->roza_permit_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                                <td>
                                                    <a href="{{ route('account.hgo_document.edit', [$document->user_id, $document->hajj_season_id ?? $document->hajj_year]) }}"
                                                        class="btn btn-sm btn-outline-success" title="Edit"><i class="mdi mdi-pencil"></i>
                                                    </a>
                                                </td>
                                                @endif

                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>


                        {{-- zamzam --}}
                        <div class="tab-pane fade" id="doc6" role="tabpanel">
                            {{-- <h1>Other Documents</h1> --}}
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h3 class="card-title fs-4 fw-semibold">Zamzam</h3>

                                </div>
                                <br>
                                <table id="datatable7" class="table table-bordered dt-responsive  nowrap w-100">
                                    <thead>
                                        <tr>
                                            <th>S.No</th>
                                            <th>HGO</th>
                                            <th>Hajj Year</th>
                                            <th>Zamzam Agreement</th>
                                            <th>Zamzam Voucher</th>
                                            @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                            <th>Action</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($other_documents as $document)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $document->user->name ?? 'N/A' }}</td>
                                                <td>{{ $document->hajj_year ?? 'N/A' }}</td>

                                                <td>
                                                    @if ($document->zamzam_agreement)
                                                        <a href="{{ asset('assets/other_documents/' . $document->zamzam_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->zamzam_voucher)
                                                        <a href="{{ asset('assets/other_documents/' . $document->zamzam_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                                <td>
                                                    <a href="{{ route('account.hgo_document.edit', [$document->user_id, $document->hajj_season_id ?? $document->hajj_year]) }}"
                                                        class="btn btn-sm btn-outline-success" title="Edit"><i class="mdi mdi-pencil"></i>
                                                    </a>
                                                </td>
                                                @endif

                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>


                        {{-- Qurbani --}}
                        <div class="tab-pane fade" id="doc7" role="tabpanel">
                            {{-- <h1>Other Documents</h1> --}}
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h3 class="card-title fs-4 fw-semibold">Qurbani</h3>

                                </div>
                                <br>
                                <table id="datatable8" class="table table-bordered dt-responsive  nowrap w-100">
                                    <thead>
                                        <tr>
                                            <th>S.No</th>
                                            <th>HGO</th>
                                            <th>Hajj Year</th>
                                            <th>Qurbani Agreement</th>
                                            <th>Qurbani Voucher</th>
                                            @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                            <th>Action</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($other_documents as $document)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $document->user->name ?? 'N/A' }}</td>
                                                <td>{{ $document->hajj_year ?? 'N/A' }}</td>


                                                <td>
                                                    @if ($document->qurbani_agreement)
                                                        <a href="{{ asset('assets/other_documents/' . $document->qurbani_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->qurbani_voucher)
                                                        <a href="{{ asset('assets/other_documents/' . $document->qurbani_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                                <td>
                                                    <a href="{{ route('account.hgo_document.edit', [$document->user_id, $document->hajj_season_id ?? $document->hajj_year]) }}"
                                                        class="btn btn-sm btn-outline-success" title="Edit"><i class="mdi mdi-pencil"></i>
                                                    </a>
                                                </td>
                                                @endif




                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- Zone --}}
                        <div class="tab-pane fade" id="doc8" role="tabpanel">
                            {{-- <h1>Other Documents</h1> --}}
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h3 class="card-title fs-4 fw-semibold">Zone Camp / Maktab</h3>

                                </div>
                                <br>
                                <table id="datatable5" class="table table-bordered dt-responsive  nowrap w-100">
                                    <thead>
                                        <tr>
                                            <th>S.No</th>
                                            <th>HGO</th>
                                            <th>Hajj Year</th>
                                            <th>Zone Agreement 1</th>
                                            <th>Zone Voucher 1</th>
                                            <th>Zone Agreement 2</th>
                                            <th>Zone Voucher 2</th>
                                            <th>Zone Agreement 3</th>
                                            <th>Zone Voucher 3</th>
                                            <th>Zone Agreement 4</th>
                                            <th>Zone Voucher 4</th>
                                            <th>Zone Agreement 5</th>
                                            <th>Zone Voucher 5</th>
                                            @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                            <th>Action</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($zone_documents as $document)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $document->user->name ?? 'N/A' }}</td>
                                                <td>{{ $document->hajj_year ?? 'N/A' }}</td>



                                                <td>
                                                    @if ($document->zone_camp_agreement_1)
                                                        <a href="{{ asset('assets/zone_documents/' . $document->zone_camp_agreement_1) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->zone_camp_voucher_1)
                                                        <a href="{{ asset('assets/zone_documents/' . $document->zone_camp_voucher_1) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->zone_camp_agreement_2)
                                                        <a href="{{ asset('assets/zone_documents/' . $document->zone_camp_agreement_2) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->zone_camp_voucher_2)
                                                        <a href="{{ asset('assets/zone_documents/' . $document->zone_camp_voucher_2) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->zone_camp_agreement_3)
                                                        <a href="{{ asset('assets/zone_documents/' . $document->zone_camp_agreement_3) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->zone_camp_voucher_3)
                                                        <a href="{{ asset('assets/zone_documents/' . $document->zone_camp_voucher_3) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->zone_camp_agreement_4)
                                                        <a href="{{ asset('assets/zone_documents/' . $document->zone_camp_agreement_4) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->zone_camp_voucher_4)
                                                        <a href="{{ asset('assets/zone_documents/' . $document->zone_camp_voucher_4) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->zone_camp_agreement_5)
                                                        <a href="{{ asset('assets/zone_documents/' . $document->zone_camp_agreement_5) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->zone_camp_voucher_5)
                                                        <a href="{{ asset('assets/zone_documents/' . $document->zone_camp_voucher_5) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                                <td>
                                                    <a href="{{ route('account.hgo_document.edit', [$document->user_id, $document->hajj_season_id ?? $document->hajj_year]) }}"
                                                        class="btn btn-sm btn-outline-success" title="Edit"><i class="mdi mdi-pencil"></i>
                                                    </a>
                                                </td>
                                                @endif




                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>


                        {{-- Other Documents --}}
                        <div class="tab-pane fade" id="doc4" role="tabpanel">
                            {{-- <h1>Other Documents</h1> --}}
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h3 class="card-title fs-4 fw-semibold">Other Documents</h3>

                                </div>
                                <br>
                                <table id="datatable4" class="table table-bordered dt-responsive  nowrap w-100">
                                    <thead>
                                        <tr>
                                            <th>S.No</th>
                                            <th>HGO</th>
                                            <th>Hajj Year</th>
                                            <th>SPC Charges Agreement</th>
                                            <th>SPC Charges Voucher</th>
                                            <th>Maktab Agreement</th>
                                            <th>Maktab Voucher</th>
                                            <th>Visa Fee Agreement</th>
                                            <th>Visa Fee Voucher</th>
                                            <th>Ziarat Agreement</th>
                                            <th>Ziarat Voucher</th>
                                            <th>Others Agreement</th>
                                            <th>Others Voucher</th>
                                            @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                            <th>Action</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($other_documents as $document)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $document->user->name ?? 'N/A' }}</td>
                                                <td>{{ $document->hajj_year ?? 'N/A' }}</td>

                                                <td>
                                                    @if ($document->spc_charges_agreement)
                                                        <a href="{{ asset('assets/other_documents/' . $document->spc_charges_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->spc_charges_voucher)
                                                        <a href="{{ asset('assets/other_documents/' . $document->spc_charges_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->rawdah_permits_agreement)
                                                        <a href="{{ asset('assets/other_documents/' . $document->rawdah_permits_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->rawdah_permits_voucher)
                                                        <a href="{{ asset('assets/other_documents/' . $document->rawdah_permits_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->visa_fee_agreement)
                                                        <a href="{{ asset('assets/other_documents/' . $document->visa_fee_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->visa_fee_voucher)
                                                        <a href="{{ asset('assets/other_documents/' . $document->visa_fee_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>


                                                <td>
                                                    @if ($document->ziarat_agreement)
                                                        <a href="{{ asset('assets/other_documents/' . $document->ziarat_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->ziarat_voucher)
                                                        <a href="{{ asset('assets/other_documents/' . $document->ziarat_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->others_custom_agreement)
                                                        <a href="{{ asset('assets/other_documents/' . $document->others_custom_agreement) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>

                                                <td>
                                                    @if ($document->others_custom_voucher)
                                                        <a href="{{ asset('assets/other_documents/' . $document->others_custom_voucher) }}"
                                                            target="_blank">View</a>
                                                    @else
                                                        <p>N/A</p>
                                                    @endif
                                                </td>
                                                @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                                <td>
                                                    <a href="{{ route('account.hgo_document.edit', [$document->user_id, $document->hajj_season_id ?? $document->hajj_year]) }}"
                                                        class="btn btn-sm btn-outline-success" title="Edit"><i class="mdi mdi-pencil"></i>
                                                    </a>
                                                </td>
                                                @endif

                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>



                </div>
            </div>
        </div>
    </div>




@endsection
