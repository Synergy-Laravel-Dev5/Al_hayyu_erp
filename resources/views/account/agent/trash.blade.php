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

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title fs-4 fw-semibold">Trashed HGO</h3>
                    <div>
                        <a href="{{ route('account.show.user') }}" class="btn btn-secondary btn-sm mb-3">Back to List</a>
                    </div>
                </div>
                <hr>
                <br>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Account No</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($agents as $agent)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $agent->name }}</td>
                            <td>{{ $agent->email }}</td>
                            <td>{{ $agent->account_no }}</td>
                            <td>
                                <a href="{{ route('account.restore.agent', ['id' => $agent->id]) }}"
                                   class="btn btn-sm btn-success"
                                   onclick="return confirm('Are you sure you want to restore this agent?')">
                                    Restore
                                </a>
                                <form action="{{ route('account.force.delete.agent', $agent->id) }}"
                                    method="POST"
                                    class="d-inline"
                                    onsubmit="return confirm('Are you sure? This will permanently delete this agent.')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-danger btn-sm">
                                        Delete Permanently
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                        @if($agents->isEmpty())
                        <tr>
                            <td colspan="5" class="text-center text-muted">No trashed HGO found.</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection