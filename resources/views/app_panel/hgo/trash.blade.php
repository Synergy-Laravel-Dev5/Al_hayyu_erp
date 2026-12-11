@extends('app_panel.layout.master')

@section('title', 'Trashed HGOs')
@section('header-title', 'Trashed HGOs')

@section('content')
    <div class="content-page">
        <div class="content">
            <div class="container">

                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column justify-content-between">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">Trashed HGO Partners</h4>
                    </div>
                    <div>
                        <a href="{{ route('app.hgo.index') }}" class="btn btn-secondary btn-sm">
                            <i class="mdi mdi-arrow-left me-1"></i> Back to HGO List
                        </a>
                    </div>
                </div>

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="mdi mdi-check-all me-2"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Trashed HGOs List</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="datatable" class="table table-bordered dt-responsive nowrap align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>#</th>
                                                <th>HGO Name</th>
                                                <th>Email</th>
                                                <th>Account No</th>
                                                <th>Deleted At</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($hgos as $hgo)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td class="fw-bold">{{ $hgo->name }}</td>
                                                    <td>{{ $hgo->email }}</td>
                                                    <td>{{ $hgo->account_no ?? 'N/A' }}</td>
                                                    <td>{{ $hgo->deleted_at ? $hgo->deleted_at->format('d M Y, h:i A') : 'N/A' }}</td>
                                                    <td>
                                                        <a href="{{ route('app.hgo.restore', $hgo->id) }}" class="btn btn-sm btn-success" onclick="return confirm('Restore this HGO partner?')">
                                                            <i class="mdi mdi-restore me-1"></i> Restore
                                                        </a>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted py-3">No trashed HGO partners found.</td>
                                                </tr>
                                            @endforelse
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
