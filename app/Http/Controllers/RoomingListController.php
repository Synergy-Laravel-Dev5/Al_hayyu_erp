<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingHotel;
use App\Models\BookingPerson;
use App\Models\BookingPersonRoomAllocation;
use App\Models\Hotel;
use App\Models\HotelRoomCapacity;
use App\Models\RoomType;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class RoomingListController extends Controller
{
    use AuthorizesRequests;

    /**
     */
    public function index(Request $request)
    {
        $this->authorize('rooming_list_report_view');
        $data = $this->getFilteredRoomingData($request);

        $registeredHotels = \Illuminate\Support\Facades\Cache::remember('rooming_registered_hotels', 180, function () {
            return Hotel::orderBy('name')->get();
        });
        $distinctHotelNames = \Illuminate\Support\Facades\Cache::remember('rooming_distinct_hotels', 180, function () {
            return BookingHotel::select('hotel_name')->distinct()->whereNotNull('hotel_name')->pluck('hotel_name');
        });
        $packages = \Illuminate\Support\Facades\Cache::remember('rooming_packages', 300, function () {
            return \App\Models\Package::orderBy('name')->orderBy('package_title')->get();
        });
        $roomTypes = \Illuminate\Support\Facades\Cache::remember('rooming_room_types', 300, function () {
            $types = RoomType::where('status', 'active')->orderBy('capacity')->get();
            if ($types->isEmpty()) {
                $types = collect([
                    (object)['name' => 'Single', 'code' => 'single', 'capacity' => 1],
                    (object)['name' => 'Double', 'code' => 'double', 'capacity' => 2],
                    (object)['name' => 'Triple', 'code' => 'triple', 'capacity' => 3],
                    (object)['name' => 'Quad', 'code' => 'quad', 'capacity' => 4],
                    (object)['name' => 'Quint', 'code' => 'quint', 'capacity' => 5],
                    (object)['name' => 'Six', 'code' => 'six', 'capacity' => 6],
                    (object)['name' => 'Sharing', 'code' => 'sharing', 'capacity' => 4],
                    (object)['name' => 'Suite', 'code' => 'suite', 'capacity' => 2],
                ]);
            }
            return $types;
        });

        return view('reports.rooming_list', array_merge($data, compact(
            'registeredHotels',
            'distinctHotelNames',
            'packages',
            'roomTypes'
        )));
    }

    /**
     * Export Official Rooming List & Manifest as PDF
     */
    public function exportPdf(Request $request)
    {
        $this->authorize('rooming_list_report_export');
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $data = $this->getFilteredRoomingData($request);

        $visibleCols = null;
        if ($request->has('columns')) {
            $raw = trim($request->get('columns'));
            if ($raw === 'none' || $raw === '') {
                $visibleCols = [];
            } else {
                $visibleCols = array_values(array_filter(array_map('trim', explode(',', $raw)), fn($v) => $v !== ''));
            }
        }
        $data['visibleColumns'] = $visibleCols;

        // Auto-optimize pilgrim photos into cached lightweight thumbnails for fast PDF rendering
        $thumbDir = storage_path('app/temp_thumbnails');
        if (!is_dir($thumbDir)) {
            @mkdir($thumbDir, 0777, true);
        }

        if (!empty($data['groupedRooms'])) {
            foreach ($data['groupedRooms'] as &$room) {
                if (!empty($room['occupants'])) {
                    foreach ($room['occupants'] as &$occ) {
                        if (!empty($occ['photo'])) {
                            $thumb = $this->getFastThumbnail($occ['photo'], $thumbDir, 120, 140);
                            if ($thumb) {
                                $occ['photo'] = $thumb;
                            }
                        }
                    }
                }
            }
            unset($room);
        }

        $paperOrientation = ($visibleCols === null || count($visibleCols) > 7) ? 'landscape' : 'portrait';
        $data['paperOrientation'] = $paperOrientation;

        $pdf = Pdf::loadView('reports.rooming_list_pdf', $data);
        $pdf->setPaper('A4', $paperOrientation);
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', false);
        $pdf->setOption('isFontSubsettingEnabled', true);
        $pdf->setOption('defaultFont', 'Helvetica');
        $pdf->setOption('dpi', 96);

        $hotelString = is_array($data['hotelFilter'] ?? null) ? implode('_', $data['hotelFilter']) : ($data['hotelFilter'] ?? '');
        $hotelPart = !empty($hotelString) ? '_' . preg_replace('/[^A-Za-z0-9]/', '_', $hotelString) : '';
        $locPart = (!empty($data['locationFilter']) && $data['locationFilter'] !== 'all') ? '_' . strtoupper($data['locationFilter']) : '';
        $fileName = 'Official_Rooming_List_Manifest' . $locPart . $hotelPart . '_' . date('Ymd_His') . '.pdf';

        return $pdf->download($fileName);
    }

    /**
     */
    public function exportExcel(Request $request)
    {
        $this->authorize('rooming_list_report_export');
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $data         = $this->getFilteredRoomingData($request);
        $groupedRooms = $data['groupedRooms'];

        $visibleCols = null;
        if ($request->has('columns')) {
            $raw = trim((string) $request->get('columns'));
            if ($raw === 'none' || $raw === '') {
                $visibleCols = [];
            } else {
                $visibleCols = array_values(array_filter(array_map('trim', explode(',', $raw)), fn($v) => $v !== ''));
            }
        }

        $defaultCols = ['sr', 'picture', 'hajj-id', 'hb', 'name', 'passport', 'room-typ', 'room-no', 'gender'];
        $showCol = function (string $key) use ($visibleCols, $defaultCols): bool {
            if ($visibleCols === null) {
                return in_array($key, $defaultCols, true);
            }
            return in_array($key, $visibleCols, true);
        };

        // Exact same column order and labels as Web View & PDF
        $allCols = [
            'sr'           => ['label' => 'SR',                    'width' => 6,  'html_width' => '40px',  'align' => 'center'],
            'picture'      => ['label' => 'PICTURE',               'width' => 10, 'html_width' => '65px',  'align' => 'center'],
            'hajj-id'      => ['label' => 'HAJJ ID',               'width' => 14, 'html_width' => '90px',  'align' => 'center'],
            'hb'           => ['label' => 'HB',                    'width' => 12, 'html_width' => '80px',  'align' => 'center'],
            'name'         => ['label' => 'FULL NAME',             'width' => 28, 'html_width' => '200px', 'align' => 'left'],
            'given-name'   => ['label' => 'GIVEN NAME',            'width' => 18, 'html_width' => '130px', 'align' => 'left'],
            'surname'      => ['label' => 'SURNAME',               'width' => 18, 'html_width' => '130px', 'align' => 'left'],
            'father-name'  => ['label' => 'HUSBAND / FATHER NAME', 'width' => 22, 'html_width' => '150px', 'align' => 'left'],
            'dob'          => ['label' => 'DOB',                   'width' => 13, 'html_width' => '90px',  'align' => 'center'],
            'passport'     => ['label' => 'PASSPORT',              'width' => 16, 'html_width' => '110px', 'align' => 'center'],
            'passport-doi' => ['label' => 'DATE OF ISSUE',         'width' => 14, 'html_width' => '95px',  'align' => 'center'],
            'passport-exp' => ['label' => 'EXPIRY DATE',           'width' => 14, 'html_width' => '95px',  'align' => 'center'],
            'cnic'         => ['label' => 'CNIC',                  'width' => 18, 'html_width' => '125px', 'align' => 'center'],
            'phone'        => ['label' => 'PHONE',                 'width' => 15, 'html_width' => '105px', 'align' => 'center'],
            'booking-no'   => ['label' => 'BOOKING #',             'width' => 14, 'html_width' => '95px',  'align' => 'center'],
            'client'       => ['label' => 'CLIENT / GROUP',        'width' => 22, 'html_width' => '150px', 'align' => 'left'],
            'room-typ'     => ['label' => 'ROOM TYP',              'width' => 15, 'html_width' => '105px', 'align' => 'center'],
            'room-no'      => ['label' => 'ROOM NO',               'width' => 16, 'html_width' => '115px', 'align' => 'center'],
            'gender'       => ['label' => 'GENDER',                'width' => 11, 'html_width' => '75px',  'align' => 'center'],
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

        $hotelString  = is_array($data['hotelFilter'] ?? null) ? implode('_', $data['hotelFilter']) : ($data['hotelFilter'] ?? '');
        $hotelPart    = !empty($hotelString) ? '_' . preg_replace('/[^A-Za-z0-9]/', '_', $hotelString) : '';
        $locPart      = (!empty($data['locationFilter']) && $data['locationFilter'] !== 'all') ? '_' . strtoupper($data['locationFilter']) : '';
        $baseFilePart = 'Official_Rooming_List_Manifest' . $locPart . $hotelPart . '_' . date('Ymd_His');

        $filterSummary = 'Generated: ' . date('d M Y, h:i A');
        if (!empty($data['hotelFilter'])) {
            $filterSummary .= ' | Hotels: ' . (is_array($data['hotelFilter']) ? implode(', ', $data['hotelFilter']) : $data['hotelFilter']);
        }
        if (!empty($data['locationFilter']) && $data['locationFilter'] !== 'all') {
            $filterSummary .= ' | Location: ' . strtoupper($data['locationFilter']);
        }
        if (!empty($data['roomTypeFilter']) && $data['roomTypeFilter'] !== 'all') {
            $filterSummary .= ' | Room Type: ' . strtoupper($data['roomTypeFilter']);
        }

        $kpis = [
            ['label' => 'Total Allocated Rooms', 'val' => number_format($data['totalRoomsInUse'] ?? 0)],
            ['label' => 'Total Pilgrims (Pax)',  'val' => number_format($data['totalBedsOccupied'] ?? 0)],
            ['label' => 'Total Bed Capacity',    'val' => number_format($data['totalBedsCapacity'] ?? 0)],
            ['label' => 'Free / Available Beds', 'val' => number_format($data['totalBedsAvailable'] ?? 0)],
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
            $xlsxResponse = $this->buildRoomingXlsxResponse($groupedRooms, $activeCols, $filterSummary, $kpis, $data, $baseFilePart, $tempDir, $thumbDir);
            if ($xlsxResponse !== null) {
                return $xlsxResponse;
            }
        }

        return $this->streamRoomingMhtmlResponse($groupedRooms, $activeCols, $filterSummary, $kpis, $data, $baseFilePart, $thumbDir);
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

    private function resolveRoomDisplayInfo(array $room): array
    {
        $rawNum     = trim((string) ($room['room_number'] ?? ''));
        $isPending  = ($rawNum === 'PENDING' || $rawNum === 'UNASSIGNED' || $rawNum === '');
        $roomNoText = $isPending ? 'PENDING' : (str_starts_with(strtoupper($rawNum), 'R') ? strtoupper($rawNum) : ('R' . $rawNum));

        $isAllocated = !empty($room['is_assigned']);
        $rawRoomType = trim((string) ($room['room_type'] ?? ''));
        if ($isAllocated && $rawRoomType !== '') {
            $roomTypeDisplay = strtoupper($rawRoomType);
            if (in_array(strtolower($roomTypeDisplay), ['sharing', '6', 'six-bed', '6-bed'], true)) {
                $roomTypeDisplay = 'SIX';
            }
        } else {
            $roomTypeDisplay = '—';
        }

        $totalOcc = count($room['occupants'] ?? []);
        if ($isPending) {
            $roomNoSub = $totalOcc . ' Pax';
        } else {
            $roomNoSub = ($room['occupied_beds'] ?? 0) . '/' . ($room['total_capacity'] ?? 0) . ' Booked';
        }

        return [$isPending, $roomTypeDisplay, $roomNoText, $roomNoSub];
    }

    private function buildRoomingXlsxResponse(array $groupedRooms, array $activeCols, string $filterSummary, array $kpis, array $data, string $baseFilePart, string $tempDir, string $thumbDir)
    {
        try {
            $colKeys  = array_keys($activeCols);
            $colCount = count($activeCols);
            $lastCol  = $this->colLetter($colCount);

            $tempZipPath = $tempDir . '/rooming_' . uniqid() . '.xlsx';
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
    <sheet name="Rooming Manifest" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>');

            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>
</Relationships>');

            // Styles matching Web View & PDF (light header with black border, warm cream pending rows, HB dark pill, red room no, blue/maroon genders)
            $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="11">
    <font><name val="Arial"/><sz val="10"/></font>
    <font><name val="Arial"/><sz val="13"/><b/><color rgb="FFF3DC9B"/></font>
    <font><name val="Arial"/><sz val="9.5"/><i/><color rgb="FF475569"/></font>
    <font><name val="Arial"/><sz val="8.5"/><b/><color rgb="FF64748B"/></font>
    <font><name val="Arial"/><sz val="10.5"/><b/><color rgb="FF000000"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FFFFFFFF"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF1E3A8A"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF9D174D"/></font>
    <font><name val="Arial"/><sz val="11"/><b/><color rgb="FFC00000"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF92400E"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF0F172A"/></font>
  </fonts>
  <fills count="10">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF071527"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFFEDD5"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="3">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FF000000"/></left>
      <right style="thin"><color rgb="FF000000"/></right>
      <top style="thin"><color rgb="FF000000"/></top>
      <bottom style="thin"><color rgb="FF000000"/></bottom>
    </border>
    <border>
      <left style="thin"><color rgb="FF000000"/></left>
      <right style="thin"><color rgb="FF000000"/></right>
      <top style="medium"><color rgb="FF000000"/></top>
      <bottom style="thin"><color rgb="FF000000"/></bottom>
    </border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="23">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <!-- 1: Title Navy/Gold -->
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 2: Filter Subtitle -->
    <xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 3: KPI Header -->
    <xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 4: KPI Value -->
    <xf numFmtId="0" fontId="4" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 5: Summary Dark Header -->
    <xf numFmtId="0" fontId="5" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 6: Manifest Header Center (matches Web View #F1F5F9 black border) -->
    <xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <!-- 7: Manifest Header Left -->
    <xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <!-- 8: Normal Center -->
    <xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <!-- 9: Normal Left -->
    <xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <!-- 10: Normal Bold Center -->
    <xf numFmtId="0" fontId="10" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <!-- 11: Normal Bold Left -->
    <xf numFmtId="0" fontId="10" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <!-- 12: Male Normal -->
    <xf numFmtId="0" fontId="6" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 13: Female Normal -->
    <xf numFmtId="0" fontId="7" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 14: Pending Row Center (warm tint like Web View) -->
    <xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <!-- 15: Pending Row Left -->
    <xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <!-- 16: Pending Row Bold Center -->
    <xf numFmtId="0" fontId="10" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <!-- 17: Pending Row Bold Left -->
    <xf numFmtId="0" fontId="10" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <!-- 18: Male Pending Row -->
    <xf numFmtId="0" fontId="6" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 19: Female Pending Row -->
    <xf numFmtId="0" fontId="7" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 20: Room No Assigned Red (White cell matching Web View & PDF) -->
    <xf numFmtId="0" fontId="8" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <!-- 21: Room No Pending Amber Text on White Cell (matching Web View & PDF) -->
    <xf numFmtId="0" fontId="9" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <!-- 22: HB Dark Badge (White bold on #1E293B matching Web View & PDF) -->
    <xf numFmtId="0" fontId="5" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
  </cellXfs>
</styleSheet>');

            $mergeCells     = [];
            $drawingsXmlArr = [];
            $drawingRelsArr = [];
            $mediaCount     = 0;

            $rowsXml = '';
            $rowsXml .= '<row r="1" ht="34" customHeight="1"><c r="A1" s="1" t="inlineStr"><is><t>' . $xmlEscape('PIRWANI HAJJ GROUP (PVT) LTD. - OFFICIAL ROOMING LIST & MANIFEST REPORT') . '</t></is></c></row>';
            $mergeCells[] = "A1:{$lastCol}1";

            $rowsXml .= '<row r="2" ht="20" customHeight="1"><c r="A2" s="2" t="inlineStr"><is><t>' . $xmlEscape($filterSummary) . '</t></is></c></row>';
            $mergeCells[] = "A2:{$lastCol}2";

            $rowsXml .= '<row r="3" ht="8" customHeight="1"/>';

            // KPI Summary Bar (Rows 4-5)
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

            // Room Type Breakdown Summary Table (full table width, matching PDF)
            $curRow = 7;
            $roomTypeSummary = $data['roomTypeSummary'] ?? [];
            if (!empty($roomTypeSummary)) {
                $sumColCount = min(5, $colCount);
                $sumStep = $colCount / $sumColCount;
                $sumSpans = [];
                for ($si = 0; $si < $sumColCount; $si++) {
                    $sIdx = (int) floor($si * $sumStep) + 1;
                    $eIdx = ($si === $sumColCount - 1) ? $colCount : (int) floor(($si + 1) * $sumStep);
                    if ($eIdx < $sIdx) {
                        $eIdx = $sIdx;
                    }
                    $sumSpans[] = [$this->colLetter($sIdx), $this->colLetter($eIdx)];
                }

                $sumLabels = ['ROOM CATEGORY', 'ALLOCATED ROOMS', 'ALLOCATED PAX', 'PENDING PAX', 'TOTAL PILGRIMS (PAX)'];
                $sumHeaderCells = '';
                foreach ($sumSpans as $si => [$sL, $eL]) {
                    if ($sL !== $eL) {
                        $mergeCells[] = "{$sL}{$curRow}:{$eL}{$curRow}";
                    }
                    $sumHeaderCells .= '<c r="' . $sL . $curRow . '" s="5" t="inlineStr"><is><t>' . $sumLabels[$si] . '</t></is></c>';
                }
                $rowsXml .= '<row r="' . $curRow . '" ht="20" customHeight="1">' . $sumHeaderCells . '</row>';
                $curRow++;

                foreach ($roomTypeSummary as $key => $sum) {
                    if (($sum['total_pax'] ?? 0) > 0 || ($sum['assigned_rooms'] ?? 0) > 0) {
                        $vals = [
                            $sum['name'] ?? $key,
                            (string) ((int) ($sum['assigned_rooms'] ?? 0)),
                            (string) ((int) ($sum['assigned_pax'] ?? 0)),
                            (string) ((int) ($sum['pending_pax'] ?? 0)),
                            (string) ((int) ($sum['total_pax'] ?? 0)),
                        ];
                        $sCells = '';
                        foreach ($sumSpans as $si => [$sL, $eL]) {
                            if ($sL !== $eL) {
                                $mergeCells[] = "{$sL}{$curRow}:{$eL}{$curRow}";
                            }
                            $sId = ($si === 0) ? 11 : (($si === 3) ? 8 : 10);
                            $sCells .= '<c r="' . $sL . $curRow . '" s="' . $sId . '" t="inlineStr"><is><t>' . $xmlEscape($vals[$si]) . '</t></is></c>';
                        }
                        $rowsXml .= '<row r="' . $curRow . '" ht="18" customHeight="1">' . $sCells . '</row>';
                        $curRow++;
                    }
                }

                $grandVals = [
                    'GRAND TOTAL',
                    number_format($data['totalAssignedRoomsCount'] ?? 0),
                    number_format($data['roomTypeSummaryGrand']['assigned_pax'] ?? 0),
                    number_format($data['unassignedPilgrimsCount'] ?? 0),
                    number_format($data['totalBedsOccupied'] ?? 0),
                ];
                $gCells = '';
                foreach ($sumSpans as $si => [$sL, $eL]) {
                    if ($sL !== $eL) {
                        $mergeCells[] = "{$sL}{$curRow}:{$eL}{$curRow}";
                    }
                    $sId = ($si === 0) ? 7 : 6;
                    $gCells .= '<c r="' . $sL . $curRow . '" s="' . $sId . '" t="inlineStr"><is><t>' . $xmlEscape($grandVals[$si]) . '</t></is></c>';
                }
                $rowsXml .= '<row r="' . $curRow . '" ht="20" customHeight="1">' . $gCells . '</row>';
                $curRow++;
                $rowsXml .= '<row r="' . $curRow . '" ht="10" customHeight="1"/>';
                $curRow++;
            }

            // Manifest Header Row
            $headerRowNum = $curRow;
            $thCells = '';
            foreach ($colKeys as $ci => $ck) {
                $cLetter = $this->colLetter($ci + 1);
                $sId     = ($activeCols[$ck]['align'] === 'left') ? 7 : 6;
                $thCells .= '<c r="' . $cLetter . $curRow . '" s="' . $sId . '" t="inlineStr"><is><t>' . $xmlEscape($activeCols[$ck]['label']) . '</t></is></c>';
            }
            $rowsXml .= '<row r="' . $curRow . '" ht="28" customHeight="1">' . $thCells . '</row>';
            $curRow++;

            $sr          = 1;
            $picColIdx   = array_search('picture', $colKeys);
            $spannedKeys = ['room-typ', 'room-no'];

            foreach ($groupedRooms as $room) {
                $occupants = array_values($room['occupants'] ?? []);
                $totalOcc  = count($occupants);
                [$isPending, $roomTypeDisplay, $roomNoText, $roomNoSub] = $this->resolveRoomDisplayInfo($room);
                $pOffset = $isPending ? 6 : 0;

                if ($totalOcc === 0) {
                    $cells = '';
                    foreach ($colKeys as $ci => $ck) {
                        $cLetter = $this->colLetter($ci + 1);
                        $cells .= $this->renderRoomingXlsxCell($cLetter, $curRow, $ck, null, $room, $sr, $isPending, $roomTypeDisplay, $roomNoText, $roomNoSub, $pOffset, $xmlEscape);
                    }
                    $sr++;
                    $rowsXml .= '<row r="' . $curRow . '" ht="30" customHeight="1">' . $cells . '</row>';
                    $curRow++;
                    continue;
                }

                $startRow = $curRow;
                $endRow   = $curRow + $totalOcc - 1;
                if ($totalOcc > 1) {
                    foreach ($colKeys as $ci => $ck) {
                        if (in_array($ck, $spannedKeys, true)) {
                            $cLetter = $this->colLetter($ci + 1);
                            $mergeCells[] = "{$cLetter}{$startRow}:{$cLetter}{$endRow}";
                        }
                    }
                }

                foreach ($occupants as $oIdx => $occ) {
                    if ($picColIdx !== false && !empty($occ['photo'])) {
                        $photoPath = $this->getFastThumbnail($occ['photo'], $thumbDir, 100, 120);
                        if (!$photoPath && file_exists($occ['photo'])) {
                            $photoPath = $occ['photo'];
                        } elseif (!$photoPath && file_exists(public_path(ltrim($occ['photo'], '/\\')))) {
                            $photoPath = public_path(ltrim($occ['photo'], '/\\'));
                        }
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
                        if ($oIdx > 0 && in_array($ck, $spannedKeys, true)) {
                            $styleId = ($ck === 'room-no') ? ($isPending ? 21 : 20) : 10;
                            $cells .= '<c r="' . $cLetter . $curRow . '" s="' . $styleId . '"/>';
                        } else {
                            $cells .= $this->renderRoomingXlsxCell($cLetter, $curRow, $ck, $occ, $room, $sr, $isPending, $roomTypeDisplay, $roomNoText, $roomNoSub, $pOffset, $xmlEscape);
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
            $freezeRow  = $headerRowNum;
            $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheetViews>
    <sheetView tabSelected="1" workbookViewId="0">
      <pane ySplit="' . $freezeRow . '" topLeftCell="A' . ($freezeRow + 1) . '" activePane="bottomLeft" state="frozen"/>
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
                $fileName = $baseFilePart . '.xlsx';
                return response()->download($tempZipPath, $fileName, [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
                    'Access-Control-Expose-Headers' => 'Content-Disposition, Content-Type',
                    'Cache-Control' => 'max-age=0, must-revalidate',
                ])->deleteFileAfterSend(true);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('RoomingListController ZipArchive failed, falling back to MHTML Excel: ' . $e->getMessage());
        }

        return null;
    }

    private function renderRoomingXlsxCell(string $cLetter, int $row, string $colKey, ?array $occ, array $room, int $sr, bool $isPending, string $roomTypeDisplay, string $roomNoText, string $roomNoSub, int $pOffset, callable $xmlEscape): string
    {
        $gUpper   = $occ ? strtoupper((string) ($occ['gender'] ?? 'MALE')) : '—';
        $isFemale = ($gUpper === 'FEMALE');

        switch ($colKey) {
            case 'sr':
                return '<c r="' . $cLetter . $row . '" s="' . (10 + $pOffset) . '" t="inlineStr"><is><t>' . $sr . '</t></is></c>';
            case 'picture':
                return '<c r="' . $cLetter . $row . '" s="' . (8 + $pOffset) . '"/>';
            case 'hajj-id':
                return '<c r="' . $cLetter . $row . '" s="' . (10 + $pOffset) . '" t="inlineStr"><is><t>' . $xmlEscape(!empty($occ['hajj_id']) ? strtoupper($occ['hajj_id']) : '—') . '</t></is></c>';
            case 'hb':
                $hbVal = !empty($occ['hb_number']) ? strtoupper((string) $occ['hb_number']) : '';
                if ($hbVal !== '') {
                    return '<c r="' . $cLetter . $row . '" s="22" t="inlineStr"><is><t>' . $xmlEscape($hbVal) . '</t></is></c>';
                }
                return '<c r="' . $cLetter . $row . '" s="' . (10 + $pOffset) . '" t="inlineStr"><is><t>—</t></is></c>';
            case 'name':
                $val = $occ ? strtoupper((string) ($occ['name'] ?? '—')) : '(Empty Room - ' . ($room['total_capacity'] ?? 0) . ' Beds Available)';
                return '<c r="' . $cLetter . $row . '" s="' . (11 + $pOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($val) . '</t></is></c>';
            case 'given-name':
                return '<c r="' . $cLetter . $row . '" s="' . (9 + $pOffset) . '" t="inlineStr"><is><t>' . $xmlEscape(strtoupper((string) ($occ['given_name'] ?? '—'))) . '</t></is></c>';
            case 'surname':
                return '<c r="' . $cLetter . $row . '" s="' . (9 + $pOffset) . '" t="inlineStr"><is><t>' . $xmlEscape(strtoupper((string) ($occ['surname'] ?? '—'))) . '</t></is></c>';
            case 'father-name':
                return '<c r="' . $cLetter . $row . '" s="' . (9 + $pOffset) . '" t="inlineStr"><is><t>' . $xmlEscape(strtoupper((string) ($occ['father_name'] ?? '—'))) . '</t></is></c>';
            case 'dob':
                $dob = !empty($occ['dob']) ? date('d/m/Y', strtotime($occ['dob'])) : '—';
                return '<c r="' . $cLetter . $row . '" s="' . (8 + $pOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($dob) . '</t></is></c>';
            case 'passport':
                return '<c r="' . $cLetter . $row . '" s="' . (10 + $pOffset) . '" t="inlineStr"><is><t>' . $xmlEscape(strtoupper((string) ($occ['passport'] ?? '—'))) . '</t></is></c>';
            case 'passport-doi':
                $doi = !empty($occ['date_of_issue']) ? date('d/m/Y', strtotime($occ['date_of_issue'])) : '—';
                return '<c r="' . $cLetter . $row . '" s="' . (8 + $pOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($doi) . '</t></is></c>';
            case 'passport-exp':
                $exp = !empty($occ['passport_expiry_date']) ? date('d/m/Y', strtotime($occ['passport_expiry_date'])) : '—';
                return '<c r="' . $cLetter . $row . '" s="' . (8 + $pOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($exp) . '</t></is></c>';
            case 'cnic':
                return '<c r="' . $cLetter . $row . '" s="' . (8 + $pOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($occ['cnic'] ?? '—') . '</t></is></c>';
            case 'phone':
                return '<c r="' . $cLetter . $row . '" s="' . (8 + $pOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($occ['phone'] ?? '—') . '</t></is></c>';
            case 'booking-no':
                return '<c r="' . $cLetter . $row . '" s="' . (10 + $pOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($occ['booking_number'] ?? ($occ['booking_id'] ?? '—')) . '</t></is></c>';
            case 'client':
                return '<c r="' . $cLetter . $row . '" s="' . (9 + $pOffset) . '" t="inlineStr"><is><t>' . $xmlEscape($occ['client_name'] ?? '—') . '</t></is></c>';
            case 'room-typ':
                return '<c r="' . $cLetter . $row . '" s="10" t="inlineStr"><is><t>' . $xmlEscape($roomTypeDisplay) . '</t></is></c>';
            case 'room-no':
                $rStyle = $isPending ? 21 : 20;
                return '<c r="' . $cLetter . $row . '" s="' . $rStyle . '" t="inlineStr"><is><t>' . $xmlEscape($roomNoText . "\n" . $roomNoSub) . '</t></is></c>';
            case 'gender':
                if (!$occ) {
                    return '<c r="' . $cLetter . $row . '" s="' . (8 + $pOffset) . '" t="inlineStr"><is><t>—</t></is></c>';
                }
                $gStyle = $isFemale ? (13 + $pOffset) : (12 + $pOffset);
                return '<c r="' . $cLetter . $row . '" s="' . $gStyle . '" t="inlineStr"><is><t>' . $xmlEscape($gUpper) . '</t></is></c>';
        }
        return '<c r="' . $cLetter . $row . '" s="' . (8 + $pOffset) . '"/>';
    }

    private function streamRoomingMhtmlResponse(array $groupedRooms, array $activeCols, string $filterSummary, array $kpis, array $data, string $baseFilePart, string $thumbDir)
    {
        $totalColsCount = count($activeCols);
        $fileName       = $baseFilePart . '.xls';
        $boundary       = '----=_Part_Rooming_' . md5((string) microtime(true));

        return response()->streamDownload(function () use ($groupedRooms, $activeCols, $totalColsCount, $filterSummary, $kpis, $data, $thumbDir, $boundary) {
            $imagesToEmbed = [];
            $imgCounter    = 0;

            ob_start();
            echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
            echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
            echo '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Rooming Manifest</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
            echo '<style>
                br { mso-data-placement: same-cell; }
                body { font-family: Arial, Calibri, sans-serif; font-size: 11px; margin: 0; padding: 0; }
                table { border-collapse: collapse; table-layout: fixed; width: 100%; }
                th { background-color: #F1F5F9; color: #000000; font-weight: bold; border: 1px solid #000000; text-align: center; vertical-align: middle; height: 28px; font-size: 11px; padding: 4px; }
                td { border: 1px solid #000000; vertical-align: middle; padding: 5px; font-size: 11px; }
                .center { text-align: center; }
                .fw-bold { font-weight: bold; }
                .text-cell { mso-number-format: "\@"; }
                .title-header { background-color: #071527; color: #F3DC9B; font-size: 14px; font-weight: bold; text-align: center; height: 38px; border: 1px solid #000000; }
                .subtitle-header { background-color: #F8FAFC; color: #475569; font-size: 10px; font-style: italic; text-align: center; height: 22px; border: 1px solid #CBD5E1; }
                .kpi-th { background-color: #F1F5F9; color: #64748B; font-size: 10px; font-weight: bold; border: 1px solid #CBD5E1; text-align: center; height: 22px; }
                .kpi-td { background-color: #FFFFFF; color: #0F172A; font-size: 12px; font-weight: bold; border: 1px solid #CBD5E1; text-align: center; height: 26px; }
                .pending-row { background-color: #FFEDD5; }
                .room-typ-cell { background-color: #FFFFFF; font-weight: bold; text-align: center; }
                .room-no-assigned { background-color: #FFFFFF; color: #C00000; font-weight: bold; text-align: center; }
                .room-no-pending { background-color: #FFFFFF; color: #92400E; font-weight: bold; text-align: center; }
                .gender-male { color: #1E3A8A; font-weight: bold; }
                .gender-female { color: #9D174D; font-weight: bold; }
            </style></head><body><table><colgroup>';

            foreach ($activeCols as $cdef) {
                echo '<col style="width: ' . ($cdef['html_width'] ?? '100px') . ';">';
            }
            echo '</colgroup>';

            echo '<tr><td colspan="' . $totalColsCount . '" class="title-header">PIRWANI HAJJ GROUP (PVT) LTD. - OFFICIAL ROOMING LIST &amp; MANIFEST REPORT</td></tr>';
            echo '<tr><td colspan="' . $totalColsCount . '" class="subtitle-header">' . htmlspecialchars($filterSummary) . '</td></tr>';
            echo '<tr><td colspan="' . $totalColsCount . '" style="height: 8px; border: none; background: #FFFFFF;"></td></tr>';

            $kpiColsSpan = max(1, (int) floor($totalColsCount / 4));
            $remSpan     = max(1, $totalColsCount - ($kpiColsSpan * 3));
            echo '<tr>';
            for ($k = 0; $k < 4; $k++) {
                $span = ($k === 3) ? $remSpan : $kpiColsSpan;
                echo '<th colspan="' . $span . '" class="kpi-th">' . htmlspecialchars($kpis[$k]['label']) . '</th>';
            }
            echo '</tr><tr>';
            for ($k = 0; $k < 4; $k++) {
                $span = ($k === 3) ? $remSpan : $kpiColsSpan;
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
            $spannedKeys = ['room-typ', 'room-no'];

            foreach ($groupedRooms as $room) {
                $occupants = array_values($room['occupants'] ?? []);
                $totalOcc  = count($occupants);
                $rowspan   = max(1, $totalOcc);
                [$isPending, $roomTypeDisplay, $roomNoText, $roomNoSub] = $this->resolveRoomDisplayInfo($room);
                $rowClass = $isPending ? ' class="pending-row"' : '';

                $loopOcc = ($totalOcc === 0) ? [null] : $occupants;
                foreach ($loopOcc as $oIdx => $occ) {
                    echo '<tr style="height: 48px;"' . $rowClass . '>';
                    foreach (array_keys($activeCols) as $ck) {
                        if ($oIdx > 0 && in_array($ck, $spannedKeys, true)) {
                            continue;
                        }
                        $rsAttr   = ($oIdx === 0 && $rowspan > 1 && in_array($ck, $spannedKeys, true)) ? ' rowspan="' . $rowspan . '"' : '';
                        $gUpper   = $occ ? strtoupper((string) ($occ['gender'] ?? 'MALE')) : '—';
                        $isFemale = ($gUpper === 'FEMALE');

                        switch ($ck) {
                            case 'sr':
                                echo '<td class="center fw-bold">' . ($sr++) . '</td>';
                                break;
                            case 'picture':
                                $photoFile = null;
                                if ($occ && !empty($occ['photo'])) {
                                    $photoFile = $this->getFastThumbnail($occ['photo'], $thumbDir, 100, 120);
                                    if (!$photoFile && file_exists($occ['photo'])) {
                                        $photoFile = $occ['photo'];
                                    } elseif (!$photoFile && file_exists(public_path(ltrim($occ['photo'], '/\\')))) {
                                        $photoFile = public_path(ltrim($occ['photo'], '/\\'));
                                    }
                                }
                                if ($photoFile && file_exists($photoFile) && ($imgRaw = @file_get_contents($photoFile))) {
                                    $imgCounter++;
                                    $rawExt  = strtolower(pathinfo($photoFile, PATHINFO_EXTENSION)) ?: 'jpg';
                                    $ext     = in_array($rawExt, ['jfif', 'pjpeg', 'pjp']) ? 'jpg' : $rawExt;
                                    $mime    = ($ext === 'png') ? 'image/png' : (($ext === 'gif') ? 'image/gif' : 'image/jpeg');
                                    $imgItem = ['cid' => "photo_{$imgCounter}", 'filename' => "photo_{$imgCounter}.{$ext}", 'mime' => $mime, 'data' => base64_encode($imgRaw)];
                                    $imagesToEmbed[] = $imgItem;
                                    echo '<td class="center" style="padding:2px;"><img src="http://report.local/' . $imgItem['filename'] . '" width="36" height="42" style="width:36px;height:42px;object-fit:cover;display:block;margin:0 auto;" alt="Photo"></td>';
                                } else {
                                    echo '<td class="center" style="color:#94A3B8;">—</td>';
                                }
                                break;
                            case 'hajj-id':
                                echo '<td class="center fw-bold text-cell">' . htmlspecialchars(!empty($occ['hajj_id']) ? strtoupper($occ['hajj_id']) : '—') . '</td>';
                                break;
                            case 'hb':
                                echo '<td class="center fw-bold text-cell">' . htmlspecialchars(!empty($occ['hb_number']) ? strtoupper($occ['hb_number']) : '—') . '</td>';
                                break;
                            case 'name':
                                $val = $occ ? strtoupper((string) ($occ['name'] ?? '—')) : '(Empty Room - ' . ($room['total_capacity'] ?? 0) . ' Beds Available)';
                                echo '<td><strong>' . htmlspecialchars($val) . '</strong></td>';
                                break;
                            case 'given-name':
                                echo '<td>' . htmlspecialchars(strtoupper((string) ($occ['given_name'] ?? '—'))) . '</td>';
                                break;
                            case 'surname':
                                echo '<td>' . htmlspecialchars(strtoupper((string) ($occ['surname'] ?? '—'))) . '</td>';
                                break;
                            case 'father-name':
                                echo '<td>' . htmlspecialchars(strtoupper((string) ($occ['father_name'] ?? '—'))) . '</td>';
                                break;
                            case 'dob':
                                echo '<td class="center text-cell">' . htmlspecialchars(!empty($occ['dob']) ? date('d/m/Y', strtotime($occ['dob'])) : '—') . '</td>';
                                break;
                            case 'passport':
                                echo '<td class="center fw-bold text-cell">' . htmlspecialchars(strtoupper((string) ($occ['passport'] ?? '—'))) . '</td>';
                                break;
                            case 'passport-doi':
                                echo '<td class="center text-cell">' . htmlspecialchars(!empty($occ['date_of_issue']) ? date('d/m/Y', strtotime($occ['date_of_issue'])) : '—') . '</td>';
                                break;
                            case 'passport-exp':
                                echo '<td class="center text-cell">' . htmlspecialchars(!empty($occ['passport_expiry_date']) ? date('d/m/Y', strtotime($occ['passport_expiry_date'])) : '—') . '</td>';
                                break;
                            case 'cnic':
                                echo '<td class="center text-cell">' . htmlspecialchars($occ['cnic'] ?? '—') . '</td>';
                                break;
                            case 'phone':
                                echo '<td class="center text-cell">' . htmlspecialchars($occ['phone'] ?? '—') . '</td>';
                                break;
                            case 'booking-no':
                                echo '<td class="center fw-bold text-cell">' . htmlspecialchars($occ['booking_number'] ?? ($occ['booking_id'] ?? '—')) . '</td>';
                                break;
                            case 'client':
                                echo '<td>' . htmlspecialchars($occ['client_name'] ?? '—') . '</td>';
                                break;
                            case 'room-typ':
                                echo '<td class="room-typ-cell"' . $rsAttr . '>' . htmlspecialchars($roomTypeDisplay) . '</td>';
                                break;
                            case 'room-no':
                                $rCls = $isPending ? 'room-no-pending' : 'room-no-assigned';
                                echo '<td class="' . $rCls . '"' . $rsAttr . '>' . htmlspecialchars($roomNoText) . '<br><span style="font-size:9px;font-weight:normal;color:#555;">' . htmlspecialchars($roomNoSub) . '</span></td>';
                                break;
                            case 'gender':
                                $gCls = !$occ ? '' : ($isFemale ? ' gender-female' : ' gender-male');
                                echo '<td class="center' . $gCls . '">' . htmlspecialchars($gUpper) . '</td>';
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

    /**
     * Helper to create or fetch a lightweight cached JPEG thumbnail for high-speed rendering in PDF/Excel.
     * Converts .jfif / .webp / .png / oversized photos into cached .jpg thumbnails so DomPDF & Excel never drop them.
     */
    private function getFastThumbnail(?string $photoPath, string $thumbDir, int $maxW = 120, int $maxH = 140): ?string
    {
        $fullPath = $this->resolvePhotoPath($photoPath);
        if (!$fullPath) {
            return null;
        }

        $ext       = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $supported = ['jpg', 'jpeg', 'jfif', 'pjpeg', 'pjp', 'png', 'webp', 'gif', 'bmp'];
        if (!in_array($ext, $supported, true)) {
            return $fullPath;
        }

        $mtime     = filemtime($fullPath);
        $fileSize  = filesize($fullPath);
        $hash      = md5($fullPath . '_' . $mtime . "_{$maxW}x{$maxH}");
        $thumbPath = $thumbDir . '/' . $hash . '.jpg';

        if (file_exists($thumbPath) && filesize($thumbPath) > 0) {
            return $thumbPath;
        }

        // Only skip GD if it is ALREADY a small standard .jpg/.jpeg (never skip .jfif/.webp so DomPDF gets a .jpg)
        if ($fileSize <= 25600 && in_array($ext, ['jpg', 'jpeg'], true)) {
            return $fullPath;
        }

        try {
            $info      = @getimagesize($fullPath);
            $imageType = $info ? ($info[2] ?? null) : null;
            $srcImg    = null;

            if ($imageType === IMAGETYPE_JPEG || in_array($ext, ['jpg', 'jpeg', 'jfif', 'pjpeg', 'pjp'], true)) {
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
                $rawContent = @file_get_contents($fullPath);
                if ($rawContent) {
                    $srcImg = @imagecreatefromstring($rawContent);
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

    /**
     * Resolve Pilgrim IDs from any user input string (Haji IDs, HB numbers, Passports, Booking refs, Names)
     */
    private function resolvePilgrimsFromInput(?string $input, array $existingIds = []): array
    {
        $personIds = $existingIds;
        if (empty($input)) {
            return array_values(array_unique(array_filter($personIds)));
        }

        $rawTokens = preg_split('/[,;\/\n\r]+/', trim($input), -1, PREG_SPLIT_NO_EMPTY);
        $allTokens = [];

        foreach ($rawTokens as $rt) {
            $rt = trim($rt);
            if (empty($rt)) continue;

            // Check if token is a range: e.g. 27001-27003 or PW27001-PW27003
            if (preg_match('/^(?:PW)?(?:27)?(\d+)\s*[-–—to]+\s*(?:PW)?(?:27)?(\d+)$/i', $rt, $rm)) {
                $start = min((int)$rm[1], (int)$rm[2]);
                $end = max((int)$rm[1], (int)$rm[2]);
                if (($end - $start) <= 50) {
                    for ($n = $start; $n <= $end; $n++) {
                        $allTokens[] = (string)$n;
                    }
                    continue;
                }
            }

            // Handle space separated "PW 27001" or "HB 0005"
            $spaceParts = preg_split('/\s+/', $rt, -1, PREG_SPLIT_NO_EMPTY);
            if (count($spaceParts) === 2 && (preg_match('/^(?:PW|HB|BK)$/i', $spaceParts[0]) && preg_match('/^\d+$/', $spaceParts[1]))) {
                $allTokens[] = $spaceParts[0] . $spaceParts[1];
            } elseif (count($spaceParts) > 1 && !preg_match('/[a-z]{3,}/i', $rt)) {
                foreach ($spaceParts as $sp) {
                    $allTokens[] = $sp;
                }
            } else {
                $allTokens[] = $rt;
            }
        }

        $allTokens = array_unique(array_filter($allTokens));

        $candidateHajjIds    = [];
        $candidateHbNumbers  = [];
        $candidatePassports  = [];
        $candidatePersonIds  = [];
        $candidateBookingIds = [];
        $nameTerms           = [];

        foreach ($allTokens as $token) {
            $cleanToken   = trim($token);
            $upper        = strtoupper($cleanToken);
            $noPunct      = preg_replace('/[^A-Za-z0-9]/', '', $cleanToken);
            $upperNoPunct = strtoupper($noPunct);

            // 1. HB Number (e.g. HB0005, HB 5, HB-0005)
            if (preg_match('/^HB\s*[-_]?\s*(\d+)$/i', $cleanToken, $m)) {
                $candidateHbNumbers[] = 'HB' . str_pad((int)$m[1], 4, '0', STR_PAD_LEFT);
                continue;
            }

            // 2. Booking Reference (e.g. BK-1, Booking #1)
            if (preg_match('/^(?:BK|BOOKING)\s*[-_#]?\s*(\d+)$/i', $cleanToken, $m)) {
                $candidateBookingIds[] = (int)$m[1];
                continue;
            }

            // 3. Hajj ID format: e.g. PW27001, PW-27001, 27001, or 001
            if (preg_match('/^(?:PW)?\s*[-_]?\s*(?:27)?\s*[-_]?\s*(\d{1,5})$/i', $cleanToken, $m)) {
                $num = (int)$m[1];
                $candidateHajjIds[] = 'PW27' . str_pad($num, 3, '0', STR_PAD_LEFT);
                $candidateHajjIds[] = 'PW' . $num;
                $candidateHajjIds[] = 'PW27' . $num;
                $candidateHajjIds[] = '27' . str_pad($num, 3, '0', STR_PAD_LEFT);
                $candidateHajjIds[] = (string)$num;
                $candidateHajjIds[] = $upperNoPunct;
                $candidateHajjIds[] = $cleanToken;
                // If small number > 100, could also be a direct person ID
                if ($num > 100 && $num < 27000) {
                    $candidatePersonIds[] = $num;
                }
                continue;
            }

            // 4. Passport or direct code
            $candidatePassports[] = $upper;
            $candidatePassports[] = $cleanToken;

            if (is_numeric($cleanToken)) {
                $candidatePersonIds[] = (int)$cleanToken;
            }

            if (strlen($cleanToken) >= 3 && !is_numeric($cleanToken)) {
                $nameTerms[] = $cleanToken;
            }
        }

        $candidateHajjIds    = array_unique(array_filter($candidateHajjIds));
        $candidateHbNumbers  = array_unique(array_filter($candidateHbNumbers));
        $candidatePassports  = array_unique(array_filter($candidatePassports));
        $candidatePersonIds  = array_unique(array_filter($candidatePersonIds));
        $candidateBookingIds = array_unique(array_filter($candidateBookingIds));

        $matchedPersons = BookingPerson::whereHas('booking', function ($bq) {
            $bq->whereNull('deleted_at')
               ->whereNotIn('status', ['cancelled', 'rejected']);
        })->where(function ($q) use (
            $candidateHajjIds,
            $candidateHbNumbers,
            $candidatePassports,
            $candidatePersonIds,
            $candidateBookingIds,
            $nameTerms
        ) {
            $hasWhere = false;
            if (!empty($candidateHajjIds)) {
                $cleanIds = array_values(array_unique(array_map(function($v) {
                    return strtolower(preg_replace('/[^a-z0-9]/i', '', $v));
                }, $candidateHajjIds)));

                $q->where(function($hq) use ($candidateHajjIds, $cleanIds) {
                    $hq->whereIn('hajj_id', $candidateHajjIds)
                       ->orWhereIn(DB::raw("LOWER(REPLACE(REPLACE(REPLACE(COALESCE(hajj_id, ''), ' ', ''), '-', ''), '_', ''))"), $cleanIds);
                });
                $hasWhere = true;
            }
            if (!empty($candidateHbNumbers)) {
                $hasWhere ? $q->orWhereIn('hb_number', $candidateHbNumbers) : $q->whereIn('hb_number', $candidateHbNumbers);
                $hasWhere = true;
            }
            if (!empty($candidatePassports)) {
                $hasWhere ? $q->orWhereIn('passport_number', $candidatePassports) : $q->whereIn('passport_number', $candidatePassports);
                $hasWhere = true;
            }
            if (!empty($candidateBookingIds)) {
                $hasWhere ? $q->orWhereIn('booking_id', $candidateBookingIds) : $q->whereIn('booking_id', $candidateBookingIds);
                $hasWhere = true;
            }
            if (!empty($candidatePersonIds)) {
                $hasWhere ? $q->orWhereIn('id', $candidatePersonIds) : $q->whereIn('id', $candidatePersonIds);
                $hasWhere = true;
            }
            foreach ($nameTerms as $nt) {
                $hasWhere ? $q->orWhere('full_name', 'LIKE', '%' . $nt . '%') : $q->where('full_name', 'LIKE', '%' . $nt . '%');
                $hasWhere = true;
            }
        })->pluck('id')->toArray();

        // Fallback: If no match found through active booking scope, check BookingPerson table directly
        if (empty($matchedPersons) && (!empty($candidateHajjIds) || !empty($candidatePersonIds) || !empty($candidatePassports))) {
            $matchedPersons = BookingPerson::where(function ($q) use ($candidateHajjIds, $candidatePersonIds, $candidatePassports) {
                if (!empty($candidateHajjIds)) {
                    $cleanIds = array_values(array_unique(array_map(function($v) {
                        return strtolower(preg_replace('/[^a-z0-9]/i', '', $v));
                    }, $candidateHajjIds)));

                    $q->where(function($hq) use ($candidateHajjIds, $cleanIds) {
                        $hq->whereIn('hajj_id', $candidateHajjIds)
                           ->orWhereIn(DB::raw("LOWER(REPLACE(REPLACE(REPLACE(COALESCE(hajj_id, ''), ' ', ''), '-', ''), '_', ''))"), $cleanIds);
                    });
                }
                if (!empty($candidatePersonIds)) {
                    $q->orWhereIn('id', $candidatePersonIds);
                }
                if (!empty($candidatePassports)) {
                    $q->orWhereIn('passport_number', $candidatePassports);
                }
            })->pluck('id')->toArray();
        }

        return array_values(array_unique(array_merge($personIds, $matchedPersons)));
    }

    /**
     * AJAX Live Lookup for Pilgrims by Haji ID, HB number, Passport, or Name
     */
    public function lookupPilgrims(Request $request)
    {
        $this->authorize('rooming_list_report_view');
        $term = trim($request->get('term', ''));
        if (empty($term)) {
            return response()->json(['success' => true, 'pilgrims' => [], 'count' => 0]);
        }

        $personIds = $this->resolvePilgrimsFromInput($term);
        if (empty($personIds)) {
            return response()->json(['success' => true, 'pilgrims' => [], 'count' => 0]);
        }

        $persons = BookingPerson::with(['roomAllocations', 'booking.hotels'])
            ->whereIn('id', $personIds)
            ->get();

        $list = [];
        foreach ($persons as $p) {
            $latestAlloc = $p->roomAllocations->last();
            $bHotel = $p->booking?->hotels?->first();
            $rNum = $latestAlloc?->room_number ?: ($p->room_number ?: ($bHotel?->room_number ?: null));
            $isPending = empty($rNum) || in_array(strtoupper(trim((string)$rNum)), ['PENDING', 'UNASSIGNED', '—', '-']);

            $list[] = [
                'id'              => $p->id,
                'name'            => $p->full_name ?: trim(($p->given_name ?? '') . ' ' . ($p->surname ?? 'Pilgrim')),
                'hajj_id'         => $p->hajj_id ?: '—',
                'hb_number'       => $p->hb_number ?: ($p->booking ? 'HB' . str_pad($p->booking->id, 4, '0', STR_PAD_LEFT) : '—'),
                'passport_number' => $p->passport_number ?: '—',
                'gender'          => $p->gender ?: 'Male',
                'booking_id'      => $p->booking_id,
                'hotel_name'      => $latestAlloc?->hotel_name ?: ($p->hotel_name ?: ($bHotel?->hotel_name ?: 'Anjum Makkah')),
                'room_number'     => $isPending ? '' : $rNum,
                'room_type'       => $latestAlloc?->room_type ?: ($p->room_type ?: ($bHotel?->room_type ? ucfirst($bHotel->room_type) : 'Quad')),
                'location'        => $latestAlloc?->location ?: ($p->location ?: ($bHotel?->location ?: 'makkah')),
                'is_pending'      => $isPending,
            ];
        }

        return response()->json([
            'success'  => true,
            'pilgrims' => $list,
            'count'    => count($list),
        ]);
    }

    /**
     * Assign Selected Pilgrims (via Checkboxes or Haji ID) to a Room
     */
    public function assignRoom(Request $request)
    {
        $this->authorize('rooming_list_assign');
        $request->validate([
            'person_ids'   => 'nullable|array',
            'haji_ids'     => 'nullable|string',
            'hotel_name'   => 'nullable|string|max:191',
            'room_number'  => 'nullable|string|max:100',
            'room_type'    => 'nullable|string|max:100',
            'location'     => 'nullable|string|max:100',
            'gender'       => 'nullable|string|max:50',
        ]);

        // Resolve pilgrims from both haji_ids and person_ids
        $personIds = [];
        if (!empty($request->haji_ids)) {
            $personIds = $this->resolvePilgrimsFromInput($request->haji_ids);
        }
        if (!empty($request->person_ids)) {
            $cbIds = array_values(array_unique(array_filter((array)$request->person_ids)));
            $personIds = array_values(array_unique(array_merge($personIds, $cbIds)));
        }

        if (empty($personIds)) {
            $errMsg = "Please select at least one pilgrim or provide valid Haji ID(s) to assign.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errMsg], 422);
            }
            return back()->with('error', $errMsg);
        }

        $hotelName  = trim((string)$request->hotel_name);
        $rawRoomNo  = trim((string)$request->room_number);
        $roomNumber = (!empty($rawRoomNo) && !in_array(strtoupper($rawRoomNo), ['PENDING', 'UNASSIGNED', '—', '-'])) ? $rawRoomNo : 'PENDING';
        $roomType   = $request->room_type ? ucfirst(trim($request->room_type)) : 'Quad';
        $location   = $request->location ? strtolower(trim($request->location)) : 'makkah';
        $gender     = $request->gender ? trim($request->gender) : 'Any';

        if (empty($location) || $location === 'unassigned') {
            $location = 'makkah';
        }

        // If hotelName is empty or placeholder, resolve a valid registered hotel
        $isInvalidHotel = empty($hotelName) || in_array(strtolower($hotelName), [
            'pending room allocation',
            'pending allocation',
            'unassigned',
            'unspecified hotel',
            '—',
            '-'
        ]);

        if ($isInvalidHotel) {
            $firstPerson = BookingPerson::with('booking.hotels')->find($personIds[0] ?? 0);
            $matchedBHotel = $firstPerson?->booking?->hotels?->first(fn($h) => strtolower($h->location) === $location && !empty($h->hotel_name));
            if (!$matchedBHotel) {
                $matchedBHotel = $firstPerson?->booking?->hotels?->first(fn($h) => !empty($h->hotel_name));
            }
            if ($matchedBHotel && !empty($matchedBHotel->hotel_name)) {
                $hotelName = $matchedBHotel->hotel_name;
            } else {
                $firstRegHotel = Hotel::where(function($q) use ($location) {
                    $q->whereRaw('LOWER(TRIM(place)) = ?', [$location])
                      ->orWhereRaw('LOWER(TRIM(city)) = ?', [$location]);
                })->first();
                if (!$firstRegHotel) {
                    $firstRegHotel = Hotel::orderBy('name')->first();
                }
                $hotelName = $firstRegHotel ? $firstRegHotel->name : ($location === 'madinah' ? 'NUSK AL HIJRA' : 'Anjum Makkah');
            }
        }

        $updatedCount = 0;
        $batchRoomGroupId = 'rg_' . ($roomNumber === 'PENDING' ? 'pnd_' : 'rm_') . time() . '_' . mt_rand(100, 999);

        foreach ($personIds as $pid) {
            if (is_numeric($pid)) {
                $person = BookingPerson::find($pid);
                if ($person) {
                    // Update or create allocation for this person at this specific location & hotel stage
                    $allocation = BookingPersonRoomAllocation::where('booking_person_id', $person->id)
                        ->where(function ($q) use ($location, $hotelName) {
                            $q->where('location', $location)
                              ->orWhereRaw('LOWER(TRIM(hotel_name)) = ?', [strtolower(trim($hotelName))]);
                        })->first();

                    if (!$allocation) {
                        $allocation = new BookingPersonRoomAllocation();
                        $allocation->booking_id = $person->booking_id;
                        $allocation->booking_person_id = $person->id;
                    }

                    $allocation->location      = $location;
                    $allocation->hotel_name    = $hotelName;
                    $allocation->room_number   = $roomNumber;
                    $allocation->room_group_id = $batchRoomGroupId;
                    $allocation->room_type     = $roomType;
                    $allocation->gender        = $gender;
                    $allocation->save();

                    // Clean up any old duplicate or unassigned allocations for this person at this stage
                    BookingPersonRoomAllocation::where('booking_person_id', $person->id)
                        ->where(function ($q) use ($location) {
                            $q->where('location', $location)
                              ->orWhere('location', 'unassigned')
                              ->orWhereNull('location');
                        })
                        ->where('id', '!=', $allocation->id)
                        ->delete();

                    // Sync to person model
                    $person->room_number   = $roomNumber;
                    $person->room_group_id = $batchRoomGroupId;
                    $person->room_type     = $roomType;
                    $person->hotel_name    = $hotelName;
                    $person->location      = $location;
                    $person->room_gender   = $gender;
                    $person->save();

                    $updatedCount++;

                    // Sync/Ensure BookingHotel on this booking
                    $bHotel = BookingHotel::where('booking_id', $person->booking_id)
                        ->where(function ($q) use ($location, $hotelName) {
                            $q->where('location', $location)
                              ->orWhereRaw('LOWER(TRIM(hotel_name)) = ?', [strtolower(trim($hotelName))]);
                        })->first();

                    if ($bHotel) {
                        $bHotel->hotel_name  = $hotelName;
                        if (!empty($roomNumber)) {
                            $bHotel->room_number = $roomNumber;
                        }
                        $bHotel->room_type   = strtolower($roomType);
                        $bHotel->gender      = $gender;
                        $bHotel->save();
                    } else {
                        BookingHotel::create([
                            'booking_id'   => $person->booking_id,
                            'location'     => $location,
                            'hotel_name'   => $hotelName,
                            'room_type'    => strtolower($roomType),
                            'room_number'  => $roomNumber,
                            'gender'       => $gender,
                            'no_of_nights' => 1,
                            'no_of_rooms'  => 1,
                        ]);
                    }
                }
            }
        }

        // Maintain capacity in hotel_room_capacities if room number is provided
        if (!empty($roomNumber)) {
            $capRecord = HotelRoomCapacity::whereRaw('LOWER(TRIM(hotel_name)) = ?', [strtolower($hotelName)])
                ->whereRaw('LOWER(TRIM(room_number)) = ?', [strtolower($roomNumber)])
                ->first();

            if (!$capRecord) {
                $baseCap = HotelRoomCapacity::resolveCapacity($hotelName, $roomNumber, $roomType, $location);
                $capRecord = new HotelRoomCapacity();
                $capRecord->hotel_name = $hotelName;
                $capRecord->room_number = $roomNumber;
                $capRecord->room_type = $roomType;
                $capRecord->location = $location;
                $capRecord->gender = $gender;
                $capRecord->bed_capacity = max(count($personIds), $baseCap);
                $capRecord->save();
            } elseif ($capRecord->bed_capacity < count($personIds)) {
                $capRecord->bed_capacity = count($personIds);
                $capRecord->save();
            }
        }

        $successMsg = !empty($roomNumber) 
            ? "{$updatedCount} Pilgrim(s) assigned to Room {$roomNumber} ({$hotelName} - {$roomType}) successfully!"
            : "{$updatedCount} Pilgrim(s) assigned to {$hotelName} ({$roomType} - Room: Pending) successfully!";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
            ]);
        }

        return back()->with('success', $successMsg);
    }

    /**
     * Bulk Unassign Selected Pilgrims from Rooms (Move back to Pending)
     */
    public function unassignRoom(Request $request)
    {
        $this->authorize('rooming_list_assign');
        $personIds     = $request->person_ids ? (array)$request->person_ids : [];
        $allocationIds = $request->allocation_ids ? (array)$request->allocation_ids : [];
        $hotelName     = $request->hotel_name ? trim($request->hotel_name) : null;
        $roomNumber    = $request->room_number ? trim($request->room_number) : null;
        $location      = $request->location ? trim($request->location) : null;

        $unassignedCount = 0;
        $affectedBookings = [];

        if (!empty($allocationIds)) {
            // Unassign by specific allocation IDs
            $allocs = BookingPersonRoomAllocation::whereIn('id', $allocationIds)->get();
            foreach ($allocs as $al) {
                $bId = $al->booking_id;
                $p = BookingPerson::find($al->booking_person_id);
                if ($p && $p->hotel_name === $al->hotel_name && $p->room_number === $al->room_number) {
                    $otherAlloc = BookingPersonRoomAllocation::where('booking_person_id', $p->id)
                        ->where('id', '!=', $al->id)
                        ->latest()
                        ->first();
                    if ($otherAlloc) {
                        $p->room_number   = $otherAlloc->room_number;
                        $p->room_group_id = $otherAlloc->room_group_id;
                        $p->room_type     = $otherAlloc->room_type;
                        $p->hotel_name    = $otherAlloc->hotel_name;
                        $p->location      = $otherAlloc->location;
                        $p->room_gender   = $otherAlloc->gender;
                    } else {
                        $p->room_number   = null;
                        $p->room_group_id = null;
                        $p->room_type     = null;
                        $p->hotel_name    = null;
                        $p->room_gender   = null;
                    }
                    $p->save();
                }
                $al->delete();
                $unassignedCount++;
                if ($bId) $affectedBookings[$bId] = true;
            }
        } elseif (!empty($hotelName) && !empty($roomNumber) && !empty($personIds)) {
            // Unassign specific room & hotel for given pilgrims
            $allocs = BookingPersonRoomAllocation::whereIn('booking_person_id', $personIds)
                ->where('hotel_name', $hotelName)
                ->where('room_number', $roomNumber)
                ->get();
            foreach ($allocs as $al) {
                $bId = $al->booking_id;
                $p = BookingPerson::find($al->booking_person_id);
                if ($p && $p->hotel_name === $al->hotel_name && $p->room_number === $al->room_number) {
                    $otherAlloc = BookingPersonRoomAllocation::where('booking_person_id', $p->id)
                        ->where('id', '!=', $al->id)
                        ->latest()
                        ->first();
                    if ($otherAlloc) {
                        $p->room_number   = $otherAlloc->room_number;
                        $p->room_group_id = $otherAlloc->room_group_id;
                        $p->room_type     = $otherAlloc->room_type;
                        $p->hotel_name    = $otherAlloc->hotel_name;
                        $p->location      = $otherAlloc->location;
                        $p->room_gender   = $otherAlloc->gender;
                    } else {
                        $p->room_number   = null;
                        $p->room_group_id = null;
                        $p->room_type     = null;
                        $p->hotel_name    = null;
                        $p->room_gender   = null;
                    }
                    $p->save();
                }
                $al->delete();
                $unassignedCount++;
                if ($bId) $affectedBookings[$bId] = true;
            }
        } elseif (!empty($personIds)) {
            // Fallback: unassign pilgrims
            foreach ($personIds as $pid) {
                if (is_numeric($pid)) {
                    $person = BookingPerson::find($pid);
                    if ($person) {
                        $bId = $person->booking_id;
                        BookingPersonRoomAllocation::where('booking_person_id', $person->id)->delete();
                        $person->room_number   = null;
                        $person->room_group_id = null;
                        $person->room_type     = null;
                        $person->hotel_name    = null;
                        $person->room_gender   = null;
                        $person->save();
                        $unassignedCount++;
                        if ($bId) $affectedBookings[$bId] = true;
                    }
                }
            }
        }

        // For affected bookings: if no person in this booking has an assigned room, clear room_number on BookingHotel
        foreach (array_keys($affectedBookings) as $bId) {
            $hasAssignedPersons = BookingPersonRoomAllocation::where('booking_id', $bId)
                ->whereNotNull('room_number')
                ->where('room_number', '!=', '')
                ->where('room_number', '!=', 'PENDING')
                ->where('room_number', '!=', 'UNASSIGNED')
                ->exists();

            if (!$hasAssignedPersons) {
                BookingHotel::where('booking_id', $bId)->update(['room_number' => null]);
            }
        }

        $successMsg = "{$unassignedCount} Pilgrim allocation(s) moved to Pending Room Allocation.";
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
            ]);
        }

        return back()->with('success', $successMsg);
    }

    /**
     * Shared filter logic for Web view, PDF export, and Excel export
     * (Includes ALL pilgrims from ALL active bookings)
     */
    private function getFilteredRoomingData(Request $request): array
    {
        $rawHotelFilter = $request->get('hotel_name');
        if (is_array($rawHotelFilter)) {
            $hotelFilter = array_values(array_filter(array_map('trim', $rawHotelFilter)));
        } elseif (!empty($rawHotelFilter) && $rawHotelFilter !== 'all') {
            $hotelFilter = [trim($rawHotelFilter)];
        } else {
            $hotelFilter = [];
        }

        $cleanHotelFilter = [];
        foreach ($hotelFilter as $hf) {
            $cleanHf = trim(preg_replace('/\s*\([^)]*\)/', '', (string)$hf));
            if (!empty($cleanHf)) {
                $cleanHotelFilter[] = $cleanHf;
            }
            $cleanHotelFilter[] = $hf;
        }
        $cleanHotelFilter = array_values(array_unique($cleanHotelFilter));

        $hotelMatchesFilter = function (?string $name) use ($cleanHotelFilter): bool {
            if (empty($cleanHotelFilter)) {
                return true;
            }
            if (empty($name)) {
                return false;
            }
            foreach ($cleanHotelFilter as $hf) {
                if (stripos($name, $hf) !== false) {
                    return true;
                }
            }
            return false;
        };

        $locationFilter = $request->get('location');
        $targetLoc      = (!empty($locationFilter) && $locationFilter !== 'all') ? strtolower(trim($locationFilter)) : null;
        $roomTypeFilter = $request->get('room_type');
        $statusFilter   = $request->get('status'); // all, available, full, overbooked, unassigned
        $ticketStatus   = $request->get('ticket_status', 'all'); // on_ticket, without_ticket
        $search         = $request->get('search');
        $fromDate       = $request->get('from_date');
        $toDate         = $request->get('to_date');
        $viewMode       = $request->get('view', 'manifest');

        // Query active bookings
        $bookingQuery = Booking::with([
            'client',
            'company',
            'persons.roomAllocations',
            'hotels'
        ])->whereNull('deleted_at')
          ->whereNotIn('status', ['cancelled', 'rejected']);

        if (!empty($ticketStatus) && $ticketStatus !== 'all') {
            if ($ticketStatus === 'without_ticket') {
                $bookingQuery->whereHas('persons', function ($pq) {
                    $pq->where('ticket_status', 'without_ticket');
                });
            } elseif ($ticketStatus === 'on_ticket') {
                $bookingQuery->whereHas('persons', function ($pq) {
                    $pq->where(function ($q) {
                        $q->where('ticket_status', 'on_ticket')
                          ->orWhereNull('ticket_status')
                          ->orWhere('ticket_status', '');
                    });
                });
            }
        }

        if (!empty($cleanHotelFilter)) {
            $bookingQuery->where(function ($bq) use ($cleanHotelFilter) {
                $bq->whereHas('hotels', function ($hq) use ($cleanHotelFilter) {
                    $hq->where(function ($q) use ($cleanHotelFilter) {
                        foreach ($cleanHotelFilter as $hf) {
                            $q->orWhere('hotel_name', 'LIKE', '%' . $hf . '%');
                        }
                    });
                })->orWhereHas('persons.roomAllocations', function ($raq) use ($cleanHotelFilter) {
                    $raq->where(function ($q) use ($cleanHotelFilter) {
                        foreach ($cleanHotelFilter as $hf) {
                            $q->orWhere('hotel_name', 'LIKE', '%' . $hf . '%');
                        }
                    });
                });
            });
        }

        if (!empty($targetLoc)) {
            $bookingQuery->where(function ($bq) use ($targetLoc) {
                $bq->whereHas('hotels', function ($hq) use ($targetLoc) {
                    $hq->whereRaw('LOWER(location) = ?', [$targetLoc]);
                })->orWhereHas('persons.roomAllocations', function ($raq) use ($targetLoc) {
                    $raq->whereRaw('LOWER(location) = ?', [$targetLoc]);
                });
            });
        }

        if (!empty($search)) {
            $term = '%' . $search . '%';
            $bookingQuery->where(function ($bq) use ($term) {
                $bq->where('voucher_number', 'LIKE', $term)
                   ->orWhere('passport_number', 'LIKE', $term)
                   ->orWhereHas('client', function ($cq) use ($term) {
                       $cq->where('name', 'LIKE', $term)
                          ->orWhere('passport_number', 'LIKE', $term);
                   })
                   ->orWhereHas('persons', function ($pq) use ($term) {
                       $pq->where('full_name', 'LIKE', $term)
                          ->orWhere('passport_number', 'LIKE', $term)
                          ->orWhere('cnic', 'LIKE', $term)
                          ->orWhere('hajj_id', 'LIKE', $term)
                          ->orWhere('hb_number', 'LIKE', $term)
                          ->orWhere('room_number', 'LIKE', $term)
                          ->orWhereHas('roomAllocations', function ($raq) use ($term) {
                              $raq->where('room_number', 'LIKE', $term)
                                 ->orWhere('hotel_name', 'LIKE', $term);
                          });
                   })
                   ->orWhereHas('hotels', function ($hq) use ($term) {
                       $hq->where('room_number', 'LIKE', $term)
                          ->orWhere('hotel_name', 'LIKE', $term);
                   });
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
            $bookingQuery->whereIn('package_id', $packageFilter);
        }

        // Date-wise Filter (Departure/Arrival, Hotel Check-in/out, or Booking Date)
        if (!empty($fromDate)) {
            $bookingQuery->where(function ($q) use ($fromDate) {
                $q->whereDate('departure_date', '>=', $fromDate)
                  ->orWhereDate('created_at', '>=', $fromDate)
                  ->orWhereHas('hotels', function ($hq) use ($fromDate) {
                      $hq->whereDate('check_in', '>=', $fromDate);
                  });
            });
        }
        if (!empty($toDate)) {
            $bookingQuery->where(function ($q) use ($toDate) {
                $q->whereDate('arrival_date', '<=', $toDate)
                  ->orWhereDate('departure_date', '<=', $toDate)
                  ->orWhereDate('created_at', '<=', $toDate)
                  ->orWhereHas('hotels', function ($hq) use ($toDate) {
                      $hq->whereDate('check_out', '<=', $toDate);
                  });
            });
        }

        $allBookings = $bookingQuery->orderBy('id', 'asc')->get();

        // Preload and index all HotelRoomCapacity records into a high-speed O(1) hash map
        $allCapacities = HotelRoomCapacity::all();
        $capacityLookup = [];
        foreach ($allCapacities as $rc) {
            $numVariants = HotelRoomCapacity::normalizeRoomNumber((string)$rc->room_number);
            $rNorm = HotelRoomCapacity::normalizeHotelString($rc->hotel_name);
            $lNorm = strtolower(trim((string)$rc->location));
            foreach ($numVariants as $v) {
                if (!empty($rNorm)) {
                    $capacityLookup["{$v}__hotel__{$rNorm}"] = $rc;
                }
                if (!empty($lNorm)) {
                    $capacityLookup["{$v}__loc__{$lNorm}"] = $rc;
                }
                if (!isset($capacityLookup["{$v}__any"])) {
                    $capacityLookup["{$v}__any"] = $rc;
                }
            }
        }

        // Preload active room types into an O(1) capacity lookup map
        $allRoomTypes = RoomType::where('status', 'active')->get();
        $roomTypeCapacityMap = [];
        foreach ($allRoomTypes as $t) {
            $nKey = strtolower(trim((string)$t->name));
            $cKey = strtolower(trim((string)$t->code));
            if ($t->capacity > 0) {
                if ($nKey) $roomTypeCapacityMap[$nKey] = (int)$t->capacity;
                if ($cKey) $roomTypeCapacityMap[$cKey] = (int)$t->capacity;
            }
        }

        $groupedRooms = [];
        $unassignedOccupants = [];
        $alreadyAddedPersonIds = []; // Track persons added to prevent duplicates

        $addGroupedRoomOccupant = function (
            array &$groupedRooms,
            array $occData,
            string $displayRoomNo,
            string $hName,
            string $loc,
            string $rType,
            string $rGender,
            $cIn,
            $cOut,
            $bId,
            $p,
            $roomGroupId = null
        ) use ($capacityLookup, $roomTypeCapacityMap) {
            $isPendingRoom = (strtoupper(trim($displayRoomNo)) === 'PENDING' || empty($displayRoomNo));
            $cleanDisplayNo = $isPendingRoom ? 'PENDING' : $displayRoomNo;
            $occData['room_number'] = $cleanDisplayNo;
            $occData['hotel_name'] = $hName;
            $occData['location'] = $loc;
            $occData['room_type'] = $rType;
            $occData['is_assigned'] = true;

            if ($isPendingRoom) {
                $groupTag = !empty($roomGroupId) ? $roomGroupId : ('b_' . $bId . '_' . strtolower($rType));
                $groupKey = strtolower($loc . '___' . $hName . '___pending___' . $groupTag);
            } else {
                $groupKey = strtolower($loc . '___' . $hName . '___' . $cleanDisplayNo);
            }

            if (!isset($groupedRooms[$groupKey])) {
                $customCap = null;
                if (!$isPendingRoom) {
                    $variants = HotelRoomCapacity::normalizeRoomNumber($cleanDisplayNo);
                    $normHotel = HotelRoomCapacity::normalizeHotelString($hName);
                    $normLoc = strtolower(trim((string)$loc));

                    // O(1) Lookup: Match room + hotel first
                    if (!empty($normHotel)) {
                        foreach ($variants as $v) {
                            if (isset($capacityLookup["{$v}__hotel__{$normHotel}"])) {
                                $customCap = $capacityLookup["{$v}__hotel__{$normHotel}"];
                                break;
                            }
                        }
                    }
                    // O(1) Lookup: Match room + location second
                    if (!$customCap && !empty($normLoc)) {
                        foreach ($variants as $v) {
                            if (isset($capacityLookup["{$v}__loc__{$normLoc}"])) {
                                $customCap = $capacityLookup["{$v}__loc__{$normLoc}"];
                                break;
                            }
                        }
                    }
                    // O(1) Lookup: Match room number any
                    if (!$customCap) {
                        foreach ($variants as $v) {
                            if (isset($capacityLookup["{$v}__any"])) {
                                $customCap = $capacityLookup["{$v}__any"];
                                break;
                            }
                        }
                    }
                }

                $baseCap = 2;
                if ($customCap && $customCap->bed_capacity > 0) {
                    $baseCap = (int) $customCap->bed_capacity;
                } else {
                    $normType = strtolower(trim((string)$rType));
                    if (isset($roomTypeCapacityMap[$normType])) {
                        $baseCap = $roomTypeCapacityMap[$normType];
                    } else {
                        $baseCap = match ($normType) {
                            'single'            => 1,
                            'double'            => 2,
                            'triple'            => 3,
                            'quad'              => 4,
                            'quint'             => 5,
                            'sharing'           => 4,
                            'suite'             => 2,
                            'executive_suite'   => 2,
                            'family_room'       => 4,
                            'studio'            => 2,
                            default             => 2,
                        };
                    }
                }

                $extraBeds = $customCap ? (int) $customCap->extra_beds : 0;
                $effectiveCap = max(1, $baseCap);
                $roomGender = !empty($customCap->gender) && $customCap->gender !== 'Any' ? $customCap->gender : $rGender;

                $groupedRooms[$groupKey] = [
                    'hotel_name'      => $hName,
                    'room_number'     => $cleanDisplayNo,
                    'room_type'       => $rType,
                    'room_gender'     => $roomGender,
                    'location'        => $loc,
                    'is_assigned'     => true,
                    'capacity_id'     => $customCap ? $customCap->id : null,
                    'base_capacity'   => $baseCap,
                    'extra_beds'      => $extraBeds,
                    'total_capacity'  => $effectiveCap,
                    'occupied_beds'   => 0,
                    'available_beds'  => $effectiveCap,
                    'is_full'         => false,
                    'is_overbooked'   => false,
                    'notes'           => $customCap ? $customCap->notes : null,
                    'occupants'       => [],
                    'check_in_min'    => $cIn,
                    'check_out_max'   => $cOut,
                    'booking_ids'     => [],
                    'latest_activity' => 0,
                ];
            }

            $groupedRooms[$groupKey]['occupied_beds']++;
            if (!in_array($bId, $groupedRooms[$groupKey]['booking_ids'])) {
                $groupedRooms[$groupKey]['booking_ids'][] = $bId;
            }
            $groupedRooms[$groupKey]['occupants'][] = $occData;

            $pActivity = $p->updated_at ? $p->updated_at->timestamp : ($p->created_at ? $p->created_at->timestamp : 0);
            if ($pActivity > ($groupedRooms[$groupKey]['latest_activity'] ?? 0)) {
                $groupedRooms[$groupKey]['latest_activity'] = $pActivity;
            }
        };

        $isFilteredByHotelOrLoc = (!empty($cleanHotelFilter) || !empty($targetLoc));

        foreach ($allBookings as $b) {
            $persons = $b->persons;
            
            // If booking has no persons created yet, generate virtual representation
            if (!$persons || $persons->count() === 0) {
                $pax = max(1, (int) ($b->no_of_pax ?: 1));
                $persons = collect();
                for ($i = 1; $i <= $pax; $i++) {
                    $p = new BookingPerson([
                        'booking_id'      => $b->id,
                        'full_name'       => ($b->client->name ?? 'Guest') . ($pax > 1 ? " (#{$i})" : ''),
                        'passport_number' => $b->passport_number ?: '—',
                        'gender'          => 'Male',
                        'hb_number'       => 'HB' . str_pad($b->id, 4, '0', STR_PAD_LEFT),
                    ]);
                    $p->id = 'temp_' . $b->id . '_' . $i;
                    $persons->push($p);
                }
            }

            if (!empty($ticketStatus) && $ticketStatus !== 'all') {
                $persons = $persons->filter(function ($p) use ($ticketStatus) {
                    $pTicket = !empty($p->ticket_status) ? $p->ticket_status : 'on_ticket';
                    return $pTicket === $ticketStatus;
                });
                if ($persons->isEmpty()) {
                    continue;
                }
            }

            $bHotels = $b->hotels ?? collect();
            $bHotelFirst = $bHotels->first();

            // Determine Booked Room Type & default hotel from booking
            $bookedRoomType = 'Quad';
            if ($bHotelFirst && !empty($bHotelFirst->room_type)) {
                $bookedRoomType = ucfirst(trim($bHotelFirst->room_type));
            } elseif (!empty($b->package?->room_type)) {
                $bookedRoomType = ucfirst(trim($b->package->room_type));
            } else {
                $pax = max(1, (int) ($b->no_of_pax ?: 1));
                $bookedRoomType = match($pax) {
                    1 => 'Single',
                    2 => 'Double',
                    3 => 'Triple',
                    4 => 'Quad',
                    5 => 'Quint',
                    6 => 'Six / Sharing',
                    default => 'Sharing (' . $pax . ' Beds)',
                };
            }
            if (in_array(strtolower($bookedRoomType), ['six', 'sharing', '6', 'six-bed', '6-bed'])) {
                $bookedRoomType = 'Six / Sharing';
            }

            if ($isFilteredByHotelOrLoc) {
                // Find relevant hotel stage for this booking matching filter
                $stageHotel = null;
                if (!empty($cleanHotelFilter)) {
                    $stageHotel = $bHotels->first(function ($bh) use ($hotelMatchesFilter, $targetLoc) {
                        if (!$hotelMatchesFilter($bh->hotel_name)) return false;
                        if (!empty($targetLoc) && strtolower(trim($bh->location ?? '')) !== $targetLoc) return false;
                        return true;
                    });
                } elseif (!empty($targetLoc)) {
                    $stageHotel = $bHotels->first(function ($bh) use ($targetLoc) {
                        $bhLoc = strtolower(trim($bh->location ?? ''));
                        if ($bhLoc === $targetLoc) return true;
                        if ($targetLoc === 'madinah' && (str_contains($bhLoc, 'madina') || stripos($bh->hotel_name ?? '', 'madina') !== false || stripos($bh->hotel_name ?? '', 'hijra') !== false)) {
                            return true;
                        }
                        return false;
                    });
                }

                $uHotelName = $stageHotel?->hotel_name ?: (!empty($cleanHotelFilter) ? $cleanHotelFilter[0] : 'Unspecified Hotel');
                $uLoc = $stageHotel?->location ?: (!empty($targetLoc) ? $targetLoc : 'makkah');
                $uCheckIn = $stageHotel?->check_in;
                $uCheckOut = $stageHotel?->check_out;
                $uRoomType = $stageHotel?->room_type ? ucfirst($stageHotel->room_type) : $bookedRoomType;

                foreach ($persons as $p) {
                    $hajjId = !empty($p->hajj_id) ? trim($p->hajj_id) : '';
                    $hbNumber = !empty($p->hb_number) ? BookingPerson::formatHbNumber($p->hb_number) : '';
                    $gender = !empty($p->gender) ? ucfirst(strtolower($p->gender)) : 'Male';

                    if (empty($p->gender) || $p->gender === 'Male') {
                        $fCheck = strtolower($p->full_name . ' ' . $p->given_name . ' ' . $p->surname);
                        if (preg_match('/\b(bibi|khatoon|fatima|ayesha|aisha|maryam|begum|bano|naz|uzma|zahra|zainab|amna|rabia|samina|sumaira|hira|sana|madiha|tooba|javeria|rubab|shagufta|roshan|safia)\b/i', $fCheck)) {
                            $gender = 'Female';
                        }
                    }

                    $allocations = $p->roomAllocations ?? collect();
                    if ($allocations->isEmpty() && (!empty($p->room_number) || !empty($p->hotel_name))) {
                        $allocations = collect([(object)[
                            'id'          => null,
                            'hotel_name'  => $p->hotel_name,
                            'room_number' => $p->room_number,
                            'room_type'   => $p->room_type,
                            'location'    => $p->location ?: 'makkah',
                            'gender'      => $p->room_gender ?: 'Any',
                            'check_in'    => null,
                            'check_out'   => null,
                        ]]);
                    }

                    // Collect all active stage assignments for this person (prefill from booking hotels, then overlay actual allocations)
                    $stageAssignments = [];
                    if (!empty($bHotels)) {
                        foreach ($bHotels as $bh) {
                            $locKey = strtolower(trim($bh->location ?? 'makkah'));
                            if (!empty($bh->hotel_name)) {
                                $stageAssignments[$locKey] = [
                                    'location'    => $bh->location ?: $locKey,
                                    'hotel_name'  => $bh->hotel_name,
                                    'room_number' => 'PENDING',
                                    'room_type'   => $bh->room_type ? ucfirst($bh->room_type) : $bookedRoomType,
                                ];
                            }
                        }
                    }
                    foreach ($allocations as $ra) {
                        $locK = strtolower(trim($ra->location ?? 'makkah'));
                        if (!empty($ra->hotel_name) && !in_array(strtolower(trim($ra->hotel_name)), ['pending room allocation', 'unassigned', 'unspecified hotel', '—', '-'])) {
                            $stageAssignments[$locK] = [
                                'location'    => $ra->location ?: $locK,
                                'hotel_name'  => $ra->hotel_name,
                                'room_number' => $ra->room_number ?: 'PENDING',
                                'room_type'   => $ra->room_type ?: '',
                            ];
                        }
                    }

                    $matchedAlloc = $allocations->first(function ($ra) use ($targetLoc, $cleanHotelFilter, $hotelMatchesFilter) {
                        if (!empty($targetLoc)) {
                            $raLoc = strtolower(trim($ra->location ?? ''));
                            if ($raLoc !== $targetLoc) return false;
                        }
                        if (!empty($cleanHotelFilter)) {
                            if (!$hotelMatchesFilter($ra->hotel_name ?? '')) return false;
                        }
                        return true;
                    });

                    $hasValidAlloc = $matchedAlloc && !empty($matchedAlloc->hotel_name)
                        && !in_array(strtolower(trim($matchedAlloc->hotel_name)), ['pending room allocation', 'unassigned', 'unspecified hotel', '—', '-'])
                        && strtoupper(trim((string)$matchedAlloc->room_number)) !== 'UNASSIGNED';

                    $rawRoomNo = !empty($matchedAlloc?->room_number) ? trim($matchedAlloc->room_number) : null;
                    $rNum = (!empty($rawRoomNo) && !in_array(strtoupper($rawRoomNo), ['PENDING', 'UNASSIGNED', '—', '-'])) ? $rawRoomNo : 'PENDING';

                    $hName = $matchedAlloc?->hotel_name ?: $uHotelName;
                    $rType = ucfirst($matchedAlloc?->room_type ?: $uRoomType);
                    $loc = $matchedAlloc?->location ?: $uLoc;
                    $rGender = !empty($matchedAlloc?->gender) ? trim($matchedAlloc->gender) : 'Any';
                    $cIn = $matchedAlloc?->check_in ?? $uCheckIn;
                    $cOut = $matchedAlloc?->check_out ?? $uCheckOut;
                    $roomGroupId = $matchedAlloc?->room_group_id ?? ($p->room_group_id ?? null);

                    $occData = [
                        'allocation_id'     => $matchedAlloc?->id ?? null,
                        'person_id'         => $p->id,
                        'real_person_id'    => is_numeric($p->id) ? (int)$p->id : null,
                        'hajj_id'           => $hajjId,
                        'hb_number'         => $hbNumber,
                        'name'              => $p->full_name ?: trim(($p->given_name ?? '') . ' ' . ($p->surname ?? 'Pilgrim')),
                        'given_name'        => $p->given_name ?? null,
                        'surname'           => $p->surname ?? null,
                        'father_name'       => $p->father_name ?? null,
                        'dob'               => $p->dob ? date('d M Y', strtotime($p->dob)) : null,
                        'passport'          => $p->passport_number ?: '—',
                        'date_of_issue'     => ($p->date_of_issue ?: $p->passport_issue_date) ? date('d M Y', strtotime($p->date_of_issue ?: $p->passport_issue_date)) : null,
                        'passport_expiry_date' => $p->passport_expiry_date ? date('d M Y', strtotime($p->passport_expiry_date)) : null,
                        'gender'            => $gender,
                        'photo'             => $p->photo,
                        'cnic'              => $p->cnic,
                        'phone'             => $p->phone ?: $b->phone,
                        'booking_id'        => $b->id,
                        'booking_number'    => $b->booking_number ?? ('#BK-' . $b->id),
                        'client_name'       => $b->client->name ?? ($b->company->company_name ?? ($b->company->name ?? 'N/A')),
                        'check_in'          => $cIn ? date('d M Y', strtotime($cIn)) : '—',
                        'check_out'         => $cOut ? date('d M Y', strtotime($cOut)) : '—',
                        'room_type'         => $hasValidAlloc ? $rType : '',
                        'booked_room_type'  => $uRoomType,
                        'booked_hotel_name' => $uHotelName,
                        'booking_pax'       => $b->no_of_pax ?: 1,
                        'room_number'       => $hasValidAlloc ? $rNum : null,
                        'hotel_name'        => $hasValidAlloc ? $hName : ($stageHotel?->hotel_name ?: $uHotelName),
                        'location'          => $loc,
                        'ticket_status'     => !empty($p->ticket_status) ? $p->ticket_status : 'on_ticket',
                        'is_assigned'       => $hasValidAlloc,
                        'stage_assignments' => $stageAssignments,
                    ];

                    if (!$hasValidAlloc) {
                        // Prevent duplicate unassigned entries for same person across allocations
                        $personKey = (int)$p->id;
                        if (!in_array($personKey, $alreadyAddedPersonIds)) {
                            $alreadyAddedPersonIds[] = $personKey;
                            $unassignedOccupants[] = $occData;
                        }
                    } else {
                        $addGroupedRoomOccupant($groupedRooms, $occData, $rNum, $hName, $loc, $rType, $rGender, $cIn, $cOut, $b->id, $p, $roomGroupId);
                    }
                }
            } else {
                // All Hotels & All Locations
                foreach ($persons as $p) {
                    $hajjId = !empty($p->hajj_id) ? trim($p->hajj_id) : '';
                    $hbNumber = !empty($p->hb_number) ? BookingPerson::formatHbNumber($p->hb_number) : '';
                    $gender = !empty($p->gender) ? ucfirst(strtolower($p->gender)) : 'Male';

                    if (empty($p->gender) || $p->gender === 'Male') {
                        $fCheck = strtolower($p->full_name . ' ' . $p->given_name . ' ' . $p->surname);
                        if (preg_match('/\b(bibi|khatoon|fatima|ayesha|aisha|maryam|begum|bano|naz|uzma|zahra|zainab|amna|rabia|samina|sumaira|hira|sana|madiha|tooba|javeria|rubab|shagufta|roshan|safia)\b/i', $fCheck)) {
                            $gender = 'Female';
                        }
                    }

                    $allocations = $p->roomAllocations ?? collect();
                    if ($allocations->isEmpty() && (!empty($p->room_number) || !empty($p->hotel_name))) {
                        $allocations = collect([(object)[
                            'id'          => null,
                            'hotel_name'  => $p->hotel_name,
                            'room_number' => $p->room_number,
                            'room_type'   => $p->room_type,
                            'location'    => $p->location ?: 'makkah',
                            'gender'      => $p->room_gender ?: 'Any',
                            'check_in'    => null,
                            'check_out'   => null,
                        ]]);
                    }

                    if ($allocations->isEmpty()) {
                        $uLoc = $bHotelFirst?->location ?: 'makkah';
                        $uHotelName = $bHotelFirst?->hotel_name ?: 'Anjum Makkah';
                        $uRoomType = $bHotelFirst?->room_type ? ucfirst($bHotelFirst->room_type) : $bookedRoomType;

                        $occData = [
                            'allocation_id'     => null,
                            'person_id'         => $p->id,
                            'real_person_id'    => is_numeric($p->id) ? (int)$p->id : null,
                            'hajj_id'           => $hajjId,
                            'hb_number'         => $hbNumber,
                            'name'              => $p->full_name ?: trim(($p->given_name ?? '') . ' ' . ($p->surname ?? 'Pilgrim')),
                            'given_name'        => $p->given_name ?? null,
                            'surname'           => $p->surname ?? null,
                            'father_name'       => $p->father_name ?? null,
                            'dob'               => $p->dob ? date('d M Y', strtotime($p->dob)) : null,
                            'passport'          => $p->passport_number ?: '—',
                            'date_of_issue'     => ($p->date_of_issue ?: $p->passport_issue_date) ? date('d M Y', strtotime($p->date_of_issue ?: $p->passport_issue_date)) : null,
                            'passport_expiry_date' => $p->passport_expiry_date ? date('d M Y', strtotime($p->passport_expiry_date)) : null,
                            'gender'            => $gender,
                            'photo'             => $p->photo,
                            'cnic'              => $p->cnic,
                            'phone'             => $p->phone ?: $b->phone,
                            'booking_id'        => $b->id,
                            'booking_number'    => $b->booking_number ?? ('#BK-' . $b->id),
                            'client_name'       => $b->client->name ?? ($b->company->company_name ?? ($b->company->name ?? 'N/A')),
                            'check_in'          => $bHotelFirst?->check_in ? date('d M Y', strtotime($bHotelFirst->check_in)) : '—',
                            'check_out'         => $bHotelFirst?->check_out ? date('d M Y', strtotime($bHotelFirst->check_out)) : '—',
                            'room_type'         => '',
                            'booked_room_type'  => $uRoomType,
                            'booked_hotel_name' => $uHotelName,
                            'booking_pax'       => $b->no_of_pax ?: 1,
                            'room_number'       => null,
                            'hotel_name'        => $uHotelName,
                            'location'          => $uLoc,
                            'ticket_status'     => !empty($p->ticket_status) ? $p->ticket_status : 'on_ticket',
                            'is_assigned'       => false,
                        ];
                        $personKey = (int)$p->id;
                        if (!in_array($personKey, $alreadyAddedPersonIds)) {
                            $alreadyAddedPersonIds[] = $personKey;
                            $unassignedOccupants[] = $occData;
                        }
                    } else {
                        // Collect all active stage assignments for this person (prefill from booking hotels, then overlay actual allocations)
                        $stageAssignments = [];
                        if (!empty($bHotels)) {
                            foreach ($bHotels as $bh) {
                                $locKey = strtolower(trim($bh->location ?? 'makkah'));
                                if (!empty($bh->hotel_name)) {
                                    $stageAssignments[$locKey] = [
                                        'location'    => $bh->location ?: $locKey,
                                        'hotel_name'  => $bh->hotel_name,
                                        'room_number' => 'PENDING',
                                        'room_type'   => $bh->room_type ? ucfirst($bh->room_type) : $bookedRoomType,
                                    ];
                                }
                            }
                        }
                        foreach ($allocations as $ra) {
                            $locK = strtolower(trim($ra->location ?? 'makkah'));
                            if (!empty($ra->hotel_name) && !in_array(strtolower(trim($ra->hotel_name)), ['pending room allocation', 'unassigned', 'unspecified hotel', '—', '-'])) {
                                $stageAssignments[$locK] = [
                                    'location'    => $ra->location ?: $locK,
                                    'hotel_name'  => $ra->hotel_name,
                                    'room_number' => $ra->room_number ?: 'PENDING',
                                    'room_type'   => $ra->room_type ?: '',
                                ];
                            }
                        }

                        // For 'all locations' view: pick the primary stage allocation to display so each person appears only ONCE
                        $alloc = $allocations->first(fn($a) => strtolower(trim($a->location ?? '')) === 'makkah')
                            ?: $allocations->first(fn($a) => strtolower(trim($a->location ?? '')) === 'azizia')
                            ?: $allocations->first(fn($a) => strtolower(trim($a->location ?? '')) === 'madinah')
                            ?: $allocations->first();

                        $hasValidAlloc = $alloc && !empty($alloc->hotel_name)
                            && !in_array(strtolower(trim($alloc->hotel_name)), ['pending room allocation', 'unassigned', 'unspecified hotel', '—', '-'])
                            && strtoupper(trim((string)$alloc->room_number)) !== 'UNASSIGNED';

                        $rawRoomNo = !empty($alloc?->room_number) ? trim($alloc->room_number) : null;
                        $rNum = (!empty($rawRoomNo) && !in_array(strtoupper($rawRoomNo), ['PENDING', 'UNASSIGNED', '—', '-'])) ? $rawRoomNo : 'PENDING';

                        $hName = !empty($alloc?->hotel_name) ? trim($alloc->hotel_name) : null;
                        $loc = !empty($alloc?->location) ? trim($alloc->location) : 'makkah';
                        $rType = !empty($alloc?->room_type) ? trim($alloc->room_type) : null;
                        $rGender = !empty($alloc?->gender) ? trim($alloc->gender) : 'Any';
                        $roomGroupId = $alloc?->room_group_id ?? ($p->room_group_id ?? null);

                        $matchedHotel = null;
                        if ($bHotels->count() > 0) {
                            $matchedHotel = $bHotels->first(function ($bh) use ($loc, $hName) {
                                return (!empty($hName) && stripos($bh->hotel_name, $hName) !== false) ||
                                       (strtolower($bh->location) === strtolower($loc));
                            });
                            if (!$matchedHotel) {
                                $matchedHotel = $bHotelFirst;
                            }
                        }

                        $cIn = $alloc?->check_in ?? ($matchedHotel?->check_in);
                        $cOut = $alloc?->check_out ?? ($matchedHotel?->check_out);
                        $rType = $rType ?: ($matchedHotel?->room_type ? ucfirst($matchedHotel->room_type) : $bookedRoomType);
                        $hName = $hName ?: ($matchedHotel?->hotel_name ?: 'Unspecified Hotel');

                        $occData = [
                            'allocation_id'     => $alloc?->id ?? null,
                            'person_id'         => $p->id,
                            'real_person_id'    => is_numeric($p->id) ? (int)$p->id : null,
                            'hajj_id'           => $hajjId,
                            'hb_number'         => $hbNumber,
                            'name'              => $p->full_name ?: trim(($p->given_name ?? '') . ' ' . ($p->surname ?? 'Pilgrim')),
                            'given_name'        => $p->given_name ?? null,
                            'surname'           => $p->surname ?? null,
                            'father_name'       => $p->father_name ?? null,
                            'dob'               => $p->dob ? date('d M Y', strtotime($p->dob)) : null,
                            'passport'          => $p->passport_number ?: '—',
                            'date_of_issue'     => ($p->date_of_issue ?: $p->passport_issue_date) ? date('d M Y', strtotime($p->date_of_issue ?: $p->passport_issue_date)) : null,
                            'passport_expiry_date' => $p->passport_expiry_date ? date('d M Y', strtotime($p->passport_expiry_date)) : null,
                            'gender'            => $gender,
                            'photo'             => $p->photo,
                            'cnic'              => $p->cnic,
                            'phone'             => $p->phone ?: $b->phone,
                            'booking_id'        => $b->id,
                            'booking_number'    => $b->booking_number ?? ('#BK-' . $b->id),
                            'client_name'       => $b->client->name ?? ($b->company->company_name ?? ($b->company->name ?? 'N/A')),
                            'check_in'          => $cIn ? date('d M Y', strtotime($cIn)) : '—',
                            'check_out'         => $cOut ? date('d M Y', strtotime($cOut)) : '—',
                            'room_type'         => $hasValidAlloc ? $rType : '',
                            'booked_room_type'  => $rType,
                            'booked_hotel_name' => $hName,
                            'booking_pax'       => $b->no_of_pax ?: 1,
                            'room_number'       => $hasValidAlloc ? $rNum : null,
                            'hotel_name'        => $hName,
                            'location'          => $loc,
                            'ticket_status'     => !empty($p->ticket_status) ? $p->ticket_status : 'on_ticket',
                            'is_assigned'       => $hasValidAlloc,
                            'stage_assignments' => $stageAssignments,
                        ];

                        $personKey = (int)$p->id;
                        if (!$hasValidAlloc) {
                            // Prevent duplicate unassigned entries for same person
                            if (!in_array($personKey, $alreadyAddedPersonIds)) {
                                $alreadyAddedPersonIds[] = $personKey;
                                $unassignedOccupants[] = $occData;
                            }
                        } else {
                            if (!in_array($personKey, $alreadyAddedPersonIds)) {
                                $alreadyAddedPersonIds[] = $personKey;
                                $addGroupedRoomOccupant($groupedRooms, $occData, $rNum, $hName, $loc, $rType, $rGender, $cIn, $cOut, $b->id, $p, $roomGroupId);
                            }
                        }
                    }
                }
            }
        }

        // Apply filters to assigned rooms
        if (!empty($cleanHotelFilter)) {
            $groupedRooms = array_filter($groupedRooms, function ($r) use ($hotelMatchesFilter) {
                return $hotelMatchesFilter($r['hotel_name'] ?? '');
            });
        }
        if (!empty($targetLoc)) {
            $groupedRooms = array_filter($groupedRooms, fn($r) => strtolower($r['location']) === $targetLoc);
        }
        if (!empty($roomTypeFilter) && $roomTypeFilter !== 'all') {
            $cleanType = strtolower(trim($roomTypeFilter));
            $groupedRooms = array_filter($groupedRooms, function ($r) use ($cleanType) {
                $rt = strtolower(trim($r['room_type']));
                if ($cleanType === 'six') return in_array($rt, ['six', 'sharing']);
                return $rt === $cleanType;
            });
        }

        // Finalize occupancy flags & stats for assigned rooms
        $totalRoomsInUse = 0;
        $totalBedsCapacity = 0;
        $totalBedsOccupied = 0;
        $totalBedsAvailable = 0;
        $fullRoomsCount = 0;
        $partialRoomsCount = 0;
        $overbookedRoomsCount = 0;

        foreach ($groupedRooms as $key => &$room) {
            $cap = $room['total_capacity'];
            $occ = $room['occupied_beds'];

            $room['available_beds'] = max(0, $cap - $occ);
            $room['is_full'] = ($occ >= $cap && $cap > 0);
            $room['is_overbooked'] = ($occ > $cap);

            $totalRoomsInUse++;
            $totalBedsCapacity += $cap;
            $totalBedsOccupied += $occ;
            $totalBedsAvailable += $room['available_beds'];

            if ($room['is_overbooked']) {
                $overbookedRoomsCount++;
            } elseif ($room['is_full']) {
                $fullRoomsCount++;
            } else {
                $partialRoomsCount++;
            }
        }
        unset($room);

        $assignedRoomsOnly = array_filter($groupedRooms, function ($room) {
            return !empty($room['is_assigned']);
        });
        $totalAssignedRoomsCount = count($assignedRoomsOnly);

        // Filter by Status if requested
        if (!empty($statusFilter) && $statusFilter !== 'all') {
            if ($statusFilter === 'unassigned') {
                $groupedRooms = [];
            } elseif ($statusFilter === 'assigned') {
                $groupedRooms = $assignedRoomsOnly;
            } else {
                $groupedRooms = array_filter($groupedRooms, function ($room) use ($statusFilter) {
                    if ($statusFilter === 'available') {
                        return !$room['is_full'] && !$room['is_overbooked'];
                    } elseif ($statusFilter === 'full') {
                        return $room['is_full'] && !$room['is_overbooked'];
                    } elseif ($statusFilter === 'overbooked') {
                        return $room['is_overbooked'];
                    }
                    return true;
                });
            }
        }

        // Sort rooms by Room Type order: Double -> Triple -> Quad -> Sharing/Six -> Quint -> Single -> Other -> Unassigned (—)
        $getRoomTypeRank = function (array $room): int {
            if (empty($room['is_assigned'])) {
                return 99;
            }
            $t = strtolower(trim((string) ($room['room_type'] ?? '')));
            if ($t === '' || in_array($t, ['—', '-', 'pending', 'unassigned'], true)) {
                return 99;
            }
            if (str_contains($t, 'double') || $t === '2' || str_contains($t, '2 bed') || str_contains($t, '2-bed')) {
                return 1;
            }
            if (str_contains($t, 'triple') || $t === '3' || str_contains($t, '3 bed') || str_contains($t, '3-bed')) {
                return 2;
            }
            if (str_contains($t, 'quad') || $t === '4' || str_contains($t, '4 bed') || str_contains($t, '4-bed')) {
                return 3;
            }
            if (str_contains($t, 'sharing') || str_contains($t, 'six') || $t === '6' || str_contains($t, '6 bed') || str_contains($t, '6-bed')) {
                return 4;
            }
            if (str_contains($t, 'quint') || $t === '5' || str_contains($t, '5 bed') || str_contains($t, '5-bed')) {
                return 5;
            }
            if (str_contains($t, 'single') || $t === '1' || str_contains($t, '1 bed') || str_contains($t, '1-bed')) {
                return 6;
            }
            return 7;
        };

        // Gender rank within a linked booking cluster: Ladies-only rooms first, then Mixed, then Gents-only rooms right below
        $getRoomGenderRank = function (array $room): int {
            $hasFemale = false;
            $hasMale = false;
            foreach ($room['occupants'] ?? [] as $occ) {
                $g = strtoupper(trim((string) ($occ['gender'] ?? '')));
                if ($g === 'FEMALE') {
                    $hasFemale = true;
                } elseif ($g === 'MALE') {
                    $hasMale = true;
                }
            }
            if ($hasFemale && !$hasMale) {
                return 1;
            }
            if ($hasFemale && $hasMale) {
                return 2;
            }
            if (!$hasFemale && $hasMale) {
                return 3;
            }
            return 4;
        };

        $sortRoomsByType = function (array &$rooms) use ($getRoomTypeRank, $getRoomGenderRank): void {
            if (count($rooms) <= 1) {
                return;
            }

            // Group assigned rooms of the same room type, location, and hotel that share any booking_id
            // so split-gender rooms (e.g. Ladies room + their Gents room) stay adjacent instead of being split by other bookings.
            $parent = [];
            $bookingToRoom = [];
            $roomRank = [];
            $roomMinBk = [];
            $roomGenderRank = [];
            $origIndex = [];
            $idxCounter = 0;

            $findRoot = function (string $key) use (&$parent): string {
                while ($parent[$key] !== $key) {
                    $parent[$key] = $parent[$parent[$key]];
                    $key = $parent[$key];
                }
                return $key;
            };

            foreach ($rooms as $k => $r) {
                $parent[$k] = $k;
                $origIndex[$k] = $idxCounter++;
                $rank = $getRoomTypeRank($r);
                $roomRank[$k] = $rank;
                $roomMinBk[$k] = !empty($r['booking_ids']) ? min($r['booking_ids']) : PHP_INT_MAX;
                $roomGenderRank[$k] = $getRoomGenderRank($r);

                if (!empty($r['is_assigned']) && $rank !== 99) {
                    $subType = ($rank === 7) ? strtolower(trim((string) ($r['room_type'] ?? ''))) : '';
                    $locKey = strtolower(trim((string) ($r['location'] ?? '')));
                    $hotelKey = HotelRoomCapacity::normalizeHotelString((string) ($r['hotel_name'] ?? ''));
                    $scope = "{$rank}|{$subType}|{$locKey}|{$hotelKey}";

                    foreach ($r['booking_ids'] ?? [] as $bId) {
                        $bInt = (int) $bId;
                        if ($bInt <= 0) {
                            continue;
                        }
                        $edgeKey = "{$scope}|bk|{$bInt}";
                        if (isset($bookingToRoom[$edgeKey])) {
                            $rootA = $findRoot($k);
                            $rootB = $findRoot($bookingToRoom[$edgeKey]);
                            if ($rootA !== $rootB) {
                                $parent[$rootB] = $rootA;
                            }
                        } else {
                            $bookingToRoom[$edgeKey] = $k;
                        }
                    }
                }
            }

            $roomRoot = [];
            $clusterMinBk = [];
            foreach ($rooms as $k => $r) {
                $root = $findRoot($k);
                $roomRoot[$k] = $root;
                if (!isset($clusterMinBk[$root]) || $roomMinBk[$k] < $clusterMinBk[$root]) {
                    $clusterMinBk[$root] = $roomMinBk[$k];
                }
            }

            uksort($rooms, function ($ka, $kb) use ($rooms, $roomRank, $roomRoot, $clusterMinBk, $roomGenderRank, $roomMinBk, $origIndex) {
                $a = $rooms[$ka];
                $b = $rooms[$kb];
                $rankA = $roomRank[$ka];
                $rankB = $roomRank[$kb];
                if ($rankA !== $rankB) {
                    return $rankA <=> $rankB;
                }
                if ($rankA === 7) {
                    $typeCmp = strcasecmp((string) ($a['room_type'] ?? ''), (string) ($b['room_type'] ?? ''));
                    if ($typeCmp !== 0) {
                        return $typeCmp;
                    }
                }
                $cBkA = $clusterMinBk[$roomRoot[$ka]] ?? PHP_INT_MAX;
                $cBkB = $clusterMinBk[$roomRoot[$kb]] ?? PHP_INT_MAX;
                if ($cBkA !== $cBkB) {
                    return $cBkA <=> $cBkB;
                }
                if ($roomRoot[$ka] === $roomRoot[$kb]) {
                    $gA = $roomGenderRank[$ka];
                    $gB = $roomGenderRank[$kb];
                    if ($gA !== $gB) {
                        return $gA <=> $gB;
                    }
                }
                if ($roomMinBk[$ka] !== $roomMinBk[$kb]) {
                    return $roomMinBk[$ka] <=> $roomMinBk[$kb];
                }
                $roomCmp = strnatcasecmp($a['room_number'] ?? '', $b['room_number'] ?? '');
                if ($roomCmp !== 0) {
                    return $roomCmp;
                }
                return $origIndex[$ka] <=> $origIndex[$kb];
            });
        };

        $sortRoomsByType($groupedRooms);

        // Ensure occupants inside each assigned room are sorted by booking ID ascending
        foreach ($groupedRooms as &$gRoom) {
            if (!empty($gRoom['occupants'])) {
                usort($gRoom['occupants'], function ($oa, $ob) {
                    $bA = (int) ($oa['booking_id'] ?? 0);
                    $bB = (int) ($ob['booking_id'] ?? 0);
                    if ($bA !== $bB) {
                        return $bA <=> $bB;
                    }
                    return (int)($oa['person_id'] ?? 0) <=> (int)($ob['person_id'] ?? 0);
                });
            }
        }
        unset($gRoom);

        // Apply filters to unassigned occupants so they strictly match selected criteria
        if (!empty($cleanHotelFilter)) {
            $unassignedOccupants = array_values(array_filter($unassignedOccupants, function ($occ) use ($hotelMatchesFilter) {
                $occHotel = $occ['hotel_name'] ?? ($occ['booked_hotel_name'] ?? '');
                return $hotelMatchesFilter($occHotel);
            }));
        }
        if (!empty($targetLoc)) {
            $unassignedOccupants = array_values(array_filter($unassignedOccupants, function ($occ) use ($targetLoc) {
                return strtolower($occ['location'] ?? '') === $targetLoc;
            }));
        }
        if (!empty($roomTypeFilter) && $roomTypeFilter !== 'all') {
            $cleanType = strtolower(trim($roomTypeFilter));
            $unassignedOccupants = array_values(array_filter($unassignedOccupants, function ($occ) use ($cleanType) {
                $rt = strtolower(trim($occ['room_type'] ?? ($occ['booked_room_type'] ?? '')));
                if ($cleanType === 'six') return in_array($rt, ['six', 'sharing']);
                return $rt === $cleanType;
            }));
        }

        // Sort unassigned occupants by booking ID / person ID ascending so earliest booking (HB0005) is at top
        usort($unassignedOccupants, function ($oa, $ob) {
            $bA = (int) ($oa['booking_id'] ?? 0);
            $bB = (int) ($ob['booking_id'] ?? 0);
            if ($bA !== $bB) {
                return $bA <=> $bB;
            }
            return (int)($oa['person_id'] ?? 0) <=> (int)($ob['person_id'] ?? 0);
        });

        $unassignedPilgrimsCount = count($unassignedOccupants);

        // If there are unassigned pilgrims, append them after assigned rooms grouped by booking + room type
        if ($unassignedPilgrimsCount > 0 && (empty($statusFilter) || $statusFilter === 'all' || $statusFilter === 'unassigned')) {
            $pendingByBooking = [];
            foreach ($unassignedOccupants as $uOcc) {
                $bId = $uOcc['booking_id'] ?? 0;
                $uType = $uOcc['booked_room_type'] ?? ($uOcc['room_type'] ?? 'Quad');
                $uLoc = $uOcc['location'] ?? 'makkah';
                $uHotel = $uOcc['booked_hotel_name'] ?? ($uOcc['hotel_name'] ?? 'Pending Room Allocation');
                $subKey = '__pending_b_' . $bId;
                if (!isset($pendingByBooking[$subKey])) {
                    $pendingByBooking[$subKey] = [
                        'hotel_name'      => $uHotel,
                        'room_number'     => 'PENDING',
                        'room_type'       => '', // BLANK until user explicitly allocates room
                        'is_assigned'     => false,
                        'room_gender'     => 'Any',
                        'location'        => $uLoc,
                        'capacity_id'     => null,
                        'base_capacity'   => 0,
                        'extra_beds'      => 0,
                        'total_capacity'  => 0,
                        'occupied_beds'   => 0,
                        'available_beds'  => 0,
                        'is_full'         => false,
                        'is_overbooked'   => false,
                        'notes'           => 'Awaiting room number assignment',
                        'occupants'       => [],
                        'check_in_min'    => $uOcc['check_in'] ?? null,
                        'check_out_max'   => $uOcc['check_out'] ?? null,
                        'booking_ids'     => [$bId],
                        'latest_activity' => 0,
                    ];
                }
                $pendingByBooking[$subKey]['occupants'][] = $uOcc;
                $pendingByBooking[$subKey]['occupied_beds']++;
                $pendingByBooking[$subKey]['total_capacity']++;
                $pendingByBooking[$subKey]['base_capacity']++;
            }

            foreach ($pendingByBooking as $pKey => $pGroup) {
                $groupedRooms[$pKey] = $pGroup;
            }
            $totalBedsOccupied += $unassignedPilgrimsCount;
        }

        // Re-apply unified Room Type order across all rooms (Double -> Triple -> Quad -> Sharing/Six -> Other -> Unassigned)
        $sortRoomsByType($groupedRooms);

        // Room Type Breakdown Summary calculation (Double, Triple, Quad, Quint, Six / Sharing, Single)
        $classifyRoomType = function (?string $rawType): string {
            $t = strtolower(trim((string)$rawType));
            if (str_contains($t, 'double') || $t === '2' || str_contains($t, '2 bed') || str_contains($t, '2-bed')) {
                return 'Double';
            }
            if (str_contains($t, 'triple') || $t === '3' || str_contains($t, '3 bed') || str_contains($t, '3-bed')) {
                return 'Triple';
            }
            if (str_contains($t, 'quad') || $t === '4' || str_contains($t, '4 bed') || str_contains($t, '4-bed')) {
                return 'Quad';
            }
            if (str_contains($t, 'quint') || $t === '5' || str_contains($t, '5 bed') || str_contains($t, '5-bed')) {
                return 'Quint';
            }
            if (str_contains($t, 'six') || str_contains($t, 'sharing') || $t === '6' || str_contains($t, '6 bed') || str_contains($t, '6-bed')) {
                return 'Six / Sharing';
            }
            if (str_contains($t, 'single') || $t === '1' || str_contains($t, '1 bed') || str_contains($t, '1-bed')) {
                return 'Single';
            }
            if (!empty($t) && !in_array($t, ['—', '-', 'pending', 'unassigned'])) {
                return ucfirst($t);
            }
            return 'Other';
        };

        $roomTypeSummary = [
            'Double' => [
                'name'           => 'Double (2 Beds)',
                'assigned_rooms' => 0,
                'assigned_pax'   => 0,
                'pending_pax'    => 0,
                'total_pax'      => 0,
            ],
            'Triple' => [
                'name'           => 'Triple (3 Beds)',
                'assigned_rooms' => 0,
                'assigned_pax'   => 0,
                'pending_pax'    => 0,
                'total_pax'      => 0,
            ],
            'Quad' => [
                'name'           => 'Quad (4 Beds)',
                'assigned_rooms' => 0,
                'assigned_pax'   => 0,
                'pending_pax'    => 0,
                'total_pax'      => 0,
            ],
            'Six / Sharing' => [
                'name'           => 'Six / Sharing (6 Beds)',
                'assigned_rooms' => 0,
                'assigned_pax'   => 0,
                'pending_pax'    => 0,
                'total_pax'      => 0,
            ],
            'Quint' => [
                'name'           => 'Quint (5 Beds)',
                'assigned_rooms' => 0,
                'assigned_pax'   => 0,
                'pending_pax'    => 0,
                'total_pax'      => 0,
            ],
            'Single' => [
                'name'           => 'Single (1 Bed)',
                'assigned_rooms' => 0,
                'assigned_pax'   => 0,
                'pending_pax'    => 0,
                'total_pax'      => 0,
            ],
        ];

        foreach ($groupedRooms as $room) {
            $isAssigned = !empty($room['is_assigned']);
            if ($isAssigned) {
                $cType = $classifyRoomType($room['room_type'] ?? '');
                if (!isset($roomTypeSummary[$cType])) {
                    $roomTypeSummary[$cType] = [
                        'name'           => $cType,
                        'assigned_rooms' => 0,
                        'assigned_pax'   => 0,
                        'pending_pax'    => 0,
                        'total_pax'      => 0,
                    ];
                }
                $roomTypeSummary[$cType]['assigned_rooms']++;
                $pCount = count($room['occupants'] ?? []);
                $roomTypeSummary[$cType]['assigned_pax'] += $pCount;
                $roomTypeSummary[$cType]['total_pax'] += $pCount;
            } else {
                foreach ($room['occupants'] ?? [] as $uOcc) {
                    $bType = $classifyRoomType($uOcc['booked_room_type'] ?? ($uOcc['room_type'] ?? 'Quad'));
                    if (!isset($roomTypeSummary[$bType])) {
                        $roomTypeSummary[$bType] = [
                            'name'           => $bType,
                            'assigned_rooms' => 0,
                            'assigned_pax'   => 0,
                            'pending_pax'    => 0,
                            'total_pax'      => 0,
                        ];
                    }
                    $roomTypeSummary[$bType]['pending_pax']++;
                    $roomTypeSummary[$bType]['total_pax']++;
                }
            }
        }

        $roomTypeSummaryGrand = [
            'assigned_rooms' => array_sum(array_column($roomTypeSummary, 'assigned_rooms')),
            'assigned_pax'   => array_sum(array_column($roomTypeSummary, 'assigned_pax')),
            'pending_pax'    => array_sum(array_column($roomTypeSummary, 'pending_pax')),
            'total_pax'      => array_sum(array_column($roomTypeSummary, 'total_pax')),
        ];

        return compact(
            'groupedRooms',
            'unassignedOccupants',
            'unassignedPilgrimsCount',
            'totalAssignedRoomsCount',
            'totalRoomsInUse',
            'totalBedsCapacity',
            'totalBedsOccupied',
            'totalBedsAvailable',
            'fullRoomsCount',
            'partialRoomsCount',
            'overbookedRoomsCount',
            'roomTypeSummary',
            'roomTypeSummaryGrand',
            'hotelFilter',
            'locationFilter',
            'roomTypeFilter',
            'statusFilter',
            'ticketStatus',
            'packageFilter',
            'search',
            'fromDate',
            'toDate',
            'viewMode'
        );
    }

    /**
     * Adjust Bed Capacity for a Room (Increase beds, add extra beds)
     */
    public function adjustBed(Request $request)
    {
        $this->authorize('rooming_list_assign');
        $request->validate([
            'hotel_name'   => 'required|string|max:191',
            'room_number'  => 'required|string|max:100',
            'bed_capacity' => 'required|integer|min:1|max:50',
            'extra_beds'   => 'nullable|integer|min:0|max:20',
            'notes'        => 'nullable|string|max:500',
        ]);

        $hotelName = trim($request->hotel_name);
        $roomNumber = trim($request->room_number);
        $bedCapacity = (int) $request->bed_capacity;
        $extraBeds = (int) ($request->extra_beds ?? 0);
        $roomType = $request->room_type ? trim($request->room_type) : null;
        $location = $request->location ? trim($request->location) : null;
        $gender = $request->gender ? trim($request->gender) : 'Any';

        $record = HotelRoomCapacity::whereRaw('LOWER(TRIM(hotel_name)) = ?', [strtolower($hotelName)])
            ->whereRaw('LOWER(TRIM(room_number)) = ?', [strtolower($roomNumber)])
            ->first();

        if (!$record) {
            $record = new HotelRoomCapacity();
            $record->hotel_name = $hotelName;
            $record->room_number = $roomNumber;
        }

        $record->room_type = $roomType;
        $record->location = $location;
        $record->gender = $gender;
        $record->bed_capacity = $bedCapacity;
        $record->extra_beds = $extraBeds;
        $record->notes = $request->notes;
        $record->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Bed capacity for Room {$roomNumber} ({$hotelName}) updated to {$bedCapacity} beds successfully!",
                'data'    => $record,
            ]);
        }

        return back()->with('success', "Bed capacity for Room {$roomNumber} ({$hotelName}) updated to {$bedCapacity} beds successfully!");
    }

    /**
     * Real-time Live Capacity Check API for Booking Create & Edit
     */
    public function checkCapacityApi(Request $request)
    {
        $hotelName = $request->get('hotel_name');
        $roomNumber = $request->get('room_number');
        $roomType = $request->get('room_type');
        $checkIn = $request->get('check_in');
        $checkOut = $request->get('check_out');
        $excludeBookingId = $request->get('booking_id');
        $location = $request->get('location');

        if (empty($roomNumber) || (empty($hotelName) && empty($location))) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide hotel name and room number.',
            ]);
        }

        $occupancy = HotelRoomCapacity::getRoomOccupancy(
            $hotelName,
            $roomNumber,
            $roomType,
            $checkIn,
            $checkOut,
            $excludeBookingId,
            $location
        );

        $cap = $occupancy['capacity'];
        $occ = $occupancy['occupied_beds'];
        $avail = $occupancy['available_beds'];
        $isFull = $occupancy['is_full'];
        $isOver = $occupancy['is_overbooked'];

        $occupantsNames = array_column($occupancy['occupants'], 'name');
        $summaryNames = implode(', ', array_slice($occupantsNames, 0, 3));
        if (count($occupantsNames) > 3) {
            $summaryNames .= ' +' . (count($occupantsNames) - 3) . ' more';
        }

        $message = '';
        if ($isOver) {
            $message = "⚠️ OVERBOOKED: Room {$roomNumber} has {$occ}/{$cap} beds allocated ({$summaryNames}). No more pilgrims can be assigned to this room.";
        } elseif ($isFull) {
            $message = "🔴 ROOM IS FULL: Room {$roomNumber} is at maximum capacity ({$occ}/{$cap} beds occupied by {$summaryNames}). You cannot add more pilgrims to this room unless bed capacity is increased in the Rooming List.";
        } elseif ($occ > 0) {
            $message = "🟡 Room {$roomNumber}: {$occ}/{$cap} beds occupied ({$avail} beds available). Current occupants: {$summaryNames}.";
        } else {
            // Check if current booking itself occupies this room (Edit Mode clarity)
            if ($excludeBookingId) {
                $selfOcc = HotelRoomCapacity::getRoomOccupancy($hotelName, $roomNumber, $roomType, $checkIn, $checkOut, null, $location);
                if ($selfOcc['occupied_beds'] > 0) {
                    $selfNames = implode(', ', array_slice(array_column($selfOcc['occupants'], 'name'), 0, 3));
                    $message = "🔵 Room {$roomNumber}: {$selfOcc['occupied_beds']}/{$cap} beds assigned to this current booking ({$selfNames}).";
                } else {
                    $message = "🟢 Room {$roomNumber}: Fully available ({$cap} total beds).";
                }
            } else {
                $message = "🟢 Room {$roomNumber}: Fully available ({$cap} total beds).";
            }
        }

        return response()->json([
            'success'           => true,
            'room_number'       => $roomNumber,
            'hotel_name'        => $hotelName,
            'location'          => $location,
            'room_type'         => $roomType,
            'capacity'          => $cap,
            'occupied'          => $occ,
            'available'         => $avail,
            'is_full'           => $isFull,
            'is_overbooked'     => $isOver,
            'occupants_count'   => $occupancy['occupants_count'],
            'occupants_summary' => $summaryNames,
            'message'           => $message,
        ]);
    }
}
