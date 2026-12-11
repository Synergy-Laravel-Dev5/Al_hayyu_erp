@extends('layout.master')

@section('title', 'Cities')
@section('header-title', 'Cities')

@section('content')
<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <!-- PAGE TITLE -->
            <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column justify-content-between">
                <div>
                    <h4 class="fs-18 fw-semibold m-0 text-primary">
                        <i class="mdi mdi-city text-primary me-1"></i> Cities
                    </h4>
                    <p class="text-muted fs-13 mb-0">Manage cities for hotels, packages, and routes.</p>
                </div>
                <div>
                    <a href="{{ route('city.create') }}" class="btn btn-primary btn-sm">
                        <i class="mdi mdi-plus-circle me-1"></i> Add New City
                    </a>
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show fs-13" role="alert">
                    <i class="mdi mdi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="row">
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h5 class="mb-0 fs-15 fw-semibold text-dark">Cities List</h5>
                            <form method="GET" action="{{ route('city.index') }}" class="d-flex gap-2">
                                <div class="input-group input-group-sm" style="width: 250px;">
                                    <input type="text" name="search" class="form-control" placeholder="Search city or country..." value="{{ request('search') }}">
                                    <button class="btn btn-primary" type="submit"><i class="mdi mdi-magnify"></i></button>
                                </div>
                                @if(request('search'))
                                    <a href="{{ route('city.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                                @endif
                            </form>
                        </div>
                        <div class="card-body p-3">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover table-bordered align-middle fs-13 mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 50px;" class="text-center">#</th>
                                            <th>City Name</th>
                                            <th>Country</th>
                                            <th style="width: 120px;" class="text-center">Status</th>
                                            <th style="width: 140px;" class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($cities as $city)
                                            <tr>
                                                <td class="text-center">{{ $loop->iteration }}</td>
                                                <td>
                                                    <strong class="text-primary fs-14">{{ $city->name }}</strong>
                                                </td>
                                                <td>
                                                    <span class="text-muted"><i class="mdi mdi-earth me-1 text-info"></i>{{ $city->country ?: 'Saudi Arabia' }}</span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge {{ $city->status === 'active' ? 'bg-success' : 'bg-secondary' }} fs-11">
                                                        {{ ucfirst($city->status) }}
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-flex justify-content-center gap-1">
                                                        <a href="{{ route('city.edit', $city->id) }}" class="btn btn-sm btn-outline-success" title="Edit City">
                                                            <i class="mdi mdi-pencil"></i>
                                                        </a>
                                                        <form action="{{ route('city.delete', $city->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete city {{ $city->name }}?');" class="d-inline">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                                <i class="mdi mdi-delete"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center py-4 text-muted">
                                                    No cities found. Click <strong>Add New City</strong> to add one.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            @if($cities->hasPages())
                                <div class="mt-3">
                                    {{ $cities->links() }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
