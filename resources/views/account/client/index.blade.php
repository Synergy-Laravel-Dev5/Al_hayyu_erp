@extends('account.layout.master')

@section('main_section')
    {{-- Success & Error Messages --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-3">
            @foreach ($errors->all() as $error)
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fa fa-exclamation-circle me-2"></i> {{ $error }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endforeach
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm rounded-3">
                <div class="card-body">
                    {{-- Header --}}
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="card-title fs-4 fw-semibold mb-0">
                            <i class="fa fa-users me-2 text-primary"></i> Clients
                        </h3>
                        <div>
                            <a href="{{ route('account.clients.trash') }}" class="btn btn-outline-info btn-sm me-2">
                                <i class="fa fa-trash me-1"></i> View Trash
                            </a>
                            <a href="{{ route('account.clients.create') }}" class="btn btn-primary btn-sm">
                                <i class="fa fa-plus-circle me-1"></i> Add Client
                            </a>
                        </div>
                    </div>
                    <hr>

                    <form method="GET" action="{{ route('account.clients.index') }}" class="row g-2 align-items-center justify-content-between mb-3">
                        <div class="col-auto d-flex align-items-center gap-2">
                            <label for="per_page" class="mb-0 text-muted small">Show</label>
                            <select name="per_page" id="per_page" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                                @foreach ([25, 50, 100, 200] as $size)
                                    <option value="{{ $size }}" {{ (int) request('per_page', 50) === $size ? 'selected' : '' }}>{{ $size }}</option>
                                @endforeach
                            </select>
                            <span class="text-muted small">entries</span>
                        </div>
                        <div class="col-md-4 col-sm-6">
                            <div class="input-group input-group-sm">
                                <input type="text" name="search" class="form-control"
                                    placeholder="Search name, CNIC, passport, app #, HGO..."
                                    value="{{ request('search') }}">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i> Search
                                </button>
                                @if (request('search'))
                                    <a href="{{ route('account.clients.index') }}" class="btn btn-outline-secondary" title="Clear Search">
                                        <i class="fas fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>

                    {{-- Table --}}
                    <div class="table-responsive">
                        <table class="table table-bordered nowrap w-100 no-datatable">
                            <thead class="table-light">
                                <tr>
                                    <th>S.No</th>
                                    <th>Name</th>
                                    <th>CNIC</th>
                                    <th>Phone #</th>
                                    <th>WhatsApp #</th>
                                    <th>Category</th>
                                    <th>Hajj Application Number</th>
                                    <th>Receipt No </th>
                                    <th>Passport #</th>
                                    <th>Package Amount</th>
                                    <th>Mora 5% Guarantee</th>
                                    <th>HGO/Operator</th>
                                    @if (Auth::guard('account')->user()->role_id == 1 && Auth::guard('account')->user()->email != 'ahad@alazeem.com')
                                        <th class="text-center">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($clients as $client)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $client->name }}</td>
                                        <td>{{ $client->cnic ?? '-' }}</td>
                                        <td>{{ $client->phone_number ?? '-' }}</td>
                                        <td>{{ $client->whatsapp_number ?? '-' }}</td>
                                        <td>
                                            @if($client->package_category)
                                                <span class="badge bg-info">{{ $client->package_category }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $client->application_no }}</td>
                                        <td>{{ $client->receipt_no }}</td>
                                        <td>{{ $client->passport_no }}</td>
                                        <td>
                                            <span class="badge bg-primary">
                                                {{ number_format($client->package_amount, 2) }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success">
                                                {{ number_format($client->mora_guarantee ?? ($client->package_amount * 0.05), 2) }}
                                            </span>
                                        </td>
                                        <td>{{ $client->agent->name ?? '-' }}</td>
                                        @if (Auth::guard('account')->user()->role_id == 1 && Auth::guard('account')->user()->email != 'ahad@alazeem.com')
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center align-items-center gap-1">
                                                    <a href="{{ route('account.clients.edit', $client->id) }}"
                                                        class="btn btn-sm btn-outline-success" title="Edit Client">
                                                        <i class="mdi mdi-pencil"></i>
                                                    </a>
                                                    <form action="{{ route('account.clients.destroy', $client->id) }}" method="POST"
                                                        class="d-inline mb-0" onsubmit="return confirm('Are you sure you want to delete this client?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Client">
                                                            <i class="mdi mdi-delete"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center mt-3 gap-2">
                        <div class="text-muted small">
                            @if ($clients->total() > 0)
                                Showing {{ $clients->firstItem() }} to {{ $clients->lastItem() }} of {{ $clients->total() }} entries
                            @else
                                Showing 0 entries
                            @endif
                        </div>
                        <div>{{ $clients->links('pagination::bootstrap-5') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
