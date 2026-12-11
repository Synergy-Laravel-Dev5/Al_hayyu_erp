<?php

namespace App\Http\Controllers\Concerns;

use Carbon\Carbon;
use Illuminate\Http\Request;

trait ReportExportHelpers
{
    private array $thumbMemo = [];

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
        if (empty($photoPath)) {
            return null;
        }
        $memoKey = $photoPath . "|{$maxW}x{$maxH}";
        if (array_key_exists($memoKey, $this->thumbMemo)) {
            return $this->thumbMemo[$memoKey];
        }

        $fullPath = $this->resolvePhotoPath($photoPath);
        if (!$fullPath) {
            return $this->thumbMemo[$memoKey] = null;
        }

        $ext       = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $supported = ['jpg', 'jpeg', 'jfif', 'pjpeg', 'pjp', 'png', 'webp', 'gif', 'bmp'];
        if (!in_array($ext, $supported, true)) {
            return $this->thumbMemo[$memoKey] = $fullPath;
        }

        $mtime     = filemtime($fullPath);
        $fileSize  = filesize($fullPath);
        $hash      = md5($fullPath . '_' . $mtime . "_{$maxW}x{$maxH}");
        $thumbPath = $thumbDir . '/' . $hash . '.jpg';

        if (file_exists($thumbPath) && filesize($thumbPath) > 0) {
            return $this->thumbMemo[$memoKey] = $thumbPath;
        }

        if ($fileSize <= 25600 && in_array($ext, ['jpg', 'jpeg'], true)) {
            return $this->thumbMemo[$memoKey] = $fullPath;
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

    private function resolveStayStatusText($checkIn, $checkOut, string $todayLabel = 'Check-in Today'): string
    {
        if (!$checkIn) {
            return 'Scheduled';
        }
        $ci = $checkIn instanceof Carbon ? $checkIn : Carbon::parse($checkIn);
        $co = $checkOut ? ($checkOut instanceof Carbon ? $checkOut : Carbon::parse($checkOut)) : null;

        if ($ci->isToday()) {
            return $todayLabel;
        }
        if ($ci->isTomorrow()) {
            return 'Tomorrow';
        }
        if ($co && $co->isPast()) {
            return 'Checked Out';
        }
        if ($ci->isPast() && ($co ? ($co->isFuture() || $co->isToday()) : true)) {
            return 'In-House';
        }
        if ($ci->isFuture()) {
            return 'Upcoming';
        }
        return 'Scheduled';
    }

    private function getStandardReportXlsxStyles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="10">
    <font><name val="Arial"/><sz val="10"/></font>
    <font><name val="Arial"/><sz val="13"/><b/><color rgb="FFF3DC9B"/></font>
    <font><name val="Arial"/><sz val="9.5"/><i/><color rgb="FF475569"/></font>
    <font><name val="Arial"/><sz val="8.5"/><b/><color rgb="FF64748B"/></font>
    <font><name val="Arial"/><sz val="10.5"/><b/><color rgb="FF000000"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FFFFFFFF"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF1E3A8A"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF9D174D"/></font>
    <font><name val="Arial"/><sz val="10.5"/><b/><color rgb="FFC00000"/></font>
    <font><name val="Arial"/><sz val="10"/><b/><color rgb="FF0F172A"/></font>
  </fonts>
  <fills count="11">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF071527"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFEFCE8"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFEF9C3"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FF000000"/></left>
      <right style="thin"><color rgb="FF000000"/></right>
      <top style="thin"><color rgb="FF000000"/></top>
      <bottom style="thin"><color rgb="FF000000"/></bottom>
    </border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="22">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <!-- 1: Title Navy/Gold -->
    <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 2: Filter Subtitle -->
    <xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 3: KPI Header -->
    <xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 4: KPI Value -->
    <xf numFmtId="0" fontId="4" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 5: Header Center (Light Slate + Black Border matching Web & PDF) -->
    <xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <!-- 6: Header Left -->
    <xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <!-- 7: Normal Center -->
    <xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <!-- 8: Normal Left -->
    <xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <!-- 9: Bold Center -->
    <xf numFmtId="0" fontId="9" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <!-- 10: Bold Left -->
    <xf numFmtId="0" fontId="9" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <!-- 11: Male -->
    <xf numFmtId="0" fontId="6" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 12: Female -->
    <xf numFmtId="0" fontId="7" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 13: HB Dark Badge -->
    <xf numFmtId="0" fontId="5" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <!-- 14: Room No Red Bold -->
    <xf numFmtId="0" fontId="8" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <!-- 15: Makkah Green Tint Left -->
    <xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <!-- 16: Azizia Yellow Tint Left -->
    <xf numFmtId="0" fontId="0" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <!-- 17: Madinah Blue Tint Left -->
    <xf numFmtId="0" fontId="0" fillId="9" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <!-- 18: Mina Slate Tint Center -->
    <xf numFmtId="0" fontId="9" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <!-- 19: Maktab Yellow Badge Center -->
    <xf numFmtId="0" fontId="9" fillId="10" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <!-- 20: Header Green (Makkah) -->
    <xf numFmtId="0" fontId="4" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
    <!-- 21: Header Yellow (Azizia) / Blue (Madinah via 17) -->
    <xf numFmtId="0" fontId="4" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
  </cellXfs>
</styleSheet>';
    }

