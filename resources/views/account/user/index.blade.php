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
                        <h3 class="card-title fs-4 fw-semibold">Users</h3>
                        <div>
                            <a href="{{ route('account.trash') }}" class="btn btn-info btn-sm me-2">
                            <i class="fa fa-trash me-1"></i> View Trash
                        </a>
                            <button type="button" class="btn btn-primary btn-sm waves-effect waves-light" data-bs-toggle="modal"
                                data-bs-target="#add-branch">
                                <i class="fa fa-plus-circle me-1"></i> Add User
                            </button>
                        </div>
                    </div>
                    <hr>
                    <br>
                    <table id="datatable" class="table table-bordered dt-responsive nowrap w-100">
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>Name</th>
                                <th>Email</th>
                                {{-- <th>Account No</th> --}}
                                {{-- <th>Opening Balance</th>
                                <th>Remaining Balance</th> --}}
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                           @foreach ($agents as $agent)
<tr>
    <td>{{ $loop->iteration }}</td>
    <td>{{ $agent->name }}</td>
    <td>{{ $agent->email }}</td>
    <td>
        @if(!in_array($agent->email, ['alafuw@gmail.com', 'mukofficial31@gmail.com']))
            <div class="d-flex gap-2">
                <a href="{{ route('account.agents.edit', $agent->id) }}" class="btn btn-sm btn-outline-success" title="Edit User">
                    <i class="mdi mdi-pencil"></i>
                </a>
                <form action="{{ route('account.agents.destroy', ['agent' => $agent]) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this user?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete User">
                        <i class="mdi mdi-delete"></i>
                    </button>
                </form>
            </div>
        @else
            <span class="text-muted">No Action</span>
        @endif
    </td>
</tr>
@endforeach

                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div>
        <div id="add-branch" class="modal fade" tabindex="-1" aria-labelledby="myModalLabel" aria-hidden="true">
            <div class="modal-dialog ">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="myModalLabel">Add New User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('account.agents.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-body row">
                            <div class="col-6 mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" name="name" class="form-control" placeholder="Enter Name" value="{{ old('name') }}">
                                <div class="text-danger">
                                    @error('name')
                                        {{ $message }}
                                    @enderror
                                </div>
                            </div>

                            <div class="col-6 mb-3">
                                <label for="" class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" placeholder="Enter email" value="{{ old('email') }}">
                                <input type="hidden" name="role_id" class="form-control" placeholder="Enter role_id" value="1">
                            </div>

                            <div class="col-12 mb-3">
                                <label for="" class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" placeholder="Enter password" value="{{ old('password') }}">
                            </div>

                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary waves-effect"
                                data-bs-dismiss="modal">Close</button>
                            <button class="btn btn-primary waves-effect waves-light" type="submit">Add User</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div id="editModal" class="modal fade" tabindex="-1" aria-labelledby="myModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Update User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="modal-body">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.querySelectorAll('.delete-btn').forEach(button => {
    button.addEventListener('click', function() {
        let form = this.closest('form');

        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        })
    });
});
</script>



    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script>
        $('.edit-btn').click(function(e) {
            e.preventDefault();
            var agentId = $(this).data('id');
            var url = `{{ route('account.agents.edit', ['agent' => ':id']) }}`.replace(':id', agentId);
            $.ajax({
                url: url,
                method: "GET",
                success: function(response) {
                    $('#modal-body').html(response);
                    $('#editModal').modal('show');
                },
                error: function(xhr, status, error) {
                    console.error(xhr.responseText);
                }
            });
        });
    </script>

@endsection
