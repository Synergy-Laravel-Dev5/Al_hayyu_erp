@extends('layout.master')

@section('title', 'Edit City')
@section('header-title', 'Edit City')

@section('content')
<div class="content-page">
    <div class="content">
        <div class="container-fluid">

            <div class="py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="fs-18 fw-semibold m-0 text-primary">
                        <i class="mdi mdi-pencil me-1"></i> Edit City
                    </h4>
                    <p class="text-muted fs-13 mb-0">Update city name or status.</p>
                </div>
                <a href="{{ route('city.index') }}" class="btn btn-secondary btn-sm">
                    <i class="mdi mdi-arrow-left me-1"></i> Back to Cities
                </a>
            </div>

            @if($errors->any())
                <div class="alert alert-danger fs-13">
                    <ul class="mb-0">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row">
                <div class="col-md-6 col-lg-5">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h5 class="fs-15 fw-semibold text-primary mb-0">Edit City Details</h5>
                        </div>
                        <div class="card-body p-3">
                            <form action="{{ route('city.update', $city->id) }}" method="POST">
                                @csrf
                                @method('PUT')

                                <div class="mb-3">
                                    <label class="form-label fs-13 fw-semibold">City Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" value="{{ old('name', $city->name) }}" required autofocus>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fs-13 fw-semibold">Country</label>
                                    <input type="text" name="country" class="form-control" value="{{ old('country', $city->country ?: 'Saudi Arabia') }}">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fs-13 fw-semibold">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="active" {{ old('status', $city->status) === 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ old('status', $city->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mt-4 pt-2 border-top">
                                    <a href="{{ route('city.index') }}" class="btn btn-secondary btn-sm">Cancel</a>
                                    <button type="submit" class="btn btn-primary btn-sm px-4">
                                        <i class="mdi mdi-check-circle me-1"></i> Update City
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
