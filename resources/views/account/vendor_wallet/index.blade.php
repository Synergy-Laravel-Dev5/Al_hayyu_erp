@extends('account.layout.master')
@section('page_title', 'Vendor Payments')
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
                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                        <h3 class="card-title fs-4 fw-semibold mb-0">Vendor Payments</h3>
                        <div>
                            <a href="{{ route('account.vendor_wallet.create') }}"
                                class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 waves-effect waves-light shadow-sm">
                                <i class="fa fa-plus-circle me-1"></i> Add Transaction
                            </a>
                        </div>
                    </div>
                    <hr>

                    <div class="table-responsive">
                        <table id="datatable" class="table table-bordered table-hover align-middle dt-responsive nowrap w-100" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-nowrap">S.No</th>
                                    <th class="text-nowrap">Date</th>
                                    <th class="text-nowrap">Vendor</th>
                                    <th class="text-nowrap">HGO</th>
                                    <th class="text-nowrap">Reference</th>
                                    <th class="text-nowrap">Vendor Type</th>
                                    <th class="text-nowrap">To Account</th>
                                    <th class="text-nowrap text-end">Amount</th>
                                    <th class="text-nowrap">Reason</th>
                                    <th class="text-nowrap">Hajj Season</th>
                                    <th class="text-nowrap text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($vendors as $vendor)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $vendor->date ? \Carbon\Carbon::parse($vendor->date)->format('d-m-Y') : '-' }}</td>
                                        <td>
                                            <span class="fw-semibold text-primary">
                                                {{ $vendor->vendors->name ?? $vendor->vendor_id }}
                                            </span>
                                        </td>
                                        <td>{{ $vendor->user->name ?? '-' }}</td>
                                        <td><code>{{ $vendor->reference_no }}</code></td>
                                        <td>{{ $vendor->vendorType->vendor_type ?? '-' }}</td>
                                        <td>{{ $vendor->account->name ?? '-' }}</td>
                                        <td class="text-end fw-semibold">{{ number_format((float) str_replace(',', '', $vendor->amount), 2) }}</td>
                                        <td>
                                            <span class="d-inline-block text-truncate" style="max-width: 150px;" title="{{ $vendor->reason }}">
                                                {{ $vendor->reason ?: '-' }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-info-subtle text-info border border-info-subtle">
                                                {{ $vendor->hajjSeason->name ?? 'N/A' }}
                                            </span>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            @if(Auth::guard('account')->user()->role_id == 1)
                                                <div class="d-flex align-items-center justify-content-center gap-1 text-nowrap">
                                                    <a href="{{ route('account.vendor_wallet.edit', $vendor->id) }}" class="btn btn-sm btn-outline-success py-1 px-2" title="Edit Transaction">
                                                        <i class="mdi mdi-pencil"></i>
                                                    </a>
                                                    <form action="{{ route('account.vendor_wallet.destroy', $vendor->id) }}" method="POST" class="d-inline mb-0 delete-form">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2 btn-delete" title="Delete Transaction">
                                                            <i class="mdi mdi-delete"></i>
                                                        </button>
                                                    </form>
                                                </div>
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
    </div>

@endsection
