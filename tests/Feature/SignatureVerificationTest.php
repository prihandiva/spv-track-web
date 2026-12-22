<?php

namespace Tests\Feature;

use App\Models\GatePass;
use App\Models\Karyawan;
use App\Models\Shipment;
use App\Models\SignatureStamp;
use App\Models\StampDocument;
use App\Models\User;
use App\Models\UserSignature;
use App\Services\SignatureHashService;
use App\Services\StampPdfService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class SignatureVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $signer;

    protected User $admin;

    protected Karyawan $karyawan;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->signer = User::create([
            'nama_warehouse' => 'DADAN NURHIDAYAT',
            'username' => 'dadan',
            'email' => 'dadan@spvtrack.test',
            'password' => bcrypt('password'),
            'role' => 'manager',
            'posisi' => 'Logistics & Warehouse Manager',
            'departemen' => 'Logistics & Warehouse',
            'nomor_karyawan' => 'SPV-MGR-001',
        ]);

        $this->admin = User::create([
            'nama_warehouse' => 'HENDRI PURNOMO',
            'username' => 'hendri',
            'email' => 'hendri@spvtrack.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'posisi' => 'Admin Warehouse',
            'departemen' => 'Logistics & Warehouse',
            'nomor_karyawan' => 'SPV-ADM-001',
        ]);

        $this->karyawan = Karyawan::create([
            'nama' => 'Operator Lapangan',
            'nomor_induk' => 'NIK-001',
            'position' => 'operator',
            'status' => 'aktif',
        ]);
    }

    protected function seedApprovedSignature(User $user, int $r = 15, int $g = 23, int $b = 42): UserSignature
    {
        $img = imagecreatetruecolor(300, 120);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $trans = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefilledrectangle($img, 0, 0, 300, 120, $trans);
        $ink = imagecolorallocatealpha($img, $r, $g, $b, 0);
        imagesetthickness($img, 4);
        imageline($img, 30, 90, 140, 30, $ink);
        imageline($img, 140, 30, 260, 85, $ink);

        ob_start();
        imagepng($img, null, 6);
        $png = ob_get_clean();
        imagedestroy($img);

        $path = "user-signatures/{$user->id}/".uniqid('sig_', true).'.png';
        Storage::disk('local')->put($path, $png);

        UserSignature::where('user_id', $user->id)->where('is_active', true)->update(['is_active' => false]);

        return UserSignature::create([
            'user_id' => $user->id,
            'file_path' => $path,
            'file_hash' => hash('sha256', $png),
            'source_type' => UserSignature::SOURCE_DRAWN,
            'status' => UserSignature::STATUS_APPROVED,
            'is_active' => true,
            'uploaded_by' => $user->id,
            'uploaded_at' => now('UTC'),
            'approved_by' => $user->id,
            'approved_at' => now('UTC'),
        ]);
    }

    protected function createSubmittedShipment(string $pl = '803283240'): Shipment
    {
        return Shipment::create([
            'user_id' => $this->signer->id,
            'karyawan_id' => $this->karyawan->id,
            'packing_list_no' => $pl,
            'shipment_group' => '869026487',
            'shipment_no' => '860110918',
            'nomor_container_atau_plat' => 'OOCU9882894',
            'plat_nomor' => 'B 9734 UIY',
            'nama_sopir' => 'GUMROWI',
            'nomor_seal' => 'S006101',
            'tujuan_pengiriman' => 'SOJITZ JAPAN',
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'warehouse_lokasi' => 'atas',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => '2026-12-02',
            'status' => 'submitted',
            'submitted_at' => now('UTC'),
        ]);
    }

    protected function approvePayload(): array
    {
        return [
            'checklist_items' => GatePass::DEFAULT_CHECKLIST,
            'to_recipient' => 'SOJITZ JAPAN',
            'truck_no' => 'B 9734 UIY',
            'driver_name' => 'GUMROWI',
            'qty' => 84,
            'unit' => 'Bale',
            'description_text' => "- FIBER\n1.7 / 40\nOOCU9882894   SJ803283240\nS006101",
            'purpose' => 'EXP',
        ];
    }

    public function test_approve_requires_active_approved_signature(): void
    {
        $shipment = $this->createSubmittedShipment();

        $this->actingAs($this->signer)
            ->post(route('gate-pass.approve', $shipment->id), $this->approvePayload())
            ->assertRedirect(route('gate-pass.show', $shipment->id))
            ->assertSessionHas('error', 'Anda belum memiliki TTD aktif, silakan atur di menu Tanda Tangan Saya.');

        $this->assertDatabaseCount('signature_stamps', 0);
    }

    public function test_approve_creates_snapshot_copied_ttd_hashes_pdf_v1_and_rejects_double_approve(): void
    {
        $this->seedApprovedSignature($this->signer);
        $shipment = $this->createSubmittedShipment();

        $this->actingAs($this->signer)
            ->post(route('gate-pass.approve', $shipment->id), $this->approvePayload())
            ->assertRedirect(route('gate-pass.show', $shipment->id))
            ->assertSessionHas('success');

        $stamp = SignatureStamp::firstOrFail();
        $this->assertGreaterThanOrEqual(16, strlen($stamp->token));
        $this->assertEquals('DADAN NURHIDAYAT', $stamp->signer_name);
        $this->assertEquals('Logistics & Warehouse Manager', $stamp->signer_position);
        $this->assertEquals('SPV-MGR-001', $stamp->signer_nik);
        $this->assertEquals("stamps/{$stamp->token}.png", $stamp->ttd_path);

        Storage::disk('local')->assertExists($stamp->ttd_path);
        $copiedBytes = Storage::disk('local')->get($stamp->ttd_path);
        $this->assertEquals(hash('sha256', $copiedBytes), $stamp->ttd_hash);
        $this->assertTrue(app(SignatureHashService::class)->verifyRecordHash($stamp));

        // PDF version 1 tersimpan dengan hash yang benar
        $doc = StampDocument::where('stamp_id', $stamp->id)->where('version', 1)->firstOrFail();
        Storage::disk('local')->assertExists($doc->file_path);
        $pdfBytes = Storage::disk('local')->get($doc->file_path);
        $this->assertStringStartsWith('%PDF', $pdfBytes);
        $this->assertEquals(hash('sha256', $pdfBytes), $doc->document_hash);

        // Double approve ditolak
        $this->actingAs($this->signer)
            ->post(route('gate-pass.approve', $shipment->id), $this->approvePayload())
            ->assertRedirect(route('gate-pass.show', $shipment->id))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('signature_stamps', 1);
    }

    public function test_downloading_pdf_twice_serves_exact_same_stored_file_without_re_render(): void
    {
        $this->seedApprovedSignature($this->signer);
        $shipment = $this->createSubmittedShipment();

        $this->actingAs($this->signer)
            ->post(route('gate-pass.approve', $shipment->id), $this->approvePayload());

        $stamp = SignatureStamp::firstOrFail();
        $docV1 = StampDocument::where('stamp_id', $stamp->id)->where('version', 1)->firstOrFail();

        $superadmin = User::create([
            'nama_warehouse' => 'SUPERADMIN',
            'username' => 'sysadmin',
            'email' => 'sysadmin@spvtrack.test',
            'password' => bcrypt('password'),
            'role' => 'superadmin',
        ]);

        $res1 = $this->actingAs($superadmin)->get(route('shipments.download-pdf', $shipment->id));
        $res1->assertStatus(200);
        $hash1 = hash_file('sha256', $res1->getFile()->getPathname());

        $res2 = $this->actingAs($superadmin)->get(route('shipments.download-pdf', $shipment->id));
        $res2->assertStatus(200);
        $hash2 = hash_file('sha256', $res2->getFile()->getPathname());

        $this->assertEquals($docV1->document_hash, $hash1);
        $this->assertEquals($hash1, $hash2);
        $this->assertEquals(1, StampDocument::where('stamp_id', $stamp->id)->count());
    }

    public function test_reprint_creates_v2_without_deleting_v1_and_pdf_check_matches_both_or_rejects_modified(): void
    {
        $this->seedApprovedSignature($this->signer);
        $shipment = $this->createSubmittedShipment();

        $this->actingAs($this->signer)
            ->post(route('gate-pass.approve', $shipment->id), $this->approvePayload());

        $stamp = SignatureStamp::firstOrFail();
        $v1 = StampDocument::where('stamp_id', $stamp->id)->where('version', 1)->firstOrFail();

        // Cetak ulang -> buat versi 2 tanpa hapus versi 1
        $this->actingAs($this->admin)
            ->post(route('gate-pass.retry-pdf', $shipment->id))
            ->assertRedirect(route('gate-pass.show', $shipment->id));

        $v2 = StampDocument::where('stamp_id', $stamp->id)->where('version', 2)->firstOrFail();
        $this->assertDatabaseHas('stamp_documents', ['id' => $v1->id, 'version' => 1]);
        $this->assertDatabaseHas('stamp_documents', ['id' => $v2->id, 'version' => 2]);

        $v1Bytes = Storage::disk('local')->get($v1->file_path);
        $v2Bytes = Storage::disk('local')->get($v2->file_path);

        // Upload v1 -> Cocok (versi 1)
        $fileV1 = UploadedFile::fake()->createWithContent('v1.pdf', $v1Bytes);
        $this->postJson(route('verification.check-pdf', $stamp->token), ['pdf_file' => $fileV1])
            ->assertStatus(200)
            ->assertJson(['matched' => true, 'version' => 1, 'message' => 'Cocok (versi 1)']);

        // Upload v2 -> Cocok (versi 2)
        $fileV2 = UploadedFile::fake()->createWithContent('v2.pdf', $v2Bytes);
        $this->postJson(route('verification.check-pdf', $stamp->token), ['pdf_file' => $fileV2])
            ->assertStatus(200)
            ->assertJson(['matched' => true, 'version' => 2, 'message' => 'Cocok (versi 2)']);

        // Modifikasi 1 byte -> Tidak cocok
        $tamperedBytes = $v2Bytes.' ';
        $fileTampered = UploadedFile::fake()->createWithContent('tampered.pdf', $tamperedBytes);
        $this->postJson(route('verification.check-pdf', $stamp->token), ['pdf_file' => $fileTampered])
            ->assertStatus(200)
            ->assertJson(['matched' => false, 'message' => 'Tidak cocok']);
    }

    public function test_updating_user_profile_or_signature_after_approve_does_not_alter_verification_page(): void
    {
        $this->seedApprovedSignature($this->signer);
        $shipment = $this->createSubmittedShipment();

        $this->actingAs($this->signer)
            ->post(route('gate-pass.approve', $shipment->id), $this->approvePayload());

        $stamp = SignatureStamp::firstOrFail();

        // Ubah nama, jabatan, dan ganti TTD aktif user
        $this->signer->update([
            'nama_warehouse' => 'NAMA BARU BERUBAH',
            'posisi' => 'Direktur Baru',
        ]);
        $this->seedApprovedSignature($this->signer, 200, 10, 10);

        $response = $this->get(route('verification.show', $stamp->token));
        $response->assertStatus(200);
        $response->assertSee('DADAN NURHIDAYAT');
        $response->assertSee('Logistics &amp; Warehouse Manager', false);
        $response->assertDontSee('NAMA BARU BERUBAH');
        $response->assertDontSee('Direktur Baru');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'no-referrer');
        $response->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_append_only_triggers_reject_update_and_delete_on_stamps_and_documents(): void
    {
        $this->seedApprovedSignature($this->signer);
        $shipment = $this->createSubmittedShipment();

        $this->actingAs($this->signer)
            ->post(route('gate-pass.approve', $shipment->id), $this->approvePayload());

        $stamp = SignatureStamp::firstOrFail();
        $doc = StampDocument::firstOrFail();

        try {
            DB::table('signature_stamps')->where('id', $stamp->id)->update(['signer_name' => 'HACKED']);
            $this->fail('UPDATE pada signature_stamps seharusnya ditolak trigger.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('append-only', strtolower($e->getMessage()));
        }

        try {
            DB::table('signature_stamps')->where('id', $stamp->id)->delete();
            $this->fail('DELETE pada signature_stamps seharusnya ditolak trigger.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('append-only', strtolower($e->getMessage()));
        }

        try {
            DB::table('stamp_documents')->where('id', $doc->id)->update(['version' => 99]);
            $this->fail('UPDATE pada stamp_documents seharusnya ditolak trigger.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('append-only', strtolower($e->getMessage()));
        }

        try {
            DB::table('stamp_documents')->where('id', $doc->id)->delete();
            $this->fail('DELETE pada stamp_documents seharusnya ditolak trigger.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('append-only', strtolower($e->getMessage()));
        }
    }

    public function test_invalid_token_returns_404_and_rate_limit_works(): void
    {
        $this->get(route('verification.show', 'TOKEN_TIDAK_ADA_123456'))
            ->assertStatus(404)
            ->assertSee('Dokumen tidak ditemukan');

        for ($i = 0; $i < 29; $i++) {
            $this->get(route('verification.show', 'TOKEN_TIDAK_ADA_123456'))->assertStatus(404);
        }

        // Request ke-31 (total > 30 dalam 1 menit) terkena rate limit 429
        $this->get(route('verification.show', 'TOKEN_TIDAK_ADA_123456'))->assertStatus(429);
    }

    public function test_revocation_shows_dicabut_while_preserving_original_snapshot_data(): void
    {
        $this->seedApprovedSignature($this->signer);
        $shipment = $this->createSubmittedShipment();

        $this->actingAs($this->signer)
            ->post(route('gate-pass.approve', $shipment->id), $this->approvePayload());

        $stamp = SignatureStamp::firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('gate-pass.revoke', $shipment->id), [
                'reason' => 'Kesalahan nomor kontainer pada surat jalan fisik',
            ])
            ->assertRedirect(route('gate-pass.show', $shipment->id));

        $res = $this->get(route('verification.show', $stamp->token));
        $res->assertStatus(200);
        $res->assertSee('DICABUT');
        $res->assertSee('Kesalahan nomor kontainer pada surat jalan fisik');
        $res->assertSee('DADAN NURHIDAYAT');
        $res->assertSee($stamp->document_number);
    }

    public function test_tampering_ttd_file_causes_integrity_failure(): void
    {
        $this->seedApprovedSignature($this->signer);
        $shipment = $this->createSubmittedShipment();

        $this->actingAs($this->signer)
            ->post(route('gate-pass.approve', $shipment->id), $this->approvePayload());

        $stamp = SignatureStamp::firstOrFail();

        // Ubah 1 byte pada file TTD salinan
        $origBytes = Storage::disk('local')->get($stamp->ttd_path);
        Storage::disk('local')->put($stamp->ttd_path, $origBytes.'X');

        $res = $this->get(route('verification.show', $stamp->token));
        $res->assertStatus(200);
        $res->assertSee('INTEGRITAS DATA TIDAK VALID');
    }

    public function test_pdf_failure_does_not_rollback_approve_and_retry_succeeds(): void
    {
        $this->seedApprovedSignature($this->signer);
        $shipment = $this->createSubmittedShipment();

        $mockPdf = Mockery::mock(StampPdfService::class)->makePartial();
        $mockPdf->shouldReceive('publishVersion')->once()->andThrow(new RuntimeException('Simulasi DomPDF gagal'));
        $this->app->instance(StampPdfService::class, $mockPdf);

        $this->actingAs($this->signer)
            ->post(route('gate-pass.approve', $shipment->id), $this->approvePayload())
            ->assertRedirect(route('gate-pass.show', $shipment->id))
            ->assertSessionHas('warning');

        $gatePass = GatePass::where('shipment_id', $shipment->id)->firstOrFail();
        $this->assertEquals('authorized', $gatePass->status);
        $this->assertEquals('failed', $gatePass->pdf_status);
        $this->assertDatabaseCount('signature_stamps', 1);
        $this->assertDatabaseCount('stamp_documents', 0);

        // Kembalikan service asli lalu retry
        $this->app->forgetInstance(StampPdfService::class);

        $this->actingAs($this->admin)
            ->post(route('gate-pass.retry-pdf', $shipment->id))
            ->assertRedirect(route('gate-pass.show', $shipment->id))
            ->assertSessionHas('success');

        $this->assertEquals('published', $gatePass->fresh()->pdf_status);
        $this->assertDatabaseCount('stamp_documents', 1);
    }

    public function test_reset_local_command_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('stamp:reset-local --force')
            ->assertExitCode(1);
    }

    public function test_superadmin_signature_approval_page_displays_pending_queue_and_full_history(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin', 'nama_warehouse' => 'SUPERADMIN TEST']);

        $pendingUser = User::factory()->create(['role' => 'supervisor', 'nama_warehouse' => 'SPV PENDING']);
        $approvedUser = User::factory()->create(['role' => 'manager', 'nama_warehouse' => 'MGR APPROVED']);
        $rejectedUser = User::factory()->create(['role' => 'security', 'nama_warehouse' => 'SEC REJECTED']);

        UserSignature::create([
            'user_id' => $pendingUser->id,
            'file_path' => 'user-signatures/pending.png',
            'file_hash' => hash('sha256', 'pending'),
            'source_type' => UserSignature::SOURCE_DRAWN,
            'status' => UserSignature::STATUS_PENDING,
            'is_active' => false,
            'uploaded_by' => $pendingUser->id,
            'uploaded_at' => now(),
        ]);

        UserSignature::create([
            'user_id' => $approvedUser->id,
            'file_path' => 'user-signatures/approved.png',
            'file_hash' => hash('sha256', 'approved'),
            'source_type' => UserSignature::SOURCE_UPLOADED,
            'status' => UserSignature::STATUS_APPROVED,
            'is_active' => true,
            'uploaded_by' => $approvedUser->id,
            'uploaded_at' => now()->subHours(2),
            'approved_by' => $superadmin->id,
            'approved_at' => now()->subHour(),
        ]);

        UserSignature::create([
            'user_id' => $rejectedUser->id,
            'file_path' => 'user-signatures/rejected.png',
            'file_hash' => hash('sha256', 'rejected'),
            'source_type' => UserSignature::SOURCE_DRAWN,
            'status' => UserSignature::STATUS_REJECTED,
            'is_active' => false,
            'uploaded_by' => $rejectedUser->id,
            'uploaded_at' => now()->subHours(3),
            'approved_by' => $superadmin->id,
            'approved_at' => now()->subMinutes(30),
            'rejected_reason' => 'Gambar buram dan terpotong',
        ]);

        $response = $this->actingAs($superadmin)->get(route('settings.signatures.index'));

        $response->assertStatus(200);
        $response->assertSee('Antrean Menunggu Persetujuan (1)');
        $response->assertSee('Riwayat Persetujuan &amp; Penolakan TTD (2)', false);
        $response->assertSee('SPV PENDING');
        $response->assertSee('MGR APPROVED');
        $response->assertSee('SEC REJECTED');
        $response->assertSee('Disetujui &bull; Aktif', false);
        $response->assertSee('Ditolak');
        $response->assertSee('Gambar buram dan terpotong');
    }
}
