<?php

namespace App\Services;

use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ExportService
{
    /**
     * Stream a valid Excel (.xlsx) workbook built with ZipArchive.
     *
     * @param string $filenameBase Without extension
     * @param string $title Document title row
     * @param array<int, string> $metaLines Subtitle / period lines
     * @param array<int, string> $headers Column headers
     * @param array<int, array<int, string|int|float>> $rows Table rows
     */
    public function downloadExcel(
        string $filenameBase,
        string $title,
        array $metaLines,
        array $headers,
        array $rows
    ): BinaryFileResponse {
        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Ekstensi PHP ZipArchive tidak tersedia untuk membuat dokumen Excel.');
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'vow_xlsx_');
        if ($tempPath === false) {
            throw new \RuntimeException('Gagal membuat file sementara untuk ekspor Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tempPath, ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new \RuntimeException('Gagal menginisialisasi arsip Excel (.xlsx).');
        }

        try {
            $allRows = [];
            $allRows[] = [$title];
            foreach ($metaLines as $line) {
                $allRows[] = [$line];
            }
            $allRows[] = [];
            $allRows[] = $headers;
            foreach ($rows as $row) {
                $allRows[] = array_values($row);
            }

            $sheetXml = $this->buildWorksheetXml($allRows);

            $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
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
        <sheet name="Laporan" sheetId="1" r:id="rId1"/>
    </sheets>
</workbook>');

            $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="2">
        <font><sz val="10"/><name val="Calibri"/></font>
        <font><b/><sz val="10"/><name val="Calibri"/></font>
    </fonts>
    <fills count="2">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFEAF2EC"/></patternFill></fill>
    </fills>
    <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>
    <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
    <cellXfs count="2">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="1" fillId="1" borderId="0" xfId="0" applyFont="1" applyFill="1"/>
    </cellXfs>
</styleSheet>');

            $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
            $zip->close();
        } catch (\Throwable $e) {
            @$zip->close();
            @unlink($tempPath);
            throw $e;
        }

        $filename = $filenameBase . '_' . date('Ymd_His') . '.xlsx';

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Pragma' => 'public',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Generate a clean multi-page landscape A4 PDF document without external binaries.
     *
     * @param string $filenameBase Without extension
     * @param string $title Document title
     * @param array<int, string> $metaLines Subtitle / period lines
     * @param array<int, string> $headers Column headers
     * @param array<int, array<int, string|int|float>> $rows Table rows
     */
    public function downloadPdf(
        string $filenameBase,
        string $title,
        array $metaLines,
        array $headers,
        array $rows
    ): Response {
        $pdfBinary = $this->buildSimplePdf($title, $metaLines, $headers, $rows);
        $filename = $filenameBase . '_' . date('Ymd_His') . '.pdf';

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => strlen($pdfBinary),
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Pragma' => 'public',
        ]);
    }

    protected function buildWorksheetXml(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $rowIndex => $row) {
            $r = $rowIndex + 1;
            $xml .= '<row r="' . $r . '">';
            foreach (array_values($row) as $colIndex => $val) {
                $colRef = $this->colLetter($colIndex) . $r;
                $styleAttr = ($rowIndex === 0) ? ' s="1"' : '';
                if (is_int($val) || is_float($val)) {
                    $xml .= '<c r="' . $colRef . '"' . $styleAttr . '><v>' . $val . '</v></c>';
                } else {
                    $neutralized = $this->neutralizeSpreadsheetFormula((string) $val);
                    $escaped = htmlspecialchars($neutralized, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml .= '<c r="' . $colRef . '" t="inlineStr"' . $styleAttr . '><is><t>' . $escaped . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }

        $xml .= '</sheetData></worksheet>';
        return $xml;
    }

    /**
     * Neutralize spreadsheet formula triggers (=, +, -, @, tab, CR) on string cells.
     */
    protected function neutralizeSpreadsheetFormula(string $value): string
    {
        if (preg_match('/^[\x00-\x20]*[=+\-@\t\r]/', $value) === 1) {
            return "'" . $value;
        }

        return $value;
    }

    protected function colLetter(int $index): string
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr(($index % 26) + 65) . $letter;
            $index = intdiv($index, 26) - 1;
        }
        return $letter;
    }

    protected function buildSimplePdf(string $title, array $metaLines, array $headers, array $rows): string
    {
        // A4 Landscape: 842 x 595 pt
        $pageWidth = 842;
        $pageHeight = 595;
        $marginX = 32;
        $usableWidth = $pageWidth - ($marginX * 2);
        $colCount = max(1, count($headers));
        $colWidth = $usableWidth / $colCount;

        $pagesContent = [];
        $currentStream = '';
        $y = $pageHeight - 40;

        $appendHeader = function () use (&$currentStream, &$y, $title, $metaLines, $headers, $marginX, $colWidth, $usableWidth, $pageHeight) {
            $y = $pageHeight - 36;
            $currentStream .= "BT /F2 13 Tf {$marginX} {$y} Td (" . $this->escapePdfText($title) . ") Tj ET\n";
            $y -= 16;

            foreach ($metaLines as $meta) {
                $currentStream .= "BT /F1 8.5 Tf {$marginX} {$y} Td (" . $this->escapePdfText($meta) . ") Tj ET\n";
                $y -= 12;
            }
            $y -= 6;

            // Header bar
            $barBottom = $y - 4;
            $currentStream .= "0.91 0.95 0.92 rg {$marginX} {$barBottom} {$usableWidth} 16 re f\n0 0 0 rg\n";
            foreach ($headers as $idx => $head) {
                $x = $marginX + ($idx * $colWidth) + 2;
                $text = $this->fitCellText((string) $head, $colWidth, 7.5);
                $currentStream .= "BT /F2 7.5 Tf {$x} {$y} Td (" . $this->escapePdfText($text) . ") Tj ET\n";
            }
            $y -= 16;
            $currentStream .= "0.6 0.6 0.6 RG 0.5 w {$marginX} " . ($y + 10) . " m " . ($marginX + $usableWidth) . " " . ($y + 10) . " l S\n";
        };

        $appendHeader();

        if (empty($rows)) {
            $currentStream .= "BT /F1 9 Tf {$marginX} {$y} Td (" . $this->escapePdfText('Tidak ada data untuk periode yang dipilih.') . ") Tj ET\n";
        } else {
            foreach ($rows as $row) {
                if ($y < 42) {
                    $pagesContent[] = $currentStream;
                    $currentStream = '';
                    $appendHeader();
                }

                foreach (array_values($row) as $idx => $cell) {
                    if ($idx >= $colCount) {
                        break;
                    }
                    $x = $marginX + ($idx * $colWidth) + 2;
                    $text = $this->fitCellText((string) $cell, $colWidth, 7.5);
                    $currentStream .= "BT /F1 7.5 Tf {$x} {$y} Td (" . $this->escapePdfText($text) . ") Tj ET\n";
                }
                $y -= 13;
                $currentStream .= "0.9 0.9 0.9 RG 0.3 w {$marginX} " . ($y + 9) . " m " . ($marginX + $usableWidth) . " " . ($y + 9) . " l S\n";
            }
        }

        $pagesContent[] = $currentStream;

        // Build PDF objects:
        // 1: Catalog, 2: Pages, 3: Font F1 (Helvetica), 4: Font F2 (Helvetica-Bold), then pairs of Page + Content
        $objects = [];
        $pageObjectIds = [];
        $nextObjId = 5;

        foreach ($pagesContent as $stream) {
            $pageId = $nextObjId++;
            $contentId = $nextObjId++;
            $pageObjectIds[] = $pageId;

            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$pageWidth} {$pageHeight}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>";
            $len = strlen($stream);
            $objects[$contentId] = "<< /Length {$len} >>\nstream\n{$stream}endstream";
        }

        $kidsStr = implode(' ', array_map(fn ($id) => "{$id} 0 R", $pageObjectIds));
        $pageCount = count($pageObjectIds);

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = "<< /Type /Pages /Kids [{$kidsStr}] /Count {$pageCount} >>";
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjs = count($objects) + 1;
        $pdf .= "xref\n0 {$totalObjs}\n0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjs; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjs} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    protected function fitCellText(string $text, float $colWidth, float $fontSize): string
    {
        $maxChars = max(4, (int) floor(($colWidth - 4) / ($fontSize * 0.52)));
        $clean = preg_replace('/\s+/', ' ', trim($text)) ?? '';
        if (mb_strlen($clean) > $maxChars) {
            return mb_substr($clean, 0, $maxChars - 2) . '..';
        }
        return $clean;
    }

    protected function escapePdfText(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        $safe = $converted !== false ? $converted : $text;
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $safe);
    }
}