    private function writeXlsxPackage(\ZipArchive $zip, string $sheetName, string $rowsXml, array $activeCols, array $mergeCells, array $drawingRelsArr, array $drawingsXmlArr, int $freezeRow): void
    {
        $hasDrawings = !empty($drawingsXmlArr);
        $drawingOverride = $hasDrawings
            ? "\n" . '  <Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>'
            : '';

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
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' . $drawingOverride . '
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
    <sheet name="' . htmlspecialchars($sheetName, ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>');

        $zip->addFromString('xl/styles.xml', $this->getStandardReportXlsxStyles());

        if ($hasDrawings) {
            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>
</Relationships>');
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
        $ci = 1;
        foreach ($activeCols as $cdef) {
            $colsXml .= '<col min="' . $ci . '" max="' . $ci . '" width="' . $cdef['width'] . '" customWidth="1"/>';
            $ci++;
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

        $drawingTag = !empty($drawingsXmlArr) ? '<drawing r:id="rId1"/>' : '';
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
    }

    private function embedXlsxPhoto(\ZipArchive $zip, string $photoPath, int $row1Based, int $col0Based, array &$drawingRelsArr, array &$drawingsXmlArr, int &$mediaCount): void
    {
        $mediaCount++;
        $rawExt    = strtolower(pathinfo($photoPath, PATHINFO_EXTENSION)) ?: 'jpg';
        $ext       = in_array($rawExt, ['jfif', 'pjpeg', 'pjp'], true) ? 'jpg' : $rawExt;
        $mediaName = "image{$mediaCount}.{$ext}";
        $zip->addFile($photoPath, "xl/media/{$mediaName}");
        $drawingRelsArr[] = '<Relationship Id="rId' . $mediaCount . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/' . $mediaName . '"/>';

        $r0 = $row1Based - 1;
        $drawingsXmlArr[] = '  <xdr:oneCellAnchor>
    <xdr:from>
      <xdr:col>' . $col0Based . '</xdr:col>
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

    private function findHeadlessBrowser(): ?string
    {
        $candidates = [
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            '/usr/bin/google-chrome',
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
        ];
        foreach ($candidates as $bin) {
            if (is_file($bin)) {
                return $bin;
            }
        }
        return null;
    }

    private function cleanupDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        try {
            $items = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($items as $item) {
                $item->isDir() ? @rmdir($item->getRealPath()) : @unlink($item->getRealPath());
            }
            @rmdir($dir);
        } catch (\Throwable $e) {
            // ignore cleanup errors
        }
    }

    private function renderFastPdfDownload(string $viewName, array $data, string $fileName, string $orientation = 'landscape')
    {
        $browser = $this->findHeadlessBrowser();
        if ($browser && function_exists('exec')) {
            $data['isChromePdf'] = true;
            $html = view($viewName, $data)->render();

            // Convert local Windows/Unix image paths into file:/// URLs for Chromium
            $html = preg_replace_callback('/\bsrc="([^"]+)"/i', function ($m) {
                $raw = $m[1];
                if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, 'data:') || str_starts_with($raw, 'file://')) {
                    return $m[0];
                }
                $norm = str_replace('\\', '/', $raw);
                if (preg_match('/^[A-Za-z]:\//', $norm) || str_starts_with($norm, '/')) {
                    $prefix = str_starts_with($norm, '/') ? 'file://' : 'file:///';
                    return 'src="' . $prefix . str_replace(' ', '%20', $norm) . '"';
                }
                return $m[0];
            }, $html);

            $chromeCss = '<style>'
                . '* { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }'
                . '@page { size: A4 ' . $orientation . '; margin: 7mm 7mm 10mm 7mm; @bottom-center { content: "Pirwani Hajj Group — Page " counter(page) " of " counter(pages); font-family: Arial, sans-serif; font-size: 6.5pt; color: #64748b; } }'
                . 'thead { display: table-header-group; } tr { break-inside: avoid; } .footer { display: none !important; }'
                . '</style></head>';
            $html = str_ireplace('</head>', $chromeCss, $html);

            $uid        = uniqid('pdf_', true);
            $tmpHtml    = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $uid . '.html';
            $tmpPdf     = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $uid . '.pdf';
            $profileDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'chrome_prof_' . $uid;

            @file_put_contents($tmpHtml, $html);
            unset($html);

            $htmlUrl = 'file:///' . ltrim(str_replace('\\', '/', $tmpHtml), '/');
            $cmd = '"' . $browser . '" --headless=new --disable-gpu --no-sandbox --disable-dev-shm-usage --no-pdf-header-footer --user-data-dir="' . $profileDir . '" --print-to-pdf="' . $tmpPdf . '" "' . $htmlUrl . '" 2>&1';
            $out = [];
            $code = 1;
            @exec($cmd, $out, $code);

            @unlink($tmpHtml);
            $this->cleanupDir($profileDir);

            if ($code === 0 && file_exists($tmpPdf) && filesize($tmpPdf) > 1000) {
                return response()->download($tmpPdf, $fileName, [
                    'Content-Type' => 'application/pdf',
                ])->deleteFileAfterSend(true);
            }
            @unlink($tmpPdf);
        }

        // Fallback: DomPDF (used if headless Chromium is unavailable)
        $data['isChromePdf'] = false;
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($viewName, $data);
        $pdf->setPaper('A4', $orientation);
        $pdf->setOption('isHtml5ParserEnabled', true);
        $pdf->setOption('isRemoteEnabled', false);

        return $pdf->download($fileName);
    }
}
