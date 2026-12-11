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
                <h3 class="card-title">Edit Vendor Type </h3>
            </div>
            <div class="card-body pb-2">
                <form action="{{ route('account.vendor_type.update', $vendortype->id) }}" method="POST" enctype="multipart/form-data" class="row">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <input type="hidden" name="id" id="id" value="{{ $vendortype->id }}">
                        <div class="col-6 mb-3">
                            <label for="" class="form-label">Name</label>
                            <input type="text" name="name" class="form-control" placeholder="Enter Name" value="{{ $vendortype->vendor_type }}" >
                        </div>
                    </div>
                    <div class="col-12 mt-4 pt-2">
                        <button class="btn btn-primary" type="submit">Update Vendor Type</button>
                    </div>
                </div>
            </div>
    </form>
@endsection
