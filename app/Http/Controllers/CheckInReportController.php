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

class CheckInReportController extends Controller
{
    use AuthorizesRequests, ReportExportHelpers;

    public function index(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('check_in_report_view');
        }
        $data = $this->getFilteredCheckInData($request, false);

        if (($data['viewMode'] ?? 'consolidated') === 'consolidated') {
            $persons = collect($data['consolidatedPilgrims'] ?? [])->pluck('person')->filter();
        } else {
            $persons = collect($data['hotelStays'] ?? [])
                ->pluck('booking')
                ->filter()
                ->unique('id')
                ->flatMap(fn($b) => $b->persons ?? []);
        }
        $this->prepareWebPhotoThumbnails($persons);

        return view('reports.check_in', $data);
    }

    private function prepareWebPhotoThumbnails(iterable $persons): void
    {
        $webThumbDir = public_path('uploads/thumbs');
        $canWrite = (is_dir($webThumbDir) || @mkdir($webThumbDir, 0777, true)) && is_writable($webThumbDir);

        $urlMemo = [];
        $createdNow = 0;
        $maxNewPerRequest = 250;

        foreach ($persons as $person) {
            if (!$person || empty($person->photo)) {
                if ($person) {
                    $person->web_photo_url = null;
                }
                continue;
            }

            $raw = (string) $person->photo;
            if (array_key_exists($raw, $urlMemo)) {
                $person->web_photo_url = $urlMemo[$raw];
                continue;
            }

            if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
                $urlMemo[$raw] = $raw;
                $person->web_photo_url = $raw;
                continue;
            }

            $fullPath = $this->resolvePhotoPath($raw);
            if (!$fullPath) {
                $urlMemo[$raw] = null;
                $person->web_photo_url = null;
                continue;
            }

            $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            $fileSize = @filesize($fullPath) ?: 0;
            if (!$canWrite || ($fileSize <= 25600 && in_array($ext, ['jpg', 'jpeg'], true))) {
                $urlMemo[$raw] = asset(ltrim($raw, '/\\'));
                $person->web_photo_url = $urlMemo[$raw];
                continue;
            }

            $mtime = @filemtime($fullPath) ?: 0;
            $hash = md5($fullPath . '_' . $mtime . '_100x110');
            $expectedThumb = $webThumbDir . '/' . $hash . '.jpg';

            if (file_exists($expectedThumb) && filesize($expectedThumb) > 0) {
                $urlMemo[$raw] = asset('uploads/thumbs/' . $hash . '.jpg');
                $person->web_photo_url = $urlMemo[$raw];
                continue;
            }

            if ($createdNow < $maxNewPerRequest) {
                $thumbPath = $this->getFastThumbnail($raw, $webThumbDir, 100, 110);
                if ($thumbPath && file_exists($thumbPath) && basename(dirname($thumbPath)) === 'thumbs') {
                    $createdNow++;
                    $urlMemo[$raw] = asset('uploads/thumbs/' . basename($thumbPath));
                    $person->web_photo_url = $urlMemo[$raw];
                    continue;
                }
            }

            $urlMemo[$raw] = asset(ltrim($raw, '/\\'));
            $person->web_photo_url = $urlMemo[$raw];
        }
    }

    public function exportPdf(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('check_in_report_export');
        }
        @set_time_limit(600);
        @ini_set('memory_limit', '2048M');

        $data = $this->getFilteredCheckInData($request, true);
        $data['visibleColumns'] = $this->parseVisibleColumns($request);

        $showPictures = ($data['visibleColumns'] === null || in_array('picture', $data['visibleColumns'], true));
        if ($showPictures) {
            $thumbDir = $this->ensureThumbnailDir();
            if (($data['viewMode'] ?? 'stays') === 'consolidated') {
                foreach ($data['consolidatedPilgrims'] ?? [] as $row) {
                    if (!empty($row->person?->photo)) {
                        $row->person->thumb_photo = $this->getFastThumbnail($row->person->photo, $thumbDir, 60, 72);
                    }
                }
            } else {
                foreach ($data['hotelStays'] ?? [] as $stay) {
                    foreach ($stay->booking?->persons ?? [] as $person) {
                        if (!empty($person->photo)) {
                            $person->thumb_photo = $this->getFastThumbnail($person->photo, $thumbDir, 60, 72);
                        }
                    }
                }
            }
        }

        $hotelString = '';
        if (is_array($data['hotelFilter'] ?? null)) {
            $count = count($data['hotelFilter']);
            if ($count === 1) {
                $hotelString = reset($data['hotelFilter']);
            } elseif ($count > 1) {
                $hotelString = $count . '_HOTELS';
            }
        } elseif (!empty($data['hotelFilter'])) {
            $hotelString = (string)$data['hotelFilter'];
        }
        $hotelPart    = !empty($hotelString) ? '_' . strtoupper(preg_replace('/[^A-Za-z0-9]/', '_', $hotelString)) : '';
        $locationPart = (!empty($data['locationFilter']) && $data['locationFilter'] !== 'all') ? '_' . strtoupper($data['locationFilter']) : '';
        $fileName     = 'Official_Hotel_Check_In_Manifest' . $hotelPart . $locationPart . '_' . date('Ymd_His') . '.pdf';

        return $this->renderFastPdfDownload('reports.check_in_pdf', $data, $fileName, 'landscape');
    }

    public function exportExcel(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('check_in_report_export');
        }
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $data           = $this->getFilteredCheckInData($request, true);
        $viewMode       = $data['viewMode'] ?? 'stays';
        $isConsolidated = $viewMode === 'consolidated';
        $visibleCols    = $this->parseVisibleColumns($request);

        if ($isConsolidated) {
            $allColDefs = [
                'sr'       => ['label' => 'SR',           'width' => 6,  'hStyle' => 5],
                'picture'  => ['label' => 'PICTURE',      'width' => 11, 'hStyle' => 5],
                'hajj-id'  => ['label' => 'HAJJ ID',      'width' => 13, 'hStyle' => 5],
                'hb'       => ['label' => 'HB #',         'width' => 12, 'hStyle' => 5],
                'pilgrim'  => ['label' => 'PILGRIM NAME', 'width' => 28, 'hStyle' => 6],
                'gender'   => ['label' => 'GENDER',       'width' => 11, 'hStyle' => 5],
                'passport' => ['label' => 'PASSPORT',     'width' => 16, 'hStyle' => 5],
                'makkah'   => ['label' => 'MAKKAH',       'width' => 24, 'hStyle' => 20],
                'azizia1'  => ['label' => '1ST AZIZIA',   'width' => 24, 'hStyle' => 21],
                'mina'     => ['label' => 'MINA',         'width' => 20, 'hStyle' => 5],
                'azizia2'  => ['label' => '2ND AZIZIA',   'width' => 24, 'hStyle' => 21],
                'madinah'  => ['label' => 'MADINAH',      'width' => 24, 'hStyle' => 17],
                'package'  => ['label' => 'PACKAGE',      'width' => 22, 'hStyle' => 6],
                'voucher'  => ['label' => 'VOUCHER',      'width' => 15, 'hStyle' => 5],
            ];
            $defaultKeys = array_keys($allColDefs);
        } else {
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
                'hotel'        => ['label' => 'HOTEL / LOCATION', 'width' => 26, 'hStyle' => 6],
                'room'         => ['label' => 'ROOM TYPE',        'width' => 16, 'hStyle' => 5],
                'room-no'      => ['label' => 'ROOM NO',          'width' => 13, 'hStyle' => 5],
                'checkin'      => ['label' => 'CHECK-IN',         'width' => 16, 'hStyle' => 5],
                'checkout'     => ['label' => 'CHECK-OUT',        'width' => 16, 'hStyle' => 5],
                'nights'       => ['label' => 'NIGHTS',           'width' => 10, 'hStyle' => 5],
                'maktab'       => ['label' => 'MAKTAB',           'width' => 16, 'hStyle' => 5],
                'package'      => ['label' => 'PACKAGE',          'width' => 22, 'hStyle' => 6],
                'voucher'      => ['label' => 'VOUCHER #',        'width' => 15, 'hStyle' => 5],
                'client'       => ['label' => 'CLIENT / GROUP',   'width' => 22, 'hStyle' => 6],
                'status'       => ['label' => 'STATUS',           'width' => 15, 'hStyle' => 5],
            ];
            $defaultKeys = ['sr', 'picture', 'hajj-id', 'hb', 'pilgrim', 'gender', 'passport', 'hotel', 'room', 'room-no', 'checkin', 'checkout', 'nights', 'maktab', 'package', 'voucher', 'status'];
        }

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

        $hotelString = '';
        if (is_array($data['hotelFilter'] ?? null)) {
            $count = count($data['hotelFilter']);
            if ($count === 1) {
                $hotelString = reset($data['hotelFilter']);
            } elseif ($count > 1) {
                $hotelString = $count . '_HOTELS';
            }
        } elseif (!empty($data['hotelFilter'])) {
            $hotelString = (string)$data['hotelFilter'];
        }
        $hotelPart    = !empty($hotelString) ? '_' . strtoupper(preg_replace('/[^A-Za-z0-9]/', '_', $hotelString)) : '';
        $locationPart = (!empty($data['locationFilter']) && $data['locationFilter'] !== 'all') ? '_' . strtoupper($data['locationFilter']) : '';
        $fileName     = 'Official_Hotel_Check_In_Manifest' . $hotelPart . $locationPart . '_' . date('Ymd_His') . '.xlsx';

        $hotelLabel   = is_array($data['hotelFilter'] ?? null) ? (empty($data['hotelFilter']) ? 'ALL' : implode(', ', $data['hotelFilter'])) : ($data['hotelFilter'] ?: 'ALL');
        $locationLabel = (!empty($data['locationFilter']) && $data['locationFilter'] !== 'all') ? strtoupper($data['locationFilter']) : 'ALL LOCATIONS (CONSOLIDATED)';
        $filterSummary = 'Generated: ' . date('d M Y, h:i A')
            . ' | Location: ' . $locationLabel
            . ' | Hotel: ' . $hotelLabel
            . (!empty($data['fromDate']) || !empty($data['toDate']) ? ' | Dates: ' . ($data['fromDate'] ?: 'Any') . ' to ' . ($data['toDate'] ?: 'Any') : '')
            . (!empty($data['search']) ? ' | Search: "' . $data['search'] . '"' : '');

        $thumbDir = $this->ensureThumbnailDir();

        // Fallback HTML .xls if ZipArchive is unavailable
        if (!class_exists(\ZipArchive::class)) {
            $xlsFileName = str_replace('.xlsx', '.xls', $fileName);
            return response()->streamDownload(function () use ($data, $activeCols, $isConsolidated, $filterSummary) {
                echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
                echo '<head><meta charset="UTF-8"><style>table{border-collapse:collapse;width:100%;} th,td{border:1px solid #475569;padding:6px;font-family:Arial,sans-serif;font-size:11px;vertical-align:middle;} th{background-color:#f1f5f9;color:#0f172a;font-weight:bold;text-align:center;} .text-center{text-align:center;} .fw-bold{font-weight:bold;}</style></head><body>';
                echo '<h2>PIRWANI HAJJ GROUP - ' . ($isConsolidated ? 'CONSOLIDATED PILGRIM STAY & CHECK-IN MANIFEST' : 'HOTEL CHECK-IN & GUEST MANIFEST') . '</h2>';
                echo '<p>' . htmlspecialchars($filterSummary) . '</p>';
                echo '<table><thead><tr>';
                foreach ($activeCols as $cdef) {
                    echo '<th>' . htmlspecialchars($cdef['label']) . '</th>';
                }
                echo '</tr></thead><tbody>';
                $sr = 1;
                if ($isConsolidated) {
                    foreach ($data['consolidatedPilgrims'] ?? [] as $row) {
                        $b = $row->booking ?? null;
                        $p = $row->person ?? null;
                        $fmtSlot = function ($slot, $isMina = false) use ($b) {
                            if (!$slot) {
                                return '—';
                            }
                            $txt = strtoupper($slot->hotel_name ?: ($isMina ? 'MINA CAMP' : 'HOTEL'));
                            if ($isMina) {
                                $camp = $b?->camp ?: ($b?->package?->camp_category ? 'Maktab ' . $b->package->camp_category : null);
                                if ($camp) {
                                    $txt .= ' [' . $camp . ']';
                                }
                            } else {
                                $txt .= ' | ' . ucfirst($slot->room_type ?: 'Standard');
                                if (!empty($slot->room_number)) {
                                    $txt .= ' (Rm ' . $slot->room_number . ')';
                                }
                            }
                            if ($slot->check_in) {
                                $txt .= ' | ' . date('d M', strtotime($slot->check_in)) . ($slot->check_out ? ' - ' . date('d M', strtotime($slot->check_out)) : '');
                            }
                            return $txt;
                        };
                        echo '<tr>';
                        foreach ($activeCols as $k => $cdef) {
                            $val = match ($k) {
                                'sr'       => (string) $sr++,
                                'picture'  => !empty($p?->photo) ? 'Photo' : '—',
                                'hajj-id'  => $row->hajj_id ?: '—',
                                'hb'       => $row->hb_number ?: '—',
                                'pilgrim'  => ($row->client_name ?: ($p->full_name ?? '—')) . (!empty($p?->is_family_head) ? ' [Head]' : ''),
                                'gender'   => strtoupper($row->gender ?: ($p->gender ?? '—')),
                                'passport' => $row->passport ?: '—',
                                'makkah'   => $fmtSlot($row->makkah ?? null),
                                'azizia1'  => $fmtSlot($row->azizia1 ?? null),
                                'mina'     => $fmtSlot($row->mina ?? null, true),
                                'azizia2'  => $fmtSlot($row->azizia2 ?? null),
                                'madinah'  => $fmtSlot($row->madinah ?? null),
                                'package'  => $b?->package ? ($b->package->package_title ?: ($b->package->name ?: 'Pkg #' . $b->package->id)) : '—',
                                'voucher'  => $b ? ($b->voucher_number ?? 'UB' . str_pad($b->id ?? 0, 6, '0', STR_PAD_LEFT)) : '—',
                                default    => '—',
                            };
                            echo '<td>' . htmlspecialchars($val) . '</td>';
                        }
                        echo '</tr>';
                    }
                } else {
                    foreach ($data['hotelStays'] ?? [] as $stay) {
                        $b = $stay->booking;
                        $persons = $b?->persons ?? collect();
                        if ($persons->isEmpty()) {
                            $persons = collect([(object) ['full_name' => $b?->client?->name ?? 'Direct Pilgrim', 'passport_number' => $b?->passport_number ?? '']]);
                        }
                        $statusTxt = $this->resolveStayStatusText($stay->check_in, $stay->check_out, 'Today');
                        $ci = $stay->check_in ? Carbon::parse($stay->check_in) : null;
                        $co = $stay->check_out ? Carbon::parse($stay->check_out) : null;
                        $nights = $stay->no_of_nights ?: ($ci && $co ? $ci->diffInDays($co) : 0);
                        $campVal = $b?->camp ?: ($b?->package?->camp_category ? 'Maktab ' . $b->package->camp_category : '—');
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
                                    'hotel'        => strtoupper($stay->hotel_name ?: 'Hotel Not Specified') . ' [' . strtoupper($stay->location ?: '') . ']' . (!empty($stay->azizia_phase_label) ? ' (' . $stay->azizia_phase_label . ')' : ''),
                                    'room'         => ucfirst($stay->room_type ?: 'Standard') . ' (' . ($stay->no_of_rooms ?: 1) . ' Room)',
                                    'room-no'      => $stay->room_number ?: '—',
                                    'checkin'      => $ci ? $ci->format('d M Y') : '—',
                                    'checkout'     => $co ? $co->format('d M Y') : '—',
                                    'nights'       => $nights . ' N',
                                    'maktab'       => $campVal,
                                    'package'      => $b?->package ? ($b->package->package_title ?: ($b->package->name ?: 'Pkg #' . $b->package->id)) : '—',
                                    'voucher'      => $b ? ($b->voucher_number ?? 'UB' . str_pad($b->id ?? 0, 6, '0', STR_PAD_LEFT)) : '—',
                                    'client'       => $b?->client?->name ?? ($b?->company?->company_name ?? '—'),
                                    'status'       => $statusTxt,
                                    default        => '—',
                                };
                                echo '<td>' . htmlspecialchars($val) . '</td>';
                            }
                            echo '</tr>';
                        }
                    }
                }
                echo '</tbody></table></body></html>';
            }, $xlsFileName, [
                'Content-Type' => 'application/vnd.ms-excel',
                'Content-Disposition' => 'attachment; filename="' . $xlsFileName . '"',
            ]);
        }

        // Native .xlsx builder with exact Web View columns, KPIs, photos, and vertically merged stays
        $tmpFile = tempnam(sys_get_temp_dir(), 'chk_xlsx_');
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
        $titleText = $isConsolidated
            ? 'PIRWANI HAJJ GROUP — CONSOLIDATED PILGRIM STAY & HOTEL MANIFEST'
            : 'PIRWANI HAJJ GROUP — HOTEL CHECK-IN & GUEST MANIFEST REPORT';
        $rowsXml .= '<row r="1" ht="28" customHeight="1">';
        $rowsXml .= '<c r="A1" t="inlineStr" s="1"><is><t>' . $xmlStr($titleText) . '</t></is></c>';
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
        $kpis = [
            ['label' => 'TOTAL PILGRIMS',  'val' => $data['totalPilgrims'] ?? 0],
            ['label' => 'TOTAL ROOMS',     'val' => $data['totalRooms'] ?? 0],
            ['label' => 'HOTEL STAYS',     'val' => $data['totalStays'] ?? 0],
            ['label' => 'TODAY CHECK-INS', 'val' => $data['todayCheckins'] ?? 0],
            ['label' => 'UPCOMING (7D)',   'val' => $data['upcoming7Days'] ?? 0],
            ['label' => 'ACTIVE IN-HOUSE', 'val' => $data['activeInHouse'] ?? 0],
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

        // Row 6: Table Header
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

        if ($isConsolidated) {
            $formatSlotText = function ($slot, $isMina = false) use ($xmlStr) {
                if (!$slot) {
                    return '—';
                }
                $lines = [strtoupper($slot->hotel_name ?: ($isMina ? 'MINA CAMP' : 'HOTEL'))];
                if (!$isMina) {
                    $rLine = ucfirst($slot->room_type ?: 'Standard');
                    if (!empty($slot->room_number)) {
                        $rLine .= ' • Rm ' . $slot->room_number;
                    }
                    $lines[] = $rLine;
                }
                if ($slot->check_in) {
                    $ci = date('d M', strtotime($slot->check_in));
                    $co = $slot->check_out ? ' - ' . date('d M', strtotime($slot->check_out)) : '';
                    $n = $slot->no_of_nights ?: ($slot->check_in && $slot->check_out ? Carbon::parse($slot->check_in)->diffInDays(Carbon::parse($slot->check_out)) : 0);
                    $lines[] = $ci . $co . ($n > 0 ? ' (' . (int) $n . 'N)' : '');
                }
                return implode("\n", $lines);
            };

            foreach ($data['consolidatedPilgrims'] ?? [] as $row) {
                $person  = $row->person ?? null;
                $booking = $row->booking ?? null;
                $gender  = strtoupper($row->gender ?: ($person->gender ?? ''));
                $pkgName = $booking?->package ? ($booking->package->package_title ?: ($booking->package->name ?: 'Pkg #' . $booking->package->id)) : '—';
                $voucher = $booking ? ($booking->voucher_number ?? 'UB' . str_pad($booking->id ?? 0, 6, '0', STR_PAD_LEFT)) : '—';

                $imgPath = null;
                if ($hasPhotoCol && !empty($person?->photo)) {
                    $imgPath = $this->getFastThumbnail($person->photo, $thumbDir, 80, 95);
                    if ($imgPath && file_exists($imgPath)) {
                        $this->embedXlsxPhoto($zip, $imgPath, $rowNum, $photoCol0, $drawingRelsArr, $drawingsXmlArr, $mediaCount);
                    } else {
                        $imgPath = null;
                    }
                }

                $rowHt = $hasPhotoCol ? '52' : '38';
                $rowsXml .= '<row r="' . $rowNum . '" ht="' . $rowHt . '" customHeight="1">';
                $ci = 1;
                foreach ($activeCols as $k => $cdef) {
                    $cl = $this->colLetter($ci++);
                    if ($k === 'picture') {
                        $txt = $imgPath ? '' : '—';
                        $rowsXml .= '<c r="' . $cl . $rowNum . '" t="inlineStr" s="7"><is><t>' . $txt . '</t></is></c>';
                        continue;
                    }
                    $style = match ($k) {
                        'sr'       => 9,
                        'hajj-id', 'passport', 'voucher' => 9,
                        'hb'       => !empty($row->hb_number) ? 13 : 7,
                        'pilgrim'  => 10,
                        'gender'   => $gender === 'FEMALE' ? 12 : ($gender === 'MALE' ? 11 : 7),
                        'makkah'   => 15,
                        'azizia1', 'azizia2' => 16,
                        'mina'     => 18,
                        'madinah'  => 17,
                        default    => 8,
                    };
                    $val = match ($k) {
                        'sr'       => (string) $sr++,
                        'hajj-id'  => $row->hajj_id ?: '—',
                        'hb'       => $row->hb_number ?: '—',
                        'pilgrim'  => strtoupper($row->client_name ?: ($person->full_name ?? '—')) . (!empty($person?->is_family_head) ? ' [Head]' : ''),
                        'gender'   => $gender ?: '—',
                        'passport' => strtoupper($row->passport ?: '—'),
                        'makkah'   => $formatSlotText($row->makkah ?? null),
                        'azizia1'  => $formatSlotText($row->azizia1 ?? null),
                        'mina'     => (function () use ($row, $booking, $formatSlotText) {
                            $txt = $formatSlotText($row->mina ?? null, true);
                            $camp = $booking?->camp ?: ($booking?->package?->camp_category ? 'Maktab ' . $booking->package->camp_category : null);
                            return ($row->mina && $camp) ? $camp . "\n" . $txt : $txt;
                        })(),
                        'azizia2'  => $formatSlotText($row->azizia2 ?? null),
                        'madinah'  => $formatSlotText($row->madinah ?? null),
                        'package'  => $pkgName,
                        'voucher'  => $voucher,
                        default    => '—',
                    };
                    $rowsXml .= '<c r="' . $cl . $rowNum . '" t="inlineStr" s="' . $style . '"><is><t>' . $xmlStr($val) . '</t></is></c>';
                }
                $rowsXml .= '</row>';
                $rowNum++;
            }
        } else {
            $stayMergedKeys = ['hotel', 'room', 'room-no', 'checkin', 'checkout', 'nights', 'maktab', 'package', 'voucher', 'client', 'status'];

            foreach ($data['hotelStays'] ?? [] as $stay) {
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
                $loc = strtolower(trim($stay->location ?? ''));
                $hotelVal = strtoupper($stay->hotel_name ?: 'Hotel Not Specified')
                    . "\n[" . strtoupper($stay->location ?: 'LOCATION') . ']'
                    . ($loc === 'azizia' && !empty($stay->azizia_phase_label) ? "\n" . $stay->azizia_phase_label : '');
                $roomVal = ucfirst($stay->room_type ?: 'Standard') . "\n" . ($stay->no_of_rooms ?: 1) . ' Room(s)';
                $roomNoVal = $stay->room_number ?: '—';
                $ciVal = $ci ? ($ci->format('d M Y') . "\n" . $ci->format('l')) : '—';
                $coVal = $co ? ($co->format('d M Y') . "\n" . $co->format('l')) : '—';
                $nightsVal = $nights . ' N';
                $campVal = $booking?->camp ?: ($booking?->package?->camp_category ? 'Maktab ' . $booking->package->camp_category : '—');
                $pkgVal = $booking?->package ? ($booking->package->package_title ?: ($booking->package->name ?: 'Package #' . $booking->package->id)) : '—';
                $voucherVal = $booking ? ($booking->voucher_number ?? 'UB' . str_pad($booking->id ?? 0, 6, '0', STR_PAD_LEFT)) : '—';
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
                            'hb'      => !empty($person->hb_number) ? 13 : 7,
                            'pilgrim', 'hotel' => 10,
                            'given-name', 'surname', 'father-name', 'package', 'client' => 8,
                            'gender'  => $gender === 'FEMALE' ? 12 : ($gender === 'MALE' ? 11 : 7),
                            'room-no' => (!empty($stay->room_number) && strtoupper($stay->room_number) !== 'PENDING') ? 14 : 9,
                            'maktab'  => $campVal !== '—' ? 19 : 7,
                            'checkin', 'checkout', 'nights', 'room', 'status' => 9,
                            default   => 7,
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
                            'hotel'        => $hotelVal,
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
        }

        $sheetName = $isConsolidated ? 'Consolidated Check-In' : 'Check-In Manifest';
        $this->writeXlsxPackage($zip, $sheetName, $rowsXml, $activeCols, $mergeCells, $drawingRelsArr, $drawingsXmlArr, 6);
        $zip->close();

        return response()->download($tmpFile, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function getFilteredCheckInData(Request $request, bool $forExport = false): array
    {
        $rawHotel = $request->get('hotel_name');
        $hotelFilter = [];
        if (is_array($rawHotel)) {
            $hotelFilter = array_values(array_filter(array_map('trim', $rawHotel)));
        } elseif (!empty($rawHotel) && $rawHotel !== 'all') {
            $hotelFilter = [trim($rawHotel)];
        }

        $locationFilter = $request->get('location');
        $aziziaPhase    = $request->get('azizia_phase', 'both'); // 'both', 'first', 'second'

        // Map location shortcuts
        if ($locationFilter === 'azizia_first') {
            $locationFilter = 'azizia';
            $aziziaPhase = 'first';
        } elseif ($locationFilter === 'azizia_second') {
            $locationFilter = 'azizia';
            $aziziaPhase = 'second';
        }

        $viewMode = $request->get('view_mode', ($locationFilter === 'all' || empty($locationFilter)) ? 'consolidated' : 'stays');

        $rawPkg = $request->get('package_id');
        $packageFilter = [];
        if (is_array($rawPkg)) {
            $packageFilter = array_values(array_filter(array_map('trim', $rawPkg)));
        } elseif (!empty($rawPkg) && $rawPkg !== 'all') {
            $packageFilter = [trim($rawPkg)];
        }

        $maktabFilter   = $request->get('maktab');
        $search         = $request->get('search');
        $quickFilter    = $request->get('quick_filter', 'all');
        $fromDate       = $request->get('from_date');
        $toDate         = $request->get('to_date');

        // Apply quick filter presets if from_date/to_date not manually set
        $today = Carbon::today()->format('Y-m-d');
        if ($quickFilter === 'today' && empty($fromDate) && empty($toDate)) {
            $fromDate = $today;
            $toDate   = $today;
        } elseif ($quickFilter === 'tomorrow' && empty($fromDate) && empty($toDate)) {
            $fromDate = Carbon::tomorrow()->format('Y-m-d');
            $toDate   = Carbon::tomorrow()->format('Y-m-d');
        } elseif ($quickFilter === 'this_week' && empty($fromDate) && empty($toDate)) {
            $fromDate = $today;
            $toDate   = Carbon::today()->addDays(7)->format('Y-m-d');
        } elseif ($quickFilter === 'this_month' && empty($fromDate) && empty($toDate)) {
            $fromDate = Carbon::now()->startOfMonth()->format('Y-m-d');
            $toDate   = Carbon::now()->endOfMonth()->format('Y-m-d');
        } elseif ($quickFilter === 'upcoming' && empty($fromDate) && empty($toDate)) {
            $fromDate = $today;
        }

        // Query BookingHotel records with active bookings
        $query = BookingHotel::whereHas('booking', function ($q) {
            $q->whereNull('deleted_at')->whereNotIn('status', ['cancelled', 'rejected']);
            if (isCompanyUser()) {
                $q->where('company_id', getAuthCompanyId());
            }
        });

        // Hotel name filter (Multi-Select or Single)
        if (!empty($hotelFilter)) {
            $query->where(function ($q) use ($hotelFilter) {
                foreach ($hotelFilter as $hf) {
                    $q->orWhere('hotel_name', 'LIKE', '%' . $hf . '%');
                }
            });
        }

        // Location filter
        if (!empty($locationFilter) && $locationFilter !== 'all') {
            $query->where('location', $locationFilter);
        }

        // Check-in date range
        if (!empty($fromDate)) {
            $query->whereDate('check_in', '>=', $fromDate);
        }
        if (!empty($toDate)) {
            $query->whereDate('check_in', '<=', $toDate);
        }

        // Package filter (Multi-Select or Single)
        if (!empty($packageFilter)) {
            $query->whereHas('booking', function ($q) use ($packageFilter) {
                $q->whereIn('package_id', $packageFilter);
            });
        }

        // Maktab / Camp filter (Maktab A, Maktab C, Combo)
        if (!empty($maktabFilter) && $maktabFilter !== 'all') {
            $query->whereHas('booking', function ($bq) use ($maktabFilter) {
                if ($maktabFilter === 'maktab_a') {
                    $bq->where(function ($sub) {
                        $sub->where('camp', 'LIKE', '%Maktab A%')
                            ->orWhere('camp', 'LIKE', '%Zone 1%')
                            ->orWhereHas('package', function ($pq) {
                                $pq->where('camp_category', 'LIKE', '%A%')
                                   ->orWhere('maktab', 'LIKE', '%A%');
                            });
                    });
                } elseif ($maktabFilter === 'maktab_c') {
                    $bq->where(function ($sub) {
                        $sub->where('camp', 'LIKE', '%Maktab C%')
                            ->orWhere('camp', 'LIKE', '%Zone 5%')
                            ->orWhereHas('package', function ($pq) {
                                $pq->where('camp_category', 'LIKE', '%C%')
                                   ->orWhere('maktab', 'LIKE', '%C%');
                            });
                    });
                } elseif ($maktabFilter === 'combo') {
                    $bq->where(function ($sub) {
                        $sub->where('camp', 'LIKE', '%Combo%')
                            ->orWhere('camp', 'LIKE', '%A & C%')
                            ->orWhereHas('package', function ($pq) {
                                $pq->where('camp_category', 'LIKE', '%Combo%')
                                   ->orWhere('camp_category', 'LIKE', '%A & C%')
                                   ->orWhere('camp_category', 'LIKE', '%C /A%');
                            });
                    });
                } else {
                    $term = '%' . $maktabFilter . '%';
                    $bq->where('camp', 'LIKE', $term)
                       ->orWhereHas('package', function ($pq) use ($term) {
                           $pq->where('camp_category', 'LIKE', $term)
                              ->orWhere('maktab', 'LIKE', $term);
                       });
                }
            });
        }

        // Search filter (pilgrim name, passport, voucher, client name, haji_id, hb_number, phone, cnic)
        if (!empty($search)) {
            $term = '%' . $search . '%';
            $query->where(function ($q) use ($term) {
                $q->where('hotel_name', 'LIKE', $term)
                  ->orWhereHas('booking', function ($bq) use ($term) {
                      $bq->where('voucher_number', 'LIKE', $term)
                         ->orWhere('care_of', 'LIKE', $term)
                         ->orWhere('camp', 'LIKE', $term)
                         ->orWhere('given_name', 'LIKE', $term)
                         ->orWhere('sur_name', 'LIKE', $term)
                         ->orWhere('passport_number', 'LIKE', $term)
                         ->orWhere('cnic', 'LIKE', $term)
                         ->orWhere('phone', 'LIKE', $term)
                         ->orWhereHas('client', function ($cq) use ($term) {
                             $cq->where('name', 'LIKE', $term)
                                ->orWhere('passport_number', 'LIKE', $term)
                                ->orWhere('phone', 'LIKE', $term);
                         })
                         ->orWhereHas('company', function ($comQ) use ($term) {
                             $comQ->where('company_name', 'LIKE', $term)
                                  ->orWhere('company_code', 'LIKE', $term);
                         })
                         ->orWhereHas('persons', function ($pq) use ($term) {
                             $pq->where('full_name', 'LIKE', $term)
                                ->orWhere('surname', 'LIKE', $term)
                                ->orWhere('given_name', 'LIKE', $term)
                                ->orWhere('passport_number', 'LIKE', $term)
                                ->orWhere('cnic', 'LIKE', $term)
                                ->orWhere('phone', 'LIKE', $term)
                                ->orWhere('hajj_id', 'LIKE', $term)
                                ->orWhere('hb_number', 'LIKE', $term);
                         });
                  });
            });
        }

        $isConsolidatedMode = ($viewMode === 'consolidated');

        if ($isConsolidatedMode) {
            // Consolidated view only needs stay IDs/room totals first; avoids hydrating 1000+ stay relations twice
            $stayRowsLight = $query->select(['id', 'booking_id', 'no_of_rooms', 'location', 'check_in'])
                ->orderBy('check_in', 'asc')
                ->get();

            if ($locationFilter === 'azizia' && in_array($aziziaPhase, ['first', 'second'])) {
                $filteredStays = collect();
                foreach ($stayRowsLight->groupBy('booking_id') as $bStays) {
                    $sortedStays = $bStays->values();
                    if ($aziziaPhase === 'first' && isset($sortedStays[0])) {
                        $filteredStays->push($sortedStays[0]);
                    } elseif ($aziziaPhase === 'second' && isset($sortedStays[1])) {
                        $filteredStays->push($sortedStays[1]);
                    }
                }
                $stayRowsLight = $filteredStays;
            }

            $totalStays           = $stayRowsLight->count();
            $totalRooms           = $stayRowsLight->sum('no_of_rooms');
            $matchingBookingIds   = $stayRowsLight->pluck('booking_id')->unique()->values();
            $hotelStays           = collect();
            $consolidatedPilgrims = collect();
            $totalPilgrims        = 0;

            if ($matchingBookingIds->isNotEmpty()) {
                $bookingsForConsolidated = Booking::select([
                    'id', 'voucher_number', 'client_id', 'company_id', 'package_id', 'camp', 'passport_number', 'no_of_pax'
                ])->with([
                    'client:id,name',
                    'company:id,company_name',
                    'package:id,package_title,name,camp_category',
                    'persons' => function ($pq) {
                        $pq->select(['id', 'booking_id', 'full_name', 'gender', 'passport_number', 'hajj_id', 'hb_number', 'photo'])
                           ->orderBy('id', 'asc');
                    },
                    'hotels' => function ($hq) {
                        $hq->select(['id', 'booking_id', 'hotel_name', 'location', 'room_type', 'room_number', 'check_in', 'check_out'])
                           ->orderBy('check_in', 'asc');
                    }
                ])
                ->whereIn('id', $matchingBookingIds)
                ->get();

                $totalPilgrims = $bookingsForConsolidated->sum(fn($b) => $b->persons->count());
                if ($totalPilgrims === 0 && $totalStays > 0) {
                    $totalPilgrims = $bookingsForConsolidated->sum('no_of_pax');
                }

                foreach ($bookingsForConsolidated as $b) {
                    $allHotels = $b->hotels;
                    $makkahStay = $allHotels->first(fn($h) => strtolower($h->location) === 'makkah');
                    $madinahStay = $allHotels->first(fn($h) => strtolower($h->location) === 'madinah');
                    $minaStay = $allHotels->first(fn($h) => strtolower($h->location) === 'mina');
                    $azStays = $allHotels->filter(fn($h) => strtolower($h->location) === 'azizia')->sortBy('check_in')->values();
                    $azizia1Stay = $azStays->get(0);
                    $azizia2Stay = $azStays->get(1);

                    $persons = $b->persons;
                    if ($persons->isEmpty()) {
                        $consolidatedPilgrims->push((object)[
                            'is_dummy'      => true,
                            'person'        => null,
                            'booking'       => $b,
                            'client_name'   => $b->client?->name ?? ($b->company?->company_name ?? 'Direct Pilgrim'),
                            'hajj_id'       => '—',
                            'hb_number'     => '—',
                            'gender'        => '—',
                            'passport'      => $b->passport_number ?: '—',
                            'makkah'        => $makkahStay,
                            'azizia1'       => $azizia1Stay,
                            'mina'          => $minaStay,
                            'azizia2'       => $azizia2Stay,
                            'madinah'       => $madinahStay,
                        ]);
                    } else {
                        foreach ($persons as $person) {
                            $consolidatedPilgrims->push((object)[
                                'is_dummy'      => false,
                                'person'        => $person,
                                'booking'       => $b,
                                'client_name'   => $person->full_name,
                                'hajj_id'       => $person->hajj_id ?: '—',
                                'hb_number'     => $person->hb_number ?: '—',
                                'gender'        => $person->gender ?: '—',
                                'passport'      => $person->passport_number ?: '—',
                                'makkah'        => $makkahStay,
                                'azizia1'       => $azizia1Stay,
                                'mina'          => $minaStay,
                                'azizia2'       => $azizia2Stay,
                                'madinah'       => $madinahStay,
                            ]);
                        }
                    }
                }
            }
        } else {
            // Stay-by-stay view with narrowed columns; skips building unused consolidated collection
            $hotelStays = $query->select([
                'id', 'booking_id', 'hotel_name', 'location', 'room_type', 'room_number', 'no_of_rooms', 'no_of_nights', 'check_in', 'check_out'
            ])->with([
                'booking:id,voucher_number,client_id,company_id,package_id,camp,passport_number,no_of_pax',
                'booking.client:id,name',
                'booking.company:id,company_name',
                'booking.package:id,package_title,name,camp_category',
                'booking.persons' => function ($pq) {
                    $pq->select(['id', 'booking_id', 'full_name', 'given_name', 'surname', 'father_name', 'gender', 'passport_number', 'date_of_issue', 'passport_issue_date', 'passport_expiry_date', 'hajj_id', 'hb_number', 'photo'])
                       ->orderBy('id', 'asc');
                },
            ])->orderBy('check_in', 'asc')->get();

            if ($locationFilter === 'azizia' && in_array($aziziaPhase, ['first', 'second'])) {
                $filteredStays = collect();
                foreach ($hotelStays->groupBy('booking_id') as $bStays) {
                    $sortedStays = $bStays->values();
                    if ($aziziaPhase === 'first' && isset($sortedStays[0])) {
                        $filteredStays->push($sortedStays[0]);
                    } elseif ($aziziaPhase === 'second' && isset($sortedStays[1])) {
                        $filteredStays->push($sortedStays[1]);
                    }
                }
                $hotelStays = $filteredStays->sortBy('check_in')->values();
            }

            $aziziaBookingIds = $hotelStays
                ->filter(fn($s) => strtolower($s->location ?? '') === 'azizia')
                ->pluck('booking_id')
                ->unique()
                ->values();

            if ($aziziaBookingIds->isNotEmpty()) {
                $allAziziaBookingGroups = BookingHotel::select(['id', 'booking_id', 'check_in'])
                    ->where('location', 'azizia')
                    ->whereIn('booking_id', $aziziaBookingIds)
                    ->orderBy('check_in', 'asc')
                    ->get()
                    ->groupBy('booking_id');

                foreach ($hotelStays as $stay) {
                    if (strtolower($stay->location ?? '') === 'azizia') {
                        $bAzStays = $allAziziaBookingGroups->get($stay->booking_id, collect());
                        $idx = $bAzStays->search(fn($s) => $s->id == $stay->id);
                        if ($idx === 0) {
                            $stay->azizia_phase_label = '1st Check-In (Pre-Hajj)';
                            $stay->azizia_phase_badge = 'bg-warning text-dark';
                        } elseif ($idx === 1) {
                            $stay->azizia_phase_label = '2nd Check-In (Post-Hajj)';
                            $stay->azizia_phase_badge = 'bg-info text-dark';
                        } else {
                            $stay->azizia_phase_label = 'Azizia Check-In';
                            $stay->azizia_phase_badge = 'bg-secondary text-white';
                        }
                    }
                }
            }

            $consolidatedPilgrims = collect();
            $totalStays           = $hotelStays->count();
            $totalRooms           = $hotelStays->sum('no_of_rooms');
            $uniqueBookings       = $hotelStays->pluck('booking')->filter()->unique('id');
            $totalPilgrims        = $uniqueBookings->sum(fn($b) => $b->persons->count());
            if ($totalPilgrims === 0 && $totalStays > 0) {
                $totalPilgrims = $uniqueBookings->sum('no_of_pax');
            }
        }

        // Single-pass KPI aggregate query instead of 3 full table scans
        $next7End = Carbon::today()->addDays(7)->format('Y-m-d');
        $kpiRow = BookingHotel::selectRaw("
            COALESCE(SUM(CASE WHEN DATE(check_in) = ? THEN 1 ELSE 0 END), 0) as today_checkins,
            COALESCE(SUM(CASE WHEN DATE(check_in) >= ? AND DATE(check_in) <= ? THEN 1 ELSE 0 END), 0) as upcoming_7days,
            COALESCE(SUM(CASE WHEN DATE(check_in) <= ? AND DATE(check_out) >= ? THEN 1 ELSE 0 END), 0) as active_in_house
        ", [$today, $today, $next7End, $today, $today])->first();

        $todayCheckins = (int) ($kpiRow->today_checkins ?? 0);
        $upcoming7Days = (int) ($kpiRow->upcoming_7days ?? 0);
        $activeInHouse = (int) ($kpiRow->active_in_house ?? 0);

        // Dropdown Data (cached with narrowed columns; skipped on export when not needed)
        $allHotelOptions = $forExport
            ? collect()
            : \Illuminate\Support\Facades\Cache::remember('checkin_all_hotels_v2', 180, function () {
                $regNames = Hotel::orderBy('name')->pluck('name');
                $stayNames = BookingHotel::select('hotel_name')->distinct()->whereNotNull('hotel_name')->pluck('hotel_name');
                return $regNames->merge($stayNames)->unique()->filter()->sort()->values();
            });
        $registeredHotels   = collect();
        $distinctHotelNames = collect();
        $packages = \Illuminate\Support\Facades\Cache::remember('checkin_packages_lite_v2', 300, function () {
            return Package::select(['id', 'code', 'package_number', 'package_title', 'name', 'camp_category', 'maktab'])
                ->latest()
                ->get();
        });

        return compact(
            'hotelStays',
            'consolidatedPilgrims',
            'totalStays',
            'totalRooms',
            'totalPilgrims',
            'todayCheckins',
            'upcoming7Days',
            'activeInHouse',
            'registeredHotels',
            'distinctHotelNames',
            'allHotelOptions',
            'packages',
            'hotelFilter',
            'locationFilter',
            'aziziaPhase',
            'viewMode',
            'packageFilter',
            'maktabFilter',
            'search',
            'quickFilter',
            'fromDate',
            'toDate'
        );
    }
}
