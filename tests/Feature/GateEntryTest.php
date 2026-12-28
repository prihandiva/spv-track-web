<?php

namespace Tests\Feature;

use App\Models\BannedEntry;
use App\Models\GateDriver;
use App\Models\GateEntry;
use App\Models\GateGoodsType;
use App\Models\GateParty;
use App\Models\GateTransporter;
use App\Models\GateUserCategory;
use App\Models\GateVehicle;
use App\Models\User;
use Database\Seeders\GateMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GateEntryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(GateMasterSeeder::class);
    }

    public function test_security_and_superadmin_can_access_gate_entry_while_operator_is_forbidden(): void
    {
        $security = User::factory()->create(['role' => 'security']);
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($security)->get(route('gate-entry.index'))->assertOk();
        $this->actingAs($superadmin)->get(route('gate-entry.index'))->assertOk();
        $this->actingAs($operator)->get(route('gate-entry.index'))->assertRedirect();
    }

    public function test_check_in_normalizes_uppercase_plate_and_auto_learns_without_duplicates(): void
    {
        $security = User::factory()->create(['role' => 'security', 'name' => 'ANDRI']);

        $payload = [
            'no_antri_timbang' => 725,
            'driver_name' => '  hasan   sumarno  ',
            'driver_ktp' => 'k3215160306710002',
            'driver_id_card' => '31d',
            'phone' => '0821-1444-4012',
            'document_no' => '8611',
            'shipment_group' => '78064800',
            'plate_number' => 'b9901kyy',
            'user_category' => 'dispath',
            'goods_type' => '  fiber   export ',
            'transporter_name' => ' pt  bimaruna   jaya ',
            'supplier_customer' => ' pantos   indonesia ',
            'purpose' => 'muat',
            'shift' => 'day',
            'checked_in_by' => $security->id,
        ];

        $this->actingAs($security)
            ->post(route('gate-entry.store'), $payload)
            ->assertRedirect(route('gate-entry.index'));

        $entry = GateEntry::firstOrFail();
        $this->assertSame('HASAN SUMARNO', $entry->driver_name);
        $this->assertSame('K3215160306710002', $entry->driver_ktp);
        $this->assertSame('B 9901 KYY', $entry->plate_number);
        $this->assertSame('DISPATH', $entry->user_category);
        $this->assertSame('FIBER EXPORT', $entry->goods_type);
        $this->assertSame('PT BIMARUNA JAYA', $entry->transporter_name);
        $this->assertSame('PANTOS INDONESIA', $entry->supplier_customer);
        $this->assertSame('MUAT', $entry->purpose);
        $this->assertSame('DAY', $entry->shift);
        $this->assertSame('ANDRI', $entry->checked_in_security_name);
        $this->assertSame(GateEntry::STATUS_CHECKED_IN, $entry->status);

        // Submit second time with different spacing & casing -> must NOT duplicate masters
        $payload['plate_number'] = 'B  9901 kyy';
        $payload['transporter_name'] = 'PT BIMARUNA JAYA';
        $payload['supplier_customer'] = 'PANTOS INDONESIA';

        $this->actingAs($security)
            ->post(route('gate-entry.store'), $payload)
            ->assertRedirect(route('gate-entry.index'));

        $this->assertSame(1, GateDriver::where('driver_ktp', 'K3215160306710002')->count());
        $this->assertSame(1, GateVehicle::where('plate_number', 'B 9901 KYY')->count());
        $this->assertSame(1, GateTransporter::where('name', 'PT BIMARUNA JAYA')->count());
        $this->assertSame(1, GateParty::where('name', 'PANTOS INDONESIA')->count());
        $this->assertSame(1, GateGoodsType::where('name', 'FIBER EXPORT')->count());
        $this->assertSame(1, GateUserCategory::where('name', 'DISPATH')->count());
    }

    public function test_check_in_is_blocked_when_driver_or_plate_is_banned(): void
    {
        $security = User::factory()->create(['role' => 'security']);

        BannedEntry::create([
            'driver_name' => 'BUDI BANNED',
            'driver_ktp' => 'K999999999999',
            'plate_number' => 'B 1234 BAN',
            'reason' => 'TES URINE POSITIF',
            'is_active' => true,
        ]);

        $response = $this->actingAs($security)->post(route('gate-entry.store'), [
            'driver_name' => 'BUDI BANNED',
            'driver_ktp' => 'k999999999999',
            'plate_number' => 'b1234ban',
            'user_category' => 'RAW MATERIAL',
            'goods_type' => 'PULP',
            'transporter_name' => 'PT BANNED TRANS',
            'supplier_customer' => 'PT SUPPLIER',
            'purpose' => 'BONGKAR',
            'shift' => 'DAY',
        ]);

        $response->assertSessionHas('banned_alert');
        $this->assertSame(0, GateEntry::count());
    }

    public function test_security_can_check_out_with_optional_wb_ticket_photo(): void
    {
        Storage::fake('local');
        $security = User::factory()->create(['role' => 'security', 'name' => 'WAWAN']);

        $entry = GateEntry::create([
            'driver_name' => 'ASEP',
            'plate_number' => 'B 9155 BEL',
            'user_category' => 'RAW MATERIAL',
            'goods_type' => 'MOLTEN SULPHUR',
            'purpose' => 'BONGKAR',
            'shift' => 'DAY',
            'checked_in_at' => now('Asia/Jakarta')->subHours(2),
            'wb_out_at' => now('Asia/Jakarta')->subMinutes(5),
            'checked_in_by' => $security->id,
            'checked_in_security_name' => 'WAWAN',
            'status' => GateEntry::STATUS_CHECKED_IN,
        ]);

        $photo = UploadedFile::fake()->image('wb_ticket.jpg');

        $this->actingAs($security)
            ->post(route('gate-entry.check-out', $entry), [
                'checked_out_by' => $security->id,
                'wb_ticket_photo' => $photo,
                'notes' => 'timbang in out ok',
            ])
            ->assertRedirect(route('gate-entry.index'));

        $entry->refresh();
        $this->assertSame(GateEntry::STATUS_CHECKED_OUT, $entry->status);
        $this->assertNotNull($entry->checked_out_at);
        $this->assertSame('WAWAN', $entry->checked_out_security_name);
        $this->assertSame('TIMBANG IN OUT OK', $entry->notes);
        $this->assertNotNull($entry->wb_ticket_photo_path);
        Storage::disk('local')->assertExists($entry->wb_ticket_photo_path);
    }

    public function test_pulp_does_not_require_weigh_bridge_ticket(): void
    {
        $security = User::factory()->create(['role' => 'security']);

        $pulpEntry = GateEntry::create([
            'driver_name' => 'DEDEN',
            'plate_number' => 'B 9306 UWW',
            'user_category' => 'RAW MATERIAL',
            'goods_type' => 'pulp',
            'purpose' => 'BONGKAR',
            'shift' => 'DAY',
            'checked_in_at' => now('Asia/Jakarta')->subHour(),
            'status' => GateEntry::STATUS_CHECKED_IN,
        ]);

        $this->assertFalse($pulpEntry->requiresWeighBridgeTicket());

        $this->actingAs($security)
            ->post(route('gate-entry.check-out', $pulpEntry), [
                'checked_out_by' => $security->id,
                'wb_ticket_photo' => UploadedFile::fake()->image('ignored.jpg'),
            ])
            ->assertRedirect(route('gate-entry.index'));

        $pulpEntry->refresh();
        $this->assertSame(GateEntry::STATUS_CHECKED_OUT, $pulpEntry->status);
        $this->assertNull($pulpEntry->wb_ticket_photo_path);
    }

    public function test_security_can_update_active_gate_entry_and_normalizes_data(): void
    {
        $security = User::factory()->create(['role' => 'security', 'name' => 'WAWAN']);

        $entry = GateEntry::create([
            'driver_name' => 'LAMA',
            'plate_number' => 'B 1111 AA',
            'user_category' => 'DISPATH',
            'goods_type' => 'FIBER EXPORT',
            'purpose' => 'MUAT',
            'shift' => 'DAY',
            'checked_in_at' => now('Asia/Jakarta'),
            'checked_in_by' => $security->id,
            'checked_in_security_name' => 'WAWAN',
            'status' => GateEntry::STATUS_CHECKED_IN,
        ]);

        $this->actingAs($security)
            ->put(route('gate-entry.update', $entry), [
                'driver_name' => '  baru   dikoreksi ',
                'driver_ktp' => '3214010711910004',
                'plate_number' => 'b2222bb',
                'user_category' => 'DISPATH',
                'goods_type' => 'FIBER LOKAL',
                'transporter_name' => 'PT RAPI TRANS',
                'supplier_customer' => 'PT SHINWA',
                'purpose' => 'MUAT',
                'shift' => 'DAY',
                'shipment_group' => '12345678',
                'checked_in_by' => $security->id,
            ])
            ->assertRedirect(route('gate-entry.index'));

        $entry->refresh();
        $this->assertSame('BARU DIKOREKSI', $entry->driver_name);
        $this->assertSame('B 2222 BB', $entry->plate_number);
        $this->assertSame('FIBER LOKAL', $entry->goods_type);
        $this->assertSame('12345678', $entry->shipment_group);
    }

    public function test_security_can_cancel_active_gate_entry_and_cannot_edit_closed_entry(): void
    {
        $security = User::factory()->create(['role' => 'security', 'name' => 'WAWAN']);

        $entry = GateEntry::create([
            'driver_name' => 'YATA',
            'plate_number' => 'H 9027 OH',
            'user_category' => 'DISPATH',
            'goods_type' => 'SODIUM LOKAL',
            'purpose' => 'MUAT',
            'shift' => 'NIGHT',
            'checked_in_at' => now('Asia/Jakarta'),
            'status' => GateEntry::STATUS_CHECKED_IN,
        ]);

        $this->actingAs($security)
            ->post(route('gate-entry.cancel', $entry), [
                'notes' => 'kendaraan bermasalah',
            ])
            ->assertRedirect(route('gate-entry.index'));

        $entry->refresh();
        $this->assertSame(GateEntry::STATUS_CANCELLED, $entry->status);
        $this->assertSame('BATAL MUAT — KENDARAAN BERMASALAH', $entry->notes);

        // Closed/cancelled entry cannot be updated
        $this->actingAs($security)
            ->put(route('gate-entry.update', $entry), [
                'driver_name' => 'YATA',
                'driver_ktp' => '3214010711910005',
                'plate_number' => 'H 9027 OH',
                'user_category' => 'DISPATH',
                'goods_type' => 'SODIUM LOKAL',
                'transporter_name' => 'PT TRANS',
                'supplier_customer' => 'PT CUST',
                'purpose' => 'MUAT',
                'shift' => 'NIGHT',
            ])
            ->assertSessionHas('error');
    }

    public function test_security_can_ban_driver_directly_from_active_gate_entry(): void
    {
        $security = User::factory()->create(['role' => 'security', 'name' => 'WAWAN']);

        $entry = GateEntry::create([
            'driver_name' => 'BUDI SAMPLING',
            'driver_ktp' => 'K3200000000000001',
            'plate_number' => 'B 7777 TES',
            'transporter_name' => 'RUDY SALEH JAYA',
            'user_category' => 'RAW MATERIAL',
            'goods_type' => 'CAUSTIC',
            'purpose' => 'BONGKAR',
            'shift' => 'DAY',
            'checked_in_at' => now('Asia/Jakarta')->subHour(),
            'status' => GateEntry::STATUS_CHECKED_IN,
        ]);

        $this->actingAs($security)
            ->post(route('gate-entry.ban', $entry), [
                'reason' => 'sudah tes urine (hasilnya positif sabu/drug)',
                'ban_scope' => 'driver_only',
                'cancel_entry' => '1',
            ])
            ->assertRedirect(route('gate-entry.index'));

        $entry->refresh();
        $this->assertSame(GateEntry::STATUS_CANCELLED, $entry->status);
        $this->assertStringStartsWith('BANNED — SUDAH TES URINE', $entry->notes);

        $banned = BannedEntry::where('driver_ktp', 'K3200000000000001')->where('is_active', true)->first();
        $this->assertNotNull($banned);
        $this->assertNull($banned->plate_number); // driver_only scope

        // Subsequent Check-In with same KTP must be blocked
        $this->actingAs($security)
            ->post(route('gate-entry.store'), [
                'driver_name' => 'BUDI SAMPLING',
                'driver_ktp' => 'K3200000000000001',
                'plate_number' => 'B 8888 NEW',
                'user_category' => 'RAW MATERIAL',
                'goods_type' => 'CAUSTIC',
                'transporter_name' => 'RUDY SALEH JAYA',
                'supplier_customer' => 'ASAHIMAS CHEMICAL',
                'purpose' => 'BONGKAR',
                'shift' => 'DAY',
            ])
            ->assertSessionHas('banned_alert');
    }

    public function test_next_queue_number_resets_per_year_and_increments_from_latest(): void
    {
        $security = User::factory()->create(['role' => 'security', 'name' => 'WAWAN']);
        $currentYear = now('Asia/Jakarta')->year;

        // Previous year entry should NOT affect current year queue number
        GateEntry::create([
            'no_antri_timbang' => 999,
            'driver_name' => 'OLD YEAR DRIVER',
            'plate_number' => 'B 1111 OLD',
            'user_category' => 'DISPATH',
            'goods_type' => 'FIBER LOKAL',
            'purpose' => 'MUAT',
            'shift' => 'DAY',
            'checked_in_at' => now('Asia/Jakarta')->subYear(),
            'status' => GateEntry::STATUS_CHECKED_OUT,
        ]);

        $this->actingAs($security)
            ->get(route('gate-entry.index'))
            ->assertOk()
            ->assertViewHas('nextQueueNumber', 1);

        GateEntry::create([
            'no_antri_timbang' => 5,
            'driver_name' => 'CURRENT YEAR DRIVER',
            'plate_number' => 'B 2222 CUR',
            'user_category' => 'DISPATH',
            'goods_type' => 'FIBER LOKAL',
            'purpose' => 'MUAT',
            'shift' => 'DAY',
            'checked_in_at' => now('Asia/Jakarta'),
            'status' => GateEntry::STATUS_CHECKED_IN,
        ]);

        $this->actingAs($security)
            ->get(route('gate-entry.index'))
            ->assertOk()
            ->assertViewHas('nextQueueNumber', 6)
            ->assertViewHas('selectedYear', $currentYear);
    }

    public function test_preview_all_tab_and_excel_export_match_template_structure(): void
    {
        $security = User::factory()->create(['role' => 'security', 'name' => 'WAWAN']);
        $now = now('Asia/Jakarta');

        GateEntry::create([
            'no_antri_timbang' => 1,
            'driver_name' => 'DEDE NURPALAH',
            'driver_ktp' => '3214010711910004',
            'plate_number' => 'B 9291 UFU',
            'user_category' => 'RAW MATERIAL',
            'goods_type' => 'CAUSTIC',
            'transporter_name' => 'RUDY SALEH JAYA',
            'supplier_customer' => 'ASAHIMAS CHEMICAL',
            'purpose' => 'BONGKAR',
            'shift' => 'DAY',
            'checked_in_at' => $now,
            'checked_in_security_name' => 'WAWAN',
            'status' => GateEntry::STATUS_CHECKED_IN,
        ]);

        BannedEntry::create([
            'driver_name' => 'BANNED TEST',
            'driver_ktp' => '3200000000000099',
            'reason' => 'POSITIF NARKOBA',
            'is_active' => true,
            'banned_at' => $now,
            'banned_by' => $security->id,
        ]);

        $this->actingAs($security)
            ->get(route('gate-entry.index', [
                'tab' => 'all',
                'year' => $now->year,
                'month' => $now->month,
            ]))
            ->assertOk()
            ->assertSee('Preview Data Lengkap')
            ->assertSee('DEDE NURPALAH')
            ->assertSee('B 9291 UFU');

        $response = $this->actingAs($security)
            ->get(route('gate-entry.export', [
                'year' => $now->year,
                'month' => 'all',
            ]));

        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('Content-Type')
        );

        $tmpFile = tempnam(sys_get_temp_dir(), 'gate_export_') . '.xlsx';
        file_put_contents($tmpFile, $response->streamedContent());

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpFile);
            $this->assertSame(['In Out Transporters', 'List Banned Entry'], $spreadsheet->getSheetNames());

            $sheet1 = $spreadsheet->getSheetByName('In Out Transporters');
            $this->assertSame('No. Antri Timbang', $sheet1->getCell('A1')->getValue());
            $this->assertSame('MASUK', $sheet1->getCell('B1')->getValue());
            $this->assertSame('KELUAR', $sheet1->getCell('E1')->getValue());
            $this->assertSame('DATA DRIVER', $sheet1->getCell('H1')->getValue());
            $this->assertSame('DATA KENDARAAN', $sheet1->getCell('O1')->getValue());
            $this->assertSame('Keterangan', $sheet1->getCell('X1')->getValue());
            $this->assertSame(1, $sheet1->getCell('A3')->getValue());
            $this->assertSame('DEDE NURPALAH', $sheet1->getCell('H3')->getValue());
            $this->assertSame('3214010711910004', $sheet1->getCell('I3')->getValue());
            $this->assertSame('B 9291 UFU', $sheet1->getCell('Q3')->getValue());

            $sheet2 = $spreadsheet->getSheetByName('List Banned Entry');
            $this->assertSame('Status Banned', $sheet2->getCell('X1')->getValue());
            $lastBannedRow = $sheet2->getHighestRow();
            $this->assertSame('BANNED TEST', $sheet2->getCell("H{$lastBannedRow}")->getValue());
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_security_can_import_excel_and_skip_duplicates(): void
    {
        $security = User::factory()->create(['role' => 'security', 'name' => 'WAWAN']);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('In Out Transporters');
        $sheet1->setCellValue('A3', 12);
        $sheet1->setCellValue('B3', '2026-12-20');
        $sheet1->setCellValue('C3', '08:30');
        $sheet1->setCellValue('D3', 'WAWAN');
        $sheet1->setCellValue('E3', '2026-12-20');
        $sheet1->setCellValue('F3', '11:45');
        $sheet1->setCellValue('G3', 'ERLIN');
        $sheet1->setCellValue('H3', 'IMPORT DRIVER');
        $sheet1->setCellValue('I3', '3214010101900001');
        $sheet1->setCellValue('Q3', 'B9999IMP');
        $sheet1->setCellValue('R3', 'DISPATH');
        $sheet1->setCellValue('S3', 'FIBER LOKAL');
        $sheet1->setCellValue('T3', 'PT IMPORT TRANS');
        $sheet1->setCellValue('U3', 'PT CUSTOMER IMPORT');
        $sheet1->setCellValue('V3', 'MUAT');
        $sheet1->setCellValue('W3', 'DAY');

        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('List Banned Entry');
        $sheet2->setCellValue('H3', 'DRIVER BANNED IMPORT');
        $sheet2->setCellValue('Q3', 'B1111BAN');
        $sheet2->setCellValue('X3', 'MELANGGAR SOP');

        $tmpFile = tempnam(sys_get_temp_dir(), 'gate_import_') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($tmpFile);

        try {
            $upload = new UploadedFile($tmpFile, 'import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

            $this->actingAs($security)
                ->post(route('gate-entry.import'), ['file' => $upload])
                ->assertRedirect(route('gate-entry.index', ['tab' => 'all']))
                ->assertSessionHas('success');

            $this->assertDatabaseHas('gate_entries', [
                'no_antri_timbang' => 12,
                'driver_name' => 'IMPORT DRIVER',
                'plate_number' => 'B 9999 IMP',
                'status' => GateEntry::STATUS_CHECKED_OUT,
            ]);

            $this->assertDatabaseHas('banned_entries', [
                'driver_name' => 'DRIVER BANNED IMPORT',
                'plate_number' => 'B 1111 BAN',
                'is_active' => true,
            ]);

            // Re-importing the same file should skip duplicates
            $upload2 = new UploadedFile($tmpFile, 'import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
            $this->actingAs($security)
                ->post(route('gate-entry.import'), ['file' => $upload2])
                ->assertRedirect(route('gate-entry.index', ['tab' => 'all']))
                ->assertSessionHas('success');

            $this->assertSame(1, GateEntry::where('plate_number', 'B 9999 IMP')->count());
            $this->assertSame(1, BannedEntry::where('plate_number', 'B 1111 BAN')->count());
        } finally {
            @unlink($tmpFile);
        }
    }
}
