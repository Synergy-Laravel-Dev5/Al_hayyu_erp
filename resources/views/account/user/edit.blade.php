@extends('account.layout.master')
@section('main_section')

<form action="{{ route('account.agents.update', $agent->id) }}" method="POST" enctype="multipart/form-data">
    @method('PUT')
    <div class="col-6 mb-3">
        <label for="" class="form-label">Name</label>
        <input type="text" name="name" class="form-control" placeholder="Enter Name" value="{{ $agent->name }}"
            required>
    </div>
    <div class="col-6 mb-3">
        <label for="" class="form-label">Email</label>
        <input type="email" name="email" class="form-control" placeholder="Enter email" value="{{ $agent->email }}"
            required>
    </div>
    <div class="col-6 mb-3">
        <label for="" class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="Enter New Password (Leave blank to keep current)">
    </div>

    <div class="col-12 mt-4 pt-2">
        <button class="btn btn-primary" type="submit">Update User</button>
    </div>
</form>


@endsection
