@extends('account.layout.master')
@section('page_title', 'HGO Requests')
@section('main_section')
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="card-title fs-4 fw-semibold text-primary">
                            <i class="fa fa-list-alt me-2"></i>
                            {{ Auth::guard('account')->user()->role_id == 1 ? 'View HGO Requests' : 'HGO Requests' }}
                        </h3>
                        <div>
                            @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 2)
                                <a href="{{ route('account.hgo-requests.create') }}" class="btn btn-primary waves-effect waves-light">
                                    <i class="fa fa-plus me-1"></i> Add Request
                                </a>
                            @endif
                        </div>
                    </div>
                    <hr>
                    <br>

                    <!-- Navigation Tabs -->
                    @php
                        $pendingHotelCount = $hotelRequests->where('status', 'pending')->count();
                        $pendingTransportCount = $transportRequests->where('status', 'pending')->count();
                        $pendingFoodCount = $foodRequests->where('status', 'pending')->count();
                    @endphp
                    <div class="nav nav-pills mb-4 gap-2" id="requestViewTabs" role="tablist">
                        <button class="btn btn-outline-primary px-4 py-2 {{ request('tab') == 'transport' || request('tab') == 'food' ? '' : 'active' }}"
                            id="hotel-tab" data-bs-toggle="pill" data-bs-target="#hotelPane" type="button" role="tab">
                            <i class="fa fa-hotel me-1"></i> Hotel
                            @if(Auth::guard('account')->user()->role_id == 1 && $pendingHotelCount > 0)
                                <span class="badge bg-danger ms-1">{{ $pendingHotelCount }} New</span>
                            @endif
                        </button>

                        <button class="btn btn-outline-primary px-4 py-2 {{ request('tab') == 'transport' ? 'active' : '' }}"
                            id="transport-tab" data-bs-toggle="pill" data-bs-target="#transportPane" type="button" role="tab">
                            <i class="fa fa-bus me-1"></i> Transportation
                            @if(Auth::guard('account')->user()->role_id == 1 && $pendingTransportCount > 0)
                                <span class="badge bg-danger ms-1">{{ $pendingTransportCount }} New</span>
                            @endif
                        </button>

                        <button class="btn btn-outline-primary px-4 py-2 {{ request('tab') == 'food' ? 'active' : '' }}"
                            id="food-tab" data-bs-toggle="pill" data-bs-target="#foodPane" type="button" role="tab">
                            <i class="fa fa-utensils me-1"></i> Food
                            @if(Auth::guard('account')->user()->role_id == 1 && $pendingFoodCount > 0)
                                <span class="badge bg-danger ms-1">{{ $pendingFoodCount }} New</span>
                            @endif
                        </button>
                    </div>

                    <div class="tab-content">
                        <!-- ========================= TAB 1: HOTEL ========================= -->
                        <div class="tab-pane fade {{ request('tab') == 'transport' || request('tab') == 'food' ? '' : 'show active' }}" id="hotelPane" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="card-title fs-5 fw-semibold text-dark"><i class="fa fa-hotel me-2"></i>Hotel Requests List</h4>
                            </div>
                            <div class="table-responsive">
                                <table id="datatable1" class="table table-bordered dt-responsive nowrap w-100 align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>S.No</th>
                                            <th>HGO</th>
                                            <th>Hotel Name</th>
                                            <th>City</th>
                                            <th>Level</th>
                                            <th>No. of Hujjaj</th>
                                            <th>Check-in</th>
                                            <th>Check-out</th>
                                            <th>No. of Rooms</th>
                                            <th>Status</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $lastHgoId = null; @endphp
                                        @foreach ($hotelRequests as $req)
                                            @php
                                                $isNewHgo = ($lastHgoId !== null && $lastHgoId != $req->user_id);
                                                $lastHgoId = $req->user_id;
                                            @endphp
                                            <tr class="{{ $isNewHgo ? 'border-top-hgo' : '' }} {{ $req->status == 'pending' ? 'table-warning-subtle fw-semibold' : '' }}">
                                                <td>{{ $loop->iteration }}</td>
                                                <td>
                                                    <span class="badge bg-soft-primary text-primary fs-6 px-2 py-1">
                                                        <i class="fa fa-user me-1"></i>{{ $req->user->name ?? 'N/A' }}
                                                    </span>
                                                </td>
                                                <td><strong>{{ $req->hotel_name ?? 'N/A' }}</strong></td>
                                                <td><span class="badge bg-soft-info text-dark font-size-12">{{ $req->location ?? 'N/A' }}</span></td>
                                                <td><span class="badge bg-secondary">Level {{ $req->level ?? 'N/A' }}</span></td>
                                                <td>{{ $req->no_of_hujjaj ?? 'N/A' }}</td>
                                                <td>
                                                    {{ $req->check_in_date ? date('d-M-Y', strtotime($req->check_in_date)) : 'N/A' }}
                                                    @if($req->check_in_time)
                                                        <br><small class="text-muted"><i class="fa fa-clock me-1"></i>{{ date('H:i', strtotime($req->check_in_time)) }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    {{ $req->check_out_date ? date('d-M-Y', strtotime($req->check_out_date)) : 'N/A' }}
                                                    @if($req->check_out_time)
                                                        <br><small class="text-muted"><i class="fa fa-clock me-1"></i>{{ date('H:i', strtotime($req->check_out_time)) }}</small>
                                                    @endif
                                                </td>
                                                <td>{{ $req->no_of_rooms ?? 'N/A' }}</td>
                                                <td>
                                                    @if(($req->status ?? 'pending') == 'pending')
                                                        <span class="badge bg-warning text-dark px-2 py-1"><i class="fa fa-clock me-1"></i> New Request</span>
                                                    @else
                                                        <span class="badge bg-success text-white px-2 py-1"><i class="fa fa-check-double me-1"></i> Seen</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <a href="{{ route('account.hgo-requests.show', ['type' => 'hotel', 'id' => $req->id]) }}" class="btn btn-primary btn-sm me-1" title="View Details">
                                                        <i class="fa fa-eye"></i> View
                                                    </a>
                                                    @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                                        @if(($req->status ?? 'pending') == 'pending')
                                                            <form action="{{ route('account.hgo-requests.mark-seen', ['type' => 'hotel', 'id' => $req->id]) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="btn btn-success btn-sm me-1" title="Mark as Seen">
                                                                    <i class="fa fa-check"></i> Seen
                                                                </button>
                                                            </form>
                                                        @endif
                                                        <form action="{{ route('account.hgo-requests.hotel.destroy', $req->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this hotel request?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                                                <i class="fa fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- ========================= TAB 2: TRANSPORTATION ========================= -->
                        <div class="tab-pane fade {{ request('tab') == 'transport' ? 'show active' : '' }}" id="transportPane" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="card-title fs-5 fw-semibold text-dark"><i class="fa fa-bus me-2"></i>Transportation Requests List</h4>
                            </div>
                            <div class="table-responsive">
                                <table id="datatable2" class="table table-bordered dt-responsive nowrap w-100 align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>S.No</th>
                                            <th>HGO</th>
                                            <th>Transport Type</th>
                                            <th>City</th>
                                            <th>Company Name</th>
                                            <th>Travel Date</th>
                                            <th>No. of Passengers</th>
                                            <th>Status</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $lastHgoId = null; @endphp
                                        @foreach ($transportRequests as $req)
                                            @php
                                                $isNewHgo = ($lastHgoId !== null && $lastHgoId != $req->user_id);
                                                $lastHgoId = $req->user_id;
                                            @endphp
                                            <tr class="{{ $isNewHgo ? 'border-top-hgo' : '' }} {{ $req->status == 'pending' ? 'table-warning-subtle fw-semibold' : '' }}">
                                                <td>{{ $loop->iteration }}</td>
                                                <td>
                                                    <span class="badge bg-soft-primary text-primary fs-6 px-2 py-1">
                                                        <i class="fa fa-user me-1"></i>{{ $req->user->name ?? 'N/A' }}
                                                    </span>
                                                </td>
                                                <td><span class="badge bg-soft-primary text-dark font-size-12">{{ $req->transport_type ?? 'N/A' }}</span></td>
                                                <td><span class="badge bg-soft-info text-dark font-size-12">{{ $req->location ?? 'N/A' }}</span></td>
                                                <td><strong>{{ $req->company_name ?? 'N/A' }}</strong></td>
                                                <td>{{ $req->travel_date ? date('d-M-Y', strtotime($req->travel_date)) : 'N/A' }}</td>
                                                <td>{{ $req->no_of_passengers ?? 'N/A' }}</td>
                                                <td>
                                                    @if(($req->status ?? 'pending') == 'pending')
                                                        <span class="badge bg-warning text-dark px-2 py-1"><i class="fa fa-clock me-1"></i> New Request</span>
                                                    @else
                                                        <span class="badge bg-success text-white px-2 py-1"><i class="fa fa-check-double me-1"></i> Seen</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <a href="{{ route('account.hgo-requests.show', ['type' => 'transport', 'id' => $req->id]) }}" class="btn btn-primary btn-sm me-1" title="View Details">
                                                        <i class="fa fa-eye"></i> View
                                                    </a>
                                                    @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                                        @if(($req->status ?? 'pending') == 'pending')
                                                            <form action="{{ route('account.hgo-requests.mark-seen', ['type' => 'transport', 'id' => $req->id]) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="btn btn-success btn-sm me-1" title="Mark as Seen">
                                                                    <i class="fa fa-check"></i> Seen
                                                                </button>
                                                            </form>
                                                        @endif
                                                        <form action="{{ route('account.hgo-requests.transport.destroy', $req->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this transport request?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                                                <i class="fa fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- ========================= TAB 3: FOOD ========================= -->
                        <div class="tab-pane fade {{ request('tab') == 'food' ? 'show active' : '' }}" id="foodPane" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="card-title fs-5 fw-semibold text-dark"><i class="fa fa-utensils me-2"></i>Food Requests List</h4>
                            </div>
                            <div class="table-responsive">
                                <table id="datatable3" class="table table-bordered dt-responsive nowrap w-100 align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>S.No</th>
                                            <th>HGO</th>
                                            <th>Meal Type</th>
                                            <th>City</th>
                                            <th>Company Name</th>
                                            <th>Start Date</th>
                                            <th>End Date</th>
                                            <th>No. of Persons</th>
                                            <th>Status</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $lastHgoId = null; @endphp
                                        @foreach ($foodRequests as $req)
                                            @php
                                                $isNewHgo = ($lastHgoId !== null && $lastHgoId != $req->user_id);
                                                $lastHgoId = $req->user_id;
                                            @endphp
                                            <tr class="{{ $isNewHgo ? 'border-top-hgo' : '' }} {{ $req->status == 'pending' ? 'table-warning-subtle fw-semibold' : '' }}">
                                                <td>{{ $loop->iteration }}</td>
                                                <td>
                                                    <span class="badge bg-soft-primary text-primary fs-6 px-2 py-1">
                                                        <i class="fa fa-user me-1"></i>{{ $req->user->name ?? 'N/A' }}
                                                    </span>
                                                </td>
                                                <td>
                                                    @if($req->meal_type)
                                                        @foreach(explode(',', $req->meal_type) as $mt)
                                                            <span class="badge bg-soft-success text-dark mb-1 d-inline-block">{{ trim($mt) }}</span>
                                                        @endforeach
                                                    @else
                                                        N/A
                                                    @endif
                                                </td>
                                                <td><span class="badge bg-soft-info text-dark font-size-12">{{ $req->location ?? 'N/A' }}</span></td>
                                                <td><strong>{{ $req->company_name ?? 'N/A' }}</strong></td>
                                                <td>{{ $req->start_date ? date('d-M-Y', strtotime($req->start_date)) : ($req->meal_date ? date('d-M-Y', strtotime($req->meal_date)) : 'N/A') }}</td>
                                                <td>{{ $req->end_date ? date('d-M-Y', strtotime($req->end_date)) : 'N/A' }}</td>
                                                <td>{{ $req->no_of_persons ?? 'N/A' }}</td>
                                                <td>
                                                    @if(($req->status ?? 'pending') == 'pending')
                                                        <span class="badge bg-warning text-dark px-2 py-1"><i class="fa fa-clock me-1"></i> New Request</span>
                                                    @else
                                                        <span class="badge bg-success text-white px-2 py-1"><i class="fa fa-check-double me-1"></i> Seen</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <a href="{{ route('account.hgo-requests.show', ['type' => 'food', 'id' => $req->id]) }}" class="btn btn-primary btn-sm me-1" title="View Details">
                                                        <i class="fa fa-eye"></i> View
                                                    </a>
                                                    @if (Auth::guard('account')->check() && Auth::guard('account')->user()->role_id == 1)
                                                        @if(($req->status ?? 'pending') == 'pending')
                                                            <form action="{{ route('account.hgo-requests.mark-seen', ['type' => 'food', 'id' => $req->id]) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="btn btn-success btn-sm me-1" title="Mark as Seen">
                                                                    <i class="fa fa-check"></i> Seen
                                                                </button>
                                                            </form>
                                                        @endif
                                                        <form action="{{ route('account.hgo-requests.food.destroy', $req->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this food request?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Delete">
                                                                <i class="fa fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </td>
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

    <style>
        .border-top-hgo {
            border-top: 3px solid #004f88 !important;
        }
        .border-top-hgo td {
            box-shadow: inset 0 2px 0 0 #004f88;
        }
    </style>

    <script>
        $(document).ready(function () {
            // Fix DataTables column misalignment when switching tabs or loading hidden tab
            $('button[data-bs-toggle="pill"]').on('shown.bs.tab', function (e) {
                $($.fn.dataTable.tables(true)).DataTable().columns.adjust().responsive.recalc();
            });

            // Initial column recalculation
            setTimeout(function () {
                $($.fn.dataTable.tables(true)).DataTable().columns.adjust().responsive.recalc();
            }, 250);
        });
    </script>
@endsection

