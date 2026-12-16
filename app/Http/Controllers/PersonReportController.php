<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ReportExportHelpers;
use App\Models\Booking;
use App\Models\BookingPerson;
use App\Models\Package;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class PersonReportController extends Controller
{
    use AuthorizesRequests, ReportExportHelpers;
    private function getFilteredPersons(Request $request)
    {
        $search     = $request->get('search');
        $gender     = $request->get('gender', 'all');
        $maktab     = $request->get('maktab', 'all');
        $packageId  = $request->get('package_id');

        // Query BookingPerson with active bookings
        $query = BookingPerson::with(['booking.client', 'booking.company', 'booking.package'])
            ->whereHas('booking', function ($q) {
                $q->whereNull('deleted_at')->whereNotIn('status', ['cancelled', 'rejected']);
                if (isCompanyUser()) {
                    $q->where('company_id', getAuthCompanyId());
                }
            });

        // Search Filter
        if (!empty($search)) {
            $term = '%' . trim($search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('full_name', 'LIKE', $term)
                  ->orWhere('given_name', 'LIKE', $term)
                  ->orWhere('surname', 'LIKE', $term)
                  ->orWhere('father_name', 'LIKE', $term)
                  ->orWhere('passport_number', 'LIKE', $term)
                  ->orWhere('cnic', 'LIKE', $term)
                  ->orWhere('phone', 'LIKE', $term)
                  ->orWhere('hajj_id', 'LIKE', $term)
                  ->orWhere('hb_number', 'LIKE', $term)
                  ->orWhereHas('booking', function ($bq) use ($term) {
                      $bq->where('voucher_number', 'LIKE', $term)
                         ->orWhere('camp', 'LIKE', $term)
                         ->orWhereHas('client', function ($cq) use ($term) {
                             $cq->where('name', 'LIKE', $term)->orWhere('phone', 'LIKE', $term);
                         })
                         ->orWhereHas('company', function ($comQ) use ($term) {
                             $comQ->where('company_name', 'LIKE', $term);
                         });
                  });
            });
        }

        // Gender Filter
        if (!empty($gender) && $gender !== 'all') {
            $query->whereRaw('LOWER(gender) = ?', [strtolower($gender)]);
        }

        // Maktab / Camp Filter
        if (!empty($maktab) && $maktab !== 'all') {
            $query->whereHas('booking', function ($bq) use ($maktab) {
                if ($maktab === 'maktab_a') {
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
                } elseif ($maktab === 'maktab_c') {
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
                } elseif ($maktab === 'combo') {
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
                    $term = '%' . $maktab . '%';
                    $bq->where('camp', 'LIKE', $term);
                }
            });
        }

        // Package Filter
        if (!empty($packageId) && $packageId !== 'all') {
            $query->whereHas('booking', function ($bq) use ($packageId) {
                $bq->where('package_id', $packageId);
            });
        }

        $persons = $query->orderBy('booking_id', 'desc')->orderBy('id', 'asc')->get();

        // KPI Statistics
        $totalPersons   = $persons->count();
        $maleCount      = $persons->filter(fn($p) => strtolower($p->gender ?? '') === 'male')->count();
        $femaleCount    = $persons->filter(fn($p) => strtolower($p->gender ?? '') === 'female')->count();
        $passportCount  = $persons->filter(fn($p) => !empty($p->passport_number) && trim($p->passport_number) !== '-')->count();
        $cnicCount      = $persons->filter(fn($p) => !empty($p->cnic) && trim($p->cnic) !== '-')->count();
        $photoCount     = $persons->filter(fn($p) => !empty($p->photo))->count();

        // Dropdown Data (cached for performance)
        $packages = \Illuminate\Support\Facades\Cache::remember('person_report_packages', 300, function () {
            return Package::latest()->get();
        });
        $distinctCamps = \Illuminate\Support\Facades\Cache::remember('person_report_distinct_camps', 180, function () {
            return Booking::whereNotNull('camp')->where('camp', '!=', '')->distinct()->pluck('camp')->toArray();
        });

        return compact(
            'persons',
            'totalPersons',
            'maleCount',
            'femaleCount',
            'passportCount',
            'cnicCount',
            'photoCount',
            'packages',
            'distinctCamps',
            'search',
            'gender',
            'maktab',
            'packageId'
        );
    }

    public function index(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('person_report_view');
        }
        $data = $this->getFilteredPersons($request);

        return view('reports.person', $data);
    }

    public function exportPdf(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('person_report_export');
        }
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $data = $this->getFilteredPersons($request);
        $visibleCols = $this->parseVisibleColumns($request);
        if (is_array($visibleCols)) {
            $visibleCols = array_values(array_filter($visibleCols, fn($v) => $v !== 'action'));
        }
        $data['visibleColumns'] = $visibleCols;

        $showPictures = ($visibleCols === null || in_array('picture', $visibleCols, true));
        if ($showPictures) {
            $thumbDir = $this->ensureThumbnailDir();
            foreach ($data['persons'] as $person) {
                if (!empty($person->photo)) {
                    $person->thumb_photo = $this->getFastThumbnail($person->photo, $thumbDir, 60, 72);
                }
            }
        }

        $paperOrientation = ($visibleCols === null || count($visibleCols) > 7) ? 'landscape' : 'portrait';
        $data['paperOrientation'] = $paperOrientation;

        $maktabPart = (!empty($data['maktab']) && $data['maktab'] !== 'all') ? '_' . strtoupper(str_replace(' ', '_', $data['maktab'])) : '';
        $genderPart = (!empty($data['gender']) && $data['gender'] !== 'all') ? '_' . strtoupper($data['gender']) : '';
        $fileName = 'Official_Person_Manifest' . $maktabPart . $genderPart . '_' . date('Ymd_His') . '.pdf';

        return $this->renderFastPdfDownload('reports.person_pdf', $data, $fileName, $paperOrientation);
    }

    public function exportExcel(Request $request)
    {
        if (!isCompanyUser()) {
            $this->authorize('person_report_export');
        }
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        $data = $this->getFilteredPersons($request);
        $persons = $data['persons'];
        $visibleCols = $this->parseVisibleColumns($request);

        $defaultCols = ['sr', 'picture', 'hajj-id', 'hb', 'name', 'gender', 'passport', 'cnic', 'phone', 'voucher', 'package', 'maktab'];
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
            'hb'           => ['label' => 'HB NUMBER',             'width' => 12, 'html_width' => '80px',  'align' => 'center'],
            'name'         => ['label' => 'FULL NAME',             'width' => 28, 'html_width' => '200px', 'align' => 'left'],
            'given-name'   => ['label' => 'GIVEN NAME',            'width' => 18, 'html_width' => '130px', 'align' => 'left'],
            'surname'      => ['label' => 'SURNAME',               'width' => 18, 'html_width' => '130px', 'align' => 'left'],
            'father-name'  => ['label' => 'HUSBAND / FATHER NAME', 'width' => 24, 'html_width' => '160px', 'align' => 'left'],
            'gender'       => ['label' => 'GENDER',                'width' => 11, 'html_width' => '75px',  'align' => 'center'],
            'dob'          => ['label' => 'DOB',                   'width' => 13, 'html_width' => '90px',  'align' => 'center'],
            'passport'     => ['label' => 'PASSPORT NO',           'width' => 16, 'html_width' => '110px', 'align' => 'center'],
            'passport-doi' => ['label' => 'DATE OF ISSUE',         'width' => 14, 'html_width' => '95px',  'align' => 'center'],
            'passport-exp' => ['label' => 'PASSPORT EXPIRY',       'width' => 15, 'html_width' => '95px',  'align' => 'center'],
            'cnic'         => ['label' => 'CNIC',                  'width' => 18, 'html_width' => '125px', 'align' => 'center'],
            'phone'        => ['label' => 'PHONE / CONTACT',       'width' => 16, 'html_width' => '110px', 'align' => 'center'],
            'voucher'      => ['label' => 'VOUCHER / REF',         'width' => 15, 'html_width' => '100px', 'align' => 'center'],
            'client'       => ['label' => 'CLIENT / GROUP',        'width' => 22, 'html_width' => '150px', 'align' => 'left'],
            'package'      => ['label' => 'PACKAGE',               'width' => 24, 'html_width' => '160px', 'align' => 'left'],
            'maktab'       => ['label' => 'MAKTAB / CAMP',         'width' => 18, 'html_width' => '120px', 'align' => 'center'],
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

        $maktabLabel = strtoupper((string) ($data['maktab'] ?: 'ALL'));
        $genderLabel = strtoupper((string) ($data['gender'] ?: 'ALL'));
        $maktabPart = (!empty($data['maktab']) && $data['maktab'] !== 'all') ? '_' . strtoupper(str_replace(' ', '_', $data['maktab'])) : '';
        $genderPart = (!empty($data['gender']) && $data['gender'] !== 'all') ? '_' . strtoupper($data['gender']) : '';
        $baseFilePart = 'Official_Person_Manifest' . $maktabPart . $genderPart . '_' . date('Ymd_His');
        $filterSummary = 'Generated: ' . date('d M Y, h:i A') . ' | Maktab: ' . $maktabLabel . ' | Gender: ' . $genderLabel . ' | Total: ' . $data['totalPersons'];

        $kpis = [
            ['label' => 'Total Pilgrims',     'val' => number_format($data['totalPersons'])],
            ['label' => 'Male Pilgrims',      'val' => number_format($data['maleCount'])],
            ['label' => 'Female Pilgrims',    'val' => number_format($data['femaleCount'])],
            ['label' => 'Passports Recorded', 'val' => number_format($data['passportCount'])],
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
            $xlsxResponse = $this->buildPersonXlsxResponse($persons, $activeCols, $filterSummary, $kpis, $baseFilePart, $tempDir, $thumbDir);
            if ($xlsxResponse !== null) {
                return $xlsxResponse;
            }
        }

        return $this->buildPersonMhtmlResponse($persons, $activeCols, $filterSummary, $kpis, $baseFilePart, $tempDir, $thumbDir);
    }

    private function buildPersonXlsxResponse($persons, array $activeCols, string $filterSummary, array $kpis, string $baseFilePart, string $tempDir, string $thumbDir)
    {
        try {
            $colKeys  = array_keys($activeCols);
            $colCount = count($activeCols);
            $lastCol  = $this->colLetter($colCount);

            $tempZipPath = $tempDir . '/person_manifest_' . uniqid() . '.xlsx';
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
            $rowsXml .= '<row r="1" ht="34" customHeight="1"><c r="A1" s="1" t="inlineStr"><is><t>' . $xmlEscape('PIRWANI HAJJ GROUP (PVT) LTD. - OFFICIAL BOOKING PERSON & PILGRIM MANIFEST') . '</t></is></c>';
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
            $sr        = 1;
            $picColIdx = array_search('picture', $colKeys, true);

            foreach ($persons as $p) {
                $photoEmbedded = false;
                if ($picColIdx !== false && !empty($p->photo)) {
                    $photoPath = $this->getFastThumbnail($p->photo, $thumbDir, 60, 72);
                    if ($photoPath && file_exists($photoPath)) {
                        $this->embedXlsxPhoto($zip, $photoPath, $curRow, $picColIdx, $drawingRelsArr, $drawingsXmlArr, $mediaCount);
                        $photoEmbedded = true;
                    }
                }

                $booking    = $p->booking;
                $campName   = $booking ? ($booking->camp ?: ($booking->package?->camp_category ? 'Maktab ' . $booking->package->camp_category : 'Standard Camp')) : '—';
                $pkgTitle   = $booking && $booking->package ? ($booking->package->package_title ?: $booking->package->name) : ($booking ? strtoupper($booking->package_type ?? '—') : '—');
                $voucherNo  = $booking ? ($booking->voucher_number ?: ('UB' . str_pad($booking->id, 6, '0', STR_PAD_LEFT))) : '—';
                $clientName = $booking ? ($booking->client?->name ?? ($booking->company?->company_name ?? 'Direct Booking')) : '—';
                $pGender    = strtoupper($p->gender ?? 'MALE');
                $isFemale   = ($pGender === 'FEMALE');
                $rawDoi     = $p->date_of_issue ?: $p->passport_issue_date;
                $doiStr     = !empty($rawDoi) ? date('d M Y', strtotime($rawDoi)) : '—';
                $expStr     = !empty($p->passport_expiry_date) ? date('d M Y', strtotime($p->passport_expiry_date)) : '—';
                $dobStr     = !empty($p->dob) ? date('d M Y', strtotime($p->dob)) : '—';

                $cells = '';
                foreach ($colKeys as $ci => $ck) {
                    $cLetter = $this->colLetter($ci + 1);
                    if ($ck === 'picture') {
                        $cells .= $photoEmbedded
                            ? '<c r="' . $cLetter . $curRow . '" s="7"/>'
                            : '<c r="' . $cLetter . $curRow . '" s="7" t="inlineStr"><is><t>—</t></is></c>';
                        continue;
                    }
                    $style = match ($ck) {
                        'sr', 'hajj-id', 'passport', 'voucher' => 9,
                        'hb'       => !empty($p->hb_number) ? 13 : 7,
                        'name'     => 10,
                        'given-name', 'surname', 'father-name', 'client', 'package' => 8,
                        'gender'   => $isFemale ? 12 : 11,
                        'maktab'   => $campName !== '—' ? 19 : 7,
                        default    => 7,
                    };
                    $val = match ($ck) {
                        'sr'           => (string) $sr,
                        'hajj-id'      => $p->hajj_id ?? '—',
                        'hb'           => $p->hb_number ?? '—',
                        'name'         => $p->full_name ?? trim(($p->given_name ?? '') . ' ' . ($p->surname ?? '')),
                        'given-name'   => $p->given_name ?? '—',
                        'surname'      => $p->surname ?? '—',
                        'father-name'  => $p->father_name ?? '—',
                        'gender'       => $pGender,
                        'dob'          => $dobStr,
                        'passport'     => $p->passport_number ?? '—',
                        'passport-doi' => $doiStr,
                        'passport-exp' => $expStr,
                        'cnic'         => $p->cnic ?? '—',
                        'phone'        => $p->phone ?? '—',
                        'voucher'      => $voucherNo,
                        'client'       => $clientName,
                        'package'      => $pkgTitle,
                        'maktab'       => $campName,
                        default        => '—',
                    };
                    $cells .= '<c r="' . $cLetter . $curRow . '" s="' . $style . '" t="inlineStr"><is><t>' . $xmlEscape($val) . '</t></is></c>';
                }

                $rowHeight = ($picColIdx !== false) ? 46 : 24;
                $rowsXml  .= '<row r="' . $curRow . '" ht="' . $rowHeight . '" customHeight="1">' . $cells . '</row>';
                $sr++;
                $curRow++;
            }

            $this->writeXlsxPackage($zip, 'Pilgrims Manifest', $rowsXml, $activeCols, $mergeCells, $drawingRelsArr, $drawingsXmlArr, $headerRowNum);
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
            \Illuminate\Support\Facades\Log::warning('PersonReportController ZipArchive failed, falling back to Excel HTML: ' . $e->getMessage());
        }

        return null;
    }

    private function buildPersonMhtmlResponse($persons, array $activeCols, string $filterSummary, array $kpis, string $baseFilePart, string $tempDir, string $thumbDir)
    {
        $totalColsCount = count($activeCols);
        $fileName = $baseFilePart . '.xls';
        $boundary = '----=_Part_Person_' . md5((string) microtime(true));
        $imagesToEmbed = [];
        $imgCounter = 0;

        ob_start();
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
        echo '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Pilgrims Manifest</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
        echo '<style>
            body { font-family: Arial, sans-serif; font-size: 11px; }
            table { border-collapse: collapse; width: 100%; }
            th { background-color: #1E293B; color: #FFFFFF; font-weight: bold; border: 1px solid #000; text-align: center; vertical-align: middle; height: 28px; font-size: 11px; }
            td { border: 1px solid #CBD5E1; vertical-align: middle; padding: 5px; font-size: 11px; }
            .center { text-align: center; }
            .text-cell { mso-number-format: "\@"; }
            .gender-male { color: #1E3A8A; font-weight: bold; }
            .gender-female { color: #9D174D; font-weight: bold; }
        </style></head><body><table>';
        echo '<tr><th colspan="' . $totalColsCount . '" style="font-size: 15px; height: 36px; background-color: #071527; color: #F3DC9B; border: none;">PIRWANI HAJJ GROUP - OFFICIAL BOOKING PERSON & PILGRIM MANIFEST</th></tr>';
        echo '<tr><td colspan="' . $totalColsCount . '" style="text-align: center; font-style: italic; color: #64748B; border: none; height: 24px;">' . htmlspecialchars($filterSummary) . '</td></tr>';
        echo '<tr>';
        foreach ($activeCols as $cdef) {
            echo '<th>' . htmlspecialchars($cdef['label']) . '</th>';
        }
        echo '</tr>';

        $sr = 1;
        foreach ($persons as $p) {
            $booking = $p->booking;
            $campName = $booking ? ($booking->camp ?: ($booking->package?->camp_category ? 'Maktab ' . $booking->package->camp_category : 'Standard Camp')) : '—';
            $pkgTitle = $booking && $booking->package ? ($booking->package->package_title ?: $booking->package->name) : ($booking ? strtoupper($booking->package_type ?? '—') : '—');
            $voucherNo = $booking ? ($booking->voucher_number ?: ('UB' . str_pad($booking->id, 6, '0', STR_PAD_LEFT))) : '—';
            $clientName = $booking ? ($booking->client?->name ?? ($booking->company?->company_name ?? 'Direct Booking')) : '—';
            $pGender = strtoupper($p->gender ?? 'MALE');
            $genderClass = ($pGender === 'FEMALE') ? 'gender-female' : 'gender-male';
            $rawDoi = $p->date_of_issue ?: $p->passport_issue_date;
            $doiStr = !empty($rawDoi) ? date('d M Y', strtotime($rawDoi)) : '—';
            $expStr = !empty($p->passport_expiry_date) ? date('d M Y', strtotime($p->passport_expiry_date)) : '—';
            $dobStr = !empty($p->dob) ? date('d M Y', strtotime($p->dob)) : '—';

            echo '<tr style="height: 46px;">';
            foreach (array_keys($activeCols) as $ck) {
                switch ($ck) {
                    case 'sr': echo '<td class="center">' . ($sr++) . '</td>'; break;
                    case 'picture':
                        $photoFile = !empty($p->photo) ? $this->getFastThumbnail($p->photo, $thumbDir, 90, 110) : null;
                        if ($photoFile && file_exists($photoFile) && ($imgRaw = @file_get_contents($photoFile))) {
                            $imgCounter++;
                            $rawExt = strtolower(pathinfo($photoFile, PATHINFO_EXTENSION)) ?: 'jpg';
                            $ext = in_array($rawExt, ['jfif', 'pjpeg', 'pjp']) ? 'jpg' : $rawExt;
                            $mime = ($ext === 'png') ? 'image/png' : (($ext === 'gif') ? 'image/gif' : 'image/jpeg');
                            $imgItem = ['cid' => "photo_{$imgCounter}", 'filename' => "photo_{$imgCounter}.{$ext}", 'mime' => $mime, 'data' => base64_encode($imgRaw)];
                            $imagesToEmbed[] = $imgItem;
                            echo '<td class="center"><img src="http://report.local/' . $imgItem['filename'] . '" width="36" height="42" alt="Photo"></td>';
                        } else {
                            echo '<td class="center">—</td>';
                        }
                        break;
                    case 'hajj-id': echo '<td class="center text-cell"><strong>' . htmlspecialchars($p->hajj_id ?? '—') . '</strong></td>'; break;
                    case 'hb': echo '<td class="center text-cell">' . htmlspecialchars($p->hb_number ?? '—') . '</td>'; break;
                    case 'name': echo '<td><strong>' . htmlspecialchars($p->full_name ?? trim(($p->given_name ?? '') . ' ' . ($p->surname ?? ''))) . '</strong></td>'; break;
                    case 'given-name': echo '<td>' . htmlspecialchars($p->given_name ?? '—') . '</td>'; break;
                    case 'surname': echo '<td>' . htmlspecialchars($p->surname ?? '—') . '</td>'; break;
                    case 'father-name': echo '<td>' . htmlspecialchars($p->father_name ?? '—') . '</td>'; break;
                    case 'gender': echo '<td class="center ' . $genderClass . '">' . htmlspecialchars($pGender) . '</td>'; break;
                    case 'dob': echo '<td class="center text-cell">' . htmlspecialchars($dobStr) . '</td>'; break;
                    case 'passport': echo '<td class="center text-cell"><strong>' . htmlspecialchars($p->passport_number ?? '—') . '</strong></td>'; break;
                    case 'passport-doi': echo '<td class="center text-cell">' . htmlspecialchars($doiStr) . '</td>'; break;
                    case 'passport-exp': echo '<td class="center text-cell">' . htmlspecialchars($expStr) . '</td>'; break;
                    case 'cnic': echo '<td class="center text-cell">' . htmlspecialchars($p->cnic ?? '—') . '</td>'; break;
                    case 'phone': echo '<td class="center text-cell">' . htmlspecialchars($p->phone ?? '—') . '</td>'; break;
                    case 'voucher': echo '<td class="center text-cell">' . htmlspecialchars($voucherNo) . '</td>'; break;
                    case 'client': echo '<td>' . htmlspecialchars($clientName) . '</td>'; break;
                    case 'package': echo '<td>' . htmlspecialchars($pkgTitle) . '</td>'; break;
                    case 'maktab': echo '<td class="center"><strong>' . htmlspecialchars($campName) . '</strong></td>'; break;
                }
            }
            echo '</tr>';
        }
        echo '</table></body></html>';
        $htmlBody = ob_get_clean();

        $mhtml = "MIME-Version: 1.0\r\n";
        $mhtml .= "Content-Type: multipart/related; boundary=\"{$boundary}\"; type=\"text/html\"\r\n\r\n";
        $mhtml .= "--{$boundary}\r\nContent-Type: text/html; charset=\"utf-8\"\r\nContent-Transfer-Encoding: 8bit\r\nContent-Location: http://report.local/index.html\r\n\r\n{$htmlBody}\r\n\r\n";
        foreach ($imagesToEmbed as $img) {
            $mhtml .= "--{$boundary}\r\nContent-Type: {$img['mime']}\r\nContent-Transfer-Encoding: base64\r\nContent-Location: http://report.local/{$img['filename']}\r\nContent-ID: <{$img['cid']}>\r\n\r\n" . chunk_split($img['data']) . "\r\n";
        }
        $mhtml .= "--{$boundary}--\r\n";

        $tempMhtmlPath = $tempDir . '/person_manifest_' . uniqid() . '.xls';
        file_put_contents($tempMhtmlPath, $mhtml);

        return response()->download($tempMhtmlPath, $fileName, [
            'Content-Type' => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Access-Control-Expose-Headers' => 'Content-Disposition, Content-Type',
            'Cache-Control' => 'max-age=0, must-revalidate',
        ])->deleteFileAfterSend(true);
    }
}
