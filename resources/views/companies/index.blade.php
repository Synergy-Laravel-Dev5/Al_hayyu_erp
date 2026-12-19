@extends('layout.master')
@section('title', isCompanyUser() ? 'My Company' : 'Companies')
@section('header-title', isCompanyUser() ? 'My Company' : 'Companies')
@section('content')
    <div class="content-page">
        <div class="content">
            <div class="container-fluid">
                <div class="row mt-5">
                    <div class="col-md-12 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 text-uppercase">{{ isCompanyUser() ? 'My Company' : 'All Companies' }}</h6>
                        <div class="mb-1 d-flex gap-2">
                            @unless (isCompanyUser())
                                <a href="{{ route('company.create') }}"
                                    class="btn btn-primary btn-sm d-flex align-items-center gap-1"
                                    style="font-size: 12px; padding: 4px 12px;">
                                    <i data-feather="plus" style="width:14px; height:14px;"></i>
                                    Add Company
                                </a>
                                <a href="{{ route('company.trash') }}"
                                    class="btn btn-outline-danger btn-sm d-flex align-items-center gap-1"
                                    style="font-size: 12px; padding: 4px 12px;">
                                    <i data-feather="trash-2" style="width:14px; height:14px;"></i>
                                    Trash
                                    <span class="badge bg-danger text-white"
                                        style="font-size: 10px;">{{ $trashcount ?? 0 }}</span>
                                </a>
                            @endunless
                        </div>
                    </div>
                </div>
                <hr>
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="datatable" class="table table-bordered dt-responsive nowrap align-middle">
                                <thead class="text-center">
                                    <tr>
                                        <th>S:NO</th>
                                        <th>Company Name</th>
                                        <th>Company Code</th>
                                        <th>Allocated Quota</th>
                                        <th>Booked Pax</th>
                                        <th>Remaining Quota</th>
                                        <th>Established Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody class="text-center">
                                    @foreach ($companies as $company)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $company->display_name ?? ($company->company_name ?? 'N/A') }}</td>
                                            <td><span class="badge bg-light text-dark border">{{ $company->display_code ?? ($company->company_code ?? 'N/A') }}</span></td>
                                            <td><span class="fw-bold text-primary">{{ $company->display_quota ?? $company->allocated_quota }}</span></td>
                                            <td><span class="badge bg-soft-danger text-danger fs-12">{{ $company->display_booked ?? $company->booked_pax_count }}</span></td>
                                            <td><span class="badge bg-soft-success text-success fw-bold fs-12">{{ $company->display_remaining ?? $company->remaining_quota }}</span></td>
                                            <td>{{ $company->established_on ? \Carbon\Carbon::parse($company->established_on)->format('d-M-Y') : 'N/A' }}</td>
                                            <td class="text-center text-center">
                                                <div class="d-inline-flex gap-2">
                                                    <a href="{{ route('company.show', $company->id) }}"
                                                        class="btn btn-outline-primary btn-sm d-flex align-items-center justify-content-center">
                                                        Show
                                                    </a>
                                                    <a href="{{ route('company.edit', $company->id) }}"
                                                        class="btn btn-outline-success btn-sm d-flex align-items-center justify-content-center">
                                                        Edit
                                                    </a>
                                                    @unless (isCompanyUser())
                                                        <form action="{{ route('company.delete', $company->id) }}"
                                                            method="POST"
                                                            onsubmit="return confirm('Are you sure you want to delete this Company?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit"
                                                                class="btn btn-outline-danger btn-sm d-flex align-items-center justify-content-center">
                                                                Delete
                                                            </button>
                                                        </form>
                                                    @endunless
                                                </div>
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
    </div>
@endsection
