<?php

namespace App\Services;

use App\Models\GateEntry;
use App\Models\GateGoodsType;
use App\Models\Shipment;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Layanan terpusat untuk ekspor Laporan Excel (.xlsx) dan PDF (.pdf)
 * fitur Gate Entry, Inbound (Unloading RM & BondedZone), serta Weighbridge (WB).
 */
class LogisticsReportService
{
    public function queryGateEntries(Request $request): Collection
    {
        $query = GateEntry::query()
            ->with(['wbInUser', 'wbOutUser'])
            ->orderBy('checked_in_at')
            ->orderBy('id');

        if ($search = trim((string) $request->input('search', ''))) {
            $upper = mb_strtoupper($search, 'UTF-8');
            $query->where(function ($q) use ($upper) {
                $q->where('plate_number', 'like', "%{$upper}%")
                    ->orWhere('driver_name', 'like', "%{$upper}%")
                    ->orWhere('driver_ktp', 'like', "%{$upper}%")
                    ->orWhere('document_no', 'like', "%{$upper}%")
                    ->orWhere('shipment_group', 'like', "%{$upper}%")
                    ->orWhere('goods_type', 'like', "%{$upper}%")
                    ->orWhere('transporter_name', 'like', "%{$upper}%")
                    ->orWhere('supplier_customer', 'like', "%{$upper}%");
            });
        }

        if ($cat = $request->input('user_category')) {
            $query->where('user_category', $cat);
        }
        if ($purpose = $request->input('purpose')) {
            $query->where('purpose', $purpose);
        }
        if ($shift = $request->input('shift')) {
            $query->where('shift', $shift);
        }

        if ($request->filled('mode') && $request->input('mode') !== 'all') {
            $this->applyPeriodFilter($query, $request, 'checked_in_at');
        } else {
            if ($year = $request->input('year')) {
                $query->whereYear('checked_in_at', (int) $year);
            }
            if (($month = $request->input('month')) && $month !== 'all') {
                $query->whereMonth('checked_in_at', (int) $month);
            }
        }

        return $query->get();
    }

    public function queryInbound(Request $request): Collection
    {
        $query = GateEntry::query()
            ->with(['inboundEntry.operator', 'inboundEntry.bondedUser', 'wbInUser', 'wbOutUser'])
            ->where(function ($q) {
                $q->where('purpose', GateEntry::PURPOSE_BONGKAR)
                    ->orWhereIn('user_category', ['RAW MATERIAL', 'RM']);
            })
            ->orderByDesc('checked_in_at')
            ->orderByDesc('id');

        if ($search = trim((string) $request->input('search', ''))) {
            $upper = mb_strtoupper($search, 'UTF-8');
            $query->where(function ($q) use ($upper) {
                $q->where('plate_number', 'like', "%{$upper}%")
                    ->orWhere('driver_name', 'like', "%{$upper}%")
                    ->orWhere('goods_type', 'like', "%{$upper}%")
                    ->orWhere('shipment_group', 'like', "%{$upper}%")
                    ->orWhere('document_no', 'like', "%{$upper}%")
                    ->orWhere('supplier_customer', 'like', "%{$upper}%");
            });
        }

        $tab = (string) $request->input('tab', 'all');
        if ($tab === 'active') {
            $query->whereIn('status', [
                GateEntry::STATUS_CHECKED_IN,
                GateEntry::STATUS_APPROVED,
                GateEntry::STATUS_IN_PROCESS,
                GateEntry::STATUS_READY_OUT,
            ]);
        } elseif ($tab === 'bonded') {
            $query->whereHas('inboundEntry');
        } elseif ($tab === 'history') {
            $query->whereIn('status', [GateEntry::STATUS_CHECKED_OUT, GateEntry::STATUS_CANCELLED]);
        }

        $this->applyPeriodFilter($query, $request, 'checked_in_at');

        return $query->get();
    }

    public function queryWeighbridge(Request $request): Collection
    {
        $exemptGoods = GateGoodsType::query()
            ->where('requires_wb_weighing', false)
            ->pluck('name')
            ->push('PULP')
            ->unique()
            ->values()
            ->all();

        $query = GateEntry::query()
            ->with(['wbInUser', 'wbOutUser'])
            ->whereNotIn('goods_type', $exemptGoods)
            ->orderByDesc('checked_in_at')
            ->orderByDesc('id');

        if ($search = trim((string) $request->input('search', ''))) {
            $upper = mb_strtoupper($search, 'UTF-8');
            $query->where(function ($q) use ($upper) {
                $q->where('plate_number', 'like', "%{$upper}%")
                    ->orWhere('driver_name', 'like', "%{$upper}%")
                    ->orWhere('goods_type', 'like', "%{$upper}%")
                    ->orWhere('user_category', 'like', "%{$upper}%")
                    ->orWhere('shipment_group', 'like', "%{$upper}%")
                    ->orWhere('document_no', 'like', "%{$upper}%")
                    ->orWhere('supplier_customer', 'like', "%{$upper}%");
            });
        }

        $tab = (string) $request->input('tab', 'all');
        if ($tab === 'pending') {
            $query->whereIn('status', [
                GateEntry::STATUS_CHECKED_IN,
                GateEntry::STATUS_APPROVED,
                GateEntry::STATUS_IN_PROCESS,
                GateEntry::STATUS_READY_OUT,
            ])->whereNull('wb_out_at');
        } elseif ($tab === 'done') {
            $query->whereIn('status', [
                GateEntry::STATUS_CHECKED_IN,
                GateEntry::STATUS_APPROVED,
                GateEntry::STATUS_IN_PROCESS,
                GateEntry::STATUS_READY_OUT,
            ])->whereNotNull('wb_out_at');
        } elseif ($tab === 'history') {
            $query->whereIn('status', [GateEntry::STATUS_CHECKED_OUT, GateEntry::STATUS_CANCELLED]);
        }

        $this->applyPeriodFilter($query, $request, 'checked_in_at');

        return $query->get();
    }

    public function applyPeriodFilter(Builder $query, Request $request, string $dateColumn = 'checked_in_at'): Builder
    {
        $mode = (string) $request->input('mode', 'all');

        if ($mode === 'harian') {
            $targetDate = $request->input('date')
                ? Carbon::parse($request->input('date'))->toDateString()
                : now('Asia/Jakarta')->toDateString();
            $query->whereDate($dateColumn, $targetDate);
        } elseif ($mode === 'mingguan' || $mode === 'range') {
            $startDate = $request->input('start_date')
                ? Carbon::parse($request->input('start_date'))->toDateString()
                : now('Asia/Jakarta')->startOfWeek()->toDateString();
            $endDate = $request->input('end_date')
                ? Carbon::parse($request->input('end_date'))->toDateString()
                : now('Asia/Jakarta')->endOfWeek()->toDateString();

            if ($startDate > $endDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }

            $query->whereDate($dateColumn, '>=', $startDate)
                ->whereDate($dateColumn, '<=', $endDate);
        } elseif ($mode === 'bulanan') {
            $year = (int) ($request->input('year') ?: now('Asia/Jakarta')->year);
            $month = (int) ($request->input('month') ?: now('Asia/Jakarta')->month);
            $query->whereYear($dateColumn, $year)->whereMonth($dateColumn, $month);
        } elseif ($mode === 'tahunan') {
            $year = (int) ($request->input('year') ?: now('Asia/Jakarta')->year);
            $query->whereYear($dateColumn, $year);
        }

        return $query;
    }

    public function generatePeriodLabel(Request $request): string
    {
        $mode = (string) $request->input('mode', 'all');
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return match ($mode) {
            'harian' => 'Harian: '.($request->input('date') ? Carbon::parse($request->input('date'))->format('d M Y') : now('Asia/Jakarta')->format('d M Y')),
            'mingguan', 'range' => 'Rentang: '.($request->input('start_date') ? Carbon::parse($request->input('start_date'))->format('d M Y') : now('Asia/Jakarta')->startOfWeek()->format('d M Y')).' s/d '.($request->input('end_date') ? Carbon::parse($request->input('end_date'))->format('d M Y') : now('Asia/Jakarta')->endOfWeek()->format('d M Y')),
            'bulanan' => 'Bulanan: '.($months[(int) ($request->input('month') ?: now('Asia/Jakarta')->month)] ?? '').' '.($request->input('year') ?: now('Asia/Jakarta')->year),
            'tahunan' => 'Tahunan: Tahun '.($request->input('year') ?: now('Asia/Jakarta')->year),
            default => 'Semua Data Tersedia',
        };
    }

    public function exportInboundExcel(Collection $entries): StreamedResponse
    {
        $headings = [
            'No. Antri', 'Tgl Masuk', 'Jam Masuk', 'Tgl Keluar', 'Jam Keluar',
            'No. Polisi', 'Nama Driver', 'No. KTP', 'Jenis Barang', 'Supplier',
            'Transporter', 'No. PO', 'No. Surat Jalan', 'Quantity',
            'WB In', 'WB Out', 'Durasi WB', 'Operator Unloading',
            'Status BondedZone', 'Alasan BondedZone', 'Reviewer BondedZone', 'Status Gate',
        ];

        $rows = $entries->map(function (GateEntry $e) {
            $inb = $e->inboundEntry;
            $inAt = $e->checked_in_at?->copy()->timezone('Asia/Jakarta');
            $outAt = $e->checked_out_at?->copy()->timezone('Asia/Jakarta');
            $wbIn = $e->wb_in_at?->copy()->timezone('Asia/Jakarta');
            $wbOut = $e->wb_out_at?->copy()->timezone('Asia/Jakarta');
            $wbDur = ($e->wb_in_at && $e->wb_out_at)
                ? Shipment::formatDurationMinutes($e->wb_in_at->diffInMinutes($e->wb_out_at))
                : '-';

            return [
                $e->no_antri_timbang ?: '-',
                $inAt?->format('d/m/Y') ?? '-',
                $inAt?->format('H:i') ?? '-',
                $outAt?->format('d/m/Y') ?? '-',
                $outAt?->format('H:i') ?? '-',
                $e->plate_number,
                $e->driver_summary,
                $e->driver_ktp ?: '-',
                $e->goods_type,
                $e->supplier_customer ?: '-',
                $e->transporter_name ?: '-',
                $inb?->po_number ?: ($e->shipment_group ?: '-'),
                $inb?->surat_jalan_no ?: ($e->document_no ?: '-'),
                $inb?->quantity ?: '-',
                ! $e->requiresWeighBridgeTicket() ? 'Bebas WB' : ($wbIn?->format('d/m H:i') ?? 'Belum'),
                ! $e->requiresWeighBridgeTicket() ? 'Bebas WB' : ($wbOut?->format('d/m H:i') ?? 'Belum'),
                ! $e->requiresWeighBridgeTicket() ? '-' : $wbDur,
                $inb?->operator?->name ?? '-',
                $inb?->bonded_meta['label'] ?? 'Belum Input',
                $inb?->bonded_reason ?: '-',
                $inb?->bondedUser?->name ?? '-',
                $e->status_meta['label'] ?? $e->status,
            ];
        });

        return $this->streamStyledXlsx(
            'LAPORAN INBOUND (UNLOADING RM & BONDEDZONE) — PT. SOUTH PACIFIC VISCOSE',
            'Laporan_Inbound_SPV',
            $headings,
            $rows
        );
    }

    public function exportWeighbridgeExcel(Collection $entries): StreamedResponse
    {
        $headings = [
            'No. Antri', 'Tgl Masuk', 'Jam Masuk', 'No. Polisi', 'Nama Driver',
            'Kategori / Dept', 'Tujuan', 'Jenis Barang', 'Supplier / Customer',
            'No. Dokumen / PO', 'Jam Timbang In', 'Petugas WB In',
            'Jam Timbang Out', 'Petugas WB Out', 'Durasi WB', 'Status Gate',
        ];

        $rows = $entries->map(function (GateEntry $e) {
            $inAt = $e->checked_in_at?->copy()->timezone('Asia/Jakarta');
            $wbIn = $e->wb_in_at?->copy()->timezone('Asia/Jakarta');
            $wbOut = $e->wb_out_at?->copy()->timezone('Asia/Jakarta');
            $wbDur = ($e->wb_in_at && $e->wb_out_at)
                ? Shipment::formatDurationMinutes($e->wb_in_at->diffInMinutes($e->wb_out_at))
                : '-';

            return [
                $e->no_antri_timbang ?: '-',
                $inAt?->format('d/m/Y') ?? '-',
                $inAt?->format('H:i') ?? '-',
                $e->plate_number,
                $e->driver_summary,
                $e->user_category,
                $e->purpose,
                $e->goods_type,
                $e->supplier_customer ?: '-',
                $e->shipment_group ?: ($e->document_no ?: '-'),
                $wbIn?->format('d/m/Y H:i') ?? 'Belum',
                $e->wbInUser?->name ?? '-',
                $wbOut?->format('d/m/Y H:i') ?? 'Belum',
                $e->wbOutUser?->name ?? '-',
                $wbDur,
                $e->status_meta['label'] ?? $e->status,
            ];
        });

        return $this->streamStyledXlsx(
            'LAPORAN WEIGHBRIDGE (POS TIMBANG WB) — PT. SOUTH PACIFIC VISCOSE',
            'Laporan_Weighbridge_SPV',
            $headings,
            $rows
        );
    }

    public function downloadPdf(string $view, array $data, string $filePrefix): Response
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $pdf = Pdf::loadView($view, $data)->setPaper('a4', 'landscape');
        $filename = $filePrefix.'_'.now('Asia/Jakarta')->format('Ymd_His').'.pdf';

        return $pdf->download($filename);
    }

    protected function streamStyledXlsx(string $title, string $filePrefix, array $headings, Collection $rows): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan');

        $lastCol = Coordinate::stringFromColumnIndex(count($headings));

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', $title);
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1A3C6E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'Dicetak pada: '.now('Asia/Jakarta')->format('d/m/Y H:i').' WIB | Total Data: '.$rows->count());
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '475569']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(18);

        $headerRow = 4;
        foreach ($headings as $idx => $heading) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}{$headerRow}", $heading);
        }
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '285491']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(22);

        $rowNum = $headerRow + 1;
        foreach ($rows as $r) {
            foreach ($r as $idx => $val) {
                $col = Coordinate::stringFromColumnIndex($idx + 1);
                $sheet->setCellValueExplicit("{$col}{$rowNum}", (string) $val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
            $rowNum++;
        }

        if ($rowNum > $headerRow + 1) {
            $lastDataRow = $rowNum - 1;
            $sheet->getStyle("A".($headerRow + 1).":{$lastCol}{$lastDataRow}")->applyFromArray([
                'font' => ['size' => 9],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ]);
        }

        for ($i = 1; $i <= count($headings); $i++) {
            $col = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = $filePrefix.'_'.now('Asia/Jakarta')->format('Ymd_His').'.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
