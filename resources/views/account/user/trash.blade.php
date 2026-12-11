@extends('account.layout.master')

@section('main_section')
    <div class="card">
        <div class="card-body">
            <h3 class="card-title">Trashed HGO</h3>
            <a href="{{ route('account.show.user') }}" class="btn btn-secondary btn-sm mb-3">Back to List</a>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <table id="datatable" class="table table-bordered dt-responsive nowrap w-100">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($agents as $agent)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $agent->name }}</td>
                            <td>{{ $agent->email }}</td>
                            <td>
                                <a href="{{ route('account.restore.user', $agent->id) }}" class="btn btn-success btn-sm">Restore</a>
                                {{-- <form action="{{ route('force.delete.agent', $agent->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure? This will delete permanently.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-sm">Delete Permanently</button>
                                </form> --}}
                            </td>
                        </tr>
                    @endforeach
                    @if($agents->isEmpty())
                        <tr>
                            <td colspan="4" class="text-center text-muted">No trashed HGO found.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
@endsection
