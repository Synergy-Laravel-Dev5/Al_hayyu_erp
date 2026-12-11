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
                            <i class="bx bx-store-alt text-primary me-2"></i>Bank Accounts (Munnazzam Banks)
                        </h3>
                        @if(Auth::guard('account')->user()->role_id == 1)
                            <button type="button" class="btn btn-primary btn-sm waves-effect waves-light" data-bs-toggle="modal" data-bs-target="#addAccountModal">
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
                                    <th>Bank/Account Name</th>
                                    <th>Account Number</th>
                                    <th>IBAN Number</th>
                                    <th class="text-end">Balance</th>
                                    @if(Auth::guard('account')->user()->role_id == 1)
                                        <th class="text-center">Action</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($accounts as $account)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td><span class="fw-semibold text-dark">{{ $account->name }}</span></td>
                                        <td>{{ $account->account_no ?? '-' }}</td>
                                        <td>{{ $account->iban_no ?? '-' }}</td>
                                        <td class="text-end fw-bold text-primary">{{ number_format($account->balance, 2) }}</td>
                                        @if(Auth::guard('account')->user()->role_id == 1)
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center align-items-center gap-2">
                                                    <!-- Edit button -->
                                                    <button type="button" 
                                                            class="btn btn-sm btn-outline-success edit-btn" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#editAccountModal"
                                                            data-id="{{ $account->id }}"
                                                            data-name="{{ $account->name }}"
                                                            data-balance="{{ $account->balance }}"
                                                            data-account_no="{{ $account->account_no }}"
                                                            data-iban_no="{{ $account->iban_no }}"
                                                            title="Edit Bank Account">
                                                        <i class="mdi mdi-pencil"></i>
                                                    </button>

                                                    <!-- Delete form -->
                                                    <form action="{{ route('account.accounts.destroy', $account->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this bank account?')" class="d-inline mb-0">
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

    <!-- Add Account Modal -->
    <div class="modal fade" id="addAccountModal" tabindex="-1" aria-labelledby="addAccountModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark" id="addAccountModalLabel">Add Bank Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('account.accounts.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">Bank / Account Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control" placeholder="e.g. Meezan Bank PKR" required>
                        </div>
                        <div class="mb-3">
                            <label for="account_no" class="form-label fw-semibold">Account Number <span class="text-muted">(Optional)</span></label>
                            <input type="text" name="account_no" id="account_no" class="form-control" placeholder="Enter Account No.">
                        </div>
                        <div class="mb-3">
                            <label for="iban_no" class="form-label fw-semibold">IBAN Number <span class="text-muted">(Optional)</span></label>
                            <input type="text" name="iban_no" id="iban_no" class="form-control" placeholder="Enter IBAN No.">
                        </div>
                        <div class="mb-3">
                            <label for="balance" class="form-label fw-semibold">Initial Balance <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="balance" id="balance" class="form-control" value="0.00" required>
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

    <!-- Edit Account Modal -->
    <div class="modal fade" id="editAccountModal" tabindex="-1" aria-labelledby="editAccountModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark" id="editAccountModalLabel">Edit Bank Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editAccountForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_name" class="form-label fw-semibold">Bank / Account Name <span class="text-danger">*</span></label>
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
                        <div class="mb-3">
                            <label for="edit_balance" class="form-label fw-semibold">Balance <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="balance" id="edit_balance" class="form-control" required>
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

    <script>
        $(document).ready(function() {
            $('.edit-btn').on('click', function() {
                let id = $(this).data('id');
                let name = $(this).data('name');
                let balance = $(this).data('balance');
                let account_no = $(this).data('account_no');
                let iban_no = $(this).data('iban_no');

                let actionUrl = "{{ url('account/accounts') }}/" + id;
                $('#editAccountForm').attr('action', actionUrl);

                $('#edit_name').val(name);
                $('#edit_balance').val(balance);
                $('#edit_account_no').val(account_no);
                $('#edit_iban_no').val(iban_no);
            });
        });
    </script>

@endsection
