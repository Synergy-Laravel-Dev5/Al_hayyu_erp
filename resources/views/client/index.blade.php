@extends('layout.master')
@section('title', 'Clients')
@section('content')

    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <div class="py-3 d-flex align-items-center justify-content-between">
                    <h4 class="fs-18 fw-semibold m-0">Clients / Vendors</h4>
                    <div class="d-flex gap-2">
                        @if ((isCompanyUser() && companyCan('client_create')) || (!isCompanyUser() && auth('web')->check() && auth('web')->user()->can('client_create')))
                            <a href="{{ route('client.create') }}" class="btn btn-primary btn-sm">
                                + Add Client
                            </a>
                        @endif
                        @if ((isCompanyUser() && companyCan('client_trash_view')) || (!isCompanyUser() && auth('web')->check() && auth('web')->user()->can('client_trash_view')))
                            <a href="{{ route('client.trash') }}" class="btn btn-danger btn-sm">
                                🗑 Trash <span class="badge bg-white text-danger ms-1">{{ $trashCount }}</span>
                            </a>
                        @endif
                    </div>
                </div>

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <div class="card">
                    <div class="card-body">
                        <form method="GET" action="{{ route('client.index') }}" class="row g-2 align-items-center justify-content-between mb-3">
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
                                        placeholder="Search name, CNIC, passport, phone, company..."
                                        value="{{ request('search') }}">
                                    <button class="btn btn-primary" type="submit">Search</button>
                                    @if (request('search'))
                                        <a href="{{ route('client.index') }}" class="btn btn-outline-secondary">Clear</a>
                                    @endif
                                </div>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-bordered nowrap align-middle no-datatable">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Name</th>
                                        <th>Company</th>
                                        <th>Package</th>
                                        <th>Type</th>
                                        <th>Passport #</th>
                                        <th>CNIC</th>
                                        <th>Phone</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($clients as $client)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td><strong>{{ $client->name }}</strong></td>
                                            <td>{{ $client->company_name ?? '—' }}</td>
                                            <td>{{ $client->package->name ?? '—' }} @if ($client->package)
                                                    ({{ $client->package->code }})
                                                @endif
                                            </td>
                                            <td>
                                                @php
                                                    $types = [
                                                        'client' => 'bg-primary',
                                                        'vendor' => 'bg-info',
                                                        'customer' => 'bg-secondary',
                                                    ];
                                                @endphp
                                                <span class="badge {{ $types[$client->type] ?? 'bg-secondary' }}">
                                                    {{ ucfirst($client->type) }}
                                                </span>
                                            </td>
                                            <td>{{ $client->passport_number ?? '—' }}</td>
                                            <td>{{ $client->cnic ?? '—' }}</td>
                                            <td>{{ $client->phone ?? '—' }}</td>
                                            <td>
                                                <span
                                                    class="badge {{ $client->status == 'active' ? 'bg-success' : 'bg-danger' }}">
                                                    {{ ucfirst($client->status) }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    @if ((isCompanyUser() && companyCan('client_edit')) || (!isCompanyUser() && auth('web')->check() && auth('web')->user()->can('client_edit')))
                                                        <a href="{{ route('client.edit', $client->id) }}"
                                                            class="btn btn-sm btn-outline-success" title="Edit">
                                                            <i class="mdi mdi-pencil"></i>
                                                        </a>
                                                    @endif
                                                    @if ((isCompanyUser() && companyCan('client_trash')) || (!isCompanyUser() && auth('web')->check() && auth('web')->user()->can('client_trash')))
                                                        <form action="{{ route('client.delete', $client->id) }}" method="POST"
                                                            onsubmit="return confirm('Move to trash?')">
                                                            @csrf @method('DELETE')
                                                            <button class="btn btn-sm btn-outline-danger" title="Delete">
                                                                <i class="mdi mdi-delete"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                    @endforelse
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
    </div>

@endsection
