@extends('account.layout.master')

@section('page_title', 'Bank To Bank Transfer')

@section('main_section')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bx bx-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li><i class="bx bx-error-circle me-1"></i> {{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="container-fluid py-2">

        {{-- Top Header Section --}}
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">
                    <i class="bx bx-transfer-alt text-primary me-2"></i> Bank To Bank Transfer
                </h3>
                <p class="text-muted small mb-0">Transfer funds between Munazzam bank accounts safely without affecting agent ledgers.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('account.banks.report') }}" class="btn btn-outline-info rounded-pill px-3">
                    <i class="bx bx-file me-1"></i> View Bank Report
                </a>
                <a href="{{ route('account.banks.transfer.create') }}" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                    <i class="bx bx-plus me-1"></i> New Bank Transfer
                </a>
            </div>
        </div>

        {{-- Bank Balance Quick Overview Cards --}}
        <div class="row g-3 mb-4">
            @foreach($banks as $bank)
                <div class="col-md-4 col-sm-6">
                    <div class="card shadow-sm border-0 rounded-4 h-100" style="border-left: 4px solid #0284c7 !important;">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted small fw-semibold text-uppercase d-block mb-1">{{ $bank->name }}</span>
                                <h4 class="fw-bold {{ ($bankBalances[$bank->id] ?? 0) < 0 ? 'text-danger' : 'text-dark' }} mb-0">PKR {{ number_format($bankBalances[$bank->id] ?? 0, 2) }}</h4>
                                <small class="text-muted">A/C: {{ $bank->account_no ?? 'N/A' }}</small>
                            </div>
                            <div class="p-3 bg-primary bg-opacity-10 rounded-circle text-primary">
                                <i class="bx bx-building-house bx-sm"></i>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Transfer History Table --}}
        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="card-header bg-white p-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0 fs-6 fw-bold text-dark">
                    <i class="bx bx-history text-primary me-2"></i> Bank Transfer History
                </h5>
                <span class="badge bg-secondary rounded-pill px-3 py-1">{{ $transferRecords->count() }} Transfers</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="datatable" class="table table-hover table-bordered mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Date</th>
                                <th>Reference No</th>
                                <th>From Bank (Source)</th>
                                <th>To Bank (Destination)</th>
                                <th class="text-end text-primary">Transferred Amount</th>
                                <th>Hajj Season</th>
                                <th>Proof of Payment</th>
                                <th>Remarks / Description</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transferRecords as $refNo => $pair)
                                @php
                                    $outflow = $pair->firstWhere('transaction_type', 'Credit');
                                    $inflow = $pair->firstWhere('transaction_type', 'Debit');
                                    $date = $outflow->transaction_date ?? ($inflow->transaction_date ?? null);
                                    $season = $outflow->hajjSeason->name ?? ($inflow->hajjSeason->name ?? '-');
                                    $amount = $outflow->amount ?? ($inflow->amount ?? 0);
                                    $image = $outflow->image ?? ($inflow->image ?? null);
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="fw-semibold">
                                        {{ $date ? \Carbon\Carbon::parse($date)->format('d-m-Y') : '-' }}
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border font-monospace">{{ $refNo }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-danger-subtle text-danger border border-danger px-2 py-1 rounded-pill">
                                            <i class="bx bx-up-arrow-alt me-1"></i>
                                            {{ $outflow->bank->name ?? 'N/A' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success-subtle text-success border border-success px-2 py-1 rounded-pill">
                                            <i class="bx bx-down-arrow-alt me-1"></i>
                                            {{ $inflow->bank->name ?? 'N/A' }}
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold text-dark fs-6">
                                        PKR {{ number_format($amount, 2) }}
                                    </td>
                                    <td>
                                        <span class="badge bg-info-subtle text-info border border-info rounded-pill px-2 py-1">
                                            {{ $season }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if($image)
                                            <div class="btn-group" role="group">
                                                <a href="{{ asset('assets/agent_transactions/' . $image) }}" 
                                                   target="_blank" 
                                                   class="btn btn-sm btn-outline-primary rounded-start-pill px-2 py-1" 
                                                   title="Open in new tab">
                                                    <i class="bx bx-link-external me-1"></i> View
                                                </a>
                                                <button type="button" 
                                                        class="btn btn-sm btn-primary rounded-end-pill px-2 py-1 view-proof-btn" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#proofModal" 
                                                        data-file="{{ asset('assets/agent_transactions/' . $image) }}"
                                                        data-ext="{{ strtolower(pathinfo($image, PATHINFO_EXTENSION)) }}"
                                                        title="Quick Preview Modal">
                                                    <i class="bx bx-show"></i>
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-muted small">No File</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">
                                        {{ $outflow->reason ?? ($inflow->reason ?? '-') }}
                                    </td>
                                    <td class="text-center">
                                        <form action="{{ route('account.banks.transfer.destroy', $refNo) }}" method="POST" onsubmit="return confirm('Are you sure you want to reverse/delete this bank transfer?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3" title="Reverse / Delete Transfer">
                                                <i class="bx bx-trash"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center text-muted py-5">
                                        <i class="bx bx-transfer-alt bx-lg text-secondary mb-2"></i>
                                        <p class="mb-0">No Bank to Bank transfers recorded yet.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    {{-- Proof of Payment Modal Viewer --}}
    <div class="modal fade" id="proofModal" tabindex="-1" aria-labelledby="proofModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="border-radius: 12px;">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-dark" id="proofModalLabel">
                        <i class="bx bx-receipt text-primary me-2"></i> Proof of Payment
                    </h5>
                    <div class="d-flex align-items-center gap-2">
                        <a id="proofDownloadBtn" href="#" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                            <i class="bx bx-link-external me-1"></i> Open in New Tab
                        </a>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body text-center p-3">
                    <div id="imagePreviewContainer" style="display: none;">
                        <img id="proofImageElement" src="" alt="Proof of Payment" class="img-fluid rounded shadow-sm" style="max-height: 520px; object-fit: contain;">
                    </div>
                    <div id="pdfPreviewContainer" style="display: none;">
                        <iframe id="proofPdfElement" src="" width="100%" height="520px" frameborder="0" class="rounded border"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            $(document).on('click', '.view-proof-btn', function() {
                var fileUrl = $(this).data('file');
                var fileExt = $(this).data('ext');

                $('#proofDownloadBtn').attr('href', fileUrl);

                if (fileExt === 'pdf') {
                    $('#imagePreviewContainer').hide();
                    $('#pdfPreviewContainer').show();
                    $('#proofPdfElement').attr('src', fileUrl);
                } else {
                    $('#pdfPreviewContainer').hide();
                    $('#imagePreviewContainer').show();
                    $('#proofImageElement').attr('src', fileUrl);
                }
            });
        });
    </script>
@endsection
