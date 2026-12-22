<?php

namespace Tests\Feature;

use App\Models\EvidenceItem;
use App\Models\Karyawan;
use App\Models\Shipment;
use App\Models\SopPhotoPoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ShipmentPdfDownloadTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/public/shipments/test_pdf'));
        File::deleteDirectory(storage_path('app/pdf_cache'));
        parent::tearDown();
    }

    public function test_user_can_view_shipment_report_preview(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $karyawan = Karyawan::create(['nomor_induk' => 'KRY010', 'nama' => 'Test Petugas', 'status' => 'aktif']);

        $shipment = Shipment::create([
            'user_id' => $user->id,
            'karyawan_id' => $karyawan->id,
            'packing_list_no' => 'PL-TEST-PDF',
            'shipment_group' => 'SG-100',
            'shipment_no' => 'SH-200',
            'nomor_container_atau_plat' => 'TGHU1122334',
            'plat_nomor' => 'B5555XYZ',
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'warehouse_lokasi' => 'atas',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => now()->toDateString(),
            'status' => 'submitted',
        ]);

        $response = $this->actingAs($user)->get(route('shipments.report', $shipment));

        $response->assertStatus(200);
        $response->assertSee('PL-TEST-PDF');
        $response->assertSee('SG-100');
        $response->assertSee('SH-200');
        $response->assertSee('TGHU1122334');
        $response->assertSee('B 5555 XYZ');
    }

    public function test_user_can_download_shipment_pdf_report(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $karyawan = Karyawan::create(['nomor_induk' => 'KRY011', 'nama' => 'Test Petugas', 'status' => 'aktif']);

        $shipment = Shipment::create([
            'user_id' => $user->id,
            'karyawan_id' => $karyawan->id,
            'packing_list_no' => 'PL-DOWNLOAD-PDF',
            'shipment_group' => 'SG-300',
            'shipment_no' => 'SH-400',
            'nomor_container_atau_plat' => 'OOCU9988776',
            'plat_nomor' => 'B9999ABC',
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'warehouse_lokasi' => 'atas',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => now()->toDateString(),
            'status' => 'submitted',
        ]);

        $point = SopPhotoPoint::create([
            'jenis_pengiriman' => 'both',
            'urutan' => 1,
            'nama_titik' => 'Plat Nomor',
            'tipe_item' => 'foto',
            'wajib' => true,
        ]);

        $storageDir = storage_path('app/public/shipments/test_pdf');
        File::ensureDirectoryExists($storageDir);
        $testFile = $storageDir.'/photo1.jpg';

        $img = imagecreatetruecolor(400, 300);
        $color = imagecolorallocate($img, 50, 100, 150);
        imagefilledrectangle($img, 0, 0, 400, 300, $color);
        imagejpeg($img, $testFile, 80);
        imagedestroy($img);

        EvidenceItem::create([
            'shipment_id' => $shipment->id,
            'sop_photo_point_id' => $point->id,
            'file_path' => 'shipments/test_pdf/photo1.jpg',
            'file_name' => 'photo1.jpg',
            'tipe_item' => 'foto',
        ]);

        $response = $this->actingAs($user)->get(route('shipments.download-pdf', $shipment));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('PL-DOWNLOAD-PDF_Report.pdf', (string) $response->headers->get('content-disposition'));
    }

    public function test_unified_gate_pass_renders_single_page_in_standalone_and_report_pdfs(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $manager = User::factory()->create(['role' => 'manager']);
        $security = User::factory()->create(['role' => 'security']);
        $karyawan = Karyawan::create(['nomor_induk' => 'KRY012', 'nama' => 'Test Petugas', 'status' => 'aktif']);

        $shipment = Shipment::create([
            'user_id' => $user->id,
            'karyawan_id' => $karyawan->id,
            'packing_list_no' => 'PL-GP-UNIFIED',
            'shipment_group' => 'SG-500',
            'shipment_no' => 'SH-600',
            'nomor_container_atau_plat' => 'MSKU1234567',
            'plat_nomor' => 'B1234XYZ',
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'warehouse_lokasi' => 'atas',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => now()->toDateString(),
            'status' => 'submitted',
        ]);

        $gatePass = \App\Models\GatePass::create([
            'shipment_id' => $shipment->id,
            'commodity' => 'fiber',
            'serial_prefix' => 'F',
            'serial_number' => 123,
            'gate_pass_no' => 'F-000123',
            'to_recipient' => 'PT Customer Test',
            'truck_no' => 'B 1234 XYZ',
            'driver_name' => 'Budi',
            'qty' => 24,
            'unit' => 'Bales',
            'description_lines' => ['Viscose Staple Fiber 1.3D x 38mm'],
            'purpose' => 'Delivery Export',
            'checklist_items' => ['spv_material', 'non_returnable_material'],
            'status' => 'security_checked',
            'approved_by' => $manager->id,
            'approved_at' => now(),
            'security_signed_by' => $security->id,
            'security_signed_at' => now(),
            'signer_name' => $manager->name,
        ]);

        // 1. Report HTML preview uses unified .gp-sheet inside .gp-embedded-frame
        $reportPreview = $this->actingAs($user)->get(route('shipments.report', $shipment));
        $reportPreview->assertStatus(200);
        $reportPreview->assertSee('gp-embedded-frame', false);
        $reportPreview->assertSee('gp-sheet', false);
        $reportPreview->assertSee('000123');

        // 2. Standalone Gate Pass PDF must be exactly 1 page
        $gpPdfResponse = $this->actingAs($user)->get(route('gate-pass.pdf', $shipment));
        $gpPdfResponse->assertStatus(200);
        $gpPdfBytes = $gpPdfResponse->getContent();
        $gpPageCount = preg_match_all('/\/Type\s*\/Page\b/', (string) $gpPdfBytes);
        $this->assertSame(1, $gpPageCount, 'Standalone Gate Pass PDF should be exactly 1 page.');

        // 3. Full Report PDF without Gate Pass vs with Gate Pass should differ by exactly 1 page (no blank overflow page)
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $gatePass->update(['status' => 'draft', 'approved_at' => null, 'security_signed_at' => null]);
        $respNoGp = $this->actingAs($superadmin)->get(route('shipments.download-pdf', $shipment));
        $respNoGp->assertStatus(200);
        $reportNoGpBytes = file_get_contents($respNoGp->baseResponse->getFile()->getPathname());
        $pagesWithoutGp = preg_match_all('/\/Type\s*\/Page\b/', (string) $reportNoGpBytes);

        $gatePass->update(['status' => 'security_checked', 'approved_at' => now(), 'security_signed_at' => now()]);
        $respWithGp = $this->actingAs($user)->get(route('shipments.download-pdf', $shipment));
        $respWithGp->assertStatus(200);
        $reportWithGpBytes = file_get_contents($respWithGp->baseResponse->getFile()->getPathname());
        $pagesWithGp = preg_match_all('/\/Type\s*\/Page\b/', (string) $reportWithGpBytes);

        $this->assertGreaterThanOrEqual(1, $pagesWithoutGp);
        $this->assertSame($pagesWithoutGp + 1, $pagesWithGp, 'Embedded Gate Pass in full report PDF should add exactly 1 page without overflowing.');
    }
}
