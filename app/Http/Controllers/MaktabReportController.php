<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingHotel;
use App\Models\BookingPerson;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class MaktabReportController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('maktab_report_view');
        }
        $data = $this->getFilteredMaktabStays($request);

        return view('reports.maktab', $data);
    }

    public function exportPdf(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('maktab_report_export');
        }
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $data = $this->getFilteredMaktabStays($request);
        $visibleCols = $this->parseVisibleColumns($request);
        $data['visibleColumns'] = $visibleCols;

        $showPictures = ($visibleCols === null || in_array('picture', $visibleCols));
        if ($showPictures) {
            $thumbDir = $this->ensureThumbnailDir();
            foreach ($data['hotelStays'] as $stay) {
                $booking = $stay->booking;
                if (!$booking) {
                    continue;
                }
                foreach ($booking->persons as $person) {
                    if (!empty($person->photo)) {
                        $person->thumb_photo = $this->getFastThumbnail($person->photo, $thumbDir, 80, 95);
                    }
                }
            }
        }

        $pdf = Pdf::loadView('reports.maktab_pdf', $data);
        $pdf->setPaper('A4', 'landscape');
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', false);
        $pdf->setOption('isFontSubsettingEnabled', true);
        $pdf->setOption('defaultFont', 'Helvetica');
        $pdf->setOption('dpi', 96);

        $fileName = $this->buildExportFileName($data, 'pdf');

        return $pdf->download($fileName);
    }

    public function exportExcel(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('maktab_report_export');
        }
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $data           = $this->getFilteredMaktabStays($request);
        $hotelStays     = $data['hotelStays'];
        $locationFilter = $data['locationFilter'];
        $isAllLocations = empty($locationFilter) || strtolower($locationFilter) === 'all';
        $visibleCols    = $this->parseVisibleColumns($request);

        $defaultCols = ['sr', 'picture', 'hajj-id', 'pilgrim', 'gender', 'passport', 'hotel', 'room', 'maktab', 'package', 'voucher', 'status'];
        $showCol = function (string $key) use ($visibleCols, $defaultCols): bool {
            if ($visibleCols === null) {
                return in_array($key, $defaultCols);
            }
            return in_array($key, $visibleCols);
        };

        $allCols = [
            'sr'           => ['label' => '#',                 'width' => 6,  'html_width' => '40px',  'align' => 'center'],
            'picture'      => ['label' => 'PICTURE',           'width' => 10, 'html_width' => '65px',  'align' => 'center'],
            'hajj-id'      => ['label' => 'HAJJ ID',           'width' => 14, 'html_width' => '90px',  'align' => 'center'],
            'hb'           => ['label' => 'HB #',              'width' => 12, 'html_width' => '80px',  'align' => 'center'],
            'pilgrim'      => ['label' => 'PILGRIM FULL NAME', 'width' => 28, 'html_width' => '195px', 'align' => 'left'],
            'given-name'   => ['label' => 'GIVEN NAME',        'width' => 18, 'html_width' => '125px', 'align' => 'left'],
            'surname'      => ['label' => 'SURNAME',           'width' => 18, 'html_width' => '125px', 'align' => 'left'],
            'gender'       => ['label' => 'GENDER',            'width' => 11, 'html_width' => '75px',  'align' => 'center'],
            'passport'     => ['label' => 'PASSPORT NO',       'width' => 16, 'html_width' => '110px', 'align' => 'center'],
            'passport-doi' => ['label' => 'DATE OF ISSUE',     'width' => 14, 'html_width' => '95px',  'align' => 'center'],
            'passport-exp' => ['label' => 'EXPIRY DATE',       'width' => 14, 'html_width' => '95px',  'align' => 'center'],
            'hotel'        => ['label' => 'HOTEL & LOCATION',  'width' => 30, 'html_width' => '200px', 'align' => 'left'],
            'room'         => ['label' => 'ROOM DETAILS',      'width' => 22, 'html_width' => '145px', 'align' => 'center'],
            'maktab'       => ['label' => 'MAKTAB / CAMP',     'width' => 20, 'html_width' => '135px', 'align' => 'center'],
            'package'      => ['label' => 'PACKAGE',           'width' => 22, 'html_width' => '155px', 'align' => 'left'],
            'voucher'      => ['label' => 'VOUCHER #',         'width' => 15, 'html_width' => '100px', 'align' => 'center'],
            'client'       => ['label' => 'CLIENT / GROUP',    'width' => 22, 'html_width' => '150px', 'align' => 'left'],
            'status'       => ['label' => 'STATUS',            'width' => 13, 'html_width' => '90px',  'align' => 'center'],
        ];

        $activeCols = [];
        foreach ($allCols as $colKey => $colDef) {
            if ($showCol($colKey)) {
                $activeCols[$colKey] = $colDef;
            }
        }
        if (empty($activeCols)) {
            foreach ($defaultCols as $dk) {
                $activeCols[$dk] = $allCols[$dk];
            }
        }

        $filterSummary = 'Generated: ' . date('d M Y, h:i A');
        if (!empty($data['maktabFilter']) && strtolower($data['maktabFilter']) !== 'all') {
            $filterSummary .= ' | Maktab: ' . strtoupper(str_replace('_', ' ', $data['maktabFilter']));
        } else {
            $filterSummary .= ' | Maktab: ALL';
        }
        if (!empty($locationFilter) && strtolower($locationFilter) !== 'all') {
            $filterSummary .= ' | Location: ' . strtoupper($locationFilter);
        } else {
            $filterSummary .= ' | Location: ALL';
        }
        if (!empty($data['genderFilter']) && strtolower($data['genderFilter']) !== 'all') {
            $filterSummary .= ' | Gender: ' . strtoupper($data['genderFilter']);
        } else {
            $filterSummary .= ' | Gender: ALL';
        }

        $kpis = [
            ['label' => $isAllLocations ? 'Total Bookings' : 'Total Stays', 'val' => number_format($data['totalStays'])],
            ['label' => 'Total Rooms',          'val' => number_format($data['totalRooms'])],
            ['label' => 'Total Pilgrims (Pax)', 'val' => number_format($data['totalPilgrims'])],
            ['label' => 'Male Pilgrims',        'val' => number_format($data['totalMalePilgrims'])],
            ['label' => 'Female Pilgrims',      'val' => number_format($data['totalFemalePilgrims'])],
            ['label' => 'Active In-House',      'val' => number_format($data['activeInHouse'])],
        ];

        $storageDir = storage_path('app');
        if (!is_dir($storageDir)) {
            @mkdir($storageDir, 0777, true);
        }
        $tempDir  = (is_dir($storageDir) && is_writable($storageDir)) ? $storageDir : sys_get_temp_dir();
        $thumbDir = $this->ensureThumbnailDir($tempDir);

        // Build flattened stay rows matching PDF/Web view
        $stayGroups = $this->prepareExportStayGroups($hotelStays, $isAllLocations);

        // =========================================================================
        // ENGINE 1: Native OpenXML (.xlsx with embedded photo drawings + merged cells)
        // =========================================================================
        if (class_exists(\ZipArchive::class)) {
            $xlsxResponse = $this->buildNativeXlsxResponse($stayGroups, $activeCols, $filterSummary, $kpis, $data, $tempDir, $thumbDir);
            if ($xlsxResponse !== null) {
                return $xlsxResponse;
            }
        }

        // =========================================================================
        // ENGINE 2: Resilient MHTML Multipart Excel (.xls) matching PDF layout
        // =========================================================================
        return $this->streamMhtmlExcelResponse($stayGroups, $activeCols, $filterSummary, $kpis, $data, $thumbDir);
    }

    private function prepareExportStayGroups($hotelStays, bool $isAllLocations): array
    {
        $groups = [];
        foreach ($hotelStays as $stay) {
            $booking  = $stay->booking;
            $persons  = $booking ? $booking->persons : collect([]);
            $allStays = $stay->all_stays ?? collect([$stay]);

            if ($isAllLocations) {
                $hotelLines = [];
                $roomLines  = [];
                foreach ($allStays as $st) {
                    $hotelLines[] = strtoupper($st->location ?: 'LOC') . ': ' . strtoupper($st->hotel_name ?: 'Hotel');
                    $roomLines[]  = strtoupper($st->location ?: 'LOC') . ': ' . ucfirst($st->room_type ?: 'Standard') . ' (' . ($st->no_of_rooms ?: 1) . ' R)';
                }
                $hotelText = implode("\n", $hotelLines);
                $roomText  = implode("\n", $roomLines);
            } else {
                $hotelText = strtoupper($stay->hotel_name ?: 'Hotel Not Specified') . "\nLocation: " . strtoupper($stay->location ?: 'Location');
                $roomText  = ucfirst($stay->room_type ?: 'Standard') . "\n" . ($stay->no_of_rooms ?: 1) . ' Room(s)';
            }

            $campName  = $booking ? ($booking->camp ?: ($booking->package?->camp_category ? 'Maktab ' . $booking->package->camp_category : 'Standard Camp')) : '—';
            $pkgTitle  = $booking && $booking->package ? ($booking->package->package_title ?: ($booking->package->name ?: 'Package')) : ($booking ? strtoupper($booking->package_type ?? 'Hajj / Umrah') : '—');
            $voucherNo = $booking ? ($booking->voucher_number ?: ('UB' . str_pad($booking->id, 6, '0', STR_PAD_LEFT))) : '—';
            $clientName = $booking ? ($booking->booking_for === 'company' ? ($booking->company->company_name ?? 'N/A') : ($booking->client->name ?? 'Direct')) : 'Direct';

            $checkIn    = $stay->check_in ? Carbon::parse($stay->check_in) : null;
            $checkOut   = $stay->check_out ? Carbon::parse($stay->check_out) : null;
            $statusText = 'Scheduled';
            if ($checkIn) {
                if ($checkIn->isToday()) {
                    $statusText = 'Checking In';
                } elseif ($checkIn->isTomorrow()) {
                    $statusText = 'Tomorrow';
                } elseif ($checkOut && $checkOut->isPast()) {
                    $statusText = 'Checked Out';
                } elseif ($checkIn->isPast() && ($checkOut ? ($checkOut->isFuture() || $checkOut->isToday()) : true)) {
                    $statusText = 'In-House';
                } elseif ($checkIn->isFuture()) {
                    $statusText = 'Upcoming';
                }
            }

            $groups[] = [
                'booking'    => $booking,
                'persons'    => $persons,
                'hotelText'  => $hotelText,
                'roomText'   => $roomText,
                'campName'   => $campName,
                'pkgTitle'   => $pkgTitle,
                'voucherNo'  => $voucherNo,
                'clientName' => $clientName,
                'statusText' => $statusText,
            ];
        }

        return $groups;
    }

    private function buildNativeXlsxResponse(array $stayGroups, array $activeCols, string $filterSummary, array $kpis, array $data, string $tempDir, string $thumbDir)
    {
        try {
            $colKeys  = array_keys($activeCols);
            $colCount = count($activeCols);
            $lastCol  = $this->colLetter($colCount);

            $tempZipPath = $tempDir . '/maktab_' . uniqid() . '.xlsx';
            @unlink($tempZipPath);

            $zip = new \ZipArchive();
            if ($zip->open($tempZipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                return null;
            }

            $xmlEscape = fn($v) => htmlspecialchars((string) $v, ENT_XML1, 'UTF-8');

            $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Default Extension="jpg" ContentType="image/jpeg"/>
  <Default Extension="jpeg" ContentType="image/jpeg"/>
  <Default Extension="jfif" ContentType="image/jpeg"/>
  <Default Extension="pjpeg" ContentType="image/jpeg"/>
  <Default Extension="png" ContentType="image/png"/>
  <Default Extension="webp" ContentType="image/webp"/>
  <Default Extension="gif" ContentType="image/gif"/>
  <Default Extension="bmp" ContentType="image/bmp"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
  <Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>
</Types>');

            $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>');

            $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>');

            $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Maktab Manifest" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>');

            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>
</Relationships>');

            $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="10">
    <font><name val="Arial"/><sz val="10"/></font>
    <font><name val="Arial"/><sz val="13"/><b/><color rgb="FFF3DC9B"/></font>
    <font><name val="Arial"/><sz val="9.5"/><i/><color rgb="FF475569"/></font>
    <font><name val="Arial"/><sz val="8.5"/><b/><color rgb="FF64748B"/></font>
    <font><name val="Arial"/><sz val="11"/><b/><color rgb="FF0F172A"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FFFFFFFF"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF1E3A8A"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF9D174D"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF854D0E"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF065F46"/></font>
  </fonts>
  <fills count="9">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF071527"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFEF9C3"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFD1FAE5"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FF94A3B8"/></left>
      <right style="thin"><color rgb="FF94A3B8"/></right>
      <top style="thin"><color rgb="FF94A3B8"/></top>
      <bottom style="thin"><color rgb="FF94A3B8"/></bottom>
    </border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="22">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="4" fillId="6" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="5" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="5" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="4" fillId="6" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="4" fillId="6" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="6" fillId="6" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="7" fillId="6" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- Zebra (fillId=3) -->
    <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="6" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="7" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- Maktab Badges (20=Maktab A yellow, 21=Maktab C green) -->
    <xf numFmtId="0" fontId="8" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="9" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
  </cellXfs>
</styleSheet>');

            $mergeCells     = [];
            $drawingsXmlArr = [];
            $drawingRelsArr = [];
            $mediaCount     = 0;

            $rowsXml = '';
            $rowsXml .= '<row r="1" ht="34" customHeight="1"><c r="A1" s="1" t="inlineStr"><is><t>' . $xmlEscape('PIRWANI HAJJ GROUP (PVT) LTD. - OFFICIAL MAKTAB REPORT & MANIFEST') . '</t></is></c></row>';
            $mergeCells[] = "A1:{$lastCol}1";

            $rowsXml .= '<row r="2" ht="20" customHeight="1"><c r="A2" s="2" t="inlineStr"><is><t>' . $xmlEscape($filterSummary) . '</t></is></c></row>';
            $mergeCells[] = "A2:{$lastCol}2";

            $rowsXml .= '<row r="3" ht="8" customHeight="1"/>';

            // KPI Summary Cards (Rows 4-5)
            $kpiCount = count($kpis);
            $step = $colCount / $kpiCount;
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
            }
            $rowsXml .= '<row r="4" ht="18" customHeight="1">' . $row4Cells . '</row>';
            $rowsXml .= '<row r="5" ht="22" customHeight="1">' . $row5Cells . '</row>';
            $rowsXml .= '<row r="6" ht="10" customHeight="1"/>';

            // Row 7: Table Headers
            $thCells = '';
            foreach ($colKeys as $ci => $ck) {
                $cLetter = $this->colLetter($ci + 1);
                $sId     = ($activeCols[$ck]['align'] === 'left') ? 7 : 6;
                $thCells .= '<c r="' . $cLetter . '7" s="' . $sId . '" t="inlineStr"><is><t>' . $xmlEscape($activeCols[$ck]['label']) . '</t></is></c>';
            }
            $rowsXml .= '<row r="7" ht="28" customHeight="1">' . $thCells . '</row>';

            $curRow    = 8;
            $sr        = 1;
            $picColIdx = array_search('picture', $colKeys);
            $spannedKeys = ['hotel', 'room', 'maktab', 'package', 'voucher', 'client', 'status'];

            foreach ($stayGroups as $gIdx => $grp) {
                $booking    = $grp['booking'];
                $persons    = $grp['persons'];
                $totalPax   = $persons->count();
                $isZebra    = ($gIdx % 2 === 1);
                $zOffset    = $isZebra ? 6 : 0;
                $isMaktabA  = str_contains(strtolower($grp['campName']), 'a') || str_contains(strtolower($grp['campName']), 'zone 1') || str_contains(strtolower($grp['campName']), 'zone 2');

                if ($totalPax === 0) {
                    $cells = '';
                    foreach ($colKeys as $ci => $ck) {
                        $cLetter = $this->colLetter($ci + 1);
                        $cells .= $this->renderXlsxCell($cLetter, $curRow, $ck, null, $grp, $sr, $zOffset, $isMaktabA, $xmlEscape);
                    }
                    $sr++;
                    $rowsXml .= '<row r="' . $curRow . '" ht="36" customHeight="1">' . $cells . '</row>';
                    $curRow++;
                    continue;
                }

                $startRow = $curRow;
                $endRow   = $curRow + $totalPax - 1;

                if ($totalPax > 1) {
                    foreach ($colKeys as $ci => $ck) {
                        if (in_array($ck, $spannedKeys, true)) {
                            $cLetter = $this->colLetter($ci + 1);
                            $mergeCells[] = "{$cLetter}{$startRow}:{$cLetter}{$endRow}";
                        }
                    }
                }

                foreach ($persons as $occIdx => $person) {
                    if ($picColIdx !== false && !empty($person->photo)) {
                        $photoPath = $this->getFastThumbnail($person->photo, $thumbDir, 100, 120) ?: $this->resolvePhotoPath($person->photo);
                        if ($photoPath && file_exists($photoPath)) {
                            $mediaCount++;
                            $rawExt    = strtolower(pathinfo($photoPath, PATHINFO_EXTENSION)) ?: 'jpg';
                            $ext       = in_array($rawExt, ['jfif', 'pjpeg', 'pjp']) ? 'jpg' : $rawExt;
                            $mediaName = "image{$mediaCount}.{$ext}";
                            $zip->addFile($photoPath, "xl/media/{$mediaName}");
                            $drawingRelsArr[] = '<Relationship Id="rId' . $mediaCount . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/' . $mediaName . '"/>';

                            $r0 = $curRow - 1;
                            $c0 = $picColIdx;
                            $drawingsXmlArr[] = '  <xdr:oneCellAnchor>
    <xdr:from>
      <xdr:col>' . $c0 . '</xdr:col>
      <xdr:colOff>76200</xdr:colOff>
      <xdr:row>' . $r0 . '</xdr:row>
      <xdr:rowOff>38100</xdr:rowOff>
    </xdr:from>
    <xdr:ext cx="342900" cy="400050"/>
    <xdr:pic>
      <xdr:nvPicPr>
        <xdr:cNvPr id="' . ($mediaCount + 1) . '" name="Photo ' . $mediaCount . '"/>
        <xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr>
      </xdr:nvPicPr>
      <xdr:blipFill>
        <a:blip r:embed="rId' . $mediaCount . '"/>
        <a:stretch><a:fillRect/></a:stretch>
      </xdr:blipFill>
      <xdr:spPr>
        <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
      </xdr:spPr>
    </xdr:pic>
    <xdr:clientData/>
  </xdr:oneCellAnchor>';
                        }
                    }

                    $cells = '';
                    foreach ($colKeys as $ci => $ck) {
                        $cLetter = $this->colLetter($ci + 1);
                        if ($occIdx > 0 && in_array($ck, $spannedKeys, true)) {
                            $styleId = ($ck === 'maktab') ? ($isMaktabA ? 20 : 21) : (($activeCols[$ck]['align'] === 'left') ? (9 + $zOffset) : (8 + $zOffset));
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="' . $styleId . '"/>';
                        } else {
                            $cells .= $this->renderXlsxCell($cLetter, $curRow, $ck, $person, $grp, $sr, $zOffset, $isMaktabA, $xmlEscape);
                        }
                    }
                    $sr++;
                    $rowsXml .= '<row r="' . $curRow . '" ht="44" customHeight="1">' . $cells . '</row>';
                    $curRow++;
                }
            }

            if ($mediaCount > 0) {
                $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
' . implode("\n", $drawingRelsArr) . '
</Relationships>');
                $zip->addFromString('xl/drawings/drawing1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
' . implode("\n", $drawingsXmlArr) . '
</xdr:wsDr>');
            }

            $colsXml = '<cols>';
            foreach ($colKeys as $ci => $ck) {
                $cIdx = $ci + 1;
                $colsXml .= '<col min="' . $cIdx . '" max="' . $cIdx . '" width="' . $activeCols[$ck]['width'] . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';

            $mergeCellsXml = '';
            if (!empty($mergeCells)) {
                $mergeCellsXml = '<mergeCells count="' . count($mergeCells) . '">';
                foreach ($mergeCells as $mc) {
                    $mergeCellsXml .= '<mergeCell ref="' . $mc . '"/>';
                }
                $mergeCellsXml .= '</mergeCells>';
            }

            $drawingTag = ($mediaCount > 0) ? '<drawing r:id="rId1"/>' : '';
            $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheetViews>
    <sheetView tabSelected="1" workbookViewId="0">
      <pane ySplit="7" topLeftCell="A8" activePane="bottomLeft" state="frozen"/>
    </sheetView>
  </sheetViews>
  ' . $colsXml . '
  <sheetData>
    ' . $rowsXml . '
  </sheetData>
  ' . $mergeCellsXml . '
  ' . $drawingTag . '
</worksheet>';
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
            $zip->close();

            if (file_exists($tempZipPath) && filesize($tempZipPath) > 500) {
                $fileName = $this->buildExportFileName($data, 'xlsx');
                return response()->download($tempZipPath, $fileName, [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                    'Access-Control-Expose-Headers' => 'Content-Disposition, Content-Type',
                    'Cache-Control' => 'max-age=0, must-revalidate',
                ])->deleteFileAfterSend(true);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('MaktabReportController ZipArchive failed, falling back to MHTML Excel: ' . $e->getMessage());
        }

        return null;
    }

    private function renderXlsxCell(string $cLetter, int $row, string $colKey, $person, array $grp, int $sr, int $zOffset, bool $isMaktabA, callable $xmlEscape): string
    {
        $booking = $grp['booking'];
        $pGender = $person ? strtoupper($person->gender ?: 'MALE') : '—';
        $isFemale = ($pGender === 'FEMALE');

        switch ($colKey) {
            case 'sr':
                return '<c r="' . $cLetter . $row . '" s="' . (10 + $zOffset) . '" t="inlineStr"><is><t>' . $sr . '</t></is></c>';
            case 'picture':
                return '<c r="' . $cLetter . $row . '" s="' . (8 + $zOffset) . '"/>';
            case 'hajj-id':
                return '<c r="' . $cLetter . $row . '" s="' . (10 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($person?->hajj_id ?: '—') . '</t></is></c>';
            case 'hb':
                $hb = $person ? BookingPerson::formatHbNumber($person->hb_number) : '';
                return '<c r="' . $cLetter . $row . '" s="' . (10 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($hb ?: '—') . '</t></is></c>';
            case 'pilgrim':
                $name = $person ? ($person->full_name ?: trim(($person->given_name ?? '') . ' ' . ($person->surname ?? ''))) : ($booking?->client?->name ?? 'Direct Pilgrim');
                return '<c r="' . $cLetter . $row . '" s="' . (11 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape(strtoupper($name)) . '</t></is></c>';
            case 'given-name':
                return '<c r="' . $cLetter . $row . '" s="' . (9 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape(strtoupper($person?->given_name ?: '—')) . '</t></is></c>';
            case 'surname':
                return '<c r="' . $cLetter . $row . '" s="' . (9 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape(strtoupper($person?->surname ?: '—')) . '</t></is></c>';
            case 'gender':
                if (!$person) {
                    return '<c r="' . $cLetter . $row . '" s="' . (8 + $zOffset) . '" t="inlineStr"><is><t>—</t></is></c>';
                }
                $gStyle = $isFemale ? (13 + $zOffset) : (12 + $zOffset);
                return '<c r="' . $cLetter . $row . '" s="' . $gStyle . '" t="inlineStr"><is><t>' . $xmlEscape($pGender) . '</t></is></c>';
            case 'passport':
                $pass = $person ? ($person->passport_number ?: '—') : ($booking?->passport_number ?: '—');
                return '<c r="' . $cLetter . $row . '" s="' . (10 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($pass) . '</t></is></c>';
            case 'passport-doi':
                $doi = $this->formatDateVal($person ? ($person->date_of_issue ?: $person->passport_issue_date) : null);
                return '<c r="' . $cLetter . $row . '" s="' . (8 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($doi) . '</t></is></c>';
            case 'passport-exp':
                $exp = $this->formatDateVal($person?->passport_expiry_date);
                return '<c r="' . $cLetter . $row . '" s="' . (8 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($exp) . '</t></is></c>';
            case 'hotel':
                return '<c r="' . $cLetter . $row . '" s="' . (11 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($grp['hotelText']) . '</t></is></c>';
            case 'room':
                return '<c r="' . $cLetter . $row . '" s="' . (8 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($grp['roomText']) . '</t></is></c>';
            case 'maktab':
                return '<c r="' . $cLetter . $row . '" s="' . ($isMaktabA ? 20 : 21) . '" t="inlineStr"><is><t>' . $xmlEscape($grp['campName']) . '</t></is></c>';
            case 'package':
                return '<c r="' . $cLetter . $row . '" s="' . (9 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($grp['pkgTitle']) . '</t></is></c>';
            case 'voucher':
                return '<c r="' . $cLetter . $row . '" s="' . (10 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($grp['voucherNo']) . '</t></is></c>';
            case 'client':
                return '<c r="' . $cLetter . $row . '" s="' . (9 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($grp['clientName']) . '</t></is></c>';
            case 'status':
                return '<c r="' . $cLetter . $row . '" s="' . (10 + $zOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($grp['statusText']) . '</t></is></c>';
        }
        return '<c r="' . $cLetter . $row . '" s="' . (8 + $zOffset) . '"/>';
    }

    private function streamMhtmlExcelResponse(array $stayGroups, array $activeCols, string $filterSummary, array $kpis, array $data, string $thumbDir)
    {
        $totalColsCount = count($activeCols);
        $fileName       = $this->buildExportFileName($data, 'xls');
        $boundary       = '----=_Part_Maktab_' . md5((string) microtime(true));

        return response()->streamDownload(function () use ($stayGroups, $activeCols, $totalColsCount, $filterSummary, $kpis, $thumbDir, $boundary) {
            $imagesToEmbed = [];
            $imgCounter    = 0;

            ob_start();
            echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
            echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
            echo '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Maktab Manifest</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
            echo '<style>
                br { mso-data-placement: same-cell; }
                body { font-family: Arial, Calibri, sans-serif; font-size: 11px; margin: 0; padding: 0; }
                table { border-collapse: collapse; table-layout: fixed; width: 100%; }
                th { background-color: #1E293B; color: #FFFFFF; font-weight: bold; border: 1px solid #000000; text-align: center; vertical-align: middle; height: 28px; font-size: 11px; padding: 4px; }
                td { border: 1px solid #94A3B8; vertical-align: middle; padding: 5px; font-size: 11px; }
                .center { text-align: center; }
                .fw-bold { font-weight: bold; }
                .text-cell { mso-number-format: "\@"; }
                .title-header { background-color: #071527; color: #F3DC9B; font-size: 14px; font-weight: bold; text-align: center; height: 38px; border: 1px solid #000000; }
                .subtitle-header { background-color: #F8FAFC; color: #475569; font-size: 10px; font-style: italic; text-align: center; height: 22px; border: 1px solid #CBD5E1; }
                .kpi-th { background-color: #F1F5F9; color: #64748B; font-size: 10px; font-weight: bold; border: 1px solid #CBD5E1; text-align: center; height: 22px; }
                .kpi-td { background-color: #FFFFFF; color: #0F172A; font-size: 12px; font-weight: bold; border: 1px solid #CBD5E1; text-align: center; height: 26px; }
                .row-zebra { background-color: #F8FAFC; }
                .gender-male { color: #1E3A8A; font-weight: bold; }
                .gender-female { color: #9D174D; font-weight: bold; }
                .maktab-a { background-color: #FEF9C3; color: #854D0E; font-weight: bold; }
                .maktab-c { background-color: #D1FAE5; color: #065F46; font-weight: bold; }
            </style></head><body><table><colgroup>';

            foreach ($activeCols as $cdef) {
                echo '<col style="width: ' . ($cdef['html_width'] ?? '100px') . ';">';
            }
            echo '</colgroup>';

            echo '<tr><td colspan="' . $totalColsCount . '" class="title-header">PIRWANI HAJJ GROUP (PVT) LTD. - OFFICIAL MAKTAB REPORT &amp; MANIFEST</td></tr>';
            echo '<tr><td colspan="' . $totalColsCount . '" class="subtitle-header">' . htmlspecialchars($filterSummary) . '</td></tr>';
            echo '<tr><td colspan="' . $totalColsCount . '" style="height: 8px; border: none; background: #FFFFFF;"></td></tr>';

            $kpiColsSpan = max(1, (int) floor($totalColsCount / 6));
            $remSpan     = max(1, $totalColsCount - ($kpiColsSpan * 5));
            echo '<tr>';
            for ($k = 0; $k < 6; $k++) {
                $span = ($k === 5) ? $remSpan : $kpiColsSpan;
                echo '<th colspan="' . $span . '" class="kpi-th">' . htmlspecialchars($kpis[$k]['label']) . '</th>';
            }
            echo '</tr><tr>';
            for ($k = 0; $k < 6; $k++) {
                $span = ($k === 5) ? $remSpan : $kpiColsSpan;
                echo '<td colspan="' . $span . '" class="kpi-td">' . htmlspecialchars($kpis[$k]['val']) . '</td>';
            }
            echo '</tr><tr><td colspan="' . $totalColsCount . '" style="height: 10px; border: none; background: #FFFFFF;"></td></tr>';

            echo '<tr>';
            foreach ($activeCols as $cdef) {
                $alignStyle = ($cdef['align'] === 'left') ? 'text-align: left; padding-left: 6px;' : 'text-align: center;';
                echo '<th style="' . $alignStyle . '">' . htmlspecialchars($cdef['label']) . '</th>';
            }
            echo '</tr>';

            $sr          = 1;
            $spannedKeys = ['hotel', 'room', 'maktab', 'package', 'voucher', 'client', 'status'];

            foreach ($stayGroups as $gIdx => $grp) {
                $persons   = $grp['persons'];
                $totalPax  = $persons->count();
                $rowspan   = max(1, $totalPax);
                $zebraCls  = ($gIdx % 2 === 1) ? ' class="row-zebra"' : '';
                $isMaktabA = str_contains(strtolower($grp['campName']), 'a') || str_contains(strtolower($grp['campName']), 'zone 1') || str_contains(strtolower($grp['campName']), 'zone 2');

                $loopPersons = ($totalPax === 0) ? [null] : $persons;
                foreach ($loopPersons as $occIdx => $person) {
                    echo '<tr style="height: 48px;"' . $zebraCls . '>';
                    foreach (array_keys($activeCols) as $ck) {
                        if ($occIdx > 0 && in_array($ck, $spannedKeys, true)) {
                            continue;
                        }
                        $rsAttr = ($occIdx === 0 && $rowspan > 1 && in_array($ck, $spannedKeys, true)) ? ' rowspan="' . $rowspan . '"' : '';
                        $pGender  = $person ? strtoupper($person->gender ?: 'MALE') : '—';
                        $isFemale = ($pGender === 'FEMALE');

                        switch ($ck) {
                            case 'sr':
                                echo '<td class="center fw-bold">' . ($sr++) . '</td>';
                                break;
                            case 'picture':
                                $photoFile = $person ? ($this->getFastThumbnail($person->photo, $thumbDir, 100, 120) ?: $this->resolvePhotoPath($person->photo)) : null;
                                if ($photoFile && file_exists($photoFile) && ($imgRaw = @file_get_contents($photoFile))) {
                                    $imgCounter++;
                                    $rawExt = strtolower(pathinfo($photoFile, PATHINFO_EXTENSION)) ?: 'jpg';
                                    $ext    = in_array($rawExt, ['jfif', 'pjpeg', 'pjp']) ? 'jpg' : $rawExt;
                                    $mime   = ($ext === 'png') ? 'image/png' : (($ext === 'gif') ? 'image/gif' : 'image/jpeg');
                                    $imgItem = ['cid' => "photo_{$imgCounter}", 'filename' => "photo_{$imgCounter}.{$ext}", 'mime' => $mime, 'data' => base64_encode($imgRaw)];
                                    $imagesToEmbed[] = $imgItem;
                                    echo '<td class="center" style="padding:2px;"><img src="http://report.local/' . $imgItem['filename'] . '" width="36" height="42" style="width:36px;height:42px;object-fit:cover;display:block;margin:0 auto;" alt="Photo"></td>';
                                } else {
                                    echo '<td class="center" style="color:#94A3B8;">—</td>';
                                }
                                break;
                            case 'hajj-id':
                                echo '<td class="center fw-bold text-cell">' . htmlspecialchars($person?->hajj_id ?: '—') . '</td>';
                                break;
                            case 'hb':
                                $hb = $person ? BookingPerson::formatHbNumber($person->hb_number) : '';
                                echo '<td class="center fw-bold text-cell">' . htmlspecialchars($hb ?: '—') . '</td>';
                                break;
                            case 'pilgrim':
                                $name = $person ? ($person->full_name ?: trim(($person->given_name ?? '') . ' ' . ($person->surname ?? ''))) : ($grp['booking']?->client?->name ?? 'Direct Pilgrim');
                                echo '<td><strong>' . htmlspecialchars(strtoupper($name)) . '</strong></td>';
                                break;
                            case 'given-name':
                                echo '<td>' . htmlspecialchars(strtoupper($person?->given_name ?: '—')) . '</td>';
                                break;
                            case 'surname':
                                echo '<td>' . htmlspecialchars(strtoupper($person?->surname ?: '—')) . '</td>';
                                break;
                            case 'gender':
                                $gCls = !$person ? '' : ($isFemale ? ' gender-female' : ' gender-male');
                                echo '<td class="center' . $gCls . '">' . htmlspecialchars($pGender) . '</td>';
                                break;
                            case 'passport':
                                $pass = $person ? ($person->passport_number ?: '—') : ($grp['booking']?->passport_number ?: '—');
                                echo '<td class="center fw-bold text-cell">' . htmlspecialchars($pass) . '</td>';
                                break;
                            case 'passport-doi':
                                echo '<td class="center text-cell">' . htmlspecialchars($this->formatDateVal($person ? ($person->date_of_issue ?: $person->passport_issue_date) : null)) . '</td>';
                                break;
                            case 'passport-exp':
                                echo '<td class="center text-cell">' . htmlspecialchars($this->formatDateVal($person?->passport_expiry_date)) . '</td>';
                                break;
                            case 'hotel':
                                echo '<td' . $rsAttr . '>' . nl2br(htmlspecialchars($grp['hotelText'])) . '</td>';
                                break;
                            case 'room':
                                echo '<td class="center"' . $rsAttr . '>' . nl2br(htmlspecialchars($grp['roomText'])) . '</td>';
                                break;
                            case 'maktab':
                                echo '<td class="center ' . ($isMaktabA ? 'maktab-a' : 'maktab-c') . '"' . $rsAttr . '>' . htmlspecialchars($grp['campName']) . '</td>';
                                break;
                            case 'package':
                                echo '<td' . $rsAttr . '>' . htmlspecialchars($grp['pkgTitle']) . '</td>';
                                break;
                            case 'voucher':
                                echo '<td class="center fw-bold text-cell"' . $rsAttr . '>' . htmlspecialchars($grp['voucherNo']) . '</td>';
                                break;
                            case 'client':
                                echo '<td' . $rsAttr . '>' . htmlspecialchars($grp['clientName']) . '</td>';
                                break;
                            case 'status':
                                echo '<td class="center fw-bold"' . $rsAttr . '>' . htmlspecialchars($grp['statusText']) . '</td>';
                                break;
                        }
                    }
                    echo '</tr>';
                }
            }

            echo '</table></body></html>';
            $htmlBody = ob_get_clean();

            echo "MIME-Version: 1.0\r\n";
            echo "Content-Type: multipart/related; boundary=\"{$boundary}\"; type=\"text/html\"\r\n\r\n";
            echo "--{$boundary}\r\nContent-Type: text/html; charset=\"utf-8\"\r\nContent-Transfer-Encoding: 8bit\r\nContent-Location: http://report.local/index.html\r\n\r\n{$htmlBody}\r\n\r\n";
            foreach ($imagesToEmbed as $img) {
                echo "--{$boundary}\r\nContent-Type: {$img['mime']}\r\nContent-Transfer-Encoding: base64\r\nContent-Location: http://report.local/{$img['filename']}\r\nContent-ID: <{$img['cid']}>\r\n\r\n" . chunk_split($img['data']) . "\r\n";
            }
            echo "--{$boundary}--\r\n";
        }, $fileName, [
            'Content-Type' => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Access-Control-Expose-Headers' => 'Content-Disposition, Content-Type',
            'Cache-Control' => 'max-age=0, must-revalidate',
        ]);
    }

    private function parseVisibleColumns(Request $request): ?array
    {
        if (!$request->has('columns')) {
            return null;
        }
        $raw = trim((string) $request->get('columns'));
        if ($raw === 'none' || $raw === '') {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $raw)), fn($v) => $v !== ''));
    }

    private function buildExportFileName(array $data, string $ext): string
    {
        $maktabPart   = (!empty($data['maktabFilter']) && strtolower($data['maktabFilter']) !== 'all') ? '_' . strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', $data['maktabFilter'])) : '';
        $genderPart   = (!empty($data['genderFilter']) && strtolower($data['genderFilter']) !== 'all') ? '_' . strtoupper($data['genderFilter']) : '';
        $locationPart = (!empty($data['locationFilter']) && strtolower($data['locationFilter']) !== 'all') ? '_' . strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', $data['locationFilter'])) : '';
        return 'Official_Maktab_Report_Manifest' . $maktabPart . $genderPart . $locationPart . '_' . date('Ymd_His') . '.' . $ext;
    }

    private function formatDateVal($raw): string
    {
        if (empty($raw)) {
            return '—';
        }
        try {
            return Carbon::parse($raw)->format('d M Y');
        } catch (\Exception $e) {
            return '—';
        }
    }

    private function colLetter(int $colIndex): string
    {
        $letters = '';
        while ($colIndex > 0) {
            $mod      = ($colIndex - 1) % 26;
            $letters  = chr(65 + $mod) . $letters;
            $colIndex = (int) (($colIndex - $mod) / 26);
        }
        return $letters;
    }

    private function ensureThumbnailDir(?string $baseDir = null): string
    {
        $thumbDir = ($baseDir ?: storage_path('app')) . '/temp_thumbnails';
        if (!is_dir($thumbDir)) {
            @mkdir($thumbDir, 0777, true);
        }
        return $thumbDir;
    }

    private function resolvePhotoPath(?string $photoPath): ?string
    {
        if (empty($photoPath)) {
            return null;
        }
        $clean = ltrim($photoPath, '/\\');
        $candidates = [
            public_path($clean),
            $clean,
            $photoPath,
            public_path('uploads/' . $clean),
            public_path('storage/' . $clean),
            storage_path('app/public/' . $clean),
            storage_path('app/' . $clean),
            base_path($clean),
        ];
        foreach ($candidates as $cand) {
            if (!empty($cand) && file_exists($cand) && is_file($cand)) {
                return $cand;
            }
        }
        return null;
    }

    private function getFastThumbnail(?string $photoPath, string $thumbDir, int $maxW = 100, int $maxH = 120): ?string
    {
        $fullPath = $this->resolvePhotoPath($photoPath);
        if (!$fullPath) {
            return null;
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $supported = ['jpg', 'jpeg', 'jfif', 'pjpeg', 'pjp', 'png', 'webp', 'gif', 'bmp'];
        if (!in_array($ext, $supported)) {
            return $fullPath;
        }

        $mtime    = filemtime($fullPath);
        $fileSize = filesize($fullPath);
        $hash     = md5($fullPath . '_' . $mtime . "_{$maxW}x{$maxH}");
        $thumbPath = $thumbDir . '/' . $hash . '.jpg';

        if (file_exists($thumbPath) && filesize($thumbPath) > 0) {
            return $thumbPath;
        }
        if ($fileSize <= 15360 && in_array($ext, ['jpg', 'jpeg'])) {
            return $fullPath;
        }

        try {
            $info      = @getimagesize($fullPath);
            $imageType = $info ? ($info[2] ?? null) : null;
            $srcImg    = null;

            if ($imageType === IMAGETYPE_JPEG || in_array($ext, ['jpg', 'jpeg', 'jfif', 'pjpeg', 'pjp'])) {
                $srcImg = @imagecreatefromjpeg($fullPath);
            } elseif ($imageType === IMAGETYPE_PNG || $ext === 'png') {
                $srcImg = @imagecreatefrompng($fullPath);
            } elseif ($imageType === IMAGETYPE_WEBP || $ext === 'webp') {
                $srcImg = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($fullPath) : null;
            } elseif ($imageType === IMAGETYPE_GIF || $ext === 'gif') {
                $srcImg = @imagecreatefromgif($fullPath);
            } elseif ((defined('IMAGETYPE_BMP') && $imageType === IMAGETYPE_BMP) || $ext === 'bmp') {
                $srcImg = function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($fullPath) : null;
            }

            if (!$srcImg && function_exists('imagecreatefromstring')) {
                $raw = @file_get_contents($fullPath);
                if ($raw) {
                    $srcImg = @imagecreatefromstring($raw);
                }
            }
            if (!$srcImg) {
                return $fullPath;
            }

            $w = imagesx($srcImg);
            $h = imagesy($srcImg);
            if ($w <= 0 || $h <= 0) {
                imagedestroy($srcImg);
                return $fullPath;
            }

            $ratio  = min($maxW / $w, $maxH / $h, 1.0);
            $newW   = max(1, (int) round($w * $ratio));
            $newH   = max(1, (int) round($h * $ratio));
            $dstImg = imagecreatetruecolor($newW, $newH);
            $white  = imagecolorallocate($dstImg, 255, 255, 255);
            imagefilledrectangle($dstImg, 0, 0, $newW, $newH, $white);
            imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $w, $h);
            imagejpeg($dstImg, $thumbPath, 80);

            imagedestroy($srcImg);
            imagedestroy($dstImg);

            return file_exists($thumbPath) ? $thumbPath : $fullPath;
        } catch (\Throwable $e) {
            return $fullPath;
        }
    }

    private function getFilteredMaktabStays(Request $request)
    {
        $maktabFilter   = trim((string) $request->get('maktab', 'all'));
        $genderFilter   = trim((string) $request->get('gender', 'all'));
        $locationFilter = trim((string) $request->get('location', 'all'));

        $query = BookingHotel::with(['booking.client', 'booking.company', 'booking.package', 'booking.persons', 'booking.hotels'])
            ->whereHas('booking', function ($q) {
                $q->whereNull('deleted_at')->whereNotIn('status', ['cancelled', 'rejected']);
                if (isCompanyUser()) {
                    $q->where('company_id', getAuthCompanyId());
                }
            });

        // 1. Maktab / Camp Category filter
        if (!empty($maktabFilter) && strtolower($maktabFilter) !== 'all') {
            $query->whereHas('booking', function ($bq) use ($maktabFilter) {
                if ($maktabFilter === 'maktab_a') {
                    $bq->where(function ($sub) {
                        $sub->where(function ($q) {
                            $q->whereNotNull('camp')->where('camp', '!=', '')
                              ->where(function ($c) {
                                  $c->where('camp', 'LIKE', '%Maktab A%')
                                    ->orWhere('camp', 'LIKE', '%Zone 1%')
                                    ->orWhere('camp', 'LIKE', '%Zone 2%');
                              })
                              ->where('camp', 'NOT LIKE', '%Maktab C%')
                              ->where('camp', 'NOT LIKE', '%Zone 5%');
                        })->orWhere(function ($q) {
                            $q->where(function ($empty) {
                                $empty->whereNull('camp')->orWhere('camp', '');
                            })->whereHas('package', function ($pq) {
                                $pq->where(function ($pSub) {
                                    $pSub->where('camp_category', '=', 'A')
                                         ->orWhere('camp_category', 'LIKE', 'A (%')
                                         ->orWhere('camp_zone', 'LIKE', '%ZONE 1%')
                                         ->orWhere('camp_zone', 'LIKE', '%ZONE 2%');
                                })->where('camp_category', 'NOT LIKE', '%C%');
                            });
                        });
                    });
                } elseif ($maktabFilter === 'maktab_c') {
                    $bq->where(function ($sub) {
                        $sub->where(function ($q) {
                            $q->whereNotNull('camp')->where('camp', '!=', '')
                              ->where(function ($c) {
                                  $c->where('camp', 'LIKE', '%Maktab C%')
                                    ->orWhere('camp', 'LIKE', '%Zone 5%');
                              })
                              ->where('camp', 'NOT LIKE', '%Maktab A%')
                              ->where('camp', 'NOT LIKE', '%Zone 1%')
                              ->where('camp', 'NOT LIKE', '%Zone 2%');
                        })->orWhere(function ($q) {
                            $q->where(function ($empty) {
                                $empty->whereNull('camp')->orWhere('camp', '');
                            })->whereHas('package', function ($pq) {
                                $pq->where(function ($pSub) {
                                    $pSub->where('camp_category', '=', 'C')
                                         ->orWhere('camp_category', 'LIKE', 'C (%')
                                         ->orWhere('camp_zone', 'LIKE', '%ZONE 5%');
                                })->where('camp_category', 'NOT LIKE', '%A%');
                            });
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
                    $bq->where('camp', 'LIKE', $term);
                }
            });
        }

        // 2. Gender filter (Male / Female / All)
        $hasGenderFilter = !empty($genderFilter) && strtolower($genderFilter) !== 'all';
        $gLower = strtolower($genderFilter);
        if ($hasGenderFilter) {
            $query->whereHas('booking.persons', function ($pq) use ($gLower) {
                $pq->whereRaw('LOWER(TRIM(gender)) = ?', [$gLower]);
            });
        }

        // 3. Location filter handling
        if (!empty($locationFilter) && strtolower($locationFilter) !== 'all') {
            $locLower = strtolower($locationFilter);
            $query->whereRaw('LOWER(TRIM(location)) = ?', [$locLower]);
            $hotelStays = $query->orderBy('check_in', 'asc')->get();
            foreach ($hotelStays as $s) {
                $s->all_stays = collect([$s]);
            }
        } else {
            $grouped = $query->orderBy('check_in', 'asc')->get()->groupBy('booking_id');
            $hotelStays = $grouped->map(function ($stays) {
                $primary = $stays->first();
                $primary->all_stays = $stays;
                return $primary;
            })->values();
        }

        // Filter eager-loaded persons collection on every booking so KPIs, Web, PDF, and Excel always align
        if ($hasGenderFilter) {
            $processedBookings = [];
            foreach ($hotelStays as $stay) {
                $booking = $stay->booking;
                if ($booking && !isset($processedBookings[$booking->id])) {
                    $processedBookings[$booking->id] = true;
                    $booking->setRelation(
                        'persons',
                        $booking->persons->filter(fn($p) => strtolower(trim((string) ($p->gender ?? ''))) === $gLower)->values()
                    );
                }
            }
            $hotelStays = $hotelStays->filter(fn($s) => $s->booking && $s->booking->persons->isNotEmpty())->values();
        }

        // Calculate KPI Statistics from the filtered dataset
        $totalStays = $hotelStays->count();
        $totalRooms = $hotelStays->reduce(function ($carry, $stay) {
            return $carry + ($stay->all_stays ? $stay->all_stays->sum('no_of_rooms') : ($stay->no_of_rooms ?: 1));
        }, 0);

        $uniqueBookings = $hotelStays->pluck('booking')->filter()->unique('id');
        $allBookingIds  = $uniqueBookings->pluck('id');
        $allPersons     = $uniqueBookings->flatMap(fn($b) => $b->persons);

        $totalPilgrims       = $allPersons->count();
        $totalMalePilgrims   = $allPersons->filter(fn($p) => strtolower(trim((string) ($p->gender ?? ''))) === 'male')->count();
        $totalFemalePilgrims = $allPersons->filter(fn($p) => strtolower(trim((string) ($p->gender ?? ''))) === 'female')->count();

        if ($totalPilgrims === 0 && $totalStays > 0 && !$hasGenderFilter) {
            $totalPilgrims = Booking::whereIn('id', $allBookingIds)->sum('no_of_pax');
        }

        $today = Carbon::today()->format('Y-m-d');
        $todayCheckins = BookingHotel::whereIn('booking_id', $allBookingIds)->whereDate('check_in', $today)->count();
        $upcoming7Days = BookingHotel::whereIn('booking_id', $allBookingIds)->whereDate('check_in', '>=', $today)
            ->whereDate('check_in', '<=', Carbon::today()->addDays(7)->format('Y-m-d'))
            ->count();
        $activeInHouse = BookingHotel::whereIn('booking_id', $allBookingIds)->whereDate('check_in', '<=', $today)
            ->whereDate('check_out', '>=', $today)
            ->count();

        $distinctCamps = \Illuminate\Support\Facades\Cache::remember('maktab_distinct_camps', 180, function () {
            return Booking::whereNotNull('camp')->where('camp', '!=', '')->distinct()->pluck('camp')->toArray();
        });

        $distinctLocations = \Illuminate\Support\Facades\Cache::remember('maktab_distinct_locations', 180, function () {
            return BookingHotel::whereNotNull('location')->where('location', '!=', '')->distinct()->pluck('location')->toArray();
        });

        return compact(
            'hotelStays',
            'totalStays',
            'totalRooms',
            'totalPilgrims',
            'totalMalePilgrims',
            'totalFemalePilgrims',
            'todayCheckins',
            'upcoming7Days',
            'activeInHouse',
            'maktabFilter',
            'genderFilter',
            'locationFilter',
            'distinctCamps',
            'distinctLocations'
        );
    }
}
