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
    <div class="col-lg-12 col-md-12">
        <div class="card">
            <div class="card-header border-bottom-0">
                <h3 class="card-title">Create Vendor </h3>
            </div>
            <div class="card-body pb-2">
                <form action="{{ route('account.vendor.store') }}" method="POST" enctype="multipart/form-data" class="row">
                    @csrf

                    <div class="row">
                        <div class="col-md-6 col-sm-6 mb-3">
                            <label for="vendor_type" class="form-label">Vendor Type</label>
                            <select name="vendor_type" class="form-select" id="vendor_type">
                                <option value="">Select Type</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->id }}">{{ $type->vendor_type }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label for="" class="form-label">Name</label>
                            <input type="text" name="name" class="form-control" placeholder="Enter Name">
                        </div>


                    </div>

                    <div class="col-12 mt-4 pt-2">
                        <button class="btn btn-primary" type="submit">Add Vendor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
