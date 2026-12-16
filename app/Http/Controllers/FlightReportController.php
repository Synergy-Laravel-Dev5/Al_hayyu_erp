<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ReportExportHelpers;
use App\Models\Airline;
use App\Models\Booking;
use App\Models\BookingPerson;
use App\Models\Package;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class FlightReportController extends Controller
{
    use AuthorizesRequests, ReportExportHelpers;

    public function index(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('flight_report_view');
        }
        $data = $this->getFilteredFlightData($request);

        return view('reports.flight', $data);
    }

    private function computeFlightStatus($depDate, $arrDate, bool $forView = false): string
    {
        $statusText = 'Pending Flight';
        if ($depDate) {
            if ($depDate->isToday()) {
                $statusText = 'Departing Today';
            } elseif ($depDate->isTomorrow()) {
                $statusText = 'Tomorrow';
            } elseif ($arrDate && $arrDate->isPast()) {
                $statusText = 'Returned';
            } elseif ($depDate->isPast() && ($arrDate ? $arrDate->isFuture() || $arrDate->isToday() : true)) {
                $statusText = 'Travelling';
            } elseif ($depDate->isFuture()) {
                $statusText = $forView ? ('Upcoming (' . $depDate->diffForHumans() . ')') : 'Upcoming';
            }
        }
        return $statusText;
    }

    public function exportPdf(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('flight_report_export');
        }
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $data = $this->getFilteredFlightData($request);
        $visibleCols = $this->parseVisibleColumns($request);
        if (is_array($visibleCols)) {
            $visibleCols = array_values(array_filter($visibleCols, fn($v) => $v !== 'action'));
        }
        $data['visibleColumns'] = $visibleCols;

        $showPictures = ($visibleCols === null || in_array('picture', $visibleCols, true));
        if ($showPictures) {
            $thumbDir = $this->ensureThumbnailDir();
            foreach ($data['bookings'] as $booking) {
                foreach ($booking->persons as $person) {
                    if (!empty($person->photo)) {
                        $person->thumb_photo = $this->getFastThumbnail($person->photo, $thumbDir, 60, 72);
                    }
                }
            }
        }

        $paperOrientation = ($visibleCols === null || count($visibleCols) > 8) ? 'landscape' : 'portrait';
        $data['paperOrientation'] = $paperOrientation;

        $airlinePart = (!empty($data['airline']) && $data['airline'] !== 'all') ? '_' . strtoupper(str_replace(' ', '_', $data['airline'])) : '';
        $typePart    = (!empty($data['flightType']) && $data['flightType'] !== 'all') ? '_' . strtoupper($data['flightType']) : '';
        $ticketPart  = (!empty($data['ticketStatus']) && $data['ticketStatus'] !== 'all') ? '_' . strtoupper($data['ticketStatus']) : '';
        $fileName    = 'Official_Booking_Flight_Schedule' . $airlinePart . $typePart . $ticketPart . '_' . date('Ymd_His') . '.pdf';

        return $this->renderFastPdfDownload('reports.flight_pdf', $data, $fileName, $paperOrientation);
    }

    public function exportExcel(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('flight_report_export');
        }
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $data        = $this->getFilteredFlightData($request);
        $bookings    = $data['bookings'];
        $visibleCols = $this->parseVisibleColumns($request);

        $defaultCols = [
            'sr', 'picture', 'hajj-id', 'hb', 'pilgrim', 'gender', 'passport',
            'voucher', 'dep-flight', 'ret-flight', 'duration', 'package', 'charges', 'status',
        ];
        $showCol = function (string $key) use ($visibleCols, $defaultCols): bool {
            if ($visibleCols === null) {
                return in_array($key, $defaultCols, true);
            }
            return in_array($key, $visibleCols, true);
        };

        $allCols = [
            'sr'           => ['label' => 'SR',                    'width' => 6,  'html_width' => '40px',  'align' => 'center'],
            'picture'      => ['label' => 'PICTURE',               'width' => 10, 'html_width' => '65px',  'align' => 'center'],
            'hajj-id'      => ['label' => 'HAJJ ID',               'width' => 14, 'html_width' => '90px',  'align' => 'center'],
            'hb'           => ['label' => 'HB #',                  'width' => 12, 'html_width' => '80px',  'align' => 'center'],
            'pilgrim'      => ['label' => 'PASSENGER FULL NAME',   'width' => 28, 'html_width' => '190px', 'align' => 'left'],
            'given-name'   => ['label' => 'GIVEN NAME',            'width' => 17, 'html_width' => '120px', 'align' => 'left'],
            'surname'      => ['label' => 'SURNAME',               'width' => 17, 'html_width' => '120px', 'align' => 'left'],
            'father-name'  => ['label' => 'HUSBAND / FATHER NAME', 'width' => 24, 'html_width' => '155px', 'align' => 'left'],
            'gender'       => ['label' => 'GENDER',                'width' => 11, 'html_width' => '75px',  'align' => 'center'],
            'passport'     => ['label' => 'PASSPORT NO',           'width' => 15, 'html_width' => '105px', 'align' => 'center'],
            'passport-doi' => ['label' => 'DOI',                   'width' => 13, 'html_width' => '90px',  'align' => 'center'],
            'passport-exp' => ['label' => 'EXPIRY',                'width' => 13, 'html_width' => '90px',  'align' => 'center'],
            'voucher'      => ['label' => 'VOUCHER & BOOKING #',   'width' => 20, 'html_width' => '125px', 'align' => 'center'],
            'dep-flight'   => ['label' => 'DEPARTURE FLIGHT',      'width' => 28, 'html_width' => '175px', 'align' => 'left'],
            'dep-pnr'      => ['label' => 'DEP PNR',               'width' => 13, 'html_width' => '95px',  'align' => 'center'],
            'ret-flight'   => ['label' => 'RETURN FLIGHT',         'width' => 28, 'html_width' => '175px', 'align' => 'left'],
            'ret-pnr'      => ['label' => 'RET PNR',               'width' => 13, 'html_width' => '95px',  'align' => 'center'],
            'duration'     => ['label' => 'DURATION',              'width' => 13, 'html_width' => '90px',  'align' => 'center'],
            'package'      => ['label' => 'PACKAGE',               'width' => 22, 'html_width' => '145px', 'align' => 'left'],
            'maktab'       => ['label' => 'MAKTAB',                'width' => 16, 'html_width' => '105px', 'align' => 'center'],
            'client'       => ['label' => 'CLIENT / GROUP',        'width' => 22, 'html_width' => '140px', 'align' => 'left'],
            'charges'      => ['label' => 'CHARGES',               'width' => 15, 'html_width' => '100px', 'align' => 'center'],
            'status'       => ['label' => 'STATUS',                'width' => 18, 'html_width' => '115px', 'align' => 'center'],
        ];

        $activeCols = [];
        foreach ($allCols as $ck => $cdef) {
            if ($showCol($ck)) {
                $activeCols[$ck] = $cdef;
            }
        }
        if (empty($activeCols)) {
            foreach ($defaultCols as $dk) {
                $activeCols[$dk] = $allCols[$dk];
            }
        }

        $airlinePart   = (!empty($data['airline']) && $data['airline'] !== 'all') ? '_' . strtoupper(str_replace(' ', '_', $data['airline'])) : '';
        $typePart      = (!empty($data['flightType']) && $data['flightType'] !== 'all') ? '_' . strtoupper($data['flightType']) : '';
        $ticketPart    = (!empty($data['ticketStatus']) && $data['ticketStatus'] !== 'all') ? '_' . strtoupper($data['ticketStatus']) : '';
        $baseFilePart  = 'Official_Booking_Flight_Schedule' . $airlinePart . $typePart . $ticketPart . '_' . date('Ymd_His');
        $ticketSummary = (!empty($data['ticketStatus']) && $data['ticketStatus'] !== 'all') ? strtoupper($data['ticketStatus']) : 'ALL';
        $filterSummary = 'Generated: ' . date('d M Y, h:i A')
            . ' | Airline: ' . strtoupper($data['airline'] ?: 'ALL')
            . ' | Flight Type: ' . strtoupper($data['flightType'] ?: 'ALL')
            . ' | Ticket: ' . $ticketSummary;

        $kpis = [
            ['label' => 'Flight Groups',  'val' => number_format($data['totalBookings'])],
            ['label' => 'Passengers',     'val' => number_format($data['totalPassengers'])],
            ['label' => 'Departures',     'val' => number_format($data['departuresScheduled'])],
            ['label' => 'PNRs Issued',    'val' => number_format($data['pnrsIssued'])],
        ];

        $storageDir = storage_path('app');
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0777, true);
        }
        $tempDir  = (is_dir($storageDir) && is_writable($storageDir)) ? $storageDir : sys_get_temp_dir();
        $thumbDir = $tempDir . '/temp_thumbnails';
        if (!is_dir($thumbDir)) {
            @mkdir($thumbDir, 0777, true);
        }

        if (class_exists(\ZipArchive::class)) {
            $xlsxResponse = $this->buildFlightXlsxResponse($bookings, $activeCols, $filterSummary, $kpis, $baseFilePart, $tempDir, $thumbDir);
            if ($xlsxResponse !== null) {
                return $xlsxResponse;
            }
        }

        return $this->buildFlightMhtmlResponse($bookings, $activeCols, $filterSummary, $kpis, $baseFilePart, $tempDir, $thumbDir);
    }

    private function formatFlightSegmentText($airline, $flightNo, $from, $to, $dateObj, $timeStr, string $pendingLabel): string
    {
        if (!$dateObj && empty($flightNo) && empty($airline)) {
            return $pendingLabel;
        }
        $lines = [];
        $head  = trim(implode(' | ', array_filter([trim((string) ($airline ?? '')), trim((string) ($flightNo ?? ''))])));
        if ($head !== '') {
            $lines[] = $head;
        }
        $sector = trim(($from ?? '') . (!empty($to) ? ' -> ' . $to : ''));
        if ($sector !== '') {
            $lines[] = $sector;
        }
        $datePart = $dateObj ? $dateObj->format('d M Y') : '—';
        if (!empty($timeStr)) {
            $datePart .= ' (' . $timeStr . ')';
        }
        $lines[] = $datePart;
        return implode("\n", $lines);
    }

    private function buildFlightXlsxResponse($bookings, array $activeCols, string $filterSummary, array $kpis, string $baseFilePart, string $tempDir, string $thumbDir)
    {
        try {
            $colKeys     = array_keys($activeCols);
            $colCount    = count($activeCols);
            $lastCol     = $this->colLetter($colCount);
            $spannedKeys = ['voucher', 'dep-flight', 'dep-pnr', 'ret-flight', 'ret-pnr', 'duration', 'package', 'maktab', 'client', 'charges', 'status'];

            $tempZipPath = $tempDir . '/flight_manifest_' . uniqid() . '.xlsx';
            @unlink($tempZipPath);

            $zip = new \ZipArchive();
            if ($zip->open($tempZipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                return null;
            }

            $xmlEscape      = fn($v) => htmlspecialchars((string) $v, ENT_XML1, 'UTF-8');
            $mergeCells     = [];
            $drawingsXmlArr = [];
            $drawingRelsArr = [];
            $mediaCount     = 0;

            $rowsXml  = '';
            $rowsXml .= '<row r="1" ht="34" customHeight="1"><c r="A1" s="1" t="inlineStr"><is><t>' . $xmlEscape('PIRWANI HAJJ GROUP (PVT) LTD. - OFFICIAL BOOKING FLIGHT REPORT & SCHEDULE') . '</t></is></c>';
            for ($c = 2; $c <= $colCount; $c++) {
                $rowsXml .= '<c r="' . $this->colLetter($c) . '1" s="1"/>';
            }
            $rowsXml .= '</row>';
            if ($colCount > 1) {
                $mergeCells[] = "A1:{$lastCol}1";
            }

            $rowsXml .= '<row r="2" ht="20" customHeight="1"><c r="A2" s="2" t="inlineStr"><is><t>' . $xmlEscape($filterSummary) . '</t></is></c>';
            for ($c = 2; $c <= $colCount; $c++) {
                $rowsXml .= '<c r="' . $this->colLetter($c) . '2" s="2"/>';
            }
            $rowsXml .= '</row>';
            if ($colCount > 1) {
                $mergeCells[] = "A2:{$lastCol}2";
            }
            $rowsXml .= '<row r="3" ht="8" customHeight="1"/>';

            $kpiCount  = count($kpis);
            $step      = $colCount / $kpiCount;
            $row4Cells = '';
            $row5Cells = '';
            for ($k = 0; $k < $kpiCount; $k++) {
                $sIdx = (int) floor($k * $step) + 1;
                $eIdx = ($k === $kpiCount - 1) ? $colCount : (int) floor(($k + 1) * $step);
                if ($eIdx < $sIdx) {
                    $eIdx = $sIdx;
                }
                $sLetter = $this->colLetter($sIdx);
                $eLetter = $this->colLetter($eIdx);
                if ($sLetter !== $eLetter) {
                    $mergeCells[] = "{$sLetter}4:{$eLetter}4";
                    $mergeCells[] = "{$sLetter}5:{$eLetter}5";
                }
                $row4Cells .= '<c r="' . $sLetter . '4" s="3" t="inlineStr"><is><t>' . $xmlEscape($kpis[$k]['label']) . '</t></is></c>';
                $row5Cells .= '<c r="' . $sLetter . '5" s="4" t="inlineStr"><is><t>' . $xmlEscape($kpis[$k]['val']) . '</t></is></c>';
                for ($mc = $sIdx + 1; $mc <= $eIdx; $mc++) {
                    $mLetter    = $this->colLetter($mc);
                    $row4Cells .= '<c r="' . $mLetter . '4" s="3"/>';
                    $row5Cells .= '<c r="' . $mLetter . '5" s="4"/>';
                }
            }
            $rowsXml .= '<row r="4" ht="18" customHeight="1">' . $row4Cells . '</row>';
            $rowsXml .= '<row r="5" ht="22" customHeight="1">' . $row5Cells . '</row>';
            $rowsXml .= '<row r="6" ht="10" customHeight="1"/>';

            $headerRowNum = 7;
            $thCells      = '';
            foreach ($colKeys as $ci => $ck) {
                $cLetter  = $this->colLetter($ci + 1);
                $sId      = ($activeCols[$ck]['align'] === 'left') ? 6 : 5;
                $thCells .= '<c r="' . $cLetter . $headerRowNum . '" s="' . $sId . '" t="inlineStr"><is><t>' . $xmlEscape($activeCols[$ck]['label']) . '</t></is></c>';
            }
            $rowsXml .= '<row r="' . $headerRowNum . '" ht="28" customHeight="1">' . $thCells . '</row>';

            $curRow    = 8;
            $globalSr  = 1;
            $picColIdx = array_search('picture', $colKeys, true);

            foreach ($bookings as $b) {
                $persons  = $b->persons;
                $totalPax = $persons->count();

                $depDate      = $b->departure_date ? Carbon::parse($b->departure_date) : null;
                $arrDate      = $b->arrival_date ? Carbon::parse($b->arrival_date) : null;
                $durationDays = ($depDate && $arrDate) ? $depDate->diffInDays($arrDate) : null;
                $statusText   = $this->computeFlightStatus($depDate, $arrDate, true);

                $voucherText = ($b->voucher_number ?: ('UB' . str_pad($b->id, 6, '0', STR_PAD_LEFT)))
                    . "\nBooking #" . ($b->booking_number ?? $b->id)
                    . ($totalPax > 0 ? "\n{$totalPax} Pax" : '');
                $depText    = $this->formatFlightSegmentText($b->departure_airline, $b->departure_flight, $b->departure_from, $b->departure_to, $depDate, $b->departure_time, 'Departure Pending');
                $retText    = $this->formatFlightSegmentText($b->arrival_airline, $b->arrival_flight, $b->arrival_from, $b->arrival_to, $arrDate, $b->arrival_time, 'Return Pending');
                $durText    = ($durationDays !== null) ? ($durationDays . " Days\n" . ($durationDays - 1) . ' Nights') : '—';
                $pkgTitle   = $b->package?->package_title ?? ($b->package?->name ?? '—');
                $maktabStr  = $b->camp ?: ($b->package?->camp_category ? 'Maktab ' . $b->package->camp_category : '—');
                $clientName = $b->client?->name ?? ($b->company?->company_name ?? 'Direct Passenger');
                $chargesStr = ($b->flight_charges ?? 0) > 0 ? ('PKR ' . number_format($b->flight_charges)) : 'Included';

                $rowItems = ($totalPax === 0) ? [null] : $persons->values();
                $rowCount = count($rowItems);

                if ($rowCount > 1) {
                    $startRow = $curRow;
                    $endRow   = $curRow + $rowCount - 1;
                    foreach ($colKeys as $ci => $ck) {
                        if (in_array($ck, $spannedKeys, true)) {
                            $cLetter      = $this->colLetter($ci + 1);
                            $mergeCells[] = "{$cLetter}{$startRow}:{$cLetter}{$endRow}";
                        }
                    }
                }

                foreach ($rowItems as $oIdx => $p) {
                    $photoEmbedded = false;
                    if ($p !== null && $picColIdx !== false && !empty($p->photo)) {
                        $photoPath = $this->getFastThumbnail($p->photo, $thumbDir, 60, 72);
                        if ($photoPath && file_exists($photoPath)) {
                            $this->embedXlsxPhoto($zip, $photoPath, $curRow, $picColIdx, $drawingRelsArr, $drawingsXmlArr, $mediaCount);
                            $photoEmbedded = true;
                        }
                    }

                    $cells = '';
                    foreach ($colKeys as $ci => $ck) {
                        $cLetter = $this->colLetter($ci + 1);
                        if ($ck === 'picture') {
                            $cells .= $photoEmbedded
                                ? '<c r="' . $cLetter . $curRow . '" s="7"/>'
                                : '<c r="' . $cLetter . $curRow . '" s="7" t="inlineStr"><is><t>—</t></is></c>';
                            continue;
                        }
                        if ($oIdx > 0 && in_array($ck, $spannedKeys, true)) {
                            $styleId = ($activeCols[$ck]['align'] === 'left') ? 8 : 7;
                            $cells  .= '<c r="' . $cLetter . $curRow . '" s="' . $styleId . '"/>';
                            continue;
                        }

                        if ($p === null) {
                            $pName     = $clientName;
                            $pGiven    = $b->given_name ?? '—';
                            $pSurname  = $b->sur_name ?? '—';
                            $pFather   = '—';
                            $pHajjId   = '—';
                            $pHb       = '—';
                            $pGender   = '—';
                            $pPassport = $b->passport_number ?: '—';
                            $pDoi      = '—';
                            $pExp      = '—';
                            $isFemale  = false;
                        } else {
                            $rawDoi    = $p->date_of_issue ?: ($p->passport_issue_date ?? null);
                            $tags      = [];
                            if (!empty($p->is_family_head)) {
                                $tags[] = '[Head]';
                            }
                            $tags[]    = (($p->ticket_status ?? 'on_ticket') === 'without_ticket') ? '[Without Ticket]' : '[On Ticket]';
                            $pName     = trim(($p->full_name ?: '—') . ' ' . implode(' ', $tags));
                            $pGiven    = $p->given_name ?? '—';
                            $pSurname  = $p->surname ?? '—';
                            $pFather   = $p->father_name ?? ($p->husband_or_father_name ?? '—');
                            $pHajjId   = !empty($p->hajj_id) ? $p->hajj_id : '—';
                            $pHb       = !empty($p->hb_number) ? $p->hb_number : '—';
                            $pGender   = !empty($p->gender) ? strtoupper($p->gender) : '—';
                            $isFemale  = ($pGender === 'FEMALE');
                            $pPassport = $p->passport_number ?: '—';
                            $pDoi      = !empty($rawDoi) ? date('d/m/Y', strtotime($rawDoi)) : '—';
                            $pExp      = !empty($p->passport_expiry_date) ? date('d/m/Y', strtotime($p->passport_expiry_date)) : '—';
                        }

                        $style = match ($ck) {
                            'sr', 'hajj-id', 'passport', 'voucher', 'dep-pnr', 'ret-pnr', 'charges' => 9,
                            'hb'      => $pHb !== '—' ? 13 : 7,
                            'pilgrim', 'package' => 10,
                            'given-name', 'surname', 'father-name', 'dep-flight', 'ret-flight', 'client' => 8,
                            'gender'  => $pGender === '—' ? 7 : ($isFemale ? 12 : 11),
                            'maktab'  => $maktabStr !== '—' ? 19 : 7,
                            default   => 7,
                        };
                        $val = match ($ck) {
                            'sr'           => (string) ($globalSr++),
                            'hajj-id'      => $pHajjId,
                            'hb'           => $pHb,
                            'pilgrim'      => $pName,
                            'given-name'   => $pGiven,
                            'surname'      => $pSurname,
                            'father-name'  => $pFather,
                            'gender'       => $pGender,
                            'passport'     => $pPassport,
                            'passport-doi' => $pDoi,
                            'passport-exp' => $pExp,
                            'voucher'      => $voucherText,
                            'dep-flight'   => $depText,
                            'dep-pnr'      => $b->departure_pnr ?: '—',
                            'ret-flight'   => $retText,
                            'ret-pnr'      => $b->arrival_pnr ?: '—',
                            'duration'     => $durText,
                            'package'      => $pkgTitle,
                            'maktab'       => $maktabStr,
                            'client'       => $clientName,
                            'charges'      => $chargesStr,
                            'status'       => $statusText,
                            default        => '—',
                        };
                        $cells .= '<c r="' . $cLetter . $curRow . '" s="' . $style . '" t="inlineStr"><is><t>' . $xmlEscape($val) . '</t></is></c>';
                    }

                    $rowHt    = ($picColIdx !== false) ? 50 : 32;
                    $rowsXml .= '<row r="' . $curRow . '" ht="' . $rowHt . '" customHeight="1">' . $cells . '</row>';
                    $curRow++;
                }
            }

            $this->writeXlsxPackage($zip, 'Flight Schedule', $rowsXml, $activeCols, $mergeCells, $drawingRelsArr, $drawingsXmlArr, $headerRowNum);
            $zip->close();

            if (file_exists($tempZipPath) && filesize($tempZipPath) > 500) {
                $fileName = $baseFilePart . '.xlsx';
                return response()->download($tempZipPath, $fileName, [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Access-Control-Expose-Headers' => 'Content-Disposition, Content-Type',
                    'Cache-Control' => 'max-age=0, must-revalidate',
                ])->deleteFileAfterSend(true);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('FlightReportController ZipArchive failed, falling back to Excel MHTML: ' . $e->getMessage());
        }

        return null;
    }

    private function buildFlightMhtmlResponse($bookings, array $activeCols, string $filterSummary, array $kpis, string $baseFilePart, string $tempDir, string $thumbDir)
    {
        $totalColsCount = count($activeCols);
        $colKeys        = array_keys($activeCols);
        $spannedKeys    = ['voucher', 'dep-flight', 'dep-pnr', 'ret-flight', 'ret-pnr', 'duration', 'package', 'maktab', 'client', 'charges', 'status'];
        $fileName       = $baseFilePart . '.xls';
        $boundary       = '----=_Part_Flight_' . md5((string) microtime(true));
        $imagesToEmbed  = [];
        $imgCounter     = 0;

        ob_start();
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
        echo '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Flight Schedule</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
        echo '<style>
            br { mso-data-placement: same-cell; }
            body { font-family: Arial, sans-serif; font-size: 11px; }
            table { border-collapse: collapse; width: 100%; }
            th { background-color: #1E293B; color: #FFFFFF; font-weight: bold; border: 1px solid #000; text-align: center; vertical-align: middle; height: 28px; font-size: 11px; padding: 4px; }
            td { border: 1px solid #000; vertical-align: middle; padding: 5px; font-size: 11px; }
            .center { text-align: center; }
            .text-cell { mso-number-format: "\@"; }
            .gender-male { color: #1E3A8A; font-weight: bold; }
            .gender-female { color: #9D174D; font-weight: bold; }
        </style></head><body><table><colgroup>';
        foreach ($activeCols as $cdef) {
            echo '<col style="width: ' . ($cdef['html_width'] ?? '100px') . ';">';
        }
        echo '</colgroup>';
        echo '<tr><th colspan="' . $totalColsCount . '" style="font-size: 15px; height: 36px; background-color: #071527; color: #F3DC9B;">PIRWANI HAJJ GROUP - OFFICIAL BOOKING FLIGHT REPORT &amp; SCHEDULE</th></tr>';
        echo '<tr><td colspan="' . $totalColsCount . '" style="text-align: center; font-style: italic; color: #475569; height: 22px;">' . htmlspecialchars($filterSummary) . '</td></tr>';
        echo '<tr>';
        foreach ($activeCols as $cdef) {
            echo '<th>' . htmlspecialchars($cdef['label']) . '</th>';
        }
        echo '</tr>';

        $globalSr = 1;
        foreach ($bookings as $b) {
            $persons  = $b->persons;
            $totalPax = $persons->count();
            $rowspan  = max(1, $totalPax);

            $depDate      = $b->departure_date ? Carbon::parse($b->departure_date) : null;
            $arrDate      = $b->arrival_date ? Carbon::parse($b->arrival_date) : null;
            $durationDays = ($depDate && $arrDate) ? $depDate->diffInDays($arrDate) : null;
            $statusText   = $this->computeFlightStatus($depDate, $arrDate, true);

            $voucherHtml = '<strong>' . htmlspecialchars($b->voucher_number ?: ('UB' . str_pad($b->id, 6, '0', STR_PAD_LEFT))) . '</strong>'
                . '<br>Booking #' . htmlspecialchars((string) ($b->booking_number ?? $b->id))
                . ($totalPax > 0 ? '<br>' . $totalPax . ' Pax' : '');
            $depHtml     = nl2br(htmlspecialchars($this->formatFlightSegmentText($b->departure_airline, $b->departure_flight, $b->departure_from, $b->departure_to, $depDate, $b->departure_time, 'Departure Pending')));
            $retHtml     = nl2br(htmlspecialchars($this->formatFlightSegmentText($b->arrival_airline, $b->arrival_flight, $b->arrival_from, $b->arrival_to, $arrDate, $b->arrival_time, 'Return Pending')));
            $durHtml     = ($durationDays !== null) ? ('<strong>' . $durationDays . ' Days</strong><br>' . ($durationDays - 1) . ' Nights') : '—';
            $pkgTitle    = $b->package?->package_title ?? ($b->package?->name ?? '—');
            $maktabStr   = $b->camp ?: ($b->package?->camp_category ? 'Maktab ' . $b->package->camp_category : '—');
            $clientName  = $b->client?->name ?? ($b->company?->company_name ?? 'Direct Passenger');
            $chargesStr  = ($b->flight_charges ?? 0) > 0 ? ('PKR ' . number_format($b->flight_charges)) : 'Included';

            $loopRows = ($totalPax === 0) ? [null] : $persons->values();
            foreach ($loopRows as $oIdx => $p) {
                $topBorder = ($oIdx === 0) ? 'border-top: 2px solid #000;' : '';
                echo '<tr style="height: 48px;">';
                foreach ($colKeys as $ck) {
                    if ($oIdx > 0 && in_array($ck, $spannedKeys, true)) {
                        continue;
                    }
                    $rsAttr = ($oIdx === 0 && $rowspan > 1 && in_array($ck, $spannedKeys, true)) ? ' rowspan="' . $rowspan . '"' : '';

                    if ($p === null) {
                        $pName     = $clientName;
                        $pGiven    = $b->given_name ?? '—';
                        $pSurname  = $b->sur_name ?? '—';
                        $pFather   = '—';
                        $pHajjId   = '—';
                        $pHb       = '—';
                        $pGender   = '—';
                        $pPassport = $b->passport_number ?: '—';
                        $pDoi      = '—';
                        $pExp      = '—';
                        $genderCls = '';
                    } else {
                        $rawDoi    = $p->date_of_issue ?: ($p->passport_issue_date ?? null);
                        $tags      = [];
                        if (!empty($p->is_family_head)) {
                            $tags[] = '[Head]';
                        }
                        $tags[]    = (($p->ticket_status ?? 'on_ticket') === 'without_ticket') ? '[Without Ticket]' : '[On Ticket]';
                        $pName     = trim(($p->full_name ?: '—') . ' ' . implode(' ', $tags));
                        $pGiven    = $p->given_name ?? '—';
                        $pSurname  = $p->surname ?? '—';
                        $pFather   = $p->father_name ?? ($p->husband_or_father_name ?? '—');
                        $pHajjId   = !empty($p->hajj_id) ? $p->hajj_id : '—';
                        $pHb       = !empty($p->hb_number) ? $p->hb_number : '—';
                        $pGender   = !empty($p->gender) ? strtoupper($p->gender) : '—';
                        $genderCls = ($pGender === 'FEMALE') ? 'gender-female' : (($pGender === 'MALE') ? 'gender-male' : '');
                        $pPassport = $p->passport_number ?: '—';
                        $pDoi      = !empty($rawDoi) ? date('d/m/Y', strtotime($rawDoi)) : '—';
                        $pExp      = !empty($p->passport_expiry_date) ? date('d/m/Y', strtotime($p->passport_expiry_date)) : '—';
                    }

                    switch ($ck) {
                        case 'sr': echo '<td class="center" style="' . $topBorder . '">' . ($globalSr++) . '</td>'; break;
                        case 'picture':
                            $photoFile = ($p !== null && !empty($p->photo)) ? $this->getFastThumbnail($p->photo, $thumbDir, 90, 110) : null;
                            if ($photoFile && file_exists($photoFile) && ($imgRaw = @file_get_contents($photoFile))) {
                                $imgCounter++;
                                $rawExt  = strtolower(pathinfo($photoFile, PATHINFO_EXTENSION)) ?: 'jpg';
                                $ext     = in_array($rawExt, ['jfif', 'pjpeg', 'pjp'], true) ? 'jpg' : $rawExt;
                                $mime    = ($ext === 'png') ? 'image/png' : (($ext === 'gif') ? 'image/gif' : 'image/jpeg');
                                $imgItem = ['cid' => "photo_{$imgCounter}", 'filename' => "photo_{$imgCounter}.{$ext}", 'mime' => $mime, 'data' => base64_encode($imgRaw)];
                                $imagesToEmbed[] = $imgItem;
                                echo '<td class="center" style="' . $topBorder . '"><img src="http://report.local/' . $imgItem['filename'] . '" width="36" height="42" alt="Photo"></td>';
                            } else {
                                echo '<td class="center" style="' . $topBorder . '">—</td>';
                            }
                            break;
                        case 'hajj-id':      echo '<td class="center text-cell" style="' . $topBorder . '"><strong>' . htmlspecialchars($pHajjId) . '</strong></td>'; break;
                        case 'hb':           echo '<td class="center text-cell" style="' . $topBorder . '">' . htmlspecialchars($pHb) . '</td>'; break;
                        case 'pilgrim':      echo '<td style="' . $topBorder . '"><strong>' . htmlspecialchars($pName) . '</strong></td>'; break;
                        case 'given-name':   echo '<td style="' . $topBorder . '">' . htmlspecialchars($pGiven) . '</td>'; break;
                        case 'surname':      echo '<td style="' . $topBorder . '">' . htmlspecialchars($pSurname) . '</td>'; break;
                        case 'father-name':  echo '<td style="' . $topBorder . '">' . htmlspecialchars($pFather) . '</td>'; break;
                        case 'gender':       echo '<td class="center ' . $genderCls . '" style="' . $topBorder . '">' . htmlspecialchars($pGender) . '</td>'; break;
                        case 'passport':     echo '<td class="center text-cell" style="' . $topBorder . '"><strong>' . htmlspecialchars($pPassport) . '</strong></td>'; break;
                        case 'passport-doi': echo '<td class="center text-cell" style="' . $topBorder . '">' . htmlspecialchars($pDoi) . '</td>'; break;
                        case 'passport-exp': echo '<td class="center text-cell" style="' . $topBorder . '">' . htmlspecialchars($pExp) . '</td>'; break;
                        case 'voucher':      echo '<td' . $rsAttr . ' class="center text-cell" style="' . $topBorder . '">' . $voucherHtml . '</td>'; break;
                        case 'dep-flight':   echo '<td' . $rsAttr . ' style="' . $topBorder . '">' . $depHtml . '</td>'; break;
                        case 'dep-pnr':      echo '<td' . $rsAttr . ' class="center text-cell" style="' . $topBorder . '"><strong>' . htmlspecialchars($b->departure_pnr ?: '—') . '</strong></td>'; break;
                        case 'ret-flight':   echo '<td' . $rsAttr . ' style="' . $topBorder . '">' . $retHtml . '</td>'; break;
                        case 'ret-pnr':      echo '<td' . $rsAttr . ' class="center text-cell" style="' . $topBorder . '"><strong>' . htmlspecialchars($b->arrival_pnr ?: '—') . '</strong></td>'; break;
                        case 'duration':     echo '<td' . $rsAttr . ' class="center" style="' . $topBorder . '">' . $durHtml . '</td>'; break;
                        case 'package':      echo '<td' . $rsAttr . ' style="' . $topBorder . '">' . htmlspecialchars($pkgTitle) . '</td>'; break;
                        case 'maktab':       echo '<td' . $rsAttr . ' class="center" style="' . $topBorder . '"><strong>' . htmlspecialchars($maktabStr) . '</strong></td>'; break;
                        case 'client':       echo '<td' . $rsAttr . ' style="' . $topBorder . '">' . htmlspecialchars($clientName) . '</td>'; break;
                        case 'charges':      echo '<td' . $rsAttr . ' class="center" style="' . $topBorder . '"><strong>' . htmlspecialchars($chargesStr) . '</strong></td>'; break;
                        case 'status':       echo '<td' . $rsAttr . ' class="center" style="' . $topBorder . '">' . htmlspecialchars($statusText) . '</td>'; break;
                    }
                }
                echo '</tr>';
            }
        }
        echo '</table></body></html>';
        $htmlBody = ob_get_clean();

        $mhtml  = "MIME-Version: 1.0\r\n";
        $mhtml .= "Content-Type: multipart/related; boundary=\"{$boundary}\"; type=\"text/html\"\r\n\r\n";
        $mhtml .= "--{$boundary}\r\nContent-Type: text/html; charset=\"utf-8\"\r\nContent-Transfer-Encoding: 8bit\r\nContent-Location: http://report.local/index.html\r\n\r\n{$htmlBody}\r\n\r\n";
        foreach ($imagesToEmbed as $img) {
            $mhtml .= "--{$boundary}\r\nContent-Type: {$img['mime']}\r\nContent-Transfer-Encoding: base64\r\nContent-Location: http://report.local/{$img['filename']}\r\nContent-ID: <{$img['cid']}>\r\n\r\n" . chunk_split($img['data']) . "\r\n";
        }
        $mhtml .= "--{$boundary}--\r\n";

        $tempMhtmlPath = $tempDir . '/flight_manifest_' . uniqid() . '.xls';
        file_put_contents($tempMhtmlPath, $mhtml);

        return response()->download($tempMhtmlPath, $fileName, [
            'Content-Type' => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Access-Control-Expose-Headers' => 'Content-Disposition, Content-Type',
            'Cache-Control' => 'max-age=0, must-revalidate',
        ])->deleteFileAfterSend(true);
    }

    private function getFilteredFlightData(Request $request): array
    {
        $search       = $request->get('search');
        $airline      = $request->get('airline', 'all');
        $flightType   = $request->get('flight_type', 'all');
        $fromDate     = $request->get('from_date');
        $toDate       = $request->get('to_date');
        $packageId    = $request->get('package_id');
        $ticketStatus = $request->get('ticket_status', 'all');

        $query = Booking::with(['client', 'company', 'package'])
            ->whereNull('deleted_at')
            ->whereNotIn('status', ['cancelled', 'rejected']);

        if (isCompanyUser()) {
            $query->where('company_id', getAuthCompanyId());
        }

        if (!empty($ticketStatus) && $ticketStatus !== 'all') {
            if ($ticketStatus === 'without_ticket') {
                $query->whereHas('persons', function ($pq) {
                    $pq->where('ticket_status', 'without_ticket');
                });
                $query->with(['persons' => function ($pq) {
                    $pq->where('ticket_status', 'without_ticket')->orderBy('id', 'asc');
                }]);
            } elseif ($ticketStatus === 'on_ticket') {
                $query->whereHas('persons', function ($pq) {
                    $pq->where(function ($q) {
                        $q->where('ticket_status', 'on_ticket')
                          ->orWhereNull('ticket_status')
                          ->orWhere('ticket_status', '');
                    });
                });
                $query->with(['persons' => function ($pq) {
                    $pq->where(function ($q) {
                        $q->where('ticket_status', 'on_ticket')
                          ->orWhereNull('ticket_status')
                          ->orWhere('ticket_status', '');
                    })->orderBy('id', 'asc');
                }]);
            }
        } else {
            $query->with(['persons' => function ($pq) {
                $pq->orderBy('id', 'asc');
            }]);
        }

        $today = Carbon::today()->format('Y-m-d');

        // Search Filter
        if (!empty($search)) {
            $term = '%' . trim($search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('voucher_number', 'LIKE', $term)
                  ->orWhere('departure_flight', 'LIKE', $term)
                  ->orWhere('arrival_flight', 'LIKE', $term)
                  ->orWhere('departure_airline', 'LIKE', $term)
                  ->orWhere('arrival_airline', 'LIKE', $term)
                  ->orWhere('departure_pnr', 'LIKE', $term)
                  ->orWhere('arrival_pnr', 'LIKE', $term)
                  ->orWhere('given_name', 'LIKE', $term)
                  ->orWhere('sur_name', 'LIKE', $term)
                  ->orWhere('passport_number', 'LIKE', $term)
                  ->orWhereHas('client', function ($cq) use ($term) {
                      $cq->where('name', 'LIKE', $term)->orWhere('phone', 'LIKE', $term);
                  })
                  ->orWhereHas('company', function ($comQ) use ($term) {
                      $comQ->where('company_name', 'LIKE', $term);
                  })
                  ->orWhereHas('persons', function ($pq) use ($term) {
                      $pq->where('full_name', 'LIKE', $term)
                         ->orWhere('surname', 'LIKE', $term)
                         ->orWhere('given_name', 'LIKE', $term)
                         ->orWhere('father_name', 'LIKE', $term)
                         ->orWhere('passport_number', 'LIKE', $term)
                         ->orWhere('hajj_id', 'LIKE', $term)
                         ->orWhere('hb_number', 'LIKE', $term);
                  });
            });
        }

        // Airline Filter
        if (!empty($airline) && $airline !== 'all') {
            $query->where(function ($q) use ($airline) {
                $q->where('departure_airline', 'LIKE', '%' . $airline . '%')
                  ->orWhere('arrival_airline', 'LIKE', '%' . $airline . '%');
            });
        }

        // Flight Type / Direction Filter
        if ($flightType === 'with_flight') {
            $query->where(function ($q) {
                $q->whereNotNull('departure_flight')->where('departure_flight', '!=', '')
                  ->orWhereNotNull('departure_pnr')->where('departure_pnr', '!=', '')
                  ->orWhereNotNull('arrival_flight')->where('arrival_flight', '!=', '');
            });
        } elseif ($flightType === 'pending') {
            $query->where(function ($q) {
                $q->whereNull('departure_flight')->orWhere('departure_flight', '')
                  ->orWhereNull('departure_pnr')->orWhere('departure_pnr', '');
            });
        } elseif ($flightType === 'upcoming_departure') {
            $query->whereDate('departure_date', '>=', $today);
        } elseif ($flightType === 'upcoming_arrival') {
            $query->whereDate('arrival_date', '>=', $today);
        }

        // Date Range (filters departure or arrival dates)
        if (!empty($fromDate)) {
            $query->where(function ($q) use ($fromDate) {
                $q->whereDate('departure_date', '>=', $fromDate)
                  ->orWhereDate('arrival_date', '>=', $fromDate);
            });
        }
        if (!empty($toDate)) {
            $query->where(function ($q) use ($toDate) {
                $q->whereDate('departure_date', '<=', $toDate)
                  ->orWhereDate('arrival_date', '<=', $toDate);
            });
        }

        // Package Filter (Multi-Select or Single)
        $rawPackageFilter = $request->get('package_id');
        if (is_array($rawPackageFilter)) {
            $packageFilter = array_values(array_filter(array_map('trim', $rawPackageFilter)));
        } elseif (!empty($rawPackageFilter) && $rawPackageFilter !== 'all') {
            $packageFilter = [trim($rawPackageFilter)];
        } else {
            $packageFilter = [];
        }

        if (!empty($packageFilter)) {
            $query->whereIn('package_id', $packageFilter);
        }

        // Order by departure date or booking ID
        $bookings = $query->orderByRaw('COALESCE(departure_date, "9999-12-31") ASC')
                          ->orderBy('id', 'desc')
                          ->get();

        // KPI Calculations
        $totalBookings       = $bookings->count();
        $totalPassengers     = $bookings->sum(function ($b) use ($ticketStatus) {
            if (!empty($ticketStatus) && $ticketStatus !== 'all') {
                return $b->persons->count();
            }
            return $b->no_of_pax ?: ($b->persons->count() ?: 1);
        });
        $departuresScheduled = $bookings->filter(fn($b) => !empty($b->departure_date))->count();
        $returnsScheduled    = $bookings->filter(fn($b) => !empty($b->arrival_date))->count();
        $pnrsIssued          = $bookings->filter(fn($b) => !empty($b->departure_pnr) || !empty($b->arrival_pnr))->count();
        $totalFlightCharges  = $bookings->sum('flight_charges');

        // Dropdown Data
        $packages = Package::latest()->get();
        $registeredAirlines = Airline::orderBy('name')->pluck('name')->toArray();
        $bookingAirlines = Booking::whereNotNull('departure_airline')->where('departure_airline', '!=', '')->pluck('departure_airline')
            ->merge(Booking::whereNotNull('arrival_airline')->where('arrival_airline', '!=', '')->pluck('arrival_airline'))
            ->unique()->toArray();
        $allAirlines = array_values(array_unique(array_filter(array_merge($registeredAirlines, $bookingAirlines))));

        return compact(
            'bookings',
            'totalBookings',
            'totalPassengers',
            'departuresScheduled',
            'returnsScheduled',
            'pnrsIssued',
            'totalFlightCharges',
            'packages',
            'allAirlines',
            'search',
            'airline',
            'flightType',
            'ticketStatus',
            'fromDate',
            'toDate',
            'packageId',
            'packageFilter'
        );
    }
}
