@extends('account.layout.master')
@section('main_section')

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bx bx-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bx bx-error-circle me-1"></i> {{ $error }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endforeach
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card" style="border-radius: 12px; border: 1px solid rgba(224, 224, 224, 0.5); box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title fs-4 fw-bold text-dark mb-0">
                            <i class="bx bx-list-ol text-primary me-2"></i>Munazzam Expense Heads
                        </h3>
                        @if(Auth::guard('account')->user()->role_id == 1)
                            <button type="button" class="btn btn-primary btn-sm waves-effect waves-light" data-bs-toggle="modal" data-bs-target="#addHeadModal">
                                <i class="bx bx-plus-circle me-1"></i> Add Expense Head
                            </button>
                        @endif
                    </div>
                    <hr class="my-4">
                    
                    <div class="table-responsive">
                        <table id="datatable" class="table table-bordered dt-responsive nowrap w-100 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>S.No</th>
                                    <th>Expense Head Name</th>
                                    @if(Auth::guard('account')->user()->role_id == 1)
                                        <th class="text-center">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($heads as $head)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td><span class="fw-semibold text-dark">{{ $head->name }}</span></td>
                                        @if(Auth::guard('account')->user()->role_id == 1)
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center align-items-center gap-2">
                                                    <!-- Edit button -->
                                                    <button type="button" 
                                                            class="btn btn-sm btn-outline-success edit-btn" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#editHeadModal"
                                                            data-id="{{ $head->id }}"
                                                            data-name="{{ $head->name }}"
                                                            title="Edit Expense Head">
                                                        <i class="mdi mdi-pencil"></i>
                                                    </button>

                                                    <!-- Delete form -->
                                                    <form action="{{ route('account.munazzam-expense-heads.destroy', $head->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this expense head?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Expense Head">
                                                            <i class="mdi mdi-delete"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Head Modal -->
    <div class="modal fade" id="addHeadModal" tabindex="-1" aria-labelledby="addHeadModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark" id="addHeadModalLabel">Add Expense Head</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.munazzam-expense-heads.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">Expense Head Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Office Stationery" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Head</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Head Modal -->
    <div class="modal fade" id="editHeadModal" tabindex="-1" aria-labelledby="editHeadModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark" id="editHeadModalLabel">Edit Expense Head</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editHeadForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_name" class="form-label fw-semibold">Expense Head Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Head</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@push('scripts')
<script>
    $(document).ready(function() {
        $('.edit-btn').on('click', function() {
            let id = $(this).data('id');
            let name = $(this).data('name');

                let actionUrl = "{{ url('account/munazzam-expense-heads') }}/" + id;
                $('#editHeadForm').attr('action', actionUrl);
                $('#edit_name').val(name);
            });
        });
    </script>
@endpush

@endsection
