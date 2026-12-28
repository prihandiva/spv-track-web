<?php

namespace App\Services;

use App\Helpers\FormatHelper;
use App\Models\BannedEntry;
use App\Models\GateEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class GateEntryImportService
{
    public function __construct(
        private readonly GateMasterService $masterService
    ) {}

    /**
     * Import Gate Entries & Banned Entries from an Excel file matching Data_IN_&_OUT_2026.xlsx.
     *
     * @return array{imported_entries: int, skipped_entries: int, imported_banned: int, skipped_banned: int}
     */
    public function import(string $filePath, ?int $importedByUserId = null): array
    {
        $spreadsheet = IOFactory::load($filePath);

        $sheet1 = $spreadsheet->getSheetByName('In Out Transporters') ?? $spreadsheet->getSheet(0);
        $sheet2 = $spreadsheet->getSheetByName('List Banned Entry');

        $stats = [
            'imported_entries' => 0,
            'skipped_entries' => 0,
            'imported_banned' => 0,
            'skipped_banned' => 0,
        ];

        DB::transaction(function () use ($sheet1, $sheet2, $importedByUserId, &$stats) {
            if ($sheet1) {
                [$imported, $skipped] = $this->importEntriesSheet($sheet1);
                $stats['imported_entries'] = $imported;
                $stats['skipped_entries'] = $skipped;
            }

            if ($sheet2) {
                [$importedBanned, $skippedBanned] = $this->importBannedSheet($sheet2, $importedByUserId);
                $stats['imported_banned'] = $importedBanned;
                $stats['skipped_banned'] = $skippedBanned;
            }
        });

        return $stats;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function importEntriesSheet(Worksheet $sheet): array
    {
        $highestRow = $sheet->getHighestDataRow();
        $imported = 0;
        $skipped = 0;

        for ($row = 3; $row <= $highestRow; $row++) {
            $driverName = $this->cleanString($sheet->getCell("H{$row}")->getValue());
            $plateRaw = $this->cleanString($sheet->getCell("Q{$row}")->getValue());

            if ($driverName === '' && $plateRaw === '') {
                continue;
            }

            $plate = $plateRaw !== '' ? FormatHelper::formatPlatNomor($plateRaw) : '-';
            $driverUpper = $driverName !== '' ? FormatHelper::toUpper($driverName) : '-';

            $checkedInAt = $this->parseDateTime(
                $sheet->getCell("B{$row}")->getValue(),
                $sheet->getCell("C{$row}")->getValue()
            );
            $checkedOutAt = $this->parseDateTime(
                $sheet->getCell("E{$row}")->getValue(),
                $sheet->getCell("F{$row}")->getValue()
            );

            // Deduplicate: skip if same plate + driver + checked_in_at already exists
            $existsQuery = GateEntry::query()
                ->where('plate_number', $plate)
                ->where('driver_name', $driverUpper);

            if ($checkedInAt) {
                $existsQuery->where('checked_in_at', $checkedInAt->format('Y-m-d H:i:s'));
            } else {
                $existsQuery->whereNull('checked_in_at');
            }

            if ($existsQuery->exists()) {
                $skipped++;
                continue;
            }

            $queueVal = $sheet->getCell("A{$row}")->getValue();
            $noAntri = is_numeric($queueVal) ? (int) $queueVal : null;

            $notes = $this->cleanString($sheet->getCell("X{$row}")->getValue());
            $notesUpper = $notes !== '' ? FormatHelper::toUpper($notes) : null;

            if ($notesUpper && (str_contains($notesUpper, 'BATAL') || str_contains($notesUpper, '[BATAL]'))) {
                $status = GateEntry::STATUS_CANCELLED;
            } elseif ($checkedOutAt !== null) {
                $status = GateEntry::STATUS_CHECKED_OUT;
            } else {
                $status = GateEntry::STATUS_CHECKED_IN;
            }

            $purpose = FormatHelper::toUpper($this->cleanString($sheet->getCell("V{$row}")->getValue())) ?: GateEntry::PURPOSE_MUAT;
            $shift = FormatHelper::toUpper($this->cleanString($sheet->getCell("W{$row}")->getValue()));
            if (! in_array($shift, [GateEntry::SHIFT_DAY, GateEntry::SHIFT_NIGHT], true)) {
                $shift = $checkedInAt ? GateEntry::resolveShiftByTime($checkedInAt) : GateEntry::SHIFT_DAY;
            }

            $userCategory = FormatHelper::toUpper($this->cleanString($sheet->getCell("R{$row}")->getValue())) ?: 'LAINNYA';
            $goodsType = FormatHelper::toUpper($this->cleanString($sheet->getCell("S{$row}")->getValue())) ?: '-';

            $entry = GateEntry::create([
                'no_antri_timbang' => $noAntri,
                'checked_in_at' => $checkedInAt,
                'checked_in_security_name' => $this->nullableUpper($sheet->getCell("D{$row}")->getValue()),
                'checked_out_at' => $checkedOutAt,
                'checked_out_security_name' => $this->nullableUpper($sheet->getCell("G{$row}")->getValue()),
                'driver_name' => $driverUpper,
                'driver_ktp' => $this->nullableString($sheet->getCell("I{$row}")->getValue()),
                'driver_id_card' => $this->nullableUpper($sheet->getCell("J{$row}")->getValue()),
                'co_driver_name' => $this->nullableUpper($sheet->getCell("K{$row}")->getValue()),
                'co_driver_ktp' => $this->nullableString($sheet->getCell("L{$row}")->getValue()),
                'co_driver_id_card' => $this->nullableUpper($sheet->getCell("M{$row}")->getValue()),
                'phone' => $this->nullableString($sheet->getCell("N{$row}")->getValue()),
                'document_no' => $this->nullableUpper($sheet->getCell("O{$row}")->getValue()),
                'shipment_group' => $this->nullableUpper($sheet->getCell("P{$row}")->getValue()),
                'plate_number' => $plate,
                'user_category' => $userCategory,
                'goods_type' => $goodsType,
                'transporter_name' => $this->nullableUpper($sheet->getCell("T{$row}")->getValue()),
                'supplier_customer' => $this->nullableUpper($sheet->getCell("U{$row}")->getValue()),
                'purpose' => $purpose,
                'shift' => $shift,
                'notes' => $notesUpper,
                'status' => $status,
            ]);

            $this->masterService->learnFromEntryData($entry->toArray());
            $imported++;
        }

        return [$imported, $skipped];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function importBannedSheet(Worksheet $sheet, ?int $importedByUserId): array
    {
        $highestRow = $sheet->getHighestDataRow();
        $imported = 0;
        $skipped = 0;

        for ($row = 3; $row <= $highestRow; $row++) {
            $driverName = $this->cleanString($sheet->getCell("H{$row}")->getValue());
            $plateRaw = $this->cleanString($sheet->getCell("Q{$row}")->getValue());

            if ($driverName === '' && $plateRaw === '') {
                continue;
            }

            $driverUpper = $driverName !== '' ? FormatHelper::toUpper($driverName) : '-';
            $driverKtp = $this->nullableUpper($sheet->getCell("I{$row}")->getValue());
            $plate = $plateRaw !== '' ? FormatHelper::formatPlatNomor($plateRaw) : null;

            $existsQuery = BannedEntry::query()->where('driver_name', $driverUpper);
            if ($driverKtp) {
                $existsQuery->where('driver_ktp', $driverKtp);
            } else {
                $existsQuery->whereNull('driver_ktp');
            }
            if ($plate) {
                $existsQuery->where('plate_number', $plate);
            } else {
                $existsQuery->whereNull('plate_number');
            }

            if ($existsQuery->exists()) {
                $skipped++;
                continue;
            }

            $reasonRaw = $this->cleanString($sheet->getCell("X{$row}")->getValue());
            $reasonUpper = $reasonRaw !== '' ? FormatHelper::toUpper($reasonRaw) : 'BANNED (IMPORT EXCEL)';
            $isActive = true;
            if (str_starts_with($reasonUpper, '[NONAKTIF]')) {
                $isActive = false;
                $reasonUpper = trim(substr($reasonUpper, strlen('[NONAKTIF]')));
            }

            $bannedAt = $this->parseDateTime(
                $sheet->getCell("B{$row}")->getValue(),
                $sheet->getCell("C{$row}")->getValue()
            ) ?? now('Asia/Jakarta');

            BannedEntry::create([
                'driver_name' => $driverUpper,
                'driver_ktp' => $driverKtp,
                'plate_number' => $plate,
                'transporter_name' => $this->nullableUpper($sheet->getCell("T{$row}")->getValue()),
                'reason' => $reasonUpper ?: 'BANNED (IMPORT EXCEL)',
                'is_active' => $isActive,
                'banned_at' => $bannedAt,
                'banned_by' => $importedByUserId,
            ]);

            $imported++;
        }

        return [$imported, $skipped];
    }

    private function parseDateTime(mixed $dateVal, mixed $timeVal): ?Carbon
    {
        if ($dateVal === null || $dateVal === '') {
            return null;
        }

        try {
            if (is_numeric($dateVal)) {
                $dt = Carbon::instance(ExcelDate::excelToDateTimeObject((float) $dateVal))->timezone('Asia/Jakarta');
                $date = Carbon::createFromFormat('Y-m-d', $dt->format('Y-m-d'), 'Asia/Jakarta')->startOfDay();
            } elseif ($dateVal instanceof \DateTimeInterface) {
                $date = Carbon::createFromFormat('Y-m-d', $dateVal->format('Y-m-d'), 'Asia/Jakarta')->startOfDay();
            } else {
                $date = Carbon::parse(trim((string) $dateVal), 'Asia/Jakarta')->startOfDay();
            }

            if ($timeVal !== null && $timeVal !== '') {
                if (is_numeric($timeVal)) {
                    $seconds = (int) round(((float) $timeVal) * 86400);
                    $hours = intdiv($seconds, 3600) % 24;
                    $minutes = intdiv($seconds % 3600, 60);
                    $date->setTime($hours, $minutes, 0);
                } elseif ($timeVal instanceof \DateTimeInterface) {
                    $date->setTime((int) $timeVal->format('H'), (int) $timeVal->format('i'), 0);
                } else {
                    $timeStr = trim((string) $timeVal);
                    if (preg_match('/^(\d{1,2})[:.](\d{2})/', $timeStr, $m)) {
                        $date->setTime((int) $m[1], (int) $m[2], 0);
                    }
                }
            }

            return $date;
        } catch (Throwable) {
            return null;
        }
    }

    private function cleanString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        return trim((string) preg_replace('/\s+/', ' ', (string) $value));
    }

    private function nullableString(mixed $value): ?string
    {
        $clean = $this->cleanString($value);

        return $clean !== '' ? $clean : null;
    }

    private function nullableUpper(mixed $value): ?string
    {
        $clean = $this->cleanString($value);

        return $clean !== '' ? FormatHelper::toUpper($clean) : null;
    }
}
