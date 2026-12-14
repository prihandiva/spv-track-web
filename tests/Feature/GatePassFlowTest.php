<?php

namespace Tests\Feature;

use App\Models\BaleInspection;
use App\Models\ContainerInspection;
use App\Models\GatePass;
use App\Models\Karyawan;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\SignatureStamp;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserSignature;
use App\Services\GatePassApprovalService;
use Database\Seeders\ProductVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GatePassFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superadmin;

    protected User $admin;

    protected Karyawan $karyawan;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        $this->superadmin = User::create([
            'nama_warehouse' => 'DADAN NURHIDAYAT',
            'username' => 'dadan',
            'email' => 'dadan@spvtrack.com',
            'password' => bcrypt('password'),
            'role' => 'superadmin',
            'posisi' => 'Logistics & Warehouse Manager',
            'departemen' => 'Logistics & Warehouse',
            'nomor_karyawan' => 'SPV-MGR-001',
        ]);

        $this->admin = User::create([
            'nama_warehouse' => 'HENDRI PURNOMO',
            'username' => 'hendri',
            'email' => 'hendri@spvtrack.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'posisi' => 'Admin Warehouse',
            'departemen' => 'Logistics & Warehouse',
            'nomor_karyawan' => 'SPV-ADM-001',
        ]);

        $this->karyawan = Karyawan::create([
            'nama' => 'Operator Test',
            'nomor_induk' => 'NIK-001',
            'position' => 'operator',
            'status' => 'aktif',
        ]);
    }

    public function test_product_variant_seeder_seeds_38_fiber_variants(): void
    {
        $this->seed(ProductVariantSeeder::class);

        $this->assertEquals(38, ProductVariant::where('commodity', 'fiber')->count());
        $this->assertDatabaseHas('product_variants', [
            'commodity' => 'fiber',
            'code' => 'VN0170040DN',
            'name' => 'CV PUR 1.7/40 dull NW',
            'short_spec' => '1.7 / 40',
            'default_unit' => 'Bale',
        ]);
    }

    public function test_fiber_variant_selected_at_staging_start_is_saved_to_shipment(): void
    {
        $this->seed(ProductVariantSeeder::class);
        $variant = ProductVariant::where('commodity', 'fiber')->where('code', 'VN0170040DN')->firstOrFail();

        $this->actingAs($this->superadmin);

        $response = $this->post(route('field-app.store'), [
            'jenis_produk' => 'fiber',
            'product_variant_id' => $variant->id,
            'jenis_pengiriman' => 'export',
            'packing_list_no' => '803283240',
            'shipment_group' => '869026487',
            'shipment_no' => '860110918',
            'plat_nomor' => 'B 9734 UIY',
            'nama_sopir' => 'Gumrowi',
            'nomor_seal' => 'S006101',
            'nomor_container_atau_plat' => 'OOCU9882894',
            'tujuan_pengiriman' => 'SOJITZ JAPAN',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => '2026-12-01',
            'warehouse_lokasi' => 'atas',
            'karyawan_id' => $this->karyawan->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('shipments', [
            'packing_list_no' => '803283240',
            'product_variant_id' => $variant->id,
            'product_variant_code' => 'VN0170040DN',
            'product_variant_name' => 'CV PUR 1.7/40 dull NW',
            'product_variant_spec' => '1.7 / 40',
        ]);
    }

    public function test_draft_shipment_cannot_open_or_approve_gate_pass(): void
    {
        $shipment = $this->createSubmittedFiberShipment('draft');
        $manager = User::create([
            'nama_warehouse' => 'MANAGER DRAFT TEST',
            'username' => 'mgr.draft',
            'email' => 'mgr.draft@spvtrack.com',
            'password' => bcrypt('password'),
            'role' => 'manager',
        ]);

        $this->actingAs($manager);
        $this->get(route('gate-pass.show', $shipment->id))->assertRedirect(route('shipments.show', $shipment->id));
        $this->post(route('gate-pass.approve', $shipment->id), [
            'checklist_items' => ['spv_material'],
            'to_recipient' => 'SOJITZ JAPAN',
            'truck_no' => 'B 9734 UIY',
            'driver_name' => 'GUMROWI',
            'qty' => 84,
            'unit' => 'Bale',
            'description_text' => "- FIBER\n1.7 / 40",
        ])->assertRedirect(route('shipments.show', $shipment->id));
    }

    public function test_only_superadmin_can_approve_gate_pass_and_generates_qr_stamp_and_pdf(): void
    {
        $this->seed(ProductVariantSeeder::class);
        $variant = ProductVariant::where('commodity', 'fiber')->where('code', 'VN0170040DN')->firstOrFail();

        SystemSetting::set('gate_pass_fiber_prefix', 'F');
        SystemSetting::set('gate_pass_fiber_next_number', 175324);
        SystemSetting::set('gate_pass_fiber_digits', 6);

        $shipment = $this->createSubmittedFiberShipment('submitted', $variant);

        // Admin cannot sign Gate Pass
        $this->actingAs($this->admin);
        $this->get(route('gate-pass.index'))->assertStatus(200);
        $this->get(route('gate-pass.show', $shipment->id))
            ->assertStatus(200)
            ->assertSee('SPV Material')
            ->assertSee('Non-returnable Material');

        $this->post(route('gate-pass.approve', $shipment->id), [
            'checklist_items' => GatePass::DEFAULT_CHECKLIST,
            'to_recipient' => 'SOJITZ JAPAN',
            'truck_no' => 'B 9734 UIY',
            'driver_name' => 'GUMROWI',
            'qty' => 84,
            'unit' => 'Bale',
            'description_text' => "- FIBER\n1.7 / 40\nOOCU9882894   SJ803283240\nS006101",
            'purpose' => 'EXP',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        // Manager signs Gate Pass (needs active approved signature)
        $manager = User::create([
            'nama_warehouse' => 'DADAN NURHIDAYAT',
            'username' => 'dadan.mgr',
            'email' => 'dadan.mgr@spvtrack.com',
            'password' => bcrypt('password'),
            'role' => 'manager',
            'posisi' => 'Logistics & Warehouse Manager',
            'departemen' => 'Logistics & Warehouse',
            'nomor_karyawan' => 'SPV-MGR-001',
        ]);
        $img = imagecreatetruecolor(200, 80);
        ob_start();
        imagepng($img);
        $pngBytes = ob_get_clean();
        imagedestroy($img);
        Storage::disk('local')->put('user-signatures/'.$manager->id.'/sig.png', $pngBytes);
        UserSignature::create([
            'user_id' => $manager->id,
            'file_path' => 'user-signatures/'.$manager->id.'/sig.png',
            'file_hash' => hash('sha256', $pngBytes),
            'source_type' => UserSignature::SOURCE_DRAWN,
            'status' => UserSignature::STATUS_APPROVED,
            'is_active' => true,
            'uploaded_by' => $manager->id,
            'uploaded_at' => now('UTC'),
            'approved_by' => $this->superadmin->id,
            'approved_at' => now('UTC'),
        ]);

        $this->actingAs($manager);
        $approveResponse = $this->post(route('gate-pass.approve', $shipment->id), [
            'checklist_items' => GatePass::DEFAULT_CHECKLIST,
            'to_recipient' => 'SOJITZ JAPAN',
            'truck_no' => 'B 9734 UIY',
            'driver_name' => 'GUMROWI',
            'qty' => 84,
            'unit' => 'Bale',
            'description_text' => "- FIBER\n1.7 / 40\nOOCU9882894   SJ803283240\nS006101",
            'purpose' => 'EXP',
        ]);

        $approveResponse->assertRedirect(route('gate-pass.show', $shipment->id));

        $gatePass = GatePass::where('shipment_id', $shipment->id)->firstOrFail();
        $this->assertEquals('F 175324', $gatePass->gate_pass_no);
        $this->assertEquals('authorized', $gatePass->status);
        $this->assertEquals('DADAN NURHIDAYAT', $gatePass->signer_name);
        $this->assertEquals('Logistics & Warehouse Manager', $gatePass->signer_position);
        $this->assertEquals('Logistics & Warehouse', $gatePass->signer_department);
        $this->assertEquals('SPV-MGR-001', $gatePass->signer_employee_no);
        $this->assertStringContainsString('/v/'.$gatePass->verification_token, $gatePass->qr_payload);
        $this->assertNotEmpty($gatePass->stamp_sha256);
        Storage::disk('local')->assertExists($gatePass->stamp_image_path);
        $this->assertTrue(SignatureStamp::where('token', $gatePass->verification_token)->exists());

        // Verify next serial number incremented atomically
        $this->assertEquals(175325, (int) SystemSetting::get('gate_pass_fiber_next_number'));

        // Preview & PDF
        $this->get(route('gate-pass.preview', $shipment->id))
            ->assertStatus(200)
            ->assertSee('SURAT JALAN / GATE PASS')
            ->assertSee('175324')
            ->assertSee('SJ803283240');

        $pdfResponse = $this->actingAs($this->superadmin)->get(route('gate-pass.pdf', $shipment->id));
        $pdfResponse->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $pdfResponse->getContent());
    }

    public function test_format_surat_jalan_prevents_double_sj_prefix(): void
    {
        $this->assertEquals('SJ803283240', GatePassApprovalService::formatSuratJalan('803283240'));
        $this->assertEquals('SJ803283240', GatePassApprovalService::formatSuratJalan('sj803283240'));
        $this->assertEquals('SJ803283240', GatePassApprovalService::formatSuratJalan('SJ803283240'));
    }

    public function test_superadmin_can_manage_product_variants_and_gate_pass_serial_settings(): void
    {
        $this->actingAs($this->superadmin);

        // Create variant
        $this->post(route('settings.product-variants.store'), [
            'commodity' => 'fiber',
            'code' => 'VT9999999BT',
            'name' => 'CV PUR 1.8/45 Test',
            'short_spec' => '1.8 / 45',
            'default_unit' => 'Bale',
            'sd_mat_a_grade' => '71009999',
        ])->assertRedirect(route('settings.product-variants.index', ['commodity' => 'fiber']));

        $this->assertDatabaseHas('product_variants', [
            'commodity' => 'fiber',
            'code' => 'VT9999999BT',
            'short_spec' => '1.8 / 45',
        ]);

        // Update system settings Gate Pass serial
        $this->put(route('settings.system.update'), [
            'app_name' => 'SPV-Track',
            'company_name' => 'PT. South Pacific Viscose',
            'warehouse_default_name' => 'Warehouse A',
            'warehouse_locations' => 'Atas, Tengah, Bawah',
            'product_types' => 'Fiber, Sodium',
            'zip_naming_format' => '{NOMOR_CONTAINER}_EVIDENCE',
            'gate_pass_fiber_prefix' => 'FP',
            'gate_pass_fiber_next_number' => 200001,
            'gate_pass_fiber_digits' => 6,
        ])->assertRedirect(route('settings.system.index'));

        $this->assertEquals('FP', SystemSetting::get('gate_pass_fiber_prefix'));
        $this->assertEquals(200001, SystemSetting::get('gate_pass_fiber_next_number'));
    }

    public function test_field_app_create_requires_customer_driver_and_fiber_variant_when_seeded(): void
    {
        $this->seed(ProductVariantSeeder::class);
        $this->actingAs($this->superadmin);

        $response = $this->post(route('field-app.store'), [
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'packing_list_no' => '803283241',
            'shipment_group' => '869026487',
            'shipment_no' => '860110918',
            'plat_nomor' => 'B 9734 UIY',
            'nomor_container_atau_plat' => 'OOCU9882894',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => '2026-12-01',
            'warehouse_lokasi' => 'atas',
            'karyawan_id' => $this->karyawan->id,
        ]);

        $response->assertSessionHasErrors(['tujuan_pengiriman', 'nama_sopir', 'product_variant_id']);

        $this->get(route('field-app.create'))
            ->assertStatus(200)
            ->assertSee('Cari kode ProdType')
            ->assertSee('Ketik nama produk');
    }

    protected function createSubmittedFiberShipment(string $status, ?ProductVariant $variant = null): Shipment
    {
        $shipment = Shipment::create([
            'user_id' => $this->superadmin->id,
            'karyawan_id' => $this->karyawan->id,
            'jenis_produk' => 'fiber',
            'product_variant_id' => $variant?->id,
            'product_variant_code' => $variant?->code,
            'product_variant_name' => $variant?->name,
            'product_variant_spec' => $variant?->short_spec,
            'jenis_pengiriman' => 'export',
            'packing_list_no' => '803283240',
            'shipment_group' => '869026487',
            'shipment_no' => '860110918',
            'plat_nomor' => 'B 9734 UIY',
            'nama_sopir' => 'GUMROWI',
            'nomor_seal' => 'S006101',
            'nomor_container_atau_plat' => 'OOCU9882894',
            'tujuan_pengiriman' => 'SOJITZ JAPAN',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => '2026-12-01',
            'warehouse_type' => 'internal',
            'warehouse_lokasi' => 'atas',
            'status' => $status,
            'submitted_at' => $status === 'submitted' ? now() : null,
        ]);

        ContainerInspection::create([
            'shipment_id' => $shipment->id,
            'nomor_kontainer' => 'OOCU9882894',
            'nomor_seal' => 'S006101',
            'kesimpulan' => 'layak',
        ]);

        BaleInspection::create([
            'shipment_id' => $shipment->id,
            'nomor_surat_jalan' => '803283240',
            'nama_pelanggan' => 'SOJITZ JAPAN',
            'jumlah_bale' => 84,
            'nomor_kontainer_truk' => 'OOCU9882894',
            'kesimpulan_akhir' => 'layak',
        ]);

        return $shipment;
    }
}
