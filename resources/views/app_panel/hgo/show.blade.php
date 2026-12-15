@extends('app_panel.layout.master')

@section('title', 'HGO Details')
@section('header-title', 'HGO Details')

@section('content')
    <div class="content-page">
        <div class="content">
            <div class="container">

                <div class="py-3 d-flex align-items-sm-center flex-sm-row flex-column justify-content-between">
                    <div class="flex-grow-1">
                        <h4 class="fs-18 fw-semibold m-0">HGO Profile: {{ $hgo->company_name ?? $hgo->name }}</h4>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('app.hgo.edit', $hgo->id) }}" class="btn btn-success btn-sm">
                            <i class="mdi mdi-pencil me-1"></i> Edit HGO
                        </a>
                        <a href="{{ route('app.hgo.index') }}" class="btn btn-secondary btn-sm">
                            <i class="mdi mdi-arrow-left me-1"></i> Back to HGO List
                        </a>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-5">
                        <div class="card">
                            <div class="card-body text-center">
                                @if($hgo->logo_url)
                                    <img src="{{ $hgo->logo_url }}" alt="Logo" style="width: 90px; height: 90px; object-fit: contain;" class="rounded-circle border p-1 mx-auto mb-3">
                                @else
                                    <div class="avatar-lg mx-auto mb-3">
                                        <div class="avatar-title bg-primary text-white rounded-circle fs-24 fw-bold" style="width: 70px; height: 70px; line-height: 70px; margin: 0 auto;">
                                            {{ strtoupper(substr($hgo->company_name ?? $hgo->name ?? 'H', 0, 1)) }}
                                        </div>
                                    </div>
                                @endif

                                <h5 class="mb-1 fw-bold">{{ $hgo->company_name ?? $hgo->name }}</h5>
                                <p class="text-muted mb-2"><i class="mdi mdi-account me-1"></i>Contact: {{ $hgo->name }}</p>
                                
                                @if($hgo->status == 'active' || $hgo->status == '1')
                                    <span class="badge bg-success px-3 py-1 font-size-12">Active Partner</span>
                                @else
                                    <span class="badge bg-danger px-3 py-1 font-size-12">Inactive</span>
                                @endif

                                <hr class="my-3">

                                <div class="text-start">
                                    <p class="mb-2"><strong>Email Address:</strong> {{ $hgo->email }}</p>
                                    <p class="mb-2"><strong>Phone Number:</strong> {{ $hgo->phone ?? 'N/A' }}</p>
                                    <p class="mb-2"><strong>User Type:</strong> <span class="badge bg-primary-subtle text-primary border">{{ strtoupper($hgo->user_type ?? 'HGO') }}</span></p>
                                    <p class="mb-0"><strong>Registered On:</strong> {{ $hgo->created_at ? $hgo->created_at->format('d M Y, h:i A') : 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">App Account & Activity Overview</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-bordered mb-0">
                                    <tbody>
                                        <tr>
                                            <th style="width: 35%; background: #f8f9fa;">Account ID</th>
                                            <td>#{{ $hgo->id }}</td>
                                        </tr>
                                        <tr>
                                            <th style="background: #f8f9fa;">Company / Business Name</th>
                                            <td><strong>{{ $hgo->company_name ?? $hgo->name }}</strong></td>
                                        </tr>
                                        <tr>
                                            <th style="background: #f8f9fa;">Representative Name</th>
                                            <td>{{ $hgo->name }}</td>
                                        </tr>
                                        <tr>
                                            <th style="background: #f8f9fa;">Login Email</th>
                                            <td>{{ $hgo->email }}</td>
                                        </tr>
                                        <tr>
                                            <th style="background: #f8f9fa;">Contact Phone</th>
                                            <td>{{ $hgo->phone ?? 'Not provided' }}</td>
                                        </tr>
                                        <tr>
                                            <th style="background: #f8f9fa;">Registration Source</th>
                                            <td><span class="badge bg-info">Al-Hayyu Mobile App</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection
