<?php

namespace App\Services;

use App\Models\BannedEntry;
use App\Models\GateEntry;
use Illuminate\Database\Eloquent\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class GateEntryExportService
{
    /**
     * Build a Spreadsheet matching Data_IN_&_OUT_2026.xlsx formatting.
     *
     * @param  Collection<int, GateEntry>  $entries
     * @param  Collection<int, BannedEntry>  $bannedEntries
     */
    public function buildSpreadsheet(Collection $entries, Collection $bannedEntries): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(9);

        // Sheet 1: In Out Transporters
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('In Out Transporters');
        $this->buildHeader($sheet1, 'No. Antri Timbang', 'Keterangan');
        $this->populateEntries($sheet1, $entries);

        // Sheet 2: List Banned Entry
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('List Banned Entry');
        $this->buildHeader($sheet2, 'No.', 'Status Banned');
        $this->populateBannedEntries($sheet2, $bannedEntries);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function buildHeader(Worksheet $sheet, string $firstColLabel, string $lastColLabel): void
    {
        // Row heights matching template
        $sheet->getRowDimension(1)->setRowHeight(15);
        $sheet->getRowDimension(2)->setRowHeight(19.5);

        // Merged header groups
        foreach (['A1:A2', 'B1:D1', 'E1:G1', 'H1:N1', 'O1:W1', 'X1:X2'] as $range) {
            $sheet->mergeCells($range);
        }

        // Row 1 group titles
        $sheet->setCellValue('A1', $firstColLabel);
        $sheet->setCellValue('B1', 'MASUK');
        $sheet->setCellValue('E1', 'KELUAR');
        $sheet->setCellValue('H1', 'DATA DRIVER');
        $sheet->setCellValue('O1', 'DATA KENDARAAN');
        $sheet->setCellValue('X1', $lastColLabel);

        // Row 2 column headers
        $row2Headers = [
            'B2' => 'Tanggal',
            'C2' => 'Jam',
            'D2' => 'Security',
            'E2' => 'Tanggal',
            'F2' => 'Jam',
            'G2' => 'Security',
            'H2' => 'Nama Driver',
            'I2' => 'No. KTP Driver',
            'J2' => 'No. ID',
            'K2' => 'Nama Co Driver',
            'L2' => 'No. KTP Co Driver',
            'M2' => 'No. ID',
            'N2' => 'No. Telepon',
            'O2' => 'No. Dokumen',
            'P2' => 'No. Shipment Group',
            'Q2' => 'No Polisi',
            'R2' => 'User',
            'S2' => 'Jenis barang',
            'T2' => 'Transporter',
            'U2' => 'Supplier/Customer',
            'V2' => 'Tujuan',
            'W2' => 'Shift',
        ];
        foreach ($row2Headers as $coord => $label) {
            $sheet->setCellValue($coord, $label);
        }

        // Exact header fills & fonts matching Data_IN_&_OUT_2026.xlsx
        $this->styleHeaderBlock($sheet, 'A1:A2', 'F8CBAD', 8, true);
        $this->styleHeaderBlock($sheet, 'B1:D2', 'D9E1F2', 9, false);
        $this->styleHeaderBlock($sheet, 'E1:G2', 'C6E0B4', 9, false);
        $this->styleHeaderBlock($sheet, 'H1:N2', 'FFE699', 9, false);
        $this->styleHeaderBlock($sheet, 'O1:W2', 'FFFF00', 9, false);
        $this->styleHeaderBlock($sheet, 'X1:X2', 'FF0000', 9, false);

        // Column widths matching template
        $widths = [
            'A' => 8,
            'B' => 12,
            'C' => 7.5,
            'D' => 12,
            'E' => 12,
            'F' => 7.5,
            'G' => 12,
            'H' => 27,
            'I' => 19,
            'J' => 7.5,
            'K' => 20,
            'L' => 19,
            'M' => 7.5,
            'N' => 15,
            'O' => 14,
            'P' => 17,
            'Q' => 12.5,
            'R' => 14.5,
            'S' => 18,
            'T' => 27,
            'U' => 29,
            'V' => 10,
            'W' => 8,
            'X' => 45,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->freezePane('A3');
    }

    private function styleHeaderBlock(Worksheet $sheet, string $range, string $fillHex, int $fontSize, bool $wrapText): void
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => $fontSize,
                'bold' => true,
                'color' => ['rgb' => '000000'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => $fillHex],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => $wrapText,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '808080'],
                ],
            ],
        ]);
    }

    /**
     * @param  Collection<int, GateEntry>  $entries
     */
    private function populateEntries(Worksheet $sheet, Collection $entries): void
    {
        $row = 3;
        foreach ($entries as $entry) {
            $sheet->setCellValue("A{$row}", $entry->no_antri_timbang);

            if ($entry->checked_in_at) {
                $inLocal = $entry->checked_in_at->copy()->timezone('Asia/Jakarta');
                $sheet->setCellValue("B{$row}", ExcelDate::PHPToExcel($inLocal->copy()->startOfDay()));
                $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode('dd-mmm-yy');

                $timeFraction = ($inLocal->hour * 3600 + $inLocal->minute * 60) / 86400;
                $sheet->setCellValue("C{$row}", $timeFraction);
                $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('hh:mm');
            }
            $sheet->setCellValue("D{$row}", $entry->checked_in_security_name ?? '');

            if ($entry->checked_out_at) {
                $outLocal = $entry->checked_out_at->copy()->timezone('Asia/Jakarta');
                $sheet->setCellValue("E{$row}", ExcelDate::PHPToExcel($outLocal->copy()->startOfDay()));
                $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode('dd-mmm-yy');

                $timeFractionOut = ($outLocal->hour * 3600 + $outLocal->minute * 60) / 86400;
                $sheet->setCellValue("F{$row}", $timeFractionOut);
                $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('hh:mm');
            }
            $sheet->setCellValue("G{$row}", $entry->checked_out_security_name ?? '');

            $sheet->setCellValue("H{$row}", $entry->driver_name ?? '');
            $sheet->setCellValueExplicit("I{$row}", (string) ($entry->driver_ktp ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("J{$row}", (string) ($entry->driver_id_card ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue("K{$row}", $entry->co_driver_name ?? '');
            $sheet->setCellValueExplicit("L{$row}", (string) ($entry->co_driver_ktp ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("M{$row}", (string) ($entry->co_driver_id_card ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("N{$row}", (string) ($entry->phone ?? ''), DataType::TYPE_STRING);

            $sheet->setCellValueExplicit("O{$row}", (string) ($entry->document_no ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("P{$row}", (string) ($entry->shipment_group ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue("Q{$row}", $entry->plate_number ?? '');
            $sheet->setCellValue("R{$row}", $entry->user_category ?? '');
            $sheet->setCellValue("S{$row}", $entry->goods_type ?? '');
            $sheet->setCellValue("T{$row}", $entry->transporter_name ?? '');
            $sheet->setCellValue("U{$row}", $entry->supplier_customer ?? '');
            $sheet->setCellValue("V{$row}", $entry->purpose ?? '');
            $sheet->setCellValue("W{$row}", $entry->shift ?? '');

            $notes = trim((string) ($entry->notes ?? ''));
            if ($entry->status === GateEntry::STATUS_CANCELLED && ! str_contains($notes, 'BATAL')) {
                $notes = trim('[BATAL] ' . $notes);
            }
            $sheet->setCellValue("X{$row}", $notes);

            $row++;
        }

        if ($row > 3) {
            $lastRow = $row - 1;
            $sheet->getStyle("A3:X{$lastRow}")->applyFromArray([
                'font' => [
                    'name' => 'Calibri',
                    'size' => 9,
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'D9D9D9'],
                    ],
                ],
            ]);
            $sheet->getStyle("X3:X{$lastRow}")->getFont()->setBold(true);
        }
    }

    /**
     * @param  Collection<int, BannedEntry>  $bannedEntries
     */
    private function populateBannedEntries(Worksheet $sheet, Collection $bannedEntries): void
    {
        $row = 3;
        $no = 1;
        foreach ($bannedEntries as $banned) {
            $sheet->setCellValue("A{$row}", $no++);

            if ($banned->banned_at) {
                $banLocal = $banned->banned_at->copy()->timezone('Asia/Jakarta');
                $sheet->setCellValue("B{$row}", ExcelDate::PHPToExcel($banLocal->copy()->startOfDay()));
                $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode('dd-mmm-yy');

                $timeFraction = ($banLocal->hour * 3600 + $banLocal->minute * 60) / 86400;
                $sheet->setCellValue("C{$row}", $timeFraction);
                $sheet->getStyle("C{$row}")->getNumberFormat()->setFormatCode('hh:mm');
            }

            $sheet->setCellValue("D{$row}", $banned->banner?->name ?? '');
            $sheet->setCellValue("H{$row}", $banned->driver_name ?? '');
            $sheet->setCellValueExplicit("I{$row}", (string) ($banned->driver_ktp ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue("Q{$row}", $banned->plate_number ?? '');
            $sheet->setCellValue("T{$row}", $banned->transporter_name ?? '');

            $statusText = $banned->reason;
            if (! $banned->is_active) {
                $statusText = '[NONAKTIF] ' . $statusText;
            }
            $sheet->setCellValue("X{$row}", $statusText);

            $row++;
        }

        if ($row > 3) {
            $lastRow = $row - 1;
            $sheet->getStyle("A3:X{$lastRow}")->applyFromArray([
                'font' => [
                    'name' => 'Calibri',
                    'size' => 9,
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'D9D9D9'],
                    ],
                ],
            ]);
            $sheet->getStyle("X3:X{$lastRow}")->getFont()->setBold(true);
        }
    }
}
