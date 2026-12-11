@extends('app_panel.layout.master')

@section('title', 'Edit HGO')
@section('header-title', 'Edit HGO')

@section('content')
    <div class="content-page">
        <div class="content">
            <div class="container">

                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column justify-content-between">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">Edit HGO Partner</h4>
                    </div>
                    <div>
                        <a href="{{ route('app.hgo.index') }}" class="btn btn-secondary btn-sm">
                            <i class="mdi mdi-arrow-left me-1"></i> Back to HGO List
                        </a>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="row">
                    <div class="col-lg-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Update Details: {{ $hgo->company_name ?? $hgo->name }}</h5>
                            </div>
                            <div class="card-body">
                                <form action="{{ route('app.hgo.update', $hgo->id) }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    @method('PUT')

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="company_name" class="form-label fw-semibold">HGO / Company Name</label>
                                            <input type="text" name="company_name" id="company_name" class="form-control" value="{{ old('company_name', $hgo->company_name ?? $hgo->name) }}">
                                        </div>

                                        <div class="col-md-6">
                                            <label for="name" class="form-label fw-semibold">Contact Person Name <span class="text-danger">*</span></label>
                                            <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $hgo->name) }}" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                                            <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $hgo->email) }}" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="phone" class="form-label fw-semibold">Phone Number</label>
                                            <input type="text" name="phone" id="phone" class="form-control" value="{{ old('phone', $hgo->phone) }}" placeholder="e.g. +92 300 1234567">
                                        </div>

                                        <div class="col-md-6">
                                            <label for="password" class="form-label fw-semibold">New Password <small class="text-muted">(Leave blank to keep unchanged)</small></label>
                                            <input type="password" name="password" id="password" class="form-control" placeholder="Enter new password if changing">
                                        </div>

                                        <div class="col-md-6">
                                            <label for="status" class="form-label fw-semibold">Account Status <span class="text-danger">*</span></label>
                                            <select name="status" id="status" class="form-select" required>
                                                <option value="active" {{ old('status', $hgo->status) == 'active' || old('status', $hgo->status) == '1' ? 'selected' : '' }}>Active</option>
                                                <option value="inactive" {{ old('status', $hgo->status) == 'inactive' || old('status', $hgo->status) == '0' ? 'selected' : '' }}>Inactive</option>
                                            </select>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="logo" class="form-label fw-semibold">HGO Logo / Image</label>
                                            <input type="file" name="logo" id="logo" class="form-control" accept="image/*">
                                            @if($hgo->logo_url)
                                                <div class="mt-2">
                                                    <small class="text-muted d-block mb-1">Current Logo:</small>
                                                    <img src="{{ $hgo->logo_url }}" alt="Logo" style="width: 60px; height: 60px; object-fit: contain;" class="rounded border p-1">
                                                </div>
                                            @endif
                                        </div>

                                        <div class="col-12 mt-4">
                                            <button type="submit" class="btn btn-primary px-4">
                                                <i class="mdi mdi-content-save-outline me-1"></i> Update HGO Details
                                            </button>
                                            <a href="{{ route('app.hgo.index') }}" class="btn btn-outline-secondary ms-2">Cancel</a>
                                        </div>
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
