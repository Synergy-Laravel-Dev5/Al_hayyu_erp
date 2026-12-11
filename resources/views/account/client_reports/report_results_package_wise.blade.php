@extends('account.layout.master')

@section('page_title', 'Client Report Package Wise Results')

@section('main_section')
    <div class="row">
        <div class="col-12">
            <div class="card shadow border-0 rounded-4 overflow-hidden">

                {{-- Card Header --}}
                <div class="card-header d-flex justify-content-between align-items-center bg-gradient bg-primary text-white p-3">
                    <h5 class="mb-0">
                        <i class="fas fa-box me-2"></i> Client Report Package Wise Results
                    </h5>
                    <a href="{{ route('account.client-report.package-wise') }}" class="btn btn-light btn-sm shadow-sm">
                        <i class="fas fa-arrow-left me-1"></i> Back to Filter
                    </a>
                </div>

                {{-- Card Body --}}
                <div class="card-body bg-white">

                    {{-- Report Information --}}
                    <div class="border rounded-3 p-3 mb-4 bg-light shadow-sm">
                        <h6 class="fw-bold text-secondary mb-3">
                            <i class="fas fa-info-circle me-2"></i> Report Information
                        </h6>
                        <div class="row">
                            <div class="col-md-4">
                                <p class="mb-1"><strong>HGO:</strong> {{ $agentName ?? 'N/A' }}</p>
                                <p class="mb-1"><strong>Hajj Season:</strong> {{ $seasonName ?? 'All Seasons' }}</p>
                            </div>
                            <div class="col-md-8">
                                <p class="mb-1">
                                    <strong>Selected Package Amount:</strong> 
                                    @if($selectedPackage === 'all')
                                        All Package Amounts
                                    @else
                                        {{ number_format((float)$selectedPackage, 2) }}
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Packages Count Summary Box --}}
                    <div class="alert alert-info shadow-sm rounded-3 mb-4">
                        <h6 class="fw-bold"><i class="fas fa-calculator me-2"></i> Package Counts Summary</h6>
                        <hr class="my-2">
                        <ul class="mb-0 ps-3">
                            @foreach ($packageCounts as $pkgAmt => $cnt)
                                <li><strong>{{ number_format((float)$pkgAmt, 2) }}</strong> package amount has <strong>{{ $cnt }}</strong> {{ Str::plural('client', $cnt) }}</li>
                            @endforeach
                            @if(count($packageCounts) == 0)
                                <li>No clients found.</li>
                            @endif
                        </ul>
                    </div>

                    {{-- Results Table --}}
                    <div class="table-responsive shadow-sm rounded-3">
                        <table id="packageWiseTable" class="table table-bordered table-hover align-middle text-center mb-0">
                            <thead class="table-primary">
                                <tr>
                                    <th>S.No</th>
                                    <th>Client Name</th>
                                    <th>CNIC</th>
                                    <th>Passport</th>
                                    <th>Application No</th>
                                    <th>Package Amount</th>
                                    <th>Mora 5% Guarantee</th>
                                    <th>HGO</th>
                                    <th>Remarks</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $key = 1; @endphp
                                @forelse($clients as $client)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $client->name }}</td>
                                        <td>{{ $client->cnic ?? '-' }}</td>
                                        <td>{{ $client->passport_no ?? '-' }}</td>
                                        <td>{{ $client->application_no ?? '-' }}</td>
                                        <td class="fw-bold">{{ number_format($client->package_amount, 2) }}</td>
                                        <td class="fw-bold text-primary">{{ number_format($client->mora_guarantee ?? ($client->package_amount * 0.05), 2) }}</td>
                                        <td>{{ $client->agent->name ?? '-' }}</td>
                                        <td>{{ $client->payments->sortByDesc('created_at')->first()->id_card ?? '-' }}</td>
                                        <td>
                                            <a href="{{ route('account.client-report.detail', $client->id) }}"
                                                class="btn btn-sm btn-outline-info">
                                                <i class="fas fa-search"></i> Detail
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">
                                            <i class="fas fa-folder-open me-2"></i> No records found
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                </div> {{-- End Card Body --}}
            </div>
        </div>
    </div>
@endsection
