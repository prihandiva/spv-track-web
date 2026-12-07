<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use SimpleXMLElement;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class MasterExcelService
{
    /**
     * Unduh template Excel (.xlsx) kosong dengan header kolom di baris 1.
     */
    public function downloadTemplateXlsx(string $fileNameBase, array $headers): BinaryFileResponse
    {
        return $this->streamXlsx($fileNameBase, $headers, []);
    }

    /**
     * Unduh data master ke format Excel (.xlsx).
     */
    public function downloadDataXlsx(string $fileNameBase, array $headers, iterable $rows): BinaryFileResponse
    {
        return $this->streamXlsx($fileNameBase, $headers, $rows);
    }

    /**
     * Unduh template CSV kosong dengan UTF-8 BOM.
     */
    public function downloadTemplateCsv(string $fileNameBase, array $headers): StreamedResponse
    {
        $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $fileNameBase).'.csv';

        return response()->streamDownload(function () use ($headers) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_values($headers));
            fclose($handle);
        }, $safeName, [
            'Content-Type' => 'text/csv; charset=utf-8',
        ]);
    }

    /**
     * Parse file unggahan Excel (.xlsx) atau CSV (.csv/.txt) menjadi baris asosiatif berdasarkan map header.
     *
     * @param  array<string, string>  $columnMap  [canonical_key => 'Header Label']
     * @param  array<int, string>  $requiredKeys
     * @return array{rows: array<int, array<string, string>>, missing_headers: array<int, string>, total_raw_rows: int}
     */
    public function parseUploadedFile(UploadedFile $file, array $columnMap, array $requiredKeys = []): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        $path = $file->getRealPath();

        if (! $path || ! is_file($path)) {
            throw new RuntimeException('File unggahan tidak dapat dibaca oleh server.');
        }

        $rawRows = match ($ext) {
            'xlsx' => $this->readXlsxRows($path),
            'csv', 'txt' => $this->readCsvRows($path),
            default => throw new RuntimeException('Format file tidak didukung. Gunakan file .xlsx atau .csv dari template.'),
        };

        if (count($rawRows) === 0) {
            throw new RuntimeException('File kosong dan tidak memiliki baris header.');
        }

        $headerRow = array_shift($rawRows);
        $normalizedHeaderToIndex = [];
        foreach ($headerRow as $idx => $cellValue) {
            $norm = $this->normalizeHeader((string) $cellValue);
            if ($norm !== '' && ! isset($normalizedHeaderToIndex[$norm])) {
                $normalizedHeaderToIndex[$norm] = $idx;
            }
        }

        $keyToIndex = [];
        $missingHeaders = [];

        foreach ($columnMap as $key => $label) {
            $candidates = array_unique([
                $this->normalizeHeader($label),
                $this->normalizeHeader($key),
            ]);

            $foundIdx = null;
            foreach ($candidates as $cand) {
                if (isset($normalizedHeaderToIndex[$cand])) {
                    $foundIdx = $normalizedHeaderToIndex[$cand];
                    break;
                }
            }

            if ($foundIdx !== null) {
                $keyToIndex[$key] = $foundIdx;
            } elseif (in_array($key, $requiredKeys, true)) {
                $missingHeaders[] = $label;
            }
        }

        if (! empty($missingHeaders)) {
            throw new RuntimeException('Header wajib tidak ditemukan di file: '.implode(', ', $missingHeaders).'. Pastikan Anda menggunakan Template Import Excel resmi.');
        }

        $mappedRows = [];
        foreach ($rawRows as $rawIdx => $row) {
            $assoc = [
                '_row' => $rawIdx + 2, // Baris 1 adalah header
                '_empty_columns' => [],
            ];
            $hasAnyContent = false;

            foreach ($columnMap as $key => $label) {
                $val = '';
                if (isset($keyToIndex[$key])) {
                    $val = trim((string) ($row[$keyToIndex[$key]] ?? ''));
                }
                if ($val !== '') {
                    $hasAnyContent = true;
                } else {
                    $assoc['_empty_columns'][] = $label;
                }
                $assoc[$key] = $val;
            }

            if ($hasAnyContent) {
                $mappedRows[] = $assoc;
            }
        }

        return [
            'rows' => $mappedRows,
            'missing_headers' => $missingHeaders,
            'total_raw_rows' => count($rawRows),
        ];
    }

    /**
     * Susun ringkasan pop-up notifikasi untuk baris Excel yang memiliki kolom kosong (diisi NULL/default).
     */
    public function buildEmptyColumnsPopupNotice(array $rows, array $skippedReasons = []): ?array
    {
        $items = [];
        foreach ($rows as $row) {
            $rowNo = $row['_row'] ?? null;
            $emptyCols = $row['_empty_columns'] ?? [];
            if ($rowNo && ! empty($emptyCols)) {
                $items[] = [
                    'row' => $rowNo,
                    'columns' => $emptyCols,
                    'note' => $skippedReasons[$rowNo] ?? 'Kolom kosong diisi NULL / nilai default.',
                ];
            }
        }

        if (empty($items)) {
            return null;
        }

        return [
            'total_rows' => count($items),
            'items' => $items,
        ];
    }

    /**
     * Buat file .xlsx standar OOXML dengan header terformat dan kirim untuk diunduh.
     */
    private function streamXlsx(string $fileNameBase, array $headers, iterable $rows): BinaryFileResponse
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia untuk membuat file .xlsx.');
        }

        $tmpDir = storage_path('app/tmp_excel');
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }

        $tempPath = $tmpDir.'/'.uniqid('master_', true).'.xlsx';
        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip .xlsx sementara.');
        }

        $headerValues = array_values($headers);
        $colWidths = array_map(fn ($h) => max(16, min(42, mb_strlen((string) $h) + 6)), $headerValues);

        $allRows = [$headerValues];
        foreach ($rows as $row) {
            $line = [];
            foreach (array_keys($headers) as $i => $key) {
                $val = is_array($row) ? ($row[$key] ?? ($row[$i] ?? '')) : '';
                $strVal = (string) $val;
                $line[] = $strVal;
                $colWidths[$i] = max($colWidths[$i] ?? 16, min(48, mb_strlen($strVal) + 4));
            }
            $allRows[] = $line;
        }

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildSheetXml($allRows, $colWidths));
        $zip->close();

        $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $fileNameBase).'.xlsx';

        return response()->download($tempPath, $safeName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Baca seluruh baris dari sheet pertama file .xlsx menggunakan ZipArchive & SimpleXML.
     *
     * @return array<int, array<int, string>>
     */
    private function readXlsxRows(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive diperlukan untuk membaca file .xlsx.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File .xlsx tidak valid atau rusak.');
        }

        try {
            $sharedStrings = [];
            $ssContent = $zip->getFromName('xl/sharedStrings.xml');
            if ($ssContent !== false) {
                $ssXml = @simplexml_load_string($ssContent);
                if ($ssXml instanceof SimpleXMLElement) {
                    foreach ($ssXml->si as $si) {
                        if (isset($si->t)) {
                            $sharedStrings[] = (string) $si->t;
                        } else {
                            $text = '';
                            foreach ($si->r as $r) {
                                $text .= (string) ($r->t ?? '');
                            }
                            $sharedStrings[] = $text;
                        }
                    }
                }
            }

            $sheetPath = $this->resolveFirstWorksheetPath($zip);
            $sheetContent = $zip->getFromName($sheetPath);
            if ($sheetContent === false) {
                throw new RuntimeException('Worksheet utama tidak ditemukan di dalam file .xlsx.');
            }

            $sheetXml = @simplexml_load_string($sheetContent);
            if (! $sheetXml instanceof SimpleXMLElement) {
                throw new RuntimeException('Isi XML worksheet tidak valid.');
            }

            $rows = [];
            if (! isset($sheetXml->sheetData->row)) {
                return [];
            }

            foreach ($sheetXml->sheetData->row as $rowNode) {
                $rowData = [];
                $fallbackCol = 0;

                foreach ($rowNode->c as $cell) {
                    $ref = (string) ($cell['r'] ?? '');
                    $colIdx = $ref !== '' ? $this->colLetterToIndex($ref) : $fallbackCol;
                    $fallbackCol = $colIdx + 1;

                    $type = (string) ($cell['t'] ?? '');
                    $value = '';

                    if ($type === 's') {
                        $ssIdx = (int) ($cell->v ?? -1);
                        $value = $sharedStrings[$ssIdx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        if (isset($cell->is->t)) {
                            $value = (string) $cell->is->t;
                        } elseif (isset($cell->is->r)) {
                            foreach ($cell->is->r as $r) {
                                $value .= (string) ($r->t ?? '');
                            }
                        }
                    } elseif ($type === 'b') {
                        $value = ((string) ($cell->v ?? '0')) === '1' ? '1' : '0';
                    } else {
                        $value = (string) ($cell->v ?? '');
                    }

                    $rowData[$colIdx] = trim($value);
                }

                if (! empty($rowData)) {
                    $maxIdx = max(array_keys($rowData));
                    $normalizedRow = [];
                    for ($i = 0; $i <= $maxIdx; $i++) {
                        $normalizedRow[] = $rowData[$i] ?? '';
                    }
                    $rows[] = $normalizedRow;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * Baca seluruh baris CSV dengan auto-deteksi pemisah (, / ; / tab) dan UTF-8 BOM.
     *
     * @return array<int, array<int, string>>
     */
    private function readCsvRows(string $path): array
    {
        $rawContent = file_get_contents($path);
        if ($rawContent === false) {
            return [];
        }

        // Strip UTF-8 BOM
        if (str_starts_with($rawContent, "\xEF\xBB\xBF")) {
            $rawContent = substr($rawContent, 3);
        }

        if (! mb_check_encoding($rawContent, 'UTF-8')) {
            $rawContent = mb_convert_encoding($rawContent, 'UTF-8', 'Windows-1252,ISO-8859-1,UTF-8');
        }

        $firstLine = strtok($rawContent, "\r\n") ?: '';
        $delimiter = ',';
        $commaCount = substr_count($firstLine, ',');
        $semiCount = substr_count($firstLine, ';');
        $tabCount = substr_count($firstLine, "\t");

        if ($semiCount > $commaCount && $semiCount >= $tabCount) {
            $delimiter = ';';
        } elseif ($tabCount > $commaCount && $tabCount > $semiCount) {
            $delimiter = "\t";
        }

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $rawContent);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, 0, $delimiter)) !== false) {
            if ($row === [null]) {
                continue;
            }
            $rows[] = array_map(fn ($v) => trim((string) $v), $row);
        }
        fclose($stream);

        return $rows;
    }

    private function resolveFirstWorksheetPath(ZipArchive $zip): string
    {
        $wbContent = $zip->getFromName('xl/workbook.xml');
        $relsContent = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($wbContent !== false && $relsContent !== false) {
            $wbXml = @simplexml_load_string($wbContent);
            $relsXml = @simplexml_load_string($relsContent);

            if ($wbXml instanceof SimpleXMLElement && $relsXml instanceof SimpleXMLElement) {
                $firstSheet = $wbXml->sheets->sheet[0] ?? null;
                if ($firstSheet) {
                    $rAttrs = $firstSheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $rId = (string) ($rAttrs['id'] ?? '');

                    foreach ($relsXml->Relationship as $rel) {
                        if ((string) $rel['Id'] === $rId) {
                            $target = ltrim((string) $rel['Target'], '/');
                            if (! str_starts_with($target, 'xl/')) {
                                $target = 'xl/'.$target;
                            }

                            return $target;
                        }
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private function colLetterToIndex(string $cellRef): int
    {
        if (! preg_match('/^([A-Za-z]+)/', $cellRef, $m)) {
            return 0;
        }
        $letters = strtoupper($m[1]);
        $index = 0;
        for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return max(0, $index - 1);
    }

    private function indexToColLetter(int $index): string
    {
        $letter = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $num = intdiv($num - 1, 26);
        }

        return $letter;
    }

    private function normalizeHeader(string $header): string
    {
        $clean = strtolower(trim($header));
        $clean = str_replace(['_', '-', '(', ')', '/'], ' ', $clean);

        return preg_replace('/\s+/', ' ', $clean) ?: '';
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function buildContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function buildWorkbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Template" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2">'
            .'<font><sz val="10"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF285491"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFD1D5DB"/></left><right style="thin"><color rgb="FFD1D5DB"/></right><top style="thin"><color rgb="FFD1D5DB"/></top><bottom style="thin"><color rgb="FFD1D5DB"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="3">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            .'</cellXfs>'
            .'</styleSheet>';
    }

    private function buildSheetXml(array $rows, array $colWidths): string
    {
        $colsXml = '<cols>';
        foreach ($colWidths as $idx => $width) {
            $colNum = $idx + 1;
            $colsXml .= "<col min=\"{$colNum}\" max=\"{$colNum}\" width=\"{$width}\" customWidth=\"1\"/>";
        }
        $colsXml .= '</cols>';

        $sheetDataXml = '<sheetData>';
        foreach ($rows as $rowIdx => $row) {
            $rowNum = $rowIdx + 1;
            $isHeader = $rowIdx === 0;
            $styleId = $isHeader ? '1' : '2';
            $heightAttr = $isHeader ? ' ht="24" customHeight="1"' : '';
            $sheetDataXml .= "<row r=\"{$rowNum}\"{$heightAttr}>";

            foreach ($row as $colIdx => $cellVal) {
                $cellRef = $this->indexToColLetter($colIdx).$rowNum;
                $escaped = $this->xmlEscape((string) $cellVal);
                $sheetDataXml .= "<c r=\"{$cellRef}\" t=\"inlineStr\" s=\"{$styleId}\"><is><t xml:space=\"preserve\">{$escaped}</t></is></c>";
            }

            $sheetDataXml .= '</row>';
        }
        $sheetDataXml .= '</sheetData>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .$colsXml
            .$sheetDataXml
            .'</worksheet>';
    }
}
