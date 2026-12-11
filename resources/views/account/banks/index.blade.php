@extends('account.layout.master')
@section('main_section')

    
    <div class="row">
        <div class="col-12">
            <div class="card" style="border-radius: 12px; border: 1px solid rgba(224, 224, 224, 0.5); box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title fs-4 fw-bold text-dark mb-0">
                            <i class="bx bx-store-alt text-primary me-2"></i>Bank Accounts (Munazzam Banks)
                        </h3>
                        @if(Auth::guard('account')->user()->role_id == 1)
                            <button type="button" class="btn btn-primary btn-sm waves-effect waves-light" data-bs-toggle="modal" data-bs-target="#addBankModal">
                                <i class="bx bx-plus-circle me-1"></i> Add Bank Account
                            </button>
                        @endif
                    </div>
                    <hr class="my-4">
                    
                    <div class="table-responsive">
                        <table id="datatable" class="table table-bordered dt-responsive nowrap w-100 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>S.No</th>
                                    <th>Bank Name</th>
                                    <th>Account Number</th>
                                    <th>IBAN Number</th>
                                    @if(Auth::guard('account')->user()->role_id == 1)
                                        <th class="text-center">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($banks as $bank)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td><span class="fw-semibold text-dark">{{ $bank->name }}</span></td>
                                        <td>{{ $bank->account_no ?? '-' }}</td>
                                        <td>{{ $bank->iban_no ?? '-' }}</td>
                                        @if(Auth::guard('account')->user()->role_id == 1)
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center align-items-center gap-2">
                                                    <!-- Edit button -->
                                                    <button type="button" 
                                                            class="btn btn-sm btn-outline-success edit-btn" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#editBankModal"
                                                            data-id="{{ $bank->id }}"
                                                            data-name="{{ $bank->name }}"
                                                            data-account_no="{{ $bank->account_no }}"
                                                            data-iban_no="{{ $bank->iban_no }}">
                                                        <i class="bx bx-edit-alt"></i> Edit
                                                    </button>

                                                    <!-- Delete form -->
                                                    <form action="{{ route('account.banks.destroy', $bank->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this bank account?')" class="d-inline mb-0">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Bank Account">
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

    <!-- Add Bank Modal -->
    <div class="modal fade" id="addBankModal" tabindex="-1" aria-labelledby="addBankModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark" id="addBankModalLabel">Add Bank Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.banks.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">Bank Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Meezan Bank" required>
                        </div>
                        <div class="mb-3">
                            <label for="account_no" class="form-label fw-semibold">Account Number <span class="text-muted">(Optional)</span></label>
                            <input type="text" name="account_no" id="account_no" class="form-control" placeholder="Enter Account No.">
                        </div>
                        <div class="mb-3">
                            <label for="iban_no" class="form-label fw-semibold">IBAN Number <span class="text-muted">(Optional)</span></label>
                            <input type="text" name="iban_no" id="iban_no" class="form-control" placeholder="Enter IBAN No.">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Bank</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Bank Modal -->
    <div class="modal fade" id="editBankModal" tabindex="-1" aria-labelledby="editBankModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark" id="editBankModalLabel">Edit Bank Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editBankForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_name" class="form-label fw-semibold">Bank Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_account_no" class="form-label fw-semibold">Account Number <span class="text-muted">(Optional)</span></label>
                            <input type="text" name="account_no" id="edit_account_no" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="edit_iban_no" class="form-label fw-semibold">IBAN Number <span class="text-muted">(Optional)</span></label>
                            <input type="text" name="iban_no" id="edit_iban_no" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Bank</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
 <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('.edit-btn').on('click', function() {
                let id = $(this).attr('data-id');
                let name = $(this).attr('data-name');
                let account_no = $(this).attr('data-account-no');
                let iban_no = $(this).attr('data-iban-no');

                let actionUrl = "{{ url('banks') }}/" + id;
                $('#editBankForm').attr('action', actionUrl);

                $('#edit_name').val(name || '');
                $('#edit_account_no').val(account_no || '');
                $('#edit_iban_no').val(iban_no || '');
            });
        });
    </script>

@endsection