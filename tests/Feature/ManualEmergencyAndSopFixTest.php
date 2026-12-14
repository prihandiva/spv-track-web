<?php

namespace Tests\Feature;

use App\Models\EmergencyPeriod;
use App\Models\ManualDocument;
use App\Models\SignatureStamp;
use App\Models\SopPhotoPoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ManualEmergencyAndSopFixTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
        ]);
    }

    public function test_sop_master_index_renders_without_removed_ai_columns(): void
    {
        $superadmin = $this->createUser('superadmin');
        SopPhotoPoint::create([
            'urutan' => 1,
            'nama_titik' => 'Plat Nomor Truck',
            'deskripsi' => 'Foto plat nomor',
            'jenis_pengiriman' => 'both',
            'tipe_item' => 'foto',
            'wajib' => true,
        ]);

        $response = $this->actingAs($superadmin)->get(route('settings.sop.index'));

        $response->assertOk();
        $response->assertSee('Plat Nomor Truck');
    }

    public function test_full_manual_emergency_flow_without_digital_stamping(): void
    {
        Storage::fake('local');

        $manager = $this->createUser('manager');
        $supervisor = $this->createUser('supervisor');

        // 1. Manager membuka periode darurat retroaktif
        $this->actingAs($manager)->post(route('manual-emergency.periods.store'), [
            'title' => 'Server Down 13 Des',
            'scope' => 'all',
            'started_at' => now('Asia/Jakarta')->subDay()->startOfDay()->format('Y-m-d\TH:i'),
            'ended_at' => now('Asia/Jakarta')->subDay()->endOfDay()->format('Y-m-d\TH:i'),
            'reason' => 'Jaringan dan server mati sementara.',
            'is_retroactive' => '1',
        ])->assertRedirect(route('manual-emergency.index'));

        $period = EmergencyPeriod::firstOrFail();
        $this->assertTrue($period->is_retroactive);
        $this->assertSame('open', $period->status);

        // 2. Tolak occurred_at di luar rentang periode darurat
        $badFile = UploadedFile::fake()->create('gp-bad.pdf', 100, 'application/pdf');
        $this->actingAs($supervisor)->post(route('manual-emergency.documents.store'), [
            'emergency_period_id' => $period->id,
            'document_type' => 'gate_pass',
            'document_number' => 'M-100',
            'occurred_at' => now('Asia/Jakarta')->subDays(5)->format('Y-m-d\TH:i'),
            'completeness_status' => 'lengkap',
            'document_file' => $badFile,
        ])->assertSessionHas('error');

        $this->assertSame(0, ManualDocument::count());

        // 3. Supervisor mengunggah dokumen manual di dalam periode darurat
        $occurredAt = $period->started_at->copy()->addHours(10);
        $file = UploadedFile::fake()->create('gp-manual.pdf', 120, 'application/pdf');
        $this->actingAs($supervisor)->post(route('manual-emergency.documents.store'), [
            'emergency_period_id' => $period->id,
            'document_type' => 'gate_pass',
            'document_number' => 'F 999001',
            'container_no' => 'MSKU1234567',
            'seal_no' => 'SL001',
            'signer_name' => 'Budi Santoso',
            'physical_archive_location' => 'Map Darurat Des 2026',
            'occurred_at' => $occurredAt->format('Y-m-d\TH:i'),
            'completeness_status' => 'lengkap',
            'document_file' => $file,
        ])->assertSessionHasNoErrors();

        $doc = ManualDocument::firstOrFail();
        $this->assertSame('manual', $doc->source);
        $this->assertSame('F 999001', $doc->document_number);
        $this->assertNotEmpty($doc->file_hash);
        $this->assertSame(0, SignatureStamp::count(), 'Dokumen manual tidak boleh membuat SignatureStamp.');

        // 4. Verifikasi publik tanpa login menampilkan status dokumen manual (bukan INVALID)
        $this->get(route('manual-emergency.verify', 'F 999001'))
            ->assertOk()
            ->assertSee('DOKUMEN MANUAL')
            ->assertSee('ditandatangani basah');

        // 5. Manager menandai Sudah Diperiksa (acknowledge tanpa stamp)
        $this->actingAs($manager)->post(route('manual-emergency.acknowledge', $doc), [
            'acknowledge_note' => 'Sesuai arsip fisik.',
        ])->assertSessionHasNoErrors();

        $doc->refresh();
        $this->assertTrue($doc->isAcknowledged());
        $this->assertSame(0, SignatureStamp::count());

        // 6. Admin/Manager dapat melakukan VOID tanpa menghapus record
        $this->actingAs($manager)->post(route('manual-emergency.void', $doc), [
            'void_reason' => 'Salah scan halaman.',
        ])->assertSessionHasNoErrors();

        $doc->refresh();
        $this->assertTrue($doc->isVoided());
        $this->assertNotEmpty($doc->file_hash);
    }

    public function test_hybrid_shipment_detail_displays_linked_manual_document(): void
    {
        $superadmin = $this->createUser('superadmin');
        $shipment = \App\Models\Shipment::create([
            'user_id' => $superadmin->id,
            'tanggal_staging' => now()->toDateString(),
            'warehouse_lokasi' => 'WH Internal',
            'status' => 'submitted',
            'jenis_pengiriman' => 'export',
            'jenis_produk' => 'fiber',
            'waktu' => 'pagi',
            'cuaca' => 'kering',
            'submitted_at' => now(),
        ]);
        $period = EmergencyPeriod::create([
            'title' => 'Gangguan Jaringan',
            'scope' => 'all',
            'started_at' => now('Asia/Jakarta')->subHours(6),
            'ended_at' => now('Asia/Jakarta')->subHours(2),
            'upload_deadline' => now('Asia/Jakarta')->addDays(2),
            'reason' => 'Putus koneksi',
            'status' => 'open',
            'opened_by' => $superadmin->id,
        ]);
        ManualDocument::create([
            'emergency_period_id' => $period->id,
            'shipment_id' => $shipment->id,
            'source' => 'manual',
            'document_type' => 'gate_pass',
            'document_number' => 'F 888777',
            'occurred_at' => now('Asia/Jakarta')->subHours(4),
            'recorded_at' => now('Asia/Jakarta'),
            'file_path' => 'manual-emergency/documents/dummy.pdf',
            'file_name' => 'dummy.pdf',
            'file_size' => 1024,
            'file_hash' => str_repeat('a', 64),
            'completeness_status' => 'lengkap',
            'uploaded_by' => $superadmin->id,
        ]);

        $this->actingAs($superadmin)
            ->get(route('shipments.show', $shipment))
            ->assertOk()
            ->assertSee('Dokumen Manual Terlampir')
            ->assertSee('F 888777')
            ->assertSee('MANUAL');
    }
}
