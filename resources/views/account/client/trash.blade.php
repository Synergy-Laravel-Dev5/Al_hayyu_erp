@extends('account.layout.master')

@section('main_section')
    {{-- Success & Error Messages --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm rounded-3">
                <div class="card-body">
                    {{-- Header --}}
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h3 class="card-title fs-4 fw-semibold mb-0">
                            <i class="fa fa-trash-alt me-2 text-danger"></i> Clients Trash
                        </h3>
                        <a href="{{ route('account.clients.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-arrow-left me-1"></i> Back to Clients
                        </a>
                    </div>
                    <hr>

                    {{-- Table --}}
                    <div class="table-responsive">
                        <table id="datatable" class="table table-bordered dt-responsive nowrap w-100">
                            <thead class="table-light">
                                <tr>
                                    <th>S.No</th>
                                    <th>Name</th>
                                    <th>CNIC</th>
                                    <th>Application No</th>
                                    <th>Receipt No </th>
                                    <th>HGOMIS App #</th>
                                    <th>Passport #</th>
                                    <th>Package Amount</th>
                                    <th>HGO/Operator</th>
                                    <th>Deleted At</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($clients as $client)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $client->name }}</td>
                                        <td>{{ $client->cnic }}</td>
                                        <td>{{ $client->application_no }}</td>
                                        <td>{{ $client->receipt_no }}</td>
                                        <td>{{ $client->hgomis_app_no }}</td>
                                        <td>{{ $client->passport_no }}</td>
                                        <td>
                                            <span class="badge bg-primary">
                                                {{ number_format($client->package_amount, 2) }}
                                            </span>
                                        </td>
                                        <td>{{ $client->agent->name ?? '-' }}</td>
                                        <td>{{ $client->deleted_at->format('Y-m-d H:i') }}</td>
                                        <td class="text-center">
                                            <a href="{{ route('account.clients.restore', $client->id) }}"
                                                class="btn btn-success btn-sm me-1" title="Restore">
                                                <i class="fa fa-redo-alt"></i> Restore
                                            </a>
                                            <form action="{{ route('account.clients.forceDelete', $client->id) }}" method="POST"
                                                style="display:inline;"
                                                onsubmit="return confirm('Are you sure you want to permanently delete this client? This cannot be undone!')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm"
                                                    title="Delete Permanently">
                                                    <i class="fa fa-trash"></i> Delete Permanently
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="text-center text-muted py-3">No soft-deleted clients
                                            found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
