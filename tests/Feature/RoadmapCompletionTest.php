<?php

namespace Tests\Feature;

use App\Models\GatePass;
use App\Models\Karyawan;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\SodiumContainerInspection;
use App\Models\SodiumPickingInspection;
use App\Models\SopPhotoPoint;
use App\Models\TruckChecklist;
use App\Models\User;
use App\Models\UserSignature;
use App\Models\YarnPicklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoadmapCompletionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/pdf_cache'));
        parent::tearDown();
    }

    private function createManagerWithSignature(User $approver): User
    {
        $manager = User::factory()->create([
            'role' => 'manager',
            'nama_warehouse' => 'MANAGER PENANDATANGAN',
            'posisi' => 'WAREHOUSE MANAGER',
            'departemen' => 'FINISH GOOD WAREHOUSE',
            'nomor_karyawan' => 'MGR-'.rand(10000, 99999),
        ]);
        $this->attachApprovedSignature($manager);

        return $manager;
    }

    private function attachApprovedSignature(User $user): void
    {
        Storage::fake('local');
        $img = imagecreatetruecolor(200, 80);
        ob_start();
        imagepng($img);
        $pngBytes = ob_get_clean();
        imagedestroy($img);
        $sigPath = 'user-signatures/'.$user->id.'/sig.png';
        Storage::disk('local')->put($sigPath, $pngBytes);
        UserSignature::create([
            'user_id' => $user->id,
            'file_path' => $sigPath,
            'file_hash' => hash('sha256', $pngBytes),
            'source_type' => UserSignature::SOURCE_DRAWN,
            'status' => UserSignature::STATUS_APPROVED,
            'is_active' => true,
            'uploaded_by' => $user->id,
            'uploaded_at' => now('UTC'),
            'approved_by' => $user->id,
            'approved_at' => now('UTC'),
        ]);
    }

    public function test_fiber_non_container_uses_truck_checklist_and_renders_report_and_pdf(): void
    {
        $operator = User::factory()->create([
            'role' => 'operator',
            'nama_warehouse' => 'Operator Fiber Lokal',
        ]);
        $karyawan = Karyawan::create([
            'nomor_induk' => 'KRY-TC01',
            'nama' => 'Budi Santoso',
            'status' => 'aktif',
        ]);

        $shipment = Shipment::create([
            'user_id' => $operator->id,
            'karyawan_id' => $karyawan->id,
            'packing_list_no' => '800334455',
            'shipment_no' => '860334455',
            'nomor_container_atau_plat' => '0',
            'plat_nomor' => 'B 9123 TC',
            'nama_sopir' => 'SUPRI',
            'tujuan_pengiriman' => 'PT. TEXTILE LOKAL',
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'lokal',
            'warehouse_lokasi' => 'atas',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => now()->toDateString(),
            'status' => 'draft',
        ]);

        $this->assertSame(['truck_checklist', 'bale'], $shipment->requiredInspectionForms());

        $this->actingAs($operator)->get(route('field-app.truck-checklist', $shipment))
            ->assertOk()
            ->assertSee('Truck Check List (Fiber Lokal)');

        $this->actingAs($operator)->post(route('field-app.truck-checklist.save', $shipment), [
            'no_polisi' => 'B 9123 TC',
            'angkutan' => 'PT. ANGKUTAN JAYA',
            'pelanggan' => 'PT. TEXTILE LOKAL',
            'tanggal_muat' => now()->toDateString(),
            'surat_jalan' => '800334455',
            'jenis_truck' => 'TRONTON',
            'jenis_bak' => 'BESI',
            'kondisi_bak' => 'BAIK',
            'kebersihan_bak' => 'BAIK',
            'tingkat_kekeringan_bak' => 'BAIK',
            'alas_terpal' => 'PAKAI',
            'kondisi_terpal' => 'BAIK',
            'timbang_kosong' => 'SUDAH',
            'quality_denier' => '1.3',
            'quality_mm' => '38',
            'quality_type' => 'RND',
            'jumlah_bales' => 80,
            'kesobekan' => 'TIDAK ADA',
            'kesobekan_jumlah_bale' => 0,
            'kerapihan_tutup_terpal' => 'BAIK',
            'timbang_isi' => 'SUDAH',
            'cuaca_saat_muat' => 'KERING',
            'sopir_nama' => 'SUPRI',
            'supervisor_nama' => 'PAK HADI',
            'loading_checker_nama' => 'Budi Santoso',
            'forklift_operator_nama' => 'ANDI',
            'kesimpulan' => 'layak',
        ])->assertRedirect(route('field-app.timeline', $shipment));

        $this->assertDatabaseHas('truck_checklists', [
            'shipment_id' => $shipment->id,
            'jenis_truck' => 'TRONTON',
            'jumlah_bales' => 80,
        ]);

        // Test cetak & PDF form satuan Truck Check List
        $this->actingAs($operator)->get(route('shipments.truck-checklist.print', $shipment))
            ->assertOk()
            ->assertSee('TRUCK CHECK LIST');

        $pdfSingle = $this->actingAs($operator)->get(route('shipments.truck-checklist.pdf', $shipment));
        $pdfSingle->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfSingle->headers->get('Content-Type'));

        // Test tampilan show + combined report
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('Truck Check List (Non-Kontainer)');

        $this->actingAs($admin)->get(route('shipments.report', $shipment))
            ->assertOk()
            ->assertSee('TRUCK CHECK LIST (NON-KONTAINER)')
            ->assertSee('PT. ANGKUTAN JAYA');
    }

    public function test_combined_report_and_pdf_render_sodium_yarn_and_approved_gate_pass(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'superadmin',
            'nama_warehouse' => 'AGUNG SUTISNO',
            'posisi' => 'Logistics SPV',
            'departemen' => 'Logistics',
            'nomor_karyawan' => '52009911',
        ]);
        $this->attachApprovedSignature($admin);
        $karyawan = Karyawan::create([
            'nomor_induk' => 'KRY-CMB1',
            'nama' => 'Petugas Multi',
            'status' => 'aktif',
        ]);

        // 1. Sodium export + approved Gate Pass
        $sodiumShipment = Shipment::create([
            'user_id' => $admin->id,
            'karyawan_id' => $karyawan->id,
            'packing_list_no' => '800556677',
            'shipment_group' => '869556677',
            'shipment_no' => '860556677',
            'nomor_container_atau_plat' => 'MSKU5566778',
            'plat_nomor' => 'T 9012 AB',
            'nama_sopir' => 'RAHMAT',
            'tujuan_pengiriman' => 'PT. CHEMICAL EXPORT',
            'jenis_produk' => 'sodium',
            'jenis_pengiriman' => 'export',
            'warehouse_lokasi' => 'bawah',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => now()->toDateString(),
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        SodiumContainerInspection::create([
            'shipment_id' => $sodiumShipment->id,
            'container_no' => 'MSKU5566778',
            'quantity_bags' => 40,
            'packaging_kg' => 1000,
            'loading_checker_name' => 'Petugas Multi',
            'kesimpulan' => 'layak',
        ]);

        SodiumPickingInspection::create([
            'shipment_id' => $sodiumShipment->id,
            'no_polisi' => 'T 9012 AB',
            'pelanggan' => 'PT. CHEMICAL EXPORT',
            'surat_jalan' => 'SJ800556677',
            'jenis_truck' => 'CONTAINER',
            'grade' => 'Food',
            'jumlah_bags' => 40,
            'jumlah_ton' => 40.000,
            'packaging_kg' => 1000,
            'operator_jumlah_bags' => 40,
            'operator_jumlah_ton' => 40.000,
            'operator_packaging_kg' => 1000,
            'sopir_nama' => 'RAHMAT',
            'foreman_nama' => 'FOREMAN X',
            'loading_checker_name' => 'Petugas Multi',
            'kesimpulan' => 'layak',
        ]);

        // Sign Gate Pass via route agar stempel QR tersimpan
        $manager = $this->createManagerWithSignature($admin);
        $this->actingAs($manager)->post(route('gate-pass.approve', $sodiumShipment), [
            'checklist_items' => ['spv_material', 'non_returnable_material'],
            'to_recipient' => 'PT. CHEMICAL EXPORT',
            'truck_no' => 'T 9012 AB',
            'driver_name' => 'RAHMAT',
            'qty' => 40,
            'unit' => 'Big Bag',
            'description_text' => "- SODIUM SULPHATE\nMSKU5566778 SJ800556677",
            'purpose' => 'SALE',
        ])->assertRedirect(route('gate-pass.show', $sodiumShipment));

        $sodiumShipment->refresh();
        $gatePass = $sodiumShipment->gatePass;
        $this->assertNotNull($gatePass);
        $this->assertStringContainsString('/v/'.$gatePass->verification_token, (string) $gatePass->qr_payload);

        $this->actingAs($admin)->get(route('shipments.report', $sodiumShipment))
            ->assertOk()
            ->assertSee('CONTAINER CHECK LIST (SODIUM)')
            ->assertSee('SODIUM PICKING &amp; LOADING CHECK LIST', false)
            ->assertSee('SURAT JALAN / GATE PASS')
            ->assertSee($gatePass->gate_pass_no);

        $sodiumPdf = $this->actingAs($admin)->get(route('shipments.download-pdf', $sodiumShipment));
        $sodiumPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $sodiumPdf->headers->get('Content-Type'));

        // 2. Yarn shipment combined report
        $yarnShipment = Shipment::create([
            'user_id' => $admin->id,
            'karyawan_id' => $karyawan->id,
            'packing_list_no' => '800889900',
            'shipment_group' => '869889900',
            'shipment_no' => '860889900',
            'nomor_container_atau_plat' => 'TGHU8899001',
            'plat_nomor' => 'D 8811 YN',
            'nama_sopir' => 'UDIN',
            'tujuan_pengiriman' => 'PT. WEAVING NUSANTARA',
            'jenis_produk' => 'yarn',
            'jenis_pengiriman' => 'export',
            'warehouse_lokasi' => 'tengah',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => now()->toDateString(),
            'status' => 'submitted',
        ]);

        $yarnPick = YarnPicklist::create([
            'shipment_id' => $yarnShipment->id,
            'customer_name' => 'PT. WEAVING NUSANTARA',
            'plat_nomor' => 'D 8811 YN',
            'driver_name' => 'UDIN',
            'total_pallet' => 4,
            'total_karung' => 40,
            'total_cones' => 400,
            'total_gross' => 820.500,
            'total_tare' => 20.500,
            'total_nett' => 800.000,
            'data_entry_check_by' => 'Petugas Multi',
            'kesimpulan' => 'layak',
        ]);
        $yarnPick->items()->create([
            'yarn_type' => 'Ring',
            'pallet' => 4,
            'karung' => 40,
            'cones' => 400,
            'gross' => 820.500,
            'tare' => 20.500,
            'nett' => 800.000,
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)->get(route('shipments.report', $yarnShipment))
            ->assertOk()
            ->assertSee('PICKLIST YARN ALLOCATION')
            ->assertSee('800.000');
    }

    public function test_public_gate_pass_qr_verification_endpoint(): void
    {
        $signer = User::factory()->create([
            'role' => 'admin',
            'nama_warehouse' => 'DENI PRASETYO',
            'posisi' => 'Supervisor WH',
            'departemen' => 'Warehouse',
            'nomor_karyawan' => '52007788',
        ]);
        $karyawan = Karyawan::create([
            'nomor_induk' => 'KRY-VER1',
            'nama' => 'Operator Verify',
            'status' => 'aktif',
        ]);
        $shipment = Shipment::create([
            'user_id' => $signer->id,
            'karyawan_id' => $karyawan->id,
            'packing_list_no' => '800445566',
            'shipment_no' => '860445566',
            'nomor_container_atau_plat' => 'MSKU4455667',
            'plat_nomor' => 'B 4455 GP',
            'nama_sopir' => 'HENDRA',
            'tujuan_pengiriman' => 'PT. VERIFY CUST',
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'lokal',
            'warehouse_lokasi' => 'atas',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => now()->toDateString(),
            'status' => 'submitted',
        ]);

        GatePass::create([
            'shipment_id' => $shipment->id,
            'commodity' => 'fiber',
            'serial_prefix' => 'F',
            'serial_number' => 175999,
            'gate_pass_no' => 'F 175999',
            'to_recipient' => 'PT. VERIFY CUST',
            'truck_no' => 'B 4455 GP',
            'driver_name' => 'HENDRA',
            'qty' => 60,
            'unit' => 'Bale',
            'description_lines' => ['- FIBER', 'MSKU4455667 SJ800445566'],
            'status' => GatePass::STATUS_AUTHORIZED,
            'approved_by' => $signer->id,
            'approved_at' => now('Asia/Jakarta'),
            'signer_name' => 'DENI PRASETYO',
            'signer_position' => 'Supervisor WH',
            'signer_department' => 'Warehouse',
            'signer_employee_no' => '52007788',
            'verification_token' => 'VERIFY123ABC',
            'stamp_sha256' => str_repeat('a', 64),
        ]);

        // Tanpa login (tamu/security)
        $this->get(route('gate-pass.verify', 'VERIFY123ABC'))
            ->assertOk()
            ->assertSee('DOKUMEN RESMI TERVERIFIKASI')
            ->assertSee('F 175999')
            ->assertSee('DENI PRASETYO')
            ->assertSee('52007788');

        $this->get(route('gate-pass.verify', 'INVALIDTOKEN'))
            ->assertOk()
            ->assertSee('TOKEN VERIFIKASI TIDAK VALID');
    }

    public function test_mobile_api_supports_product_variants_and_commodity_routes(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $karyawan = Karyawan::create([
            'nomor_induk' => 'KRY-MOB1',
            'nama' => 'Operator Mobile',
            'status' => 'aktif',
        ]);
        $variant = ProductVariant::create([
            'commodity' => 'yarn',
            'code' => 'YRN-RING-30S',
            'name' => 'Ring Spun 30s',
            'short_spec' => 'Ne 30/1',
            'default_unit' => 'Cones',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->getJson('/api/product-variants?commodity=yarn')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['code' => 'YRN-RING-30S']);

        // Lokal yarn tanpa shipment_group (harus diizinkan oleh Mobile API)
        $res = $this->postJson('/api/shipments', [
            'user_id' => $operator->id,
            'jenis_produk' => 'yarn',
            'product_variant_id' => $variant->id,
            'jenis_pengiriman' => 'lokal',
            'packing_list_no' => '800778899',
            'shipment_no' => '860778899',
            'tujuan_pengiriman' => 'PT. GARMENT JAYA',
            'plat_nomor' => 'B 7788 MOB',
            'nama_sopir' => 'ASEP',
            'nomor_container_atau_plat' => '0',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => now()->toDateString(),
            'warehouse_lokasi' => 'atas',
            'karyawan_ids' => [$karyawan->id],
        ]);

        $res->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.product_variant_code', 'YRN-RING-30S')
            ->assertJsonPath('required_inspection_forms.0', 'yarn_picklist');

        $shipmentId = $res->json('data.id');
        $this->getJson("/api/shipments/{$shipmentId}")
            ->assertOk()
            ->assertJsonPath('data.required_inspection_forms.0', 'yarn_picklist')
            ->assertJsonPath('data.variant_display_label', 'YRN-RING-30S — Ring Spun 30s');
    }

    public function test_fiber_report_pdf_fits_strictly_one_page_per_form_section_even_with_long_customer(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'superadmin',
            'nama_warehouse' => 'FITRIA RAMADHANI PRIHANDIVA',
            'posisi' => 'WAREHOUSE MANAGER',
            'departemen' => 'FINISH GOOD WAREHOUSE',
            'nomor_karyawan' => '4400025',
        ]);
        $this->attachApprovedSignature($admin);
        $karyawan = Karyawan::create([
            'nomor_induk' => 'KRY-FIT1',
            'nama' => 'AGUS ROHIMAN',
            'status' => 'aktif',
        ]);

        $shipment = Shipment::create([
            'user_id' => $admin->id,
            'karyawan_id' => $karyawan->id,
            'packing_list_no' => '803282147',
            'shipment_group' => '345678324',
            'shipment_no' => '786546755',
            'nomor_container_atau_plat' => 'MSKU1234567',
            'plat_nomor' => 'B 9588 UIY',
            'nama_sopir' => 'AHMAD',
            'nomor_seal' => 'S006173',
            'agen_forwarding' => 'COSCO SHIPPING LINES',
            'tujuan_pengiriman' => 'MOTHERLAND TEXTILE INDIA PVT. LTD PACKING LIST.S.F. NO. 208/5, SRI NAGAR, I |KANIYUR VILLAGE|KARUMATHAMPATTI, 641659, |UMBES 803262146INDIA | DATE 29.09.2026|',
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'warehouse_lokasi' => 'atas',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => now()->toDateString(),
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        \App\Models\ContainerInspection::create([
            'shipment_id' => $shipment->id,
            'nomor_kontainer' => 'MSKU1234567',
            'nomor_seal' => 'S006173',
            'nama_petugas_inspeksi' => 'AGUS ROHIMAN',
            'emkl_pelayaran' => 'COSCO SHIPPING LINES',
            'kesimpulan' => 'layak',
            'catatan' => 'KONTAINER DALAM KEADAAN BERSIH, KERING, TIDAK BERBAU TAJAM, BEBAS BENDA TAJAM/PAKU, DAN LAYAK UNTUK STUFFING.',
            'nama_inspektor' => 'AGUS ROHIMAN',
            'tanggal_inspeksi' => now()->toDateString(),
        ]);

        $bale = \App\Models\BaleInspection::create([
            'shipment_id' => $shipment->id,
            'nomor_surat_jalan' => '803282147',
            'nama_pelanggan' => 'MOTHERLAND TEXTILE INDIA PVT. LTD PACKING LIST.S.F. NO. 208/5, SRI NAGAR, I |KANIYUR VILLAGE|KARUMATHAMPATTI, 641659, |UMBES 803262146INDIA | DATE 29.09.2026|',
            'jumlah_bale' => 84,
            'nomor_kontainer_truk' => 'B 9588 UIY',
            'first_eye_nama' => 'AGUS ROHIMAN',
            'second_eye_nama' => 'AGUS SUPRIYADI',
            'kesimpulan_akhir' => 'layak',
        ]);
        $baleLabels = [
            1 => 'Sobek',
            2 => 'Ada tambalan',
            3 => 'Kotor / Bernoda',
            4 => 'Putus tali strapping',
            5 => 'Sobek pada welding packaging (NW)',
            6 => 'Ada serangga',
            7 => 'Basah',
            8 => 'Label rusak / tidak seragam (EV / Non-EV)',
        ];
        foreach ($baleLabels as $idx => $label) {
            $bale->items()->create([
                'item_index' => $idx,
                'jenis_ketidaksesuaian' => $label,
                'ada_ketidaksesuaian' => false,
            ]);
        }

        $manager = $this->createManagerWithSignature($admin);
        $this->actingAs($manager)->post(route('gate-pass.approve', $shipment), [
            'checklist_items' => ['spv_material', 'non_returnable_material'],
            'to_recipient' => 'MOTHERLAND TEXTILE INDIA PVT. LTD PACKING LIST.S.F. NO. 208/5, SRI NAGAR, I |KANIYUR VILLAGE|KARUMATHAMPATTI, 641659, |UMBES 803262146INDIA | DATE 29.09.2026|',
            'truck_no' => 'B 9588 UIY',
            'driver_name' => 'AHMAD',
            'qty' => 84,
            'unit' => 'Bale',
            'description_text' => "- FIBER\n1.7/40\nSJ803282147\nS006173",
            'purpose' => 'EXP',
            'remarks' => 'OKE',
        ])->assertRedirect(route('gate-pass.show', $shipment));

        $res = $this->actingAs($admin)->get(route('shipments.download-pdf', $shipment));
        $res->assertOk();

        $pdfPath = $res->getFile()->getPathname();
        $pdfContent = file_get_contents($pdfPath);
        preg_match_all('/\/Type\s*\/Page\b/', $pdfContent, $matches);

        // Tepat 5 halaman: Hal 1 Ringkasan + Hal 2 Container + Hal 3 Bale + Hal 4 Placeholder Foto + Hal 5 Gate Pass
        // (Tidak boleh meluap menjadi 6 atau 7 halaman)
        $this->assertSame(5, count($matches[0]), 'Expected exactly 5 pages (1 page per form section + Gate Pass), got '.count($matches[0]));

        // Verifikasi Gate Pass, Container, & Bale satuan PDF masing-masing muat tepat 1 halaman
        $gpRes = $this->actingAs($admin)->get(route('gate-pass.pdf', $shipment));
        $gpRes->assertOk();
        preg_match_all('/\/Type\s*\/Page\b/', $gpRes->getContent(), $gpMatches);
        $this->assertSame(1, count($gpMatches[0]), 'Expected standalone Gate Pass PDF to fit on 1 page, got '.count($gpMatches[0]));

        $cRes = $this->actingAs($admin)->get(route('shipments.container-inspection.pdf', $shipment));
        $cRes->assertOk();
        preg_match_all('/\/Type\s*\/Page\b/', $cRes->getContent(), $cMatches);
        $this->assertSame(1, count($cMatches[0]), 'Expected standalone Container PDF to fit on 1 page, got '.count($cMatches[0]));

        $bRes = $this->actingAs($admin)->get(route('shipments.bale-inspection.pdf', $shipment));
        $bRes->assertOk();
        preg_match_all('/\/Type\s*\/Page\b/', $bRes->getContent(), $bMatches);
        $this->assertSame(1, count($bMatches[0]), 'Expected standalone Bale PDF to fit on 1 page, got '.count($bMatches[0]));

        // Uji juga dengan 6 foto SOP real (PNG 400x300) agar memastikan galeri 215px muat tepat 1 halaman galeri -> total tetap 5 halaman!
        $dir = storage_path("app/public/shipments/{$shipment->id}");
        File::ensureDirectoryExists($dir);
        $img = imagecreatetruecolor(400, 300);
        imagefilledrectangle($img, 0, 0, 399, 299, imagecolorallocate($img, 40, 84, 145));
        $samplePng = $dir.'/sample.png';
        imagepng($img, $samplePng);
        imagedestroy($img);

        foreach (range(1, 6) as $ptNo) {
            $pt = SopPhotoPoint::create([
                'urutan' => $ptNo,
                'nama_titik' => "Titik Uji {$ptNo}",
                'jenis_pengiriman' => 'export',
                'wajib' => true,
                'tipe_item' => 'foto',
            ]);
            \App\Models\EvidenceItem::create([
                'shipment_id' => $shipment->id,
                'sop_photo_point_id' => $pt->id,
                'file_path' => "shipments/{$shipment->id}/sample.png",
                'file_name' => 'sample.png',
                'tipe_item' => 'foto',
                'captured_at' => now(),
            ]);
        }

        $res6 = $this->actingAs($admin)->get(route('shipments.download-pdf', $shipment));
        $res6->assertOk();
        $pdfContent6 = file_get_contents($res6->getFile()->getPathname());
        preg_match_all('/\/Type\s*\/Page\b/', $pdfContent6, $matches6);
        File::deleteDirectory($dir);
        $this->assertSame(5, count($matches6[0]), 'Expected 6 photos + 4 form/summary sections to fit in exactly 5 pages, got '.count($matches6[0]));
    }

    public function test_shift_waktu_pagi_and_detailed_labels_work_across_web_api_and_bale_pdf(): void
    {
        $this->assertSame('malam', Shipment::resolveShiftByTime(\Carbon\Carbon::createFromTime(6, 29)));
        $this->assertSame('pagi', Shipment::resolveShiftByTime(\Carbon\Carbon::createFromTime(6, 30)));
        $this->assertSame('pagi', Shipment::resolveShiftByTime(\Carbon\Carbon::createFromTime(11, 59)));
        $this->assertSame('siang', Shipment::resolveShiftByTime(\Carbon\Carbon::createFromTime(12, 0)));
        $this->assertSame('siang', Shipment::resolveShiftByTime(\Carbon\Carbon::createFromTime(17, 0)));
        $this->assertSame('sore', Shipment::resolveShiftByTime(\Carbon\Carbon::createFromTime(17, 1)));
        $this->assertSame('sore', Shipment::resolveShiftByTime(\Carbon\Carbon::createFromTime(20, 0)));
        $this->assertSame('malam', Shipment::resolveShiftByTime(\Carbon\Carbon::createFromTime(20, 1)));

        $admin = User::factory()->create([
            'role' => 'superadmin',
            'nama_warehouse' => 'Superadmin Pagi',
        ]);
        $karyawan = Karyawan::create([
            'nomor_induk' => 'KRY-PAGI01',
            'nama' => 'DANI MULYANA',
            'status' => 'aktif',
        ]);

        // 1. Web Field App Create with waktu = 'pagi'
        $createRes = $this->actingAs($admin)->post(route('field-app.store'), [
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'packing_list_no' => '800556677',
            'shipment_group' => '345678901',
            'shipment_no' => '786556677',
            'tujuan_pengiriman' => 'PT. TEXTILE PAGI INDONESIA',
            'plat_nomor' => 'B 1234 PAG',
            'nama_sopir' => 'DANI',
            'nomor_container_atau_plat' => 'OOCU1234567',
            'cuaca' => 'kering',
            'waktu' => 'pagi',
            'tanggal_staging' => now()->toDateString(),
            'warehouse_type' => 'internal',
            'warehouse_lokasi' => 'atas',
            'karyawan_ids' => [$karyawan->id],
        ]);
        $createRes->assertRedirect();

        $shipment = Shipment::where('packing_list_no', '800556677')->firstOrFail();
        $this->assertSame('pagi', $shipment->waktu);
        $this->assertSame('Pagi (06.30 - 11.59)', $shipment->waktu_label);

        // 2. Save Bale Inspection with waktu = 'pagi' and temuan
        $itemsPayload = [];
        for ($i = 1; $i <= 8; $i++) {
            $itemsPayload[$i] = $i === 1
                ? [
                    'ada' => 1,
                    'jumlah' => 1,
                    'tindakan' => 'diperbaiki',
                    'pairs' => [['awal' => 'P123556789', 'pengganti' => 'P98754321']],
                ]
                : ['ada' => 0, 'jumlah' => 0];
        }

        $baleSaveRes = $this->actingAs($admin)->post(route('field-app.bale-inspection.save', $shipment), [
            'loading_date' => now()->toDateString(),
            'loading_start_time' => '07:00',
            'loading_finish_time' => '08:15',
            'nama_petugas_loading' => 'DANI MULYANA',
            'nomor_surat_jalan' => '800556677',
            'nama_pelanggan' => 'PT. TEXTILE PAGI INDONESIA',
            'jumlah_bale' => 84,
            'nomor_kontainer_truk' => 'OOCU1234567',
            'jenis_bale' => ['tx_ecovero'],
            'jenis_label' => ['tanpa_label'],
            'first_eye_nama' => 'EDENG',
            'first_eye_jabatan' => 'OPERATOR STAGING / LOADING',
            'first_eye_tanggal' => now()->toDateString(),
            'second_eye_status' => 'disetujui',
            'second_eye_nama' => 'AGUS SUPRIYADI',
            'second_eye_jabatan' => 'VERIFIKATOR / SUPERVISOR',
            'second_eye_tanggal' => now()->toDateString(),
            'sumber_bale' => 'inspeksi_join_checking',
            'stagging_2_rubber_cone' => 1,
            'lokasi_stagging' => 'AREA STAGING WAREHOUSE ATAS',
            'cuaca' => 'kering',
            'waktu' => 'pagi',
            'kesimpulan_akhir' => 'layak',
            'items' => $itemsPayload,
        ]);
        $baleSaveRes->assertRedirect();
        $this->assertSame('pagi', $shipment->fresh()->baleInspection->waktu);

        // 3. Report & Standalone Bale HTML/PDF reflect detailed labels + vertical actions & fit 1 page
        $this->actingAs($admin)->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('Pagi (06.30 - 11.59)')
            ->assertSee('Waktu Awal Staging')
            ->assertSee('Waktu Akhir Staging');

        $this->actingAs($admin)->get(route('shipments.report', $shipment))
            ->assertOk()
            ->assertSee('Pagi (06.30 - 11.59)')
            ->assertSee('Siang (12.00 - 17.00)')
            ->assertSee('Sore (17.01 - 20.00)')
            ->assertSee('Malam (20.01 - 06.29)')
            ->assertSee('Diperbaiki / ditambal / dibersihkan')
            ->assertSee('Waktu Awal Staging')
            ->assertSee('Waktu Akhir Staging')
            ->assertDontSee('Waktu Kedatangan Kontainer')
            ->assertDontSee('Waktu Keberangkatan');

        $bPdfRes = $this->actingAs($admin)->get(route('shipments.bale-inspection.pdf', $shipment));
        $bPdfRes->assertOk();
        preg_match_all('/\/Type\s*\/Page\b/', $bPdfRes->getContent(), $bMatches);
        $this->assertSame(1, count($bMatches[0]), 'Expected Bale PDF with vertical actions and 4 shift options to fit on 1 page');

        // 4. Mobile API accepts 'pagi'
        $apiRes = $this->postJson(route('api.mobile.shipments.store'), [
            'user_id' => $admin->id,
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'packing_list_no' => '800998877',
            'shipment_group' => '345998877',
            'shipment_no' => '786998877',
            'tujuan_pengiriman' => 'PT. API PAGI',
            'plat_nomor' => 'B 8888 PAG',
            'nama_sopir' => 'API DRIVER',
            'nomor_container_atau_plat' => 'OOCU8888888',
            'cuaca' => 'kering',
            'waktu' => 'pagi',
            'tanggal_staging' => now()->toDateString(),
            'warehouse_lokasi' => 'atas',
            'karyawan_ids' => [$karyawan->id],
        ]);
        $apiRes->assertSuccessful();
        $this->assertDatabaseHas('shipments', [
            'packing_list_no' => '800998877',
            'waktu' => 'pagi',
        ]);
    }

    public function test_emkl_master_table_dropdown_and_gate_pass_vendor_driver_ttd(): void
    {
        Storage::fake('public');

        // 1. Master table 'emkl' seeded with all 4 forwarding agents
        $expectedEmkls = [
            'CEVA AIR & OCEAN INDONESIA',
            'LX PANTOS INDONESIA',
            'WAHANA INDAH GEMACA',
            'SREE LOGISTICS',
        ];
        foreach ($expectedEmkls as $name) {
            $this->assertDatabaseHas('emkl', ['nama' => $name, 'status' => 'aktif']);
        }

        // 2. Mobile API returns EMKL master data
        $apiEmklRes = $this->getJson(route('api.mobile.emkls'));
        $apiEmklRes->assertOk()->assertJsonPath('success', true);
        $apiNames = collect($apiEmklRes->json('data'))->pluck('nama')->all();
        foreach ($expectedEmkls as $name) {
            $this->assertContains($name, $apiNames);
        }

        $admin = User::factory()->create([
            'role' => 'superadmin',
            'nama_warehouse' => 'DADAN NURHIDAYAT',
            'posisi' => 'WAREHOUSE MANAGER',
            'departemen' => 'FINISH GOOD WAREHOUSE',
            'nomor_karyawan' => '4400025',
        ]);
        $this->attachApprovedSignature($admin);
        $karyawan = Karyawan::create([
            'nomor_induk' => 'KRY-EMKL1',
            'nama' => 'DANI MULYANA',
            'status' => 'aktif',
        ]);

        // 3. Create page receives active EMKLs from 'emkl' table and serializes them into dropdown options
        $createPage = $this->actingAs($admin)->get(route('field-app.create'));
        $createPage->assertOk();
        $createPage->assertViewHas('emkls', function (array $emkls) use ($expectedEmkls) {
            return empty(array_diff($expectedEmkls, $emkls));
        });
        foreach ($expectedEmkls as $name) {
            $createPage->assertSee(str_replace('&', '\\\\u0026', $name), false);
        }

        // 4. Create shipment selecting EMKL and verify Gate Pass Preview + PDF show EMKL under Vendor & Driver under Vendor recipient
        $this->actingAs($admin)->post(route('field-app.store'), [
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'packing_list_no' => '804445566',
            'shipment_group' => '345445566',
            'shipment_no' => '786445566',
            'agen_forwarding' => 'WAHANA INDAH GEMACA',
            'tujuan_pengiriman' => 'PT. EMKL GATE PASS TEST',
            'plat_nomor' => 'B 7777 EMK',
            'nama_sopir' => 'NANANG SURYANA',
            'nomor_container_atau_plat' => 'OOCU7777777',
            'cuaca' => 'kering',
            'waktu' => 'pagi',
            'tanggal_staging' => now()->toDateString(),
            'warehouse_type' => 'internal',
            'warehouse_lokasi' => 'atas',
            'karyawan_ids' => [$karyawan->id],
        ])->assertRedirect();

        $shipment = Shipment::where('packing_list_no', '804445566')->firstOrFail();
        $shipment->update(['status' => 'submitted', 'submitted_at' => now()]);

        $manager = $this->createManagerWithSignature($admin);
        $this->actingAs($manager)->post(route('gate-pass.approve', $shipment), [
            'checklist_items' => ['spv_material', 'non_returnable_material'],
            'to_recipient' => 'PT. EMKL GATE PASS TEST',
            'truck_no' => 'B 7777 EMK',
            'driver_name' => 'NANANG SURYANA',
            'qty' => 84,
            'unit' => 'Bale',
            'description_text' => "- FIBER\n1.7 / 40\nOOCU7777777\nSJ804445566",
            'purpose' => 'EXP',
            'remarks' => 'OKE',
        ])->assertRedirect(route('gate-pass.show', $shipment));

        $previewRes = $this->actingAs($admin)->get(route('gate-pass.preview', $shipment));
        $previewRes->assertOk()
            ->assertSee('Vendor :')
            ->assertSee('WAHANA INDAH GEMACA')
            ->assertSee('Vendor recipient')
            ->assertSee('NANANG SURYANA');

        $reportRes = $this->actingAs($admin)->get(route('shipments.report', $shipment));
        $reportRes->assertOk()
            ->assertSee('Vendor :')
            ->assertSee('WAHANA INDAH GEMACA')
            ->assertSee('NANANG SURYANA');

        $gpPdf = $this->actingAs($admin)->get(route('gate-pass.pdf', $shipment));
        $gpPdf->assertOk();
        preg_match_all('/\/Type\s*\/Page\b/', $gpPdf->getContent(), $gpMatches);
        $this->assertSame(1, count($gpMatches[0]), 'Expected standalone Gate Pass with EMKL Vendor and Driver in TTD to fit on 1 page');
    }
}
