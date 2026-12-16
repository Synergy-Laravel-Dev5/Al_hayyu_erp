<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ReportExportHelpers;
use App\Models\Booking;
use App\Models\BookingHotel;
use App\Models\BookingPerson;
use App\Models\Hotel;
use App\Models\Package;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class HotelPersonReportController extends Controller
{
    use AuthorizesRequests, ReportExportHelpers;

    public function index(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('hotel_person_report_view');
        }
        $data = $this->getFilteredData($request);

        return view('reports.hotel_person', $data);
    }

    public function exportPdf(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('hotel_person_report_export');
        }
        @set_time_limit(600);
        @ini_set('memory_limit', '2048M');

        $data = $this->getFilteredData($request);
        $data['visibleColumns'] = $this->parseVisibleColumns($request);

        $thumbDir = $this->ensureThumbnailDir();
        foreach ($data['hotelStays'] ?? [] as $stay) {
            foreach ($stay->booking?->persons ?? [] as $person) {
                if (!empty($person->photo)) {
                    $person->thumb_photo = $this->getFastThumbnail($person->photo, $thumbDir, 60, 72);
                }
            }
        }

        $hotelString  = is_array($data['hotelFilter'] ?? null) ? implode('_', $data['hotelFilter']) : ($data['hotelFilter'] ?? '');
        $hotelPart    = !empty($hotelString) ? '_' . strtoupper(preg_replace('/[^A-Za-z0-9]/', '_', $hotelString)) : '';
        $locationPart = (!empty($data['locationFilter']) && $data['locationFilter'] !== 'all') ? '_' . strtoupper($data['locationFilter']) : '';
        $phasePart    = ($data['locationFilter'] === 'azizia' && in_array($data['aziziaPhase'] ?? '', ['first', 'second'])) ? '_' . strtoupper($data['aziziaPhase']) . '_PHASE' : '';
        $fileName     = 'Official_Hotel_Person_Report' . $hotelPart . $locationPart . $phasePart . '_' . date('Ymd_His') . '.pdf';

        return $this->renderFastPdfDownload('reports.hotel_person_pdf', $data, $fileName, 'landscape');
    }

    public function exportExcel(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('hotel_person_report_export');
        }
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $data        = $this->getFilteredData($request);
        $hotelStays  = $data['hotelStays'];
        $visibleCols = $this->parseVisibleColumns($request);

        $allColDefs = [
            'sr'           => ['label' => 'SR',               'width' => 6,  'hStyle' => 5],
            'picture'      => ['label' => 'PICTURE',          'width' => 11, 'hStyle' => 5],
            'hajj-id'      => ['label' => 'HAJJ ID',          'width' => 13, 'hStyle' => 5],
            'hb'           => ['label' => 'HB #',             'width' => 12, 'hStyle' => 5],
            'pilgrim'      => ['label' => 'PILGRIM NAME',     'width' => 28, 'hStyle' => 6],
            'given-name'   => ['label' => 'GIVEN NAME',       'width' => 18, 'hStyle' => 6],
            'surname'      => ['label' => 'SURNAME',          'width' => 18, 'hStyle' => 6],
            'father-name'  => ['label' => 'FATHER / HUSBAND', 'width' => 22, 'hStyle' => 6],
            'gender'       => ['label' => 'GENDER',           'width' => 11, 'hStyle' => 5],
            'passport'     => ['label' => 'PASSPORT',         'width' => 15, 'hStyle' => 5],
            'passport-doi' => ['label' => 'DOI',              'width' => 13, 'hStyle' => 5],
            'passport-exp' => ['label' => 'EXPIRY',           'width' => 13, 'hStyle' => 5],
            'hotel'        => ['label' => 'HOTEL NAME',       'width' => 24, 'hStyle' => 6],
            'location'     => ['label' => 'LOCATION',         'width' => 18, 'hStyle' => 5],
            'room'         => ['label' => 'ROOM TYPE',        'width' => 18, 'hStyle' => 5],
            'room-no'      => ['label' => 'ROOM NO',          'width' => 13, 'hStyle' => 5],
            'checkin'      => ['label' => 'CHECK-IN',         'width' => 16, 'hStyle' => 5],
            'checkout'     => ['label' => 'CHECK-OUT',        'width' => 16, 'hStyle' => 5],
            'nights'       => ['label' => 'NIGHTS',           'width' => 10, 'hStyle' => 5],
            'maktab'       => ['label' => 'MAKTAB',           'width' => 16, 'hStyle' => 5],
            'package'      => ['label' => 'PACKAGE',          'width' => 22, 'hStyle' => 6],
            'voucher'      => ['label' => 'VOUCHER #',        'width' => 16, 'hStyle' => 5],
            'client'       => ['label' => 'CLIENT / GROUP',   'width' => 22, 'hStyle' => 6],
            'status'       => ['label' => 'STATUS',           'width' => 15, 'hStyle' => 5],
        ];
        $defaultKeys = ['sr', 'picture', 'hajj-id', 'hb', 'pilgrim', 'gender', 'passport', 'hotel', 'location', 'room', 'room-no', 'checkin', 'checkout', 'nights', 'package', 'voucher', 'status'];

        $activeKeys = $visibleCols !== null
            ? array_values(array_filter($visibleCols, fn($k) => isset($allColDefs[$k])))
            : $defaultKeys;
        if (empty($activeKeys)) {
            $activeKeys = $defaultKeys;
        }
        $activeCols = [];
        foreach ($activeKeys as $k) {
            $activeCols[$k] = $allColDefs[$k];
        }

        $hotelString   = is_array($data['hotelFilter'] ?? null) ? implode('_', $data['hotelFilter']) : ($data['hotelFilter'] ?? '');
        $hotelPart     = !empty($hotelString) ? '_' . strtoupper(preg_replace('/[^A-Za-z0-9]/', '_', $hotelString)) : '';
        $locationPart  = (!empty($data['locationFilter']) && $data['locationFilter'] !== 'all') ? '_' . strtoupper($data['locationFilter']) : '';
        $phasePart     = ($data['locationFilter'] === 'azizia' && in_array($data['aziziaPhase'] ?? '', ['first', 'second'])) ? '_' . strtoupper($data['aziziaPhase']) . '_PHASE' : '';
        $fileName      = 'Official_Hotel_Person_Report' . $hotelPart . $locationPart . $phasePart . '_' . date('Ymd_His') . '.xlsx';

        $hotelLabel    = is_array($data['hotelFilter'] ?? null) ? (empty($data['hotelFilter']) ? 'ALL' : implode(', ', $data['hotelFilter'])) : ($data['hotelFilter'] ?: 'ALL');
        $phaseLabel    = ($data['locationFilter'] === 'azizia') ? ' (Azizia Phase: ' . strtoupper($data['aziziaPhase'] ?? 'BOTH') . ')' : '';
        $filterSummary = 'Generated: ' . date('d M Y, h:i A')
            . ' | Location: ' . strtoupper($data['locationFilter'] ?: 'ALL') . $phaseLabel
            . ' | Hotel: ' . $hotelLabel
            . (!empty($data['fromDate']) || !empty($data['toDate']) ? ' | Dates: ' . ($data['fromDate'] ?: 'Any') . ' to ' . ($data['toDate'] ?: 'Any') : '')
            . (!empty($data['search']) ? ' | Search: "' . $data['search'] . '"' : '');

        $thumbDir = $this->ensureThumbnailDir();

        // Fallback HTML .xls if ZipArchive is unavailable
        if (!class_exists(\ZipArchive::class)) {
            $xlsFileName = str_replace('.xlsx', '.xls', $fileName);
            return response()->streamDownload(function () use ($hotelStays, $activeCols, $filterSummary) {
                echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
                echo '<head><meta charset="UTF-8"><style>table{border-collapse:collapse;width:100%;} th,td{border:1px solid #475569;padding:6px;font-family:Arial,sans-serif;font-size:11px;vertical-align:middle;} th{background-color:#f1f5f9;color:#0f172a;font-weight:bold;text-align:center;} .text-center{text-align:center;} .fw-bold{font-weight:bold;}</style></head><body>';
                echo '<h2>PIRWANI HAJJ GROUP - HOTEL & LOCATION PERSON OCCUPANCY REPORT</h2>';
                echo '<p>' . htmlspecialchars($filterSummary) . '</p>';
                echo '<table><thead><tr>';
                foreach ($activeCols as $cdef) {
                    echo '<th>' . htmlspecialchars($cdef['label']) . '</th>';
                }
                echo '</tr></thead><tbody>';

                $sr = 1;
                foreach ($hotelStays as $stay) {
                    $b = $stay->booking;
                    $persons = $b ? $b->persons : collect();
                    if ($persons->isEmpty()) {
                        $persons = collect([(object) ['full_name' => $b?->client?->name ?? 'Direct Pilgrim', 'passport_number' => $b?->passport_number ?? '']]);
                    }
                    $paxCount = $persons->count();
                    $ci = $stay->check_in ? Carbon::parse($stay->check_in) : null;
                    $co = $stay->check_out ? Carbon::parse($stay->check_out) : null;
                    $nights = $stay->no_of_nights ?: ($ci && $co ? $ci->diffInDays($co) : 0);
                    $campVal = $b?->camp ?: ($b?->package?->camp_category ? 'Maktab ' . $b->package->camp_category : '—');
                    $displayHotel = $stay->clean_hotel_name ?? ($stay->hotel_name ?: 'Hotel Not Specified');
                    $locStr = strtoupper($stay->clean_location ?? ($stay->location ?? ''));
                    $azLabel = $stay->azizia_phase_name ?? ($stay->azizia_phase_label ?? '');
                    $statusTxt = $this->resolveStayStatusText($stay->check_in, $stay->check_out, 'Today');
                    $voucherNo = $b ? ($b->voucher_number ?? 'UB' . str_pad($b->id ?? 0, 6, '0', STR_PAD_LEFT)) : '—';
                    $bookingRef = $b?->booking_number ?? ($b?->id ? '#' . $b->id : '');

                    foreach ($persons as $p) {
                        echo '<tr>';
                        foreach ($activeCols as $k => $cdef) {
                            $val = match ($k) {
                                'sr'           => (string) $sr++,
                                'picture'      => !empty($p->photo) ? 'Photo' : '—',
                                'hajj-id'      => $p->hajj_id ?? '—',
                                'hb'           => $p->hb_number ?? '—',
                                'pilgrim'      => ($p->full_name ?? '—') . (!empty($p->is_family_head) ? ' [Head]' : ''),
                                'given-name'   => $p->given_name ?? '—',
                                'surname'      => $p->surname ?? '—',
                                'father-name'  => $p->father_name ?? ($p->husband_or_father_name ?? '—'),
                                'gender'       => strtoupper($p->gender ?? '—'),
                                'passport'     => $p->passport_number ?? '—',
                                'passport-doi' => !empty($p->date_of_issue) ? date('d/m/Y', strtotime($p->date_of_issue)) : '—',
                                'passport-exp' => !empty($p->passport_expiry_date) ? date('d/m/Y', strtotime($p->passport_expiry_date)) : '—',
                                'hotel'        => strtoupper($displayHotel),
                                'location'     => $locStr . ($azLabel ? ' (' . $azLabel . ')' : ''),
                                'room'         => ucfirst($stay->room_type ?: 'Standard') . ' (' . ($stay->no_of_rooms ?: 1) . ' Rm, ' . $paxCount . ' Pax)',
                                'room-no'      => $stay->room_number ?: '—',
                                'checkin'      => $ci ? $ci->format('d M Y') : '—',
                                'checkout'     => $co ? $co->format('d M Y') : '—',
                                'nights'       => $nights . ' N',
                                'maktab'       => $campVal,
                                'package'      => $b?->package ? ($b->package->package_title ?: ($b->package->name ?: 'Pkg #' . $b->package->id)) : '—',
                                'voucher'      => $voucherNo . ($bookingRef ? ' (' . $bookingRef . ')' : ''),
                                'client'       => $b?->client?->name ?? ($b?->company?->company_name ?? '—'),
                                'status'       => $statusTxt,
                                default        => '—',
                            };
                            echo '<td>' . htmlspecialchars($val) . '</td>';
                        }
                        echo '</tr>';
                    }
                }
                echo '</tbody></table></body></html>';
            }, $xlsFileName, [
                'Content-Type' => 'application/vnd.ms-excel',
                'Content-Disposition' => 'attachment; filename="' . $xlsFileName . '"',
            ]);
        }

        // Native .xlsx builder with KPIs, exact columns, embedded photos, and vertically merged stay cells
        $tmpFile = tempnam(sys_get_temp_dir(), 'hpr_xlsx_');
        $zip = new \ZipArchive();
        if ($zip->open($tmpFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Could not initialize XLSX archive.');
        }

        $xmlStr = fn($val) => htmlspecialchars((string) $val, ENT_XML1, 'UTF-8');
        $colCount = count($activeCols);
        $lastColLetter = $this->colLetter($colCount);
        $colPosByKey = [];
        $idxCounter = 0;
        foreach (array_keys($activeCols) as $k) {
            $colPosByKey[$k] = $idxCounter++;
        }

        $rowsXml = '';
        $mergeCells = [
            'A1:' . $lastColLetter . '1',
            'A2:' . $lastColLetter . '2',
        ];
        $drawingsXmlArr = [];
        $drawingRelsArr = [];
        $mediaCount = 0;

        // Row 1: Title Banner
        $rowsXml .= '<row r="1" ht="28" customHeight="1">';
        $rowsXml .= '<c r="A1" t="inlineStr" s="1"><is><t>' . $xmlStr('PIRWANI HAJJ GROUP — HOTEL & LOCATION PERSON OCCUPANCY REPORT') . '</t></is></c>';
        for ($c = 2; $c <= $colCount; $c++) {
            $rowsXml .= '<c r="' . $this->colLetter($c) . '1" s="1"/>';
        }
        $rowsXml .= '</row>';

        // Row 2: Filter Subtitle
        $rowsXml .= '<row r="2" ht="19" customHeight="1">';
        $rowsXml .= '<c r="A2" t="inlineStr" s="2"><is><t>' . $xmlStr($filterSummary) . '</t></is></c>';
        for ($c = 2; $c <= $colCount; $c++) {
            $rowsXml .= '<c r="' . $this->colLetter($c) . '2" s="2"/>';
        }
        $rowsXml .= '</row>';

        // Rows 3-4: KPI Summary Strip
        $locBk = $data['locationBreakdown'] ?? [];
        $kpis = [
            ['label' => 'TOTAL PERSONS',  'val' => $data['totalPersons'] ?? 0],
            ['label' => 'UNIQUE PILGRIMS','val' => $data['totalUniquePersons'] ?? 0],
            ['label' => 'HOTEL STAYS',    'val' => $data['totalStays'] ?? 0],
            ['label' => 'TOTAL ROOMS',    'val' => $data['totalRooms'] ?? 0],
            ['label' => 'MAKKAH PAX',     'val' => $locBk['makkah']['persons'] ?? 0],
            ['label' => 'AZIZIA PAX',     'val' => $locBk['azizia']['persons'] ?? 0],
            ['label' => 'MADINAH PAX',    'val' => $locBk['madinah']['persons'] ?? 0],
            ['label' => 'MINA PAX',       'val' => $locBk['mina']['persons'] ?? 0],
        ];
        $kpiRowHdr = '<row r="3" ht="16" customHeight="1">';
        $kpiRowVal = '<row r="4" ht="20" customHeight="1">';
        for ($c = 0; $c < min(count($kpis), $colCount); $c++) {
            $cl = $this->colLetter($c + 1);
            $kpiRowHdr .= '<c r="' . $cl . '3" t="inlineStr" s="3"><is><t>' . $xmlStr($kpis[$c]['label']) . '</t></is></c>';
            $kpiRowVal .= '<c r="' . $cl . '4" t="inlineStr" s="4"><is><t>' . $xmlStr($kpis[$c]['val']) . '</t></is></c>';
        }
        $kpiRowHdr .= '</row>';
        $kpiRowVal .= '</row>';
        $rowsXml .= $kpiRowHdr . $kpiRowVal;

        // Row 5: Blank Spacer
        $rowsXml .= '<row r="5" ht="8" customHeight="1"/>';

        // Row 6: Table Headers
        $rowsXml .= '<row r="6" ht="24" customHeight="1">';
        $ci = 1;
        foreach ($activeCols as $k => $cdef) {
            $cl = $this->colLetter($ci++);
            $rowsXml .= '<c r="' . $cl . '6" t="inlineStr" s="' . $cdef['hStyle'] . '"><is><t>' . $xmlStr($cdef['label']) . '</t></is></c>';
        }
        $rowsXml .= '</row>';

        $rowNum = 7;
        $sr = 1;
        $hasPhotoCol = isset($colPosByKey['picture']);
        $photoCol0 = $colPosByKey['picture'] ?? 1;
        $stayMergedKeys = ['hotel', 'location', 'room', 'room-no', 'checkin', 'checkout', 'nights', 'maktab', 'package', 'voucher', 'client', 'status'];

        foreach ($hotelStays as $stay) {
            $booking = $stay->booking;
            $persons = $booking?->persons ?? collect();
            if ($persons->isEmpty()) {
                $persons = collect([(object) [
                    'full_name'            => $booking?->client?->name ?? 'Direct Pilgrim',
                    'given_name'           => '',
                    'surname'              => '',
                    'father_name'          => '',
                    'hajj_id'              => '',
                    'hb_number'            => '',
                    'gender'               => '',
                    'passport_number'      => $booking?->passport_number ?? '',
                    'date_of_issue'        => '',
                    'passport_expiry_date' => '',
                    'photo'                => '',
                    'is_family_head'       => false,
                ]]);
            }

            $paxCount = $persons->count();
            $startRow = $rowNum;
            $endRow   = $rowNum + $paxCount - 1;

            $ci = $stay->check_in ? Carbon::parse($stay->check_in) : null;
            $co = $stay->check_out ? Carbon::parse($stay->check_out) : null;
            $nights = $stay->no_of_nights ?: ($ci && $co ? $ci->diffInDays($co) : 0);
            $displayHotel = strtoupper($stay->clean_hotel_name ?? ($stay->hotel_name ?: 'Hotel Not Specified'));
            $loc = strtolower(trim($stay->clean_location ?? ($stay->location ?? '')));
            $azLabel = $stay->azizia_phase_name ?? ($stay->azizia_phase_label ?? '');
            $locVal = strtoupper($loc ?: 'LOCATION') . ($loc === 'azizia' && $azLabel ? "\n" . $azLabel : '');
            $roomVal = ucfirst($stay->room_type ?: 'Standard') . "\n" . ($stay->no_of_rooms ?: 1) . ' Rm • ' . $paxCount . ' Pax';
            $roomNoVal = $stay->room_number ?: '—';
            $ciVal = $ci ? ($ci->format('d M Y') . "\n" . $ci->format('l')) : '—';
            $coVal = $co ? ($co->format('d M Y') . "\n" . $co->format('l')) : '—';
            $nightsVal = $nights . ' N';
            $campVal = $booking?->camp ?: ($booking?->package?->camp_category ? 'Maktab ' . $booking->package->camp_category : '—');
            $pkgVal = $booking?->package ? ($booking->package->package_title ?: ($booking->package->name ?: 'Package #' . $booking->package->id)) : '—';
            $voucherNo = $booking ? ($booking->voucher_number ?? 'UB' . str_pad($booking->id ?? 0, 6, '0', STR_PAD_LEFT)) : '—';
            $bookingRef = $booking?->booking_number ?? ($booking?->id ? '#' . $booking->id : '');
            $voucherVal = $voucherNo . ($bookingRef ? "\n" . $bookingRef : '');
            $clientVal = $booking?->client?->name ?? ($booking?->company?->company_name ?? '—');
            $statusVal = $this->resolveStayStatusText($stay->check_in, $stay->check_out, 'Today');

            if ($paxCount > 1) {
                foreach ($stayMergedKeys as $mk) {
                    if (isset($colPosByKey[$mk])) {
                        $cl = $this->colLetter($colPosByKey[$mk] + 1);
                        $mergeCells[] = $cl . $startRow . ':' . $cl . $endRow;
                    }
                }
            }

            foreach ($persons as $pIdx => $person) {
                $gender = strtoupper($person->gender ?? '');
                $imgPath = null;
                if ($hasPhotoCol && !empty($person->photo)) {
                    $imgPath = $this->getFastThumbnail($person->photo, $thumbDir, 80, 95);
                    if ($imgPath && file_exists($imgPath)) {
                        $this->embedXlsxPhoto($zip, $imgPath, $rowNum, $photoCol0, $drawingRelsArr, $drawingsXmlArr, $mediaCount);
                    } else {
                        $imgPath = null;
                    }
                }

                $rowHt = $hasPhotoCol ? '52' : '30';
                $rowsXml .= '<row r="' . $rowNum . '" ht="' . $rowHt . '" customHeight="1">';
                $cIdx = 1;
                foreach ($activeCols as $k => $cdef) {
                    $cl = $this->colLetter($cIdx++);
                    if ($k === 'picture') {
                        $txt = $imgPath ? '' : '—';
                        $rowsXml .= '<c r="' . $cl . $rowNum . '" t="inlineStr" s="7"><is><t>' . $txt . '</t></is></c>';
                        continue;
                    }

                    if ($pIdx > 0 && in_array($k, $stayMergedKeys, true)) {
                        $mStyle = in_array($k, ['hotel', 'package', 'client'], true) ? 8 : 7;
                        $rowsXml .= '<c r="' . $cl . $rowNum . '" s="' . $mStyle . '"/>';
                        continue;
                    }

                    $style = match ($k) {
                        'sr', 'hajj-id', 'passport', 'voucher' => 9,
                        'hb'       => !empty($person->hb_number) ? 13 : 7,
                        'pilgrim', 'hotel' => 10,
                        'given-name', 'surname', 'father-name', 'package', 'client' => 8,
                        'gender'   => $gender === 'FEMALE' ? 12 : ($gender === 'MALE' ? 11 : 7),
                        'location' => match ($loc) {
                            'makkah'  => 15,
                            'azizia'  => 16,
                            'madinah' => 17,
                            'mina'    => 18,
                            default   => 9,
                        },
                        'room-no'  => (!empty($stay->room_number) && strtoupper($stay->room_number) !== 'PENDING') ? 14 : 9,
                        'maktab'   => $campVal !== '—' ? 19 : 7,
                        'checkin', 'checkout', 'nights', 'room', 'status' => 9,
                        default    => 7,
                    };

                    $val = match ($k) {
                        'sr'           => (string) $sr++,
                        'hajj-id'      => !empty($person->hajj_id) ? strtoupper($person->hajj_id) : '—',
                        'hb'           => !empty($person->hb_number) ? $person->hb_number : '—',
                        'pilgrim'      => strtoupper($person->full_name ?: '—') . (!empty($person->is_family_head) ? ' [Head]' : ''),
                        'given-name'   => strtoupper($person->given_name ?: '—'),
                        'surname'      => strtoupper($person->surname ?: '—'),
                        'father-name'  => strtoupper($person->father_name ?? ($person->husband_or_father_name ?? '—')),
                        'gender'       => $gender ?: '—',
                        'passport'     => strtoupper($person->passport_number ?: '—'),
                        'passport-doi' => !empty($person->date_of_issue) ? date('d/m/Y', strtotime($person->date_of_issue)) : '—',
                        'passport-exp' => !empty($person->passport_expiry_date) ? date('d/m/Y', strtotime($person->passport_expiry_date)) : '—',
                        'hotel'        => $displayHotel,
                        'location'     => $locVal,
                        'room'         => $roomVal,
                        'room-no'      => $roomNoVal,
                        'checkin'      => $ciVal,
                        'checkout'     => $coVal,
                        'nights'       => $nightsVal,
                        'maktab'       => $campVal,
                        'package'      => $pkgVal,
                        'voucher'      => $voucherVal,
                        'client'       => $clientVal,
                        'status'       => $statusVal,
                        default        => '—',
                    };

                    $rowsXml .= '<c r="' . $cl . $rowNum . '" t="inlineStr" s="' . $style . '"><is><t>' . $xmlStr($val) . '</t></is></c>';
                }
                $rowsXml .= '</row>';
                $rowNum++;
            }
        }

        $this->writeXlsxPackage($zip, 'Hotel Person Occupancy', $rowsXml, $activeCols, $mergeCells, $drawingRelsArr, $drawingsXmlArr, 6);
        $zip->close();

        return response()->download($tmpFile, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function getFilteredData(Request $request)
    {
        $rawHotel = $request->get('hotel_name');
        $hotelFilter = [];
        if (is_array($rawHotel)) {
            $hotelFilter = array_values(array_filter(array_map('trim', $rawHotel)));
        } elseif (!empty($rawHotel) && $rawHotel !== 'all') {
            $hotelFilter = [trim($rawHotel)];
        }

        $locationFilter = strtolower(trim($request->get('location', 'all')));
        $aziziaPhase    = $request->get('azizia_phase', 'both');
        if ($locationFilter === 'azizia_first') {
            $locationFilter = 'azizia';
            $aziziaPhase = 'first';
        } elseif ($locationFilter === 'azizia_second') {
            $locationFilter = 'azizia';
            $aziziaPhase = 'second';
        }

        $search         = trim($request->get('search', ''));

        $rawPkg = $request->get('package_id');
        $packageFilter = [];
        if (is_array($rawPkg)) {
            $packageFilter = array_values(array_filter(array_map('trim', $rawPkg)));
        } elseif (!empty($rawPkg) && $rawPkg !== 'all') {
            $packageFilter = [trim($rawPkg)];
        }

        $fromDate       = $request->get('from_date');
        $toDate         = $request->get('to_date');

        // Query active booking stays
        $query = BookingHotel::with(['booking.client', 'booking.company', 'booking.package', 'booking.persons'])
            ->whereHas('booking', function ($q) {
                $q->whereNull('deleted_at')->whereNotIn('status', ['cancelled', 'rejected']);
                if (isCompanyUser()) {
                    $q->where('company_id', getAuthCompanyId());
                }
            });

        // Hotel Name Filter (Multi-Select or Single)
        if (!empty($hotelFilter)) {
            $query->where(function ($q) use ($hotelFilter) {
                foreach ($hotelFilter as $hf) {
                    $q->orWhere('hotel_name', 'LIKE', '%' . $hf . '%');
                }
            });
        }

        // Canonical Location Filter
        if (!empty($locationFilter) && $locationFilter !== 'all') {
            if ($locationFilter === 'azizia') {
                $query->where(function ($q) {
                    $q->whereRaw('LOWER(location) = ?', ['azizia'])
                      ->orWhere('hotel_name', 'LIKE', '%AZIZ%')
                      ->orWhere('hotel_name', 'LIKE', '%BUILD%');
                });
            } elseif ($locationFilter === 'mina') {
                $query->where(function ($q) {
                    $q->whereRaw('LOWER(location) = ?', ['mina'])
                      ->orWhere('hotel_name', 'LIKE', '%MINA%')
                      ->orWhere('hotel_name', 'LIKE', '%CAMP%');
                });
            } elseif ($locationFilter === 'madinah') {
                $query->where(function ($q) {
                    $q->whereRaw('LOWER(location) = ?', ['madinah'])
                      ->orWhere('hotel_name', 'LIKE', '%NUSK%')
                      ->orWhere('hotel_name', 'LIKE', '%MADIN%');
                });
            } elseif ($locationFilter === 'makkah') {
                $query->where(function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereRaw('LOWER(location) = ?', ['makkah'])
                            ->orWhere('hotel_name', 'LIKE', '%ANJUM%')
                            ->orWhere('hotel_name', 'LIKE', '%PULLMAN%')
                            ->orWhere('hotel_name', 'LIKE', '%ZAMZAM%')
                            ->orWhere('hotel_name', 'LIKE', '%SWISS%');
                    })->where('hotel_name', 'NOT LIKE', '%AZIZ%')
                      ->where('hotel_name', 'NOT LIKE', '%BUILD%');
                });
            } else {
                $query->whereRaw('LOWER(location) = ?', [$locationFilter]);
            }
        }

        // Package Filter (Multi-Select or Single)
        if (!empty($packageFilter)) {
            $query->whereHas('booking', function ($bq) use ($packageFilter) {
                $bq->whereIn('package_id', $packageFilter);
            });
        }

        // Stay Date Filters
        if (!empty($fromDate)) {
            $query->whereDate('check_in', '>=', $fromDate);
        }
        if (!empty($toDate)) {
            $query->whereDate('check_out', '<=', $toDate);
        }

        // Search Pilgrim / Passport / Voucher / Booking
        if (!empty($search)) {
            $term = '%' . $search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('hotel_name', 'LIKE', $term)
                  ->orWhere('room_number', 'LIKE', $term)
                  ->orWhere('room_type', 'LIKE', $term)
                  ->orWhereHas('booking', function ($bq) use ($term) {
                      $bq->where('voucher_number', 'LIKE', $term)
                         ->orWhere('passport_number', 'LIKE', $term)
                         ->orWhere('given_name', 'LIKE', $term)
                         ->orWhere('sur_name', 'LIKE', $term)
                         ->orWhereHas('client', function ($cq) use ($term) {
                             $cq->where('name', 'LIKE', $term)->orWhere('phone', 'LIKE', $term);
                         })
                         ->orWhereHas('persons', function ($pq) use ($term) {
                             $pq->where('full_name', 'LIKE', $term)
                                ->orWhere('passport_number', 'LIKE', $term)
                                ->orWhere('hajj_id', 'LIKE', $term)
                                ->orWhere('hb_number', 'LIKE', $term);
                         });
                  });
            });
        }

        $hotelStays = $query->orderBy('booking_id', 'asc')
                            ->orderByRaw('COALESCE(check_in, "9999-12-31") ASC')
                            ->orderBy('id', 'asc')
                            ->get();

        // Attach clean location and clean hotel name to each stay
        // Also tag Azizia stays with phase index (1st check-in vs 2nd check-in)
        $bookingAziziaStays = [];
        foreach ($hotelStays as $stay) {
            $rawLoc = strtolower(trim($stay->location ?: 'other'));
            $hName  = trim($stay->hotel_name ?: '');

            if ($rawLoc === 'azizia' || preg_match('/(aziz|build)/i', $hName)) {
                $stay->clean_location = 'azizia';
                $stay->clean_hotel_name = 'Azizia Building';
                $bId = $stay->booking_id;
                if (!isset($bookingAziziaStays[$bId])) {
                    $bookingAziziaStays[$bId] = [];
                }
                $stay->azizia_stay_index = count($bookingAziziaStays[$bId]) + 1;
                $stay->azizia_phase_name = ($stay->azizia_stay_index === 1) ? '1st Check-In (Pre-Hajj)' : '2nd Check-In (Post-Hajj)';
                $bookingAziziaStays[$bId][] = $stay;
            } elseif ($rawLoc === 'mina' || preg_match('/(mina|camp)/i', $hName)) {
                $stay->clean_location = 'mina';
                $stay->clean_hotel_name = 'Mina Camp';
            } elseif ($rawLoc === 'madinah' || preg_match('/(nusk|madin)/i', $hName)) {
                $stay->clean_location = 'madinah';
                $stay->clean_hotel_name = !empty($hName) ? $hName : 'Madinah Hotel';
            } elseif ($rawLoc === 'makkah') {
                $stay->clean_location = 'makkah';
                $stay->clean_hotel_name = !empty($hName) ? $hName : 'Makkah Hotel';
            } else {
                $stay->clean_location = $rawLoc;
                $stay->clean_hotel_name = !empty($hName) ? $hName : 'Hotel Not Specified';
            }
        }

        // Azizia Check-In Phase Filtering (1st vs 2nd vs Both Check-Ins)
        if ($locationFilter === 'azizia' && in_array($aziziaPhase, ['first', 'second'])) {
            $filteredStays = collect();
            $groupedByBooking = $hotelStays->groupBy('booking_id');
            foreach ($groupedByBooking as $bId => $bStays) {
                $sortedStays = $bStays->values();
                if ($aziziaPhase === 'first' && isset($sortedStays[0])) {
                    $filteredStays->push($sortedStays[0]);
                } elseif ($aziziaPhase === 'second' && isset($sortedStays[1])) {
                    $filteredStays->push($sortedStays[1]);
                }
            }
            $hotelStays = $filteredStays->values();
        }

        // Calculate Totals for Current Filter
        $totalStays = $hotelStays->count();
        $totalRooms = $hotelStays->sum(fn($s) => $s->no_of_rooms ?: 1);
        $totalPersons = $hotelStays->sum(function ($stay) {
            $b = $stay->booking;
            return $b ? ($b->persons->count() ?: ($b->no_of_pax ?: 1)) : 1;
        });
        $totalUniquePersons = $hotelStays->pluck('booking')->filter()->unique('id')->sum(function ($b) {
            return $b ? ($b->persons->count() ?: ($b->no_of_pax ?: 1)) : 1;
        });

        // ══════════════════════════════════════════════════════════════════
        // Overall Global Aggregations (Purely Location & Actual Hotel Breakdown)
        // ══════════════════════════════════════════════════════════════════
        $allActiveStays = BookingHotel::with(['booking.persons'])
            ->whereHas('booking', function ($q) {
                $q->whereNull('deleted_at')->whereNotIn('status', ['cancelled', 'rejected']);
                if (isCompanyUser()) {
                    $q->where('company_id', getAuthCompanyId());
                }
            })
            ->get();

        $locationBreakdown    = [
            'makkah'  => ['persons' => 0, 'rooms' => 0, 'stays' => 0],
            'azizia'  => ['persons' => 0, 'rooms' => 0, 'stays' => 0],
            'madinah' => ['persons' => 0, 'rooms' => 0, 'stays' => 0],
            'mina'    => ['persons' => 0, 'rooms' => 0, 'stays' => 0],
            'other'   => ['persons' => 0, 'rooms' => 0, 'stays' => 0],
        ];
        $locationBookingsSeen = [];
        $hotelBreakdown       = [];

        // Track Azizia 1st vs 2nd check-in stats across all active bookings
        $aziziaBookingsGrouped = [];

        foreach ($allActiveStays as $stay) {
            $rawLoc = strtolower(trim($stay->location ?: 'other'));
            $hName  = trim($stay->hotel_name ?: '');

            // Canonical Location Normalization
            if ($rawLoc === 'azizia' || preg_match('/(aziz|build)/i', $hName)) {
                $loc = 'azizia';
                $aziziaBookingsGrouped[$stay->booking_id][] = $stay;
            } elseif ($rawLoc === 'mina' || preg_match('/(mina|camp)/i', $hName)) {
                $loc = 'mina';
            } elseif ($rawLoc === 'madinah' || preg_match('/(nusk|madin)/i', $hName)) {
                $loc = 'madinah';
            } elseif ($rawLoc === 'makkah' || preg_match('/(anjum|pullman|zamzam|swiss)/i', $hName)) {
                $loc = 'makkah';
            } else {
                $loc = $rawLoc;
            }

            $b     = $stay->booking;
            $bId   = $stay->booking_id;
            $pax   = $b ? ($b->persons->count() ?: ($b->no_of_pax ?: 1)) : 1;
            $rooms = $stay->no_of_rooms ?: 1;

            if (!isset($locationBreakdown[$loc])) {
                $locationBreakdown[$loc] = ['persons' => 0, 'rooms' => 0, 'stays' => 0];
            }
            if (!isset($locationBookingsSeen[$loc])) {
                $locationBookingsSeen[$loc] = [];
            }
            if ($bId && !in_array($bId, $locationBookingsSeen[$loc])) {
                $locationBookingsSeen[$loc][] = $bId;
                $locationBreakdown[$loc]['persons'] += $pax;
            }
            $locationBreakdown[$loc]['rooms']   += $rooms;
            $locationBreakdown[$loc]['stays']   += 1;

            // Actual Hotels breakdown (strictly exclude raw building and camp labels)
            $isBuildingOrCamp = in_array($loc, ['azizia', 'mina', 'arafat']) ||
                preg_match('/^(building|bulding|buildin|azizia|azizya|camp|mina|arafat)\b/i', $hName) ||
                preg_match('/\b(building|bulding|buildin|camp)\b/i', $hName);

            if (!$isBuildingOrCamp && !empty($hName) && !in_array(strtolower($hName), ['hotel not specified', 'unspecified hotel', 'pending'])) {
                if (!isset($hotelBreakdown[$hName])) {
                    $hotelBreakdown[$hName] = ['persons' => 0, 'rooms' => 0, 'stays' => 0, 'location' => $loc];
                }
                $hotelBreakdown[$hName]['persons'] += $pax;
                $hotelBreakdown[$hName]['rooms']   += $rooms;
                $hotelBreakdown[$hName]['stays']   += 1;
            }
        }

        // Calculate Azizia 1st and 2nd Check-In stats
        $aziziaStats = [
            'total'        => $locationBreakdown['azizia']['persons'] ?? 0,
            'first'        => 0,
            'second'       => 0,
            'first_stays'  => 0,
            'second_stays' => 0,
        ];
        foreach ($aziziaBookingsGrouped as $bId => $stays) {
            $b = $stays[0]->booking;
            $pax = $b ? ($b->persons->count() ?: ($b->no_of_pax ?: 1)) : 1;
            if (isset($stays[0])) {
                $aziziaStats['first'] += $pax;
                $aziziaStats['first_stays'] += 1;
            }
            if (isset($stays[1])) {
                $aziziaStats['second'] += $pax;
                $aziziaStats['second_stays'] += 1;
            }
        }

        // Sort hotel breakdown by most persons
        uasort($hotelBreakdown, fn($a, $b) => $b['persons'] <=> $a['persons']);

        // Registered and distinct dropdown options (cached for performance)
        $allHotelOptions = \Illuminate\Support\Facades\Cache::remember('hotel_person_options', 180, function () {
            $registeredHotels   = Hotel::orderBy('name')->get();
            $distinctHotelNames = BookingHotel::select('hotel_name')->distinct()->whereNotNull('hotel_name')->where('hotel_name', '!=', '')->pluck('hotel_name')->toArray();
            $merged = array_values(array_unique(array_filter(array_merge($registeredHotels->pluck('name')->toArray(), $distinctHotelNames))));
            $filtered = array_values(array_filter($merged, function($h) {
                return !preg_match('/^(building|bulding|buildin|camp|azizia|azizya|mina)\b/i', trim($h));
            }));
            sort($filtered);
            return $filtered;
        });

        $packages = \Illuminate\Support\Facades\Cache::remember('hotel_person_packages', 300, function () {
            return Package::latest()->get();
        });

        return compact(
            'hotelStays',
            'totalStays',
            'totalRooms',
            'totalPersons',
            'totalUniquePersons',
            'locationBreakdown',
            'aziziaStats',
            'hotelBreakdown',
            'allHotelOptions',
            'packages',
            'hotelFilter',
            'locationFilter',
            'aziziaPhase',
            'search',
            'packageFilter',
            'fromDate',
            'toDate'
        );
    }
}
