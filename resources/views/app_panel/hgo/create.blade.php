@extends('app_panel.layout.master')

@section('title', 'Add New HGO')
@section('header-title', 'Add New HGO')

@section('content')
    <div class="content-page">
        <div class="content">
            <div class="container">

                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column justify-content-between">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">Add New HGO Partner</h4>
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
                                <h5 class="mb-0">HGO Details</h5>
                            </div>
                            <div class="card-body">
                                <form action="{{ route('app.hgo.store') }}" method="POST">
                                    @csrf

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="name" class="form-label fw-semibold">HGO / Company Name <span class="text-danger">*</span></label>
                                            <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" placeholder="e.g. Al-Ahbab Haj Group (Pvt) Ltd" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                                            <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" placeholder="e.g. info@hgo.com" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                                            <input type="password" name="password" id="password" class="form-control" placeholder="Minimum 3 characters" required>
                                        </div>

                                        <div class="col-md-6">
                                            <label for="account_no" class="form-label fw-semibold">Account / Munazzam Enrollment No</label>
                                            <input type="text" name="account_no" id="account_no" class="form-control" value="{{ old('account_no') }}" placeholder="e.g. 2135">
                                        </div>

                                        <div class="col-md-4">
                                            <label for="quota" class="form-label fw-semibold">Pilgrim Quota Allotted</label>
                                            <input type="number" name="quota" id="quota" class="form-control" value="{{ old('quota', 0) }}" min="0">
                                        </div>

                                        <div class="col-md-4">
                                            <label for="mora_percentage" class="form-label fw-semibold">MORA Guarantee %</label>
                                            <input type="number" step="0.01" name="mora_percentage" id="mora_percentage" class="form-control" value="{{ old('mora_percentage', 5.00) }}" min="0" max="100">
                                        </div>

                                        <div class="col-md-4">
                                            <label for="status" class="form-label fw-semibold">Account Status <span class="text-danger">*</span></label>
                                            <select name="status" id="status" class="form-select" required>
                                                <option value="1" {{ old('status', '1') == '1' ? 'selected' : '' }}>Active</option>
                                                <option value="0" {{ old('status') == '0' ? 'selected' : '' }}>Inactive</option>
                                            </select>
                                        </div>

                                        <div class="col-12 mt-4">
                                            <h6 class="fw-bold text-primary mb-3">Portal Access Permissions</h6>
                                            <div class="d-flex flex-wrap gap-4">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" name="user_Munazzam" id="user_Munazzam" value="1" {{ old('user_Munazzam') ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="user_Munazzam">Munazzam Management</label>
                                                </div>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" name="user_opap" id="user_opap" value="1" {{ old('user_opap') ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="user_opap">Remittance Access</label>
                                                </div>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" name="wallet_vendor" id="wallet_vendor" value="1" {{ old('wallet_vendor') ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="wallet_vendor">Vendor Wallet</label>
                                                </div>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input" type="checkbox" name="vendor_payment" id="vendor_payment" value="1" {{ old('vendor_payment') ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="vendor_payment">Vendor Payment Permission</label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-12 mt-4">
                                            <button type="submit" class="btn btn-primary px-4">
                                                <i class="mdi mdi-check me-1"></i> Save HGO Partner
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
