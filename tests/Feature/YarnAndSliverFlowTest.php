<?php

namespace Tests\Feature;

use App\Models\ContainerInspection;
use App\Models\GatePass;
use App\Models\Karyawan;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\SopPhotoPoint;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserSignature;
use Database\Seeders\ProductVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class YarnAndSliverFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superadmin;

    protected User $manager;

    protected Karyawan $karyawan;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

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

        $this->manager = User::create([
            'nama_warehouse' => 'DADAN MANAGER',
            'username' => 'dadan_mgr',
            'email' => 'dadan.mgr@spvtrack.com',
            'password' => bcrypt('password'),
            'role' => 'manager',
            'posisi' => 'Logistics & Warehouse Manager',
            'departemen' => 'Logistics & Warehouse',
            'nomor_karyawan' => 'SPV-MGR-002',
        ]);

        Storage::fake('local');
        $img = imagecreatetruecolor(200, 80);
        ob_start();
        imagepng($img);
        $pngBytes = ob_get_clean();
        imagedestroy($img);
        $sigPath = 'user-signatures/'.$this->manager->id.'/sig.png';
        Storage::disk('local')->put($sigPath, $pngBytes);
        UserSignature::create([
            'user_id' => $this->manager->id,
            'file_path' => $sigPath,
            'file_hash' => hash('sha256', $pngBytes),
            'source_type' => UserSignature::SOURCE_DRAWN,
            'status' => UserSignature::STATUS_APPROVED,
            'is_active' => true,
            'uploaded_by' => $this->manager->id,
            'uploaded_at' => now('UTC'),
            'approved_by' => $this->superadmin->id,
            'approved_at' => now('UTC'),
        ]);

        $this->karyawan = Karyawan::create([
            'nama' => 'Operator Yarn Sliver',
            'nomor_induk' => 'NIK-YS-01',
            'position' => 'operator',
            'status' => 'aktif',
        ]);

        SopPhotoPoint::create([
            'urutan' => 1,
            'nama_titik' => 'Plat Nomor',
            'deskripsi' => 'Foto plat nomor',
            'tipe_item' => 'foto',
            'wajib' => true,
            'jenis_pengiriman' => 'both',
        ]);
    }

    public function test_product_types_in_system_settings_contains_all_4_commodities_from_db(): void
    {
        $products = SystemSetting::get('product_types', []);
        $this->assertContains('Fiber', $products);
        $this->assertContains('Sodium', $products);
        $this->assertContains('Sliver', $products);
        $this->assertContains('Yarn', $products);

        $this->actingAs($this->superadmin)
            ->get(route('field-app.create'))
            ->assertStatus(200)
            ->assertSee('Sliver')
            ->assertSee('Yarn');
    }

    public function test_yarn_end_to_end_picklist_to_gate_pass(): void
    {
        $this->seed(ProductVariantSeeder::class);
        $variant = ProductVariant::where('commodity', 'yarn')->where('code', 'YARN-MVS')->firstOrFail();

        $this->actingAs($this->superadmin);

        $this->post(route('field-app.store'), [
            'jenis_produk' => 'yarn',
            'product_variant_id' => $variant->id,
            'jenis_pengiriman' => 'lokal',
            'packing_list_no' => '803289001',
            'shipment_no' => '860119001',
            'plat_nomor' => 'T 9601 AB',
            'nama_sopir' => 'Warman',
            'nomor_container_atau_plat' => '0',
            'tujuan_pengiriman' => 'PT HENA GEMILANG JAYA',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => '2026-12-01',
            'warehouse_lokasi' => 'atas',
            'karyawan_id' => $this->karyawan->id,
        ])->assertRedirect();

        $shipment = Shipment::where('packing_list_no', '803289001')->firstOrFail();

        $this->get(route('field-app.timeline', $shipment->id))
            ->assertStatus(200)
            ->assertSee('Picklist - Yarn Allocation');

        $this->post(route('field-app.yarn-picklist.save', $shipment->id), [
            'customer_name' => 'PT HENA GEMILANG JAYA',
            'date_loading' => '2026-12-01',
            'plat_nomor' => 'T 9601 AB',
            'driver_name' => 'WARMAN',
            'loading_operator_by' => 'ALFERO',
            'kesimpulan' => 'layak',
            'items' => [
                ['yarn_type' => 'Ring', 'pallet' => 0, 'karung' => 0, 'cones' => 0],
                ['yarn_type' => 'MVS', 'pallet' => 31, 'karung' => 154, 'cones' => 0, 'nett' => 5987.520],
            ],
        ])->assertRedirect(route('field-app.timeline', $shipment->id));

        $pdfResp = $this->get(route('shipments.yarn-picklist.pdf', $shipment->id));
        $pdfResp->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $pdfResp->getContent());

        $point = SopPhotoPoint::where('wajib', true)->firstOrFail();
        $shipment->evidenceItems()->create([
            'sop_photo_point_id' => $point->id,
            'file_path' => 'dummy_yarn.jpg',
            'file_name' => 'dummy_yarn.jpg',
            'tipe_item' => 'foto',
            'captured_at' => now(),
        ]);

        $this->post(route('field-app.submit', $shipment->id), [
            'waktu_kedatangan_container' => '2026-12-01T08:00',
            'waktu_keberangkatan_container' => '2026-12-01T10:00',
        ])->assertRedirect('/');

        $this->actingAs($this->manager)->post(route('gate-pass.approve', $shipment->id), [
            'checklist_items' => GatePass::DEFAULT_CHECKLIST,
            'to_recipient' => 'PT HENA GEMILANG JAYA',
            'truck_no' => 'T 9601 AB',
            'driver_name' => 'WARMAN',
            'qty' => 154,
            'unit' => 'Karung',
            'description_text' => "- YARN\nMVS\nSJ803289001",
            'remarks' => "31 Pallet\nNett: 5,987.520 Kg",
            'purpose' => 'LOKAL',
        ])->assertRedirect(route('gate-pass.show', $shipment->id));

        $gp = GatePass::where('shipment_id', $shipment->id)->firstOrFail();
        $this->assertEquals('Y 100001', $gp->gate_pass_no);
        Storage::disk('local')->assertExists($gp->stamp_image_path);
    }

    public function test_sliver_end_to_end_picklist_to_gate_pass(): void
    {
        $this->seed(ProductVariantSeeder::class);
        $variant = ProductVariant::where('commodity', 'sliver')->where('code', 'SLV-REG')->firstOrFail();

        $this->actingAs($this->superadmin);

        $this->post(route('field-app.store'), [
            'jenis_produk' => 'sliver',
            'product_variant_id' => $variant->id,
            'jenis_pengiriman' => 'export',
            'packing_list_no' => '803289002',
            'shipment_group' => '869029002',
            'shipment_no' => '860119002',
            'plat_nomor' => 'T 9862 AB',
            'nama_sopir' => 'Asep J',
            'nomor_container_atau_plat' => 'MSKU8889991',
            'nomor_seal' => 'S998811',
            'tujuan_pengiriman' => 'CV JAYA MANDIRI',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => '2026-12-01',
            'warehouse_lokasi' => 'atas',
            'karyawan_id' => $this->karyawan->id,
        ])->assertRedirect();

        $shipment = Shipment::where('packing_list_no', '803289002')->firstOrFail();

        ContainerInspection::create([
            'shipment_id' => $shipment->id,
            'nomor_kontainer' => 'MSKU8889991',
            'nomor_seal' => 'S998811',
            'kesimpulan' => 'layak',
        ]);

        $this->post(route('field-app.sliver-picklist.save', $shipment->id), [
            'customer_name' => 'CV JAYA MANDIRI',
            'date_loading' => '2026-12-01',
            'sliver_type' => 'Sliver Regular (Allocation)',
            'total_bags' => 32,
            'total_kgs' => 2612.000,
            'kesimpulan' => 'layak',
            'items' => [
                ['bag_no' => '61104324', 'weight_kgs' => 71.00, 'production_date' => '2026-11-04'],
                ['bag_no' => '61104325', 'weight_kgs' => 86.00, 'production_date' => '2026-11-04'],
            ],
        ])->assertRedirect(route('field-app.timeline', $shipment->id));

        $pdfResp = $this->get(route('shipments.sliver-picklist.pdf', $shipment->id));
        $pdfResp->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $pdfResp->getContent());

        $point = SopPhotoPoint::where('wajib', true)->firstOrFail();
        $shipment->evidenceItems()->create([
            'sop_photo_point_id' => $point->id,
            'file_path' => 'dummy_sliver.jpg',
            'file_name' => 'dummy_sliver.jpg',
            'tipe_item' => 'foto',
            'captured_at' => now(),
        ]);

        $this->post(route('field-app.submit', $shipment->id), [
            'waktu_kedatangan_container' => '2026-12-01T08:00',
            'waktu_keberangkatan_container' => '2026-12-01T10:00',
        ])->assertRedirect('/');

        $this->actingAs($this->manager)->post(route('gate-pass.approve', $shipment->id), [
            'checklist_items' => GatePass::DEFAULT_CHECKLIST,
            'to_recipient' => 'CV JAYA MANDIRI',
            'truck_no' => 'T 9862 AB',
            'driver_name' => 'ASEP J',
            'qty' => 32,
            'unit' => 'Bags',
            'description_text' => "- SLIVER\nSliver Regular (Allocation)\nMSKU8889991   SJ803289002\nS998811",
            'remarks' => 'Total: 2,612.000 Kgs',
            'purpose' => 'EXP',
        ])->assertRedirect(route('gate-pass.show', $shipment->id));

        $gp = GatePass::where('shipment_id', $shipment->id)->firstOrFail();
        $this->assertEquals('SL 100001', $gp->gate_pass_no);
        Storage::disk('local')->assertExists($gp->stamp_image_path);
    }
}
