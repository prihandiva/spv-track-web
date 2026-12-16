<?php

namespace Tests\Feature;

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

class SodiumFlowTest extends TestCase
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
            'nama' => 'Operator Sodium',
            'nomor_induk' => 'NIK-SOD-01',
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

    public function test_sodium_end_to_end_from_create_to_gate_pass_s_prefix(): void
    {
        $this->seed(ProductVariantSeeder::class);
        $this->assertEquals(8, ProductVariant::where('commodity', 'sodium')->count());

        $variant = ProductVariant::where('commodity', 'sodium')
            ->where('code', 'SOD-A-1000')
            ->firstOrFail();

        SystemSetting::set('gate_pass_sodium_prefix', 'S');
        SystemSetting::set('gate_pass_sodium_next_number', 94703);
        SystemSetting::set('gate_pass_sodium_digits', 5);

        $this->actingAs($this->superadmin);

        // 1. Create Sodium Export Shipment
        $storeResponse = $this->post(route('field-app.store'), [
            'jenis_produk' => 'sodium',
            'product_variant_id' => $variant->id,
            'jenis_pengiriman' => 'export',
            'packing_list_no' => '803283908',
            'shipment_group' => '869026840',
            'shipment_no' => '860110999',
            'plat_nomor' => 'B 9597 TEJ',
            'nama_sopir' => 'Hadi',
            'nomor_seal' => 'OOLKSY 2269',
            'nomor_container_atau_plat' => 'CSNU 2776349',
            'agen_forwarding' => 'SHIKOKU',
            'tujuan_pengiriman' => 'TRADE ASIA SINGAPORE',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => '2026-12-01',
            'warehouse_lokasi' => 'atas',
            'karyawan_id' => $this->karyawan->id,
        ]);

        $shipment = Shipment::where('packing_list_no', '803283908')->firstOrFail();
        $storeResponse->assertRedirect(route('field-app.timeline', $shipment->id));

        // 2. Timeline auto-routes to Sodium forms (not Bale Inspection)
        $this->get(route('field-app.timeline', $shipment->id))
            ->assertStatus(200)
            ->assertSee('Container Check List (Sodium)')
            ->assertSee('Sodium Picking &amp; Loading Check List', false)
            ->assertDontSee('Form Inspeksi Kondisi Bale');

        // 3. Submit blocked until both Sodium forms are completed
        $mandatoryPoint = SopPhotoPoint::where('wajib', true)->firstOrFail();
        $shipment->evidenceItems()->create([
            'sop_photo_point_id' => $mandatoryPoint->id,
            'file_path' => 'dummy_sodium.jpg',
            'file_name' => 'dummy_sodium.jpg',
            'tipe_item' => 'foto',
            'captured_at' => now(),
        ]);

        $this->post(route('field-app.submit', $shipment->id), [
            'waktu_kedatangan_container' => '2026-12-01T08:00',
            'waktu_keberangkatan_container' => '2026-12-01T10:30',
        ])->assertSessionHasErrors('inspection');

        // 4. Fill Container Check List (Sodium)
        $this->get(route('field-app.sodium-container-inspection', $shipment->id))->assertStatus(200);
        $this->post(route('field-app.sodium-container-inspection.save', $shipment->id), [
            'truck_id' => 'B 9597 TEJ',
            'transporter' => 'SREE LOG',
            'customer' => 'TRADE ASIA SINGAPORE',
            'container_no' => 'CSNU 2776349',
            'loading_date' => '2026-12-01',
            'packing_list_no' => '803283908',
            'quantity_bags' => 20,
            'ext_clean' => 1,
            'ext_doors_operational' => 1,
            'ext_doors_accessories' => 1,
            'ext_ventilator' => 1,
            'ext_no_old_label' => 1,
            'ext_no_damage_corrosion' => 1,
            'int_clean_no_odor' => 1,
            'int_no_damage_rust' => 1,
            'taking_pictures' => 1,
            'weighing_truck' => 1,
            'packaging_kg' => 1000,
            'driver_name' => 'HADI',
            'loading_checker_name' => 'OPERATOR SODIUM',
            'kesimpulan' => 'layak',
        ])->assertRedirect(route('field-app.timeline', $shipment->id));

        // 5. Fill Sodium Picking & Loading Check List
        $this->get(route('field-app.sodium-picking-inspection', $shipment->id))->assertStatus(200);
        $this->post(route('field-app.sodium-picking-inspection.save', $shipment->id), [
            'no_polisi' => 'B 9597 TEJ',
            'angkutan' => 'SREE LOG',
            'pelanggan' => 'TRADE ASIA SINGAPORE',
            'tanggal_muat' => '2026-12-01',
            'surat_jalan' => '803283908',
            'jenis_truck' => 'CONTAINER',
            'jumlah_bags' => 20,
            'jumlah_ton' => 20.000,
            'grade' => 'A',
            'packaging_kg' => 1000,
            'kondisi_truck' => 'BAIK',
            'timbang_kosong' => 'SUDAH',
            'cuaca_saat_muat' => 'KERING',
            'kerapihan_tutup_terpal' => 'BAIK',
            'timbang_isi' => 'SUDAH',
            'sopir_nama' => 'HADI',
            'loading_checker_name' => 'OPERATOR SODIUM',
            'kesimpulan' => 'layak',
        ])->assertRedirect(route('field-app.timeline', $shipment->id));

        // Print & PDF for both Sodium forms
        $this->get(route('shipments.sodium-container-inspection.print', $shipment->id))->assertStatus(200)->assertSee('CONTAINER CHECK LIST');
        $scPdf = $this->get(route('shipments.sodium-container-inspection.pdf', $shipment->id));
        $scPdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $scPdf->getContent());

        $this->get(route('shipments.sodium-picking-inspection.print', $shipment->id))->assertStatus(200)->assertSee('SODIUM PICKING &amp; LOADING CHECK LIST', false);
        $spPdf = $this->get(route('shipments.sodium-picking-inspection.pdf', $shipment->id));
        $spPdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $spPdf->getContent());

        // 6. Submit succeeds now!
        $this->post(route('field-app.submit', $shipment->id), [
            'waktu_kedatangan_container' => '2026-12-01T08:00',
            'waktu_keberangkatan_container' => '2026-12-01T10:30',
        ])->assertRedirect('/');

        $shipment->refresh();
        $this->assertEquals('submitted', $shipment->status);
        $this->assertEquals('08:00', $shipment->sodiumContainerInspection->loading_start_time);
        $this->assertEquals('10:30', $shipment->sodiumPickingInspection->loading_finish_time);

        // 7. Gate Pass Workbench shows Sodium Sulphate defaults & BAGS & @ 1000 kgs SPV Logo
        $this->get(route('gate-pass.show', $shipment->id))
            ->assertStatus(200)
            ->assertSee('Sodium Sulphate')
            ->assertSee('BAGS')
            ->assertSee('@ 1000 kgs SPV Logo')
            ->assertSee('SJ803283908');

        // 8. Approve Sodium Gate Pass -> allocates S 94703 + QR Stamp PNG
        $this->actingAs($this->manager)->post(route('gate-pass.approve', $shipment->id), [
            'checklist_items' => GatePass::DEFAULT_CHECKLIST,
            'to_recipient' => 'TRADE ASIA SINGAPORE',
            'truck_no' => 'B 9597 TEJ',
            'driver_name' => 'HADI',
            'qty' => 20,
            'unit' => 'BAGS',
            'description_text' => "Sodium Sulphate\nCSNU 2776349\nOOLKSY 2269",
            'remarks' => "@ 1000 kgs SPV Logo\nSJ803283908\nSHIKOKU",
            'purpose' => 'EXP',
        ])->assertRedirect(route('gate-pass.show', $shipment->id));

        $gatePass = GatePass::where('shipment_id', $shipment->id)->firstOrFail();
        $this->assertEquals('S 94703', $gatePass->gate_pass_no);
        $this->assertEquals('BAGS', $gatePass->unit);
        $this->assertEquals(94704, (int) SystemSetting::get('gate_pass_sodium_next_number'));
        Storage::disk('local')->assertExists($gatePass->stamp_image_path);

        $gpPdf = $this->actingAs($this->superadmin)->get(route('gate-pass.pdf', $shipment->id));
        $gpPdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $gpPdf->getContent());
    }
}
