@extends('app_panel.layout.master')

@section('title', 'HGO Management')
@section('header-title', 'HGO Management')

@section('content')
    <div class="content-page">
        <div class="content">
            <div class="container">

                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">HGO Management (Mobile App Registered)</h4>
                    </div>
                </div>

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="mdi mdi-check-all me-2"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="mdi mdi-block-helper me-2"></i> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">HGO Partners List ({{ count($hgos) }})</h5>

                                <div class="d-flex gap-2">
                                    <a href="{{ route('app.hgo.trash') }}" class="btn btn-danger btn-sm d-flex gap-1 align-items-center">
                                        <i class="mdi mdi-trash-can-outline"></i>
                                        Trash <span>({{ $trashCount ?? 0 }})</span>
                                    </a>
                                </div>
                            </div>

                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="datatable" class="table table-bordered dt-responsive nowrap align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>S:NO</th>
                                                <th>Logo</th>
                                                <th>HGO / Company Name</th>
                                                <th>Contact Person</th>
                                                <th>Email</th>
                                                <th>Phone</th>
                                                <th>Status</th>
                                                <th>Registered</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($hgos as $hgo)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>
                                                        @if ($hgo->logo_url)
                                                            <img src="{{ $hgo->logo_url }}" alt="Logo" style="width:45px; height:45px; object-fit:contain;" class="rounded border">
                                                        @else
                                                            <div class="bg-primary text-white rounded d-flex align-items-center justify-content-center fw-bold border" style="width:45px; height:45px;">
                                                                {{ strtoupper(substr($hgo->company_name ?? $hgo->name ?? 'H', 0, 1)) }}
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="fw-bold text-dark">{{ $hgo->company_name ?? $hgo->name ?? 'N/A' }}</div>
                                                    </td>
                                                    <td>{{ $hgo->name ?? 'N/A' }}</td>
                                                    <td>{{ $hgo->email }}</td>
                                                    <td>
                                                        @if($hgo->phone)
                                                            <span><i class="mdi mdi-phone me-1 text-muted"></i>{{ $hgo->phone }}</span>
                                                        @else
                                                            <span class="text-muted">-</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if ($hgo->status == 'active' || $hgo->status == '1')
                                                            <span class="badge bg-success">Active</span>
                                                        @else
                                                            <span class="badge bg-danger">Inactive</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ $hgo->created_at ? $hgo->created_at->format('d M Y') : 'N/A' }}</td>
                                                    <td>
                                                        <div class="d-flex gap-2">
                                                            <a href="{{ route('app.hgo.show', $hgo->id) }}" class="btn btn-sm btn-outline-info" title="View Details">
                                                                <i class="mdi mdi-eye"></i>
                                                            </a>
                                                            <a href="{{ route('app.hgo.edit', $hgo->id) }}" class="btn btn-sm btn-outline-success" title="Edit HGO">
                                                                <i class="mdi mdi-pencil"></i>
                                                            </a>
                                                            <form action="{{ route('app.hgo.delete', $hgo->id) }}" method="POST">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this HGO?')" title="Delete HGO">
                                                                    <i class="mdi mdi-delete"></i>
                                                                </button>
                                                            </form>
                                                        </div>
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
    </div>
@endsection
