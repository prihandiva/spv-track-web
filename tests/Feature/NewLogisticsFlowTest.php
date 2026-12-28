<?php

namespace Tests\Feature;

use App\Models\GateEntry;
use App\Models\GateGoodsType;
use App\Models\GatePass;
use App\Models\InboundEntry;
use App\Models\Karyawan;
use App\Models\Shipment;
use App\Models\SignatureStamp;
use App\Models\User;
use App\Models\UserSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewLogisticsFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createSignerUser(string $role, ?string $scope = null, string $name = 'SIGNER'): User
    {
        $user = User::factory()->create([
            'role' => $role,
            'logistics_scope' => $scope,
            'name' => $name,
            'posisi' => strtoupper($role),
            'departemen' => 'LOGISTICS',
            'nomor_karyawan' => 'NIK-' . strtoupper($role) . '-' . random_int(100, 999),
        ]);

        $disk = (string) config('signature.storage_disk', 'local');
        Storage::disk($disk)->put("signatures/{$user->id}.png", base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        UserSignature::create([
            'user_id' => $user->id,
            'file_path' => "signatures/{$user->id}.png",
            'original_filename' => 'ttd.png',
            'mime_type' => 'image/png',
            'file_size' => 68,
            'source_type' => 'drawn',
            'file_hash' => hash('sha256', 'dummy'),
            'status' => UserSignature::STATUS_APPROVED,
            'is_active' => true,
            'uploaded_at' => now(),
            'approved_at' => now(),
            'approved_by' => $user->id,
        ]);

        return $user;
    }

    public function test_check_in_requires_driver_ktp_and_truck_identity(): void
    {
        $security = User::factory()->create(['role' => 'security']);

        $this->actingAs($security)
            ->post(route('gate-entry.store'), [
                'driver_name' => 'BUDI',
                'plate_number' => 'B 1234 AA',
                'user_category' => 'DISPATH',
                'goods_type' => 'FIBER EXPORT',
                'purpose' => 'MUAT',
                'shift' => 'DAY',
            ])
            ->assertSessionHasErrors(['driver_ktp', 'transporter_name', 'supplier_customer']);
    }

    public function test_outbound_dispatch_approval_staging_and_4_ttd_gate_pass_checkout_flow(): void
    {
        Storage::fake((string) config('signature.storage_disk', 'local'));

        $security = $this->createSignerUser('security', null, 'WAWAN');
        $adminOut = User::factory()->create(['role' => 'admin', 'logistics_scope' => 'outbound', 'name' => 'ADMIN OUT']);
        $operatorOut = User::factory()->create(['role' => 'operator', 'logistics_scope' => 'outbound', 'name' => 'OP OUT']);
        $supervisor = $this->createSignerUser('supervisor', null, 'SPV');
        $manager = $this->createSignerUser('manager', 'outbound', 'MGR');
        $bondedZone = $this->createSignerUser('bondedzone', null, 'BONDED');

        // 1. Security Check-In
        $entry = GateEntry::create([
            'no_antri_timbang' => 1,
            'driver_name' => 'JOKO',
            'driver_ktp' => '3214010101900001',
            'plate_number' => 'B 8888 OUT',
            'shipment_group' => '80012345',
            'user_category' => 'DISPATH',
            'goods_type' => 'FIBER EXPORT',
            'transporter_name' => 'PT RAPI TRANS',
            'supplier_customer' => 'PT BUYER',
            'purpose' => 'MUAT',
            'shift' => 'DAY',
            'checked_in_at' => now('Asia/Jakarta')->subMinutes(30),
            'status' => GateEntry::STATUS_CHECKED_IN,
        ]);

        // 2. Admin Outbound approves with staging instruction
        $this->actingAs($adminOut)
            ->post(route('gate-entry.approve-dispatch', $entry), [
                'approval_notes' => 'STAGING GUDANG ATAS - DOOR 2',
            ])
            ->assertRedirect();

        $entry->refresh();
        $this->assertSame(GateEntry::STATUS_APPROVED, $entry->status);
        $this->assertSame('STAGING GUDANG ATAS - DOOR 2', $entry->approval_notes);

        // 3. Operator Outbound sees DISPATCH truck in Shipments & opens create with gate_entry_id
        $this->actingAs($operatorOut)
            ->get(route('shipments.index'))
            ->assertOk()
            ->assertSee('Truk Masuk di SPV (DISPATCH)')
            ->assertSee('B 8888 OUT');

        $karyawan = Karyawan::create(['nama' => 'PETUGAS 1', 'nomor_induk' => 'KRY-001', 'status' => 'aktif']);

        $this->actingAs($operatorOut)
            ->get(route('field-app.create', ['gate_entry_id' => $entry->id]))
            ->assertOk()
            ->assertSee('STAGING GUDANG ATAS - DOOR 2');

        $this->actingAs($operatorOut)
            ->post(route('field-app.store'), [
                'gate_entry_id' => $entry->id,
                'jenis_produk' => 'fiber',
                'jenis_pengiriman' => 'export',
                'packing_list_no' => '123456789',
                'shipment_group' => '800123456',
                'shipment_no' => '987654321',
                'additional_shipment_nos' => '987654322, 987654323',
                'agen_forwarding' => 'PT RAPI TRANS',
                'tujuan_pengiriman' => 'PT BUYER',
                'plat_nomor' => 'B 8888 OUT',
                'nama_sopir' => 'JOKO',
                'nomor_seal' => 'SEAL123',
                'nomor_container_atau_plat' => 'CONT123',
                'cuaca' => 'kering',
                'waktu' => 'pagi',
                'tanggal_staging' => now('Asia/Jakarta')->toDateString(),
                'warehouse_type' => 'internal',
                'warehouse_lokasi' => 'atas',
                'karyawan_ids' => [$karyawan->id],
            ])
            ->assertRedirect();

        $entry->refresh();
        $this->assertSame(GateEntry::STATUS_IN_PROCESS, $entry->status);

        $shipment = Shipment::where('gate_entry_id', $entry->id)->firstOrFail();
        $this->assertSame('987654322, 987654323', $shipment->additional_shipment_nos);
        $shipment->update(['status' => 'submitted', 'submitted_at' => now()]);

        // 4. Create Gate Pass draft & sign 4 stages: Supervisor -> Manager -> BondedZone -> Security Check-Out
        $gatePass = GatePass::create([
            'shipment_id' => $shipment->id,
            'commodity' => 'fiber',
            'serial_prefix' => 'GP-FB',
            'serial_number' => 1,
            'gate_pass_no' => 'GP-TEST-001',
            'to_recipient' => 'PT BUYER',
            'truck_no' => 'B 8888 OUT',
            'driver_name' => 'JOKO',
            'qty' => 10,
            'unit' => 'BALES',
            'description_lines' => ['FIBER EXPORT'],
            'purpose' => 'EXPORT',
            'status' => GatePass::STATUS_DRAFT,
        ]);
        $gatePass->shipments()->sync([$shipment->id]);

        $this->actingAs($supervisor)
            ->post(route('gate-pass.sign-stage', [$gatePass, SignatureStamp::ROLE_REQUESTED_ISSUED]))
            ->assertRedirect();
        $this->assertSame(GatePass::STATUS_SUPERVISOR_SIGNED, $gatePass->fresh()->status);

        $this->actingAs($manager)
            ->post(route('gate-pass.sign-stage', [$gatePass, SignatureStamp::ROLE_AUTHORIZED_BY]))
            ->assertRedirect();
        $this->assertSame(GatePass::STATUS_AUTHORIZED, $gatePass->fresh()->status);

        // Security check-out must be blocked BEFORE BondedZone signs
        $this->actingAs($security)
            ->post(route('gate-entry.check-out', $entry))
            ->assertSessionHas('error');
        $this->assertNotSame(GateEntry::STATUS_CHECKED_OUT, $entry->fresh()->status);

        // BondedZone signs Acknowledge by
        $this->actingAs($bondedZone)
            ->post(route('gate-pass.sign-stage', [$gatePass, SignatureStamp::ROLE_ACKNOWLEDGE_BY]))
            ->assertRedirect();

        $this->assertSame(GatePass::STATUS_BONDED_ZONE_SIGNED, $gatePass->fresh()->status);
        $this->assertSame(GateEntry::STATUS_READY_OUT, $entry->fresh()->status);

        // Security Check-Out now succeeds AND signs Security checked by
        $this->actingAs($security)
            ->post(route('gate-entry.check-out', $entry))
            ->assertRedirect(route('gate-entry.index'))
            ->assertSessionHas('success');

        $this->assertSame(GateEntry::STATUS_CHECKED_OUT, $entry->fresh()->status);
        $this->assertSame(GatePass::STATUS_SECURITY_CHECKED, $gatePass->fresh()->status);
    }

    public function test_inbound_wb_unloading_bondedzone_and_pulp_exemption_flow(): void
    {
        Storage::fake('local');

        $security = User::factory()->create(['role' => 'security', 'name' => 'WAWAN']);
        $adminIn = User::factory()->create(['role' => 'admin', 'logistics_scope' => 'inbound', 'name' => 'ADMIN WB']);
        $operatorIn = User::factory()->create(['role' => 'operator', 'logistics_scope' => 'inbound', 'name' => 'OP INBOUND']);
        $bondedZone = User::factory()->create(['role' => 'bondedzone', 'name' => 'BONDED']);

        GateGoodsType::create([
            'name' => 'CAUSTIC',
            'default_user_category' => 'RAW MATERIAL',
            'requires_bonded_approval' => true,
            'requires_wb_weighing' => true,
        ]);

        GateGoodsType::create([
            'name' => 'PULP',
            'default_user_category' => 'RAW MATERIAL',
            'requires_bonded_approval' => false,
            'requires_wb_weighing' => false,
        ]);

        $causticEntry = GateEntry::create([
            'no_antri_timbang' => 2,
            'driver_name' => 'DEDE',
            'driver_ktp' => '3214010711910004',
            'plate_number' => 'B 9291 UFU',
            'shipment_group' => '47000123',
            'user_category' => 'RAW MATERIAL',
            'goods_type' => 'CAUSTIC',
            'transporter_name' => 'RUDY SALEH JAYA',
            'supplier_customer' => 'ASAHIMAS CHEMICAL',
            'purpose' => 'BONGKAR',
            'shift' => 'DAY',
            'checked_in_at' => now('Asia/Jakarta')->subHour(),
            'status' => GateEntry::STATUS_CHECKED_IN,
        ]);

        // Check-Out blocked before Admin WB Timbang Out
        $this->actingAs($security)
            ->post(route('gate-entry.check-out', $causticEntry))
            ->assertSessionHas('error');

        // Admin WB opens Weighbridge page & clicks Timbang In
        $this->actingAs($adminIn)->get(route('weighbridge.index'))->assertOk()->assertSee('B 9291 UFU');
        $this->actingAs($adminIn)->post(route('weighbridge.weigh-in', $causticEntry))->assertRedirect();
        $this->assertNotNull($causticEntry->fresh()->wb_in_at);

        // Operator Inbound uploads 3 photos + Qty + SJ
        $this->actingAs($operatorIn)
            ->post(route('inbound.unloading', $causticEntry), [
                'po_number' => '47000123',
                'surat_jalan_no' => 'SJ-RM-001',
                'quantity' => '25000 KG',
                'seal_photo' => UploadedFile::fake()->image('seal.jpg'),
                'surat_jalan_photo' => UploadedFile::fake()->image('sj.jpg'),
                'truck_body_photo' => UploadedFile::fake()->image('body.jpg'),
            ])
            ->assertRedirect();

        $inbound = InboundEntry::where('gate_entry_id', $causticEntry->id)->firstOrFail();
        $this->assertSame('SJ-RM-001', $inbound->surat_jalan_no);
        $this->assertSame(InboundEntry::BONDED_PENDING_REVIEW, $inbound->bonded_status);

        // Pending (Merah) requires reason
        $this->actingAs($bondedZone)
            ->post(route('inbound.bonded-review', $inbound), [
                'bonded_status' => 'pending',
                'bonded_reason' => '',
            ])
            ->assertSessionHasErrors('bonded_reason');

        // Approve (Hijau)
        $this->actingAs($bondedZone)
            ->post(route('inbound.bonded-review', $inbound), [
                'bonded_status' => 'approved',
            ])
            ->assertRedirect();
        $this->assertSame(InboundEntry::BONDED_APPROVED, $inbound->fresh()->bonded_status);

        // Per-entry PDF & ZIP photo downloads work cleanly
        $this->actingAs($bondedZone)
            ->get(route('inbound.entry-pdf', $inbound))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $zipResp = $this->actingAs($bondedZone)
            ->get(route('inbound.entry-zip', $inbound))
            ->assertOk();
        $this->assertStringContainsString('zip', (string) $zipResp->headers->get('content-type'));

        // Admin WB Timbang Out -> marks GateEntry ready_out
        $this->actingAs($adminIn)->post(route('inbound.weigh-out', $causticEntry))->assertRedirect();
        $this->assertNotNull($causticEntry->fresh()->wb_out_at);
        $this->assertSame(GateEntry::STATUS_READY_OUT, $causticEntry->fresh()->status);

        // Security Check-Out now succeeds
        $this->actingAs($security)
            ->post(route('gate-entry.check-out', $causticEntry))
            ->assertRedirect(route('gate-entry.index'))
            ->assertSessionHas('success');
        $this->assertSame(GateEntry::STATUS_CHECKED_OUT, $causticEntry->fresh()->status);

        // PULP Check-In -> Check-Out directly without WB
        $pulpEntry = GateEntry::create([
            'no_antri_timbang' => 3,
            'driver_name' => 'ASEP',
            'driver_ktp' => '3214010711910099',
            'plate_number' => 'B 5555 PLP',
            'user_category' => 'RAW MATERIAL',
            'goods_type' => 'PULP',
            'transporter_name' => 'PT PULP TRANS',
            'supplier_customer' => 'PT PULP SUPP',
            'purpose' => 'BONGKAR',
            'shift' => 'DAY',
            'checked_in_at' => now('Asia/Jakarta')->subMinutes(20),
            'status' => GateEntry::STATUS_CHECKED_IN,
        ]);

        $this->actingAs($security)
            ->post(route('gate-entry.check-out', $pulpEntry))
            ->assertRedirect(route('gate-entry.index'))
            ->assertSessionHas('success');
        $this->assertSame(GateEntry::STATUS_CHECKED_OUT, $pulpEntry->fresh()->status);
    }

    public function test_dashboard_pill_tabs_are_scoped_and_prevented_by_role_and_logistics_scope(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $opOutbound = User::factory()->create(['role' => 'operator', 'logistics_scope' => 'outbound']);
        $opInbound = User::factory()->create(['role' => 'operator', 'logistics_scope' => 'inbound']);
        $security = User::factory()->create(['role' => 'security']);
        $bondedZone = User::factory()->create(['role' => 'bondedzone']);

        $this->actingAs($superadmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('allowedTabs', ['outbound', 'inbound', 'gate'])
            ->assertViewHas('activeTab', 'outbound');

        $this->actingAs($superadmin)
            ->get(route('dashboard', ['tab' => 'inbound']))
            ->assertOk()
            ->assertViewHas('activeTab', 'inbound')
            ->assertSee('Inbound di Dalam SPV');

        $this->actingAs($superadmin)
            ->get(route('dashboard', ['tab' => 'gate']))
            ->assertOk()
            ->assertViewHas('activeTab', 'gate')
            ->assertSee('Truk di Dalam SPV');

        // Operator Outbound attempting ?tab=inbound is prevented back to outbound
        $this->actingAs($opOutbound)
            ->get(route('dashboard', ['tab' => 'inbound']))
            ->assertOk()
            ->assertViewHas('allowedTabs', ['outbound'])
            ->assertViewHas('activeTab', 'outbound');

        // Operator Inbound attempting ?tab=outbound is prevented back to inbound
        $this->actingAs($opInbound)
            ->get(route('dashboard', ['tab' => 'outbound']))
            ->assertOk()
            ->assertViewHas('allowedTabs', ['inbound'])
            ->assertViewHas('activeTab', 'inbound');

        // Security only sees gate tab
        $this->actingAs($security)
            ->get(route('dashboard', ['tab' => 'outbound']))
            ->assertOk()
            ->assertViewHas('allowedTabs', ['gate'])
            ->assertViewHas('activeTab', 'gate');

        // BondedZone sees outbound & inbound
        $this->actingAs($bondedZone)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('allowedTabs', ['outbound', 'inbound']);
    }

    public function test_pdf_and_excel_reports_for_gate_inbound_and_weighbridge_download_cleanly(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        GateEntry::create([
            'no_antri_timbang' => 1,
            'driver_name' => 'BUDI',
            'driver_ktp' => '3214010711910011',
            'plate_number' => 'B 7777 RPT',
            'shipment_group' => '47000999',
            'user_category' => 'RAW MATERIAL',
            'goods_type' => 'CAUSTIC',
            'transporter_name' => 'PT TRANS',
            'supplier_customer' => 'PT SUPP',
            'purpose' => 'BONGKAR',
            'shift' => 'DAY',
            'checked_in_at' => now('Asia/Jakarta')->subHour(),
            'wb_in_at' => now('Asia/Jakarta')->subMinutes(40),
            'wb_out_at' => now('Asia/Jakarta')->subMinutes(10),
            'status' => GateEntry::STATUS_READY_OUT,
        ]);

        $this->actingAs($superadmin)->get(route('gate-entry.export-pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($superadmin)->get(route('inbound.export-excel'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($superadmin)->get(route('inbound.export-pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($superadmin)->get(route('weighbridge.export-excel'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($superadmin)->get(route('weighbridge.export-pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($superadmin)->get(route('laporan.inbound', ['mode' => 'bulanan', 'month' => now('Asia/Jakarta')->month, 'year' => now('Asia/Jakarta')->year]))
            ->assertOk()
            ->assertSee('Laporan Inbound')
            ->assertSee('B 7777 RPT');

        $this->actingAs($superadmin)->get(route('laporan.weighbridge', ['mode' => 'harian', 'date' => now('Asia/Jakarta')->toDateString()]))
            ->assertOk()
            ->assertSee('Laporan Weighbridge')
            ->assertSee('B 7777 RPT');

        $this->actingAs($superadmin)->get(route('laporan.gate-entry', ['mode' => 'range', 'start_date' => now('Asia/Jakarta')->subDay()->toDateString(), 'end_date' => now('Asia/Jakarta')->toDateString()]))
            ->assertOk()
            ->assertSee('Laporan Gate Entry')
            ->assertSee('B 7777 RPT');
    }

    public function test_tata_cara_penggunaan_page_is_accessible_to_all_roles_with_uniform_statuses(): void
    {
        foreach (['security', 'operator', 'admin', 'supervisor', 'manager', 'bondedzone', 'superadmin'] as $role) {
            $u = User::factory()->create(['role' => $role]);
            $this->actingAs($u)
                ->get(route('guide.index'))
                ->assertOk()
                ->assertSee('Tata Cara Penggunaan')
                ->assertSee('Masuk / Menunggu Approval')
                ->assertSee('Approve (Hijau)')
                ->assertSee('TTD BondedZone');
        }
    }
}
