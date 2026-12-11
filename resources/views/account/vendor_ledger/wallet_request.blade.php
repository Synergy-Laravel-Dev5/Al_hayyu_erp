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
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="card-title fs-4 fw-semibold">Vendor Request Transactions</h3>
                    </div>


                    <hr>

                    <table id="datatable" class="table table-bordered dt-responsive nowrap w-100">
                        <thead>
                            <tr>
                                <th>S No.</th>
                                <th>Date</th>
                                <th>Vendor</th>
                                <th>HGO</th>
                                <th>Vendor Type</th>
                                <th>To Account</th>
                                <th>Amount</th>
                                <th>Reason</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($vendors as $vendor)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $vendor->date }}</td>
                                <td>{{ $vendor->vendors->name ?? $vendor->vendor_id }}</td>
                                <td>{{ $vendor->user->name }}</td>
                                <td>{{ $vendor->vendorType->vendor_type ?? $vendor->vendor_id }}</td>
                                <td>{{ $vendor->account->name }}</td>
                                <td>{{ $vendor->amount }}</td>
                                <td>{{ $vendor->reason }}</td>
                                @if(Auth::guard('account')->user()->role_id == 1)
                                <td class="d-flex align-items-center">
                                    <!-- Reject Transaction Button -->
                                    <form action="{{ route('account.walletrequest.reject', $vendor->id) }}" method="POST" style="display:inline;">
                                        @csrf
                                        @method('POST')
                                        <button type="submit" class="btn btn-danger btn-sm me-1" title="Reject Transaction">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>

                                    <!-- Accept Transaction Button -->
                                    <form action="{{ route('account.walletrequest.accept', $vendor->id) }}" method="POST" style="display:inline;">
                                        @csrf
                                        @method('POST')
                                        <!-- Hidden Input Fields -->
                                        <input type="hidden" name="agent_id" value="{{ $vendor->user_id }}">
                                        <input type="hidden" name="account_id" value="{{ $vendor->account_id }}">
                                        <input type="hidden" name="amount" value="{{ $vendor->amount }}">
                                        <input type="hidden" name="currency" value="{{ $vendor->currency }}">
                                        <input type="hidden" name="transaction_type" value="{{ $vendor->transaction_type }}">
                                        <input type="hidden" name="reason" value="{{ $vendor->reason }}">
                                        <input type="hidden" name="roe" value="{{ $vendor->roe }}">
                                        <input type="hidden" name="tax" value="{{ $vendor->tax ?? 0 }}">
                                        <button type="submit" class="btn btn-success btn-sm" title="Accept Transaction">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                </td>
                            @endif

                            @if(Auth::guard('account')->user()->role_id == 2)
                                <td class="d-flex align-items-center">
                                    <!-- Edit Button for Role ID 2 -->
                                    <a href="{{ route('account.vendor_wallet.edit', $vendor->id) }}" class="btn btn-sm btn-success ms-1" title="Edit Transaction">
                                        <i class="fas fa-edit"></i>
                                    </a>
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
@endsection
