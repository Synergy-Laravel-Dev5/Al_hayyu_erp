@extends('layout.master')

@section('title', 'Hotel Accommodation Detail')
@section('header-title', 'Hotel Accommodation Detail')

@section('content')
    <div class="content-page">
        <div class="content">
            <div class="container-fluid">

                <!-- PAGE TITLE -->
                <div class="py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <h4 class="fs-18 fw-semibold m-0 text-primary">
                            <i class="mdi mdi-office-building-marker me-1"></i> {{ $accommodation->hotel_name }}
                        </h4>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('room-allocation.index', ['hotel_accommodation_id' => $accommodation->id]) }}" class="btn btn-success btn-sm">
                            <i class="mdi mdi-door-open me-1"></i> Room Allocation Workspace
                        </a>
                        <a href="{{ route('hotel-accommodation.edit', $accommodation->id) }}" class="btn btn-primary btn-sm">
                            <i class="mdi mdi-pencil me-1"></i> Edit
                        </a>
                        <a href="{{ route('hotel-accommodation.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="mdi mdi-arrow-left me-1"></i> Back to List
                        </a>
                    </div>
                </div>

                <!-- SUCCESS MESSAGE -->
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show fs-13" role="alert">
                        <i class="mdi mdi-check-circle me-1"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="row">
                    <!-- Main Details Card: Full Width -->
                    <div class="col-12">
                        <div class="card border-0 shadow-sm mb-3">
                            <div
                                class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 fs-15 fw-semibold text-dark">
                                    <i class="mdi mdi-information-outline me-1 text-primary"></i> Hotel Accommodation Detail
                                </h5>
                                <div class="d-flex align-items-center gap-2">
                                    <span
                                        class="badge {{ $accommodation->accommodation_type === 'Hotel' ? 'bg-soft-primary text-primary' : 'bg-soft-warning text-warning' }} px-3 py-1 fs-12">
                                        {{ $accommodation->accommodation_type }}
                                    </span>
                                    {{-- <form action="{{ route('hotel-accommodation.delete', $accommodation->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this accommodation?');" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-xs" title="Delete Accommodation">
                                        <i class="mdi mdi-trash-can-outline me-1"></i> Delete
                                    </button>
                                </form> --}}
                                </div>
                            </div>

                            <div class="card-body p-4">
                                <div class="row g-3">
                                    <!-- 1) Hotel Name -->
                                    <div class="col-md-4 col-sm-6">
                                        <label class="text-muted fs-12 fw-semibold d-block mb-1">Hotel Name</label>
                                        <span class="fs-15 fw-bold text-dark">{{ $accommodation->hotel_name }}</span>
                                    </div>

                                    <!-- 2) Accommodation Type -->
                                    <div class="col-md-4 col-sm-6">
                                        <label class="text-muted fs-12 fw-semibold d-block mb-1">Accommodation Type</label>
                                        <span
                                            class="fs-14 fw-semibold text-dark">{{ $accommodation->accommodation_type }}</span>
                                    </div>

                                    <!-- 3) City -->
                                    <div class="col-md-4 col-sm-6">
                                        <label class="text-muted fs-12 fw-semibold d-block mb-1">City</label>
                                        <span class="badge bg-soft-success text-success fs-13 px-2 py-1">
                                            {{ $accommodation->city_display }}
                                        </span>
                                    </div>

                                    <!-- 4) Concern Person -->
                                    <div class="col-md-4 col-sm-6">
                                        <label class="text-muted fs-12 fw-semibold d-block mb-1">Concern Person</label>
                                        <span class="fs-14 text-dark">{{ $accommodation->concern_person ?: '—' }}</span>
                                    </div>

                                    <!-- 5) Contact No -->
                                    <div class="col-md-4 col-sm-6">
                                        <label class="text-muted fs-12 fw-semibold d-block mb-1">Contact No</label>
                                        @if ($accommodation->contact_no)
                                            <a href="tel:{{ $accommodation->contact_no }}"
                                                class="fs-14 text-primary text-decoration-none">
                                                {{ $accommodation->contact_no }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>

                                    <!-- 6) Floor No -->
                                    <div class="col-md-4 col-sm-6">
                                        <label class="text-muted fs-12 fw-semibold d-block mb-1">Floor No(s)</label>
                                        <span class="fs-14 text-dark">{{ $accommodation->floor_no ?: '—' }}</span>
                                    </div>

                                    <!-- 7) Room Type -->
                                    <div class="col-md-4 col-sm-6">
                                        <label class="text-muted fs-12 fw-semibold d-block mb-1">Room Type</label>
                                        <span
                                            class="badge bg-soft-primary text-primary fs-13 px-2 py-1">{{ $accommodation->room_type ?: '—' }}</span>
                                    </div>

                                    <!-- 8) Number of Rooms -->
                                    <div class="col-md-4 col-sm-6">
                                        <label class="text-muted fs-12 fw-semibold d-block mb-1">Total Rooms</label>
                                        <span
                                            class="fs-14 fw-semibold text-dark">{{ $accommodation->number_of_rooms ?? (is_array($accommodation->room_numbers) ? count($accommodation->room_numbers) : '—') }}</span>
                                    </div>

                                    <!-- 9) Google Map Link -->
                                    <div class="col-md-4 col-sm-6">
                                        <label class="text-muted fs-12 fw-semibold d-block mb-1">Google Map Link</label>
                                        @if ($accommodation->google_map_link)
                                            <a href="{{ $accommodation->google_map_link }}" target="_blank"
                                                class="btn btn-sm btn-outline-danger">
                                                <i class="mdi mdi-map-marker me-1"></i> Open Google Map
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </div>

                                    <!-- 10) Address -->
                                    <div class="col-12">
                                        <label class="text-muted fs-12 fw-semibold d-block mb-1">Address</label>
                                        <p class="fs-14 text-dark mb-0 bg-light p-2 rounded">
                                            {{ $accommodation->address ?: '—' }}
                                        </p>
                                    </div>

                                    <!-- Detailed Floor & Room Breakdown Table -->
                                    <div class="col-12 mt-3 pt-3 border-top">
                                        <label class="text-dark fs-14 fw-bold d-block mb-2">
                                            <i class="mdi mdi-layers-outline me-1 text-primary"></i> Floor & Room Allocation
                                            Breakdown
                                        </label>
                                        <div class="table-responsive">
                                            <table class="table table-bordered  align-middle mb-0 fs-13">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th style="width: 50px;" class="text-center">#</th>
                                                        <th style="width: 180px;">Floor No</th>
                                                        <th style="width: 180px;">Room Type</th>
                                                        <th style="width: 140px;" class="text-center">No. of Rooms</th>
                                                        <th>Room Numbers</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @if (!empty($accommodation->floor_details) && is_array($accommodation->floor_details))
                                                        @foreach ($accommodation->floor_details as $fIdx => $fDetail)
                                                            <tr>
                                                                <td class="text-center text-muted fw-bold">
                                                                    {{ $fIdx + 1 }}</td>
                                                                <td class="fw-semibold text-dark">
                                                                    {{ $fDetail['floor_no'] ?? '—' }}</td>
                                                                <td>
                                                                    @if (!empty($fDetail['room_type']))
                                                                        <span
                                                                            class="badge bg-soft-primary text-primary">{{ $fDetail['room_type'] }}</span>
                                                                    @else
                                                                        <span class="text-muted">—</span>
                                                                    @endif
                                                                </td>
                                                                <td class="text-center fw-bold">
                                                                    {{ $fDetail['number_of_rooms'] ?? (isset($fDetail['room_numbers']) ? count($fDetail['room_numbers']) : '—') }}
                                                                </td>
                                                                <td>
                                                                    @if (!empty($fDetail['room_numbers']) && is_array($fDetail['room_numbers']) && count($fDetail['room_numbers']) > 0)
                                                                        <div class="d-flex flex-wrap gap-1">
                                                                            @foreach ($fDetail['room_numbers'] as $fRn)
                                                                                <span
                                                                                    class="badge bg-light text-primary border fs-12 px-2 py-1">Room
                                                                                    {{ $fRn }}</span>
                                                                            @endforeach
                                                                        </div>
                                                                    @else
                                                                        <span class="text-muted">—</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    @else
                                                        <tr>
                                                            <td class="text-center text-muted fw-bold">1</td>
                                                            <td class="fw-semibold text-dark">
                                                                {{ $accommodation->floor_no ?: '—' }}</td>
                                                            <td>
                                                                @if ($accommodation->room_type)
                                                                    <span
                                                                        class="badge bg-soft-primary text-primary">{{ $accommodation->room_type }}</span>
                                                                @else
                                                                    <span class="text-muted">—</span>
                                                                @endif
                                                            </td>
                                                            <td class="text-center fw-bold">
                                                                {{ $accommodation->number_of_rooms ?? (is_array($accommodation->room_numbers) ? count($accommodation->room_numbers) : '—') }}
                                                            </td>
                                                            <td>
                                                                @if (
                                                                    !empty($accommodation->room_numbers) &&
                                                                        is_array($accommodation->room_numbers) &&
                                                                        count($accommodation->room_numbers) > 0)
                                                                    <div class="d-flex flex-wrap gap-1">
                                                                        @foreach ($accommodation->room_numbers as $rnum)
                                                                            <span
                                                                                class="badge bg-light text-primary border fs-12 px-2 py-1">Room
                                                                                {{ $rnum }}</span>
                                                                        @endforeach
                                                                    </div>
                                                                @elseif($accommodation->room_no)
                                                                    <span
                                                                        class="fs-13 text-dark">{{ $accommodation->room_no }}</span>
                                                                @else
                                                                    <span class="text-muted">—</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endif
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Documents Card at the Bottom (Full Width) -->
                    @php
                        $docList = [
                            [
                                'label' => '1- Hotel/ Accommodation Agreement',
                                'file' => $accommodation->agreement_file,
                                'badge' => 'Agreement',
                            ],
                            [
                                'label' => '2- Tasreeh (License)',
                                'file' => $accommodation->tasreeh_file,
                                'badge' => 'Tasreeh',
                            ],
                            [
                                'label' => '3- Tasneef (License)',
                                'file' => $accommodation->tasneef_file,
                                'badge' => 'Tasneef',
                            ],
                            [
                                'label' => '4- Curukey (Room Plan of Hotel/Building)',
                                'file' => $accommodation->curukey_file,
                                'badge' => 'Curukey',
                            ],
                            [
                                'label' => '5- Hotel Card',
                                'file' => $accommodation->hotel_card_file,
                                'badge' => 'Hotel Card',
                            ],
                        ];
                    @endphp

                    <div class="col-12">
                        <div class="card border-0 shadow-sm mb-3">
                            <div
                                class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                                <h5 class="mb-0 fs-15 fw-semibold text-dark">
                                    <i class="mdi mdi-file-document-multiple-outline me-1 text-primary"></i> Documents
                                </h5>
                                <span class="badge bg-soft-info text-info fs-12">
                                    {{ collect($docList)->whereNotNull('file')->count() }} / {{ count($docList) }}
                                    Uploaded
                                </span>
                            </div>
                            <div class="card-body p-4">
                                <div class="row g-3">
                                    @foreach ($docList as $doc)
                                        @php
                                            $hasFile = !empty($doc['file']);
                                            $fileUrl = $hasFile ? asset($doc['file']) : null;
                                            $ext = $hasFile
                                                ? strtolower(pathinfo($doc['file'], PATHINFO_EXTENSION))
                                                : '';
                                            $isPdf = in_array($ext, ['pdf']);
                                            $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg']);
                                        @endphp
                                        <div class="col-md-6 col-lg-4">
                                            <div
                                                class="p-3 border rounded h-100 d-flex flex-column justify-content-between {{ $hasFile ? 'bg-white' : 'bg-light text-muted' }}">
                                                <div class="d-flex align-items-start gap-2 mb-3">
                                                    <div class="rounded d-flex align-items-center justify-content-center text-white"
                                                        style="width: 38px; height: 38px; min-width: 38px; background-color: {{ $hasFile ? ($isPdf ? '#e05260' : ($isImg ? '#287F71' : '#4a5568')) : '#adb5bd' }};">
                                                        @if ($isPdf)
                                                            <span class="fs-11 fw-bold">PDF</span>
                                                        @elseif($isImg)
                                                            <i class="mdi mdi-image fs-18"></i>
                                                        @elseif($hasFile)
                                                            <i class="mdi mdi-file-document fs-18"></i>
                                                        @else
                                                            <i class="mdi mdi-file-hidden fs-18"></i>
                                                        @endif
                                                    </div>
                                                    <div class="overflow-hidden flex-grow-1">
                                                        <span class="fw-semibold fs-13 text-dark d-block text-truncate"
                                                            title="{{ $doc['label'] }}">
                                                            {{ $doc['label'] }}
                                                        </span>
                                                        <small class="text-muted fs-11">
                                                            @if ($hasFile)
                                                                <span class="badge bg-soft-success text-success">Uploaded
                                                                    ({{ strtoupper($ext) }})
                                                                </span>
                                                            @else
                                                                <span class="badge bg-soft-secondary text-muted">Not
                                                                    Uploaded</span>
                                                            @endif
                                                        </small>
                                                    </div>
                                                </div>

                                                <div class="d-flex gap-2">
                                                    @if ($hasFile)
                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-primary flex-fill btn-view-doc"
                                                            data-title="{{ $doc['label'] }}"
                                                            data-url="{{ $fileUrl }}"
                                                            data-ext="{{ $ext }}"
                                                            data-type="{{ $isPdf ? 'pdf' : ($isImg ? 'image' : 'other') }}">
                                                            <i class="mdi mdi-eye me-1"></i> View
                                                        </button>
                                                        <a href="{{ $fileUrl }}" download
                                                            class="btn btn-sm btn-primary flex-fill text-center">
                                                            <i class="mdi mdi-download me-1"></i> Download
                                                        </a>
                                                    @else
                                                        <button type="button"
                                                            class="btn btn-sm btn-light text-muted w-100" disabled>
                                                            No Document
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DOCUMENT VIEWER MODAL -->
                <div class="modal fade" id="documentViewerModal" tabindex="-1"
                    aria-labelledby="documentViewerModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-xl">
                        <div class="modal-content border-0 shadow-lg">
                            <div
                                class="modal-header bg-light py-2 px-3 border-bottom d-flex align-items-center justify-content-between">
                                <h6 class="modal-title fw-bold text-dark d-flex align-items-center gap-2 mb-0"
                                    id="documentViewerModalLabel">
                                    <i class="mdi mdi-file-eye-outline text-primary fs-18"></i>
                                    <span id="modalDocTitle">Document Preview</span>
                                </h6>
                                <div class="d-flex align-items-center gap-2">
                                    <a href="#" id="modalDocDownloadBtn" download class="btn btn-xs btn-primary">
                                        <i class="mdi mdi-download me-1"></i> Download
                                    </a>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
                                </div>
                            </div>
                            <div class="modal-body p-0 bg-dark d-flex align-items-center justify-content-center"
                                style="min-height: 520px; max-height: 78vh;">
                                <div id="modalDocContent"
                                    class="w-100 h-100 d-flex align-items-center justify-content-center p-2"></div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const viewerModalEl = document.getElementById('documentViewerModal');
            const modalTitle = document.getElementById('modalDocTitle');
            const modalContent = document.getElementById('modalDocContent');
            const modalDownloadBtn = document.getElementById('modalDocDownloadBtn');

            let viewerModal = null;
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                viewerModal = new bootstrap.Modal(viewerModalEl);
            }

            document.querySelectorAll('.btn-view-doc').forEach(btn => {
                btn.addEventListener('click', function() {
                    const title = this.getAttribute('data-title') || 'Document Preview';
                    const url = this.getAttribute('data-url');
                    const type = this.getAttribute('data-type');
                    const ext = this.getAttribute('data-ext') || '';

                    modalTitle.textContent = title;
                    modalDownloadBtn.href = url;
                    modalDownloadBtn.setAttribute('download', title.replace(/[^a-zA-Z0-9_-]/g,
                        '_') + '.' + ext);

                    modalContent.innerHTML = '';

                    if (type === 'image') {
                        modalContent.innerHTML =
                            `<img src="${url}" alt="${title}" class="img-fluid rounded" style="max-height: 74vh; object-fit: contain;">`;
                    } else if (type === 'pdf') {
                        modalContent.innerHTML =
                            `<iframe src="${url}" class="w-100" style="height: 74vh; border: none; border-radius: 4px;" title="${title}"></iframe>`;
                    } else {
                        modalContent.innerHTML = `
                        <div class="text-center text-white py-5">
                            <i class="mdi mdi-file-document-outline display-4 text-warning mb-3"></i>
                            <h5 class="text-white">${title}</h5>
                            <p class="text-muted fs-13">Direct preview not available for this file type (.${ext}).</p>
                            <a href="${url}" download class="btn btn-primary mt-2">
                                <i class="mdi mdi-download me-1"></i> Download File
                            </a>
                        </div>
                    `;
                    }

                    if (viewerModal) {
                        viewerModal.show();
                    } else {
                        $('#documentViewerModal').modal('show');
                    }
                });
            });
        });
    </script>
@endsection
