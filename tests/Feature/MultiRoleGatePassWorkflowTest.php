<?php

namespace Tests\Feature;

use App\Models\GatePass;
use App\Models\Karyawan;
use App\Models\Shipment;
use App\Models\SignatureStamp;
use App\Models\StampDocument;
use App\Models\User;
use App\Models\UserSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiRoleGatePassWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superadmin;

    protected User $admin;

    protected User $supervisor;

    protected User $manager;

    protected User $security;

    protected Karyawan $karyawan;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->superadmin = User::create([
            'nama_warehouse' => 'SYSTEM SUPERADMIN',
            'username' => 'sysadmin',
            'email' => 'sysadmin@spvtrack.test',
            'password' => bcrypt('password'),
            'role' => 'superadmin',
            'posisi' => 'System Administrator',
            'departemen' => 'IT & Systems',
            'nomor_karyawan' => 'SPV-SYS-001',
        ]);

        $this->admin = User::create([
            'nama_warehouse' => 'ADMIN WAREHOUSE',
            'username' => 'adminwh',
            'email' => 'admin@spvtrack.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'posisi' => 'Admin Warehouse',
            'departemen' => 'Logistics & Warehouse',
            'nomor_karyawan' => 'SPV-ADM-001',
        ]);

        $this->supervisor = User::create([
            'nama_warehouse' => 'BUDI SUPERVISOR',
            'username' => 'spv',
            'email' => 'spv@spvtrack.test',
            'password' => bcrypt('password'),
            'role' => 'supervisor',
            'posisi' => 'Warehouse Supervisor',
            'departemen' => 'Logistics & Warehouse',
            'nomor_karyawan' => 'SPV-SPV-001',
        ]);

        $this->manager = User::create([
            'nama_warehouse' => 'DADAN MANAGER',
            'username' => 'mgr',
            'email' => 'mgr@spvtrack.test',
            'password' => bcrypt('password'),
            'role' => 'manager',
            'posisi' => 'Logistics & Warehouse Manager',
            'departemen' => 'Logistics & Warehouse',
            'nomor_karyawan' => 'SPV-MGR-001',
        ]);

        $this->security = User::create([
            'nama_warehouse' => 'AGUS SECURITY',
            'username' => 'sec',
            'email' => 'sec@spvtrack.test',
            'password' => bcrypt('password'),
            'role' => 'security',
            'posisi' => 'Security Officer',
            'departemen' => 'Security & GA',
            'nomor_karyawan' => 'SPV-SEC-001',
        ]);

        $this->karyawan = Karyawan::create([
            'nama' => 'Operator Lapangan',
            'nomor_induk' => 'NIK-001',
            'position' => 'operator',
            'status' => 'aktif',
        ]);

        foreach ([$this->supervisor, $this->manager, $this->security] as $u) {
            $this->seedApprovedSignature($u);
        }
    }

    protected function seedApprovedSignature(User $user): void
    {
        $img = imagecreatetruecolor(240, 100);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $trans = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefilledrectangle($img, 0, 0, 240, 100, $trans);
        $ink = imagecolorallocatealpha($img, 15, 23, 42, 0);
        imageline($img, 20, 70, 200, 30, $ink);
        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        $path = "user-signatures/{$user->id}/sig.png";
        Storage::disk('local')->put($path, $png);

        UserSignature::create([
            'user_id' => $user->id,
            'file_path' => $path,
            'file_hash' => hash('sha256', $png),
            'source_type' => UserSignature::SOURCE_DRAWN,
            'status' => UserSignature::STATUS_APPROVED,
            'is_active' => true,
            'uploaded_by' => $user->id,
            'uploaded_at' => now(),
            'approved_by' => $this->superadmin->id,
            'approved_at' => now(),
        ]);
    }

    protected function makeSubmittedShipment(string $pl, string $plate = 'B 9734 UIY', string $driver = 'GUMROWI', string $container = 'OOCU9882894'): Shipment
    {
        return Shipment::create([
            'user_id' => $this->admin->id,
            'karyawan_id' => $this->karyawan->id,
            'packing_list_no' => $pl,
            'shipment_group' => '869026487',
            'shipment_no' => '860110918',
            'nomor_container_atau_plat' => $container,
            'plat_nomor' => $plate,
            'nama_sopir' => $driver,
            'agen_forwarding' => 'PT. EMKL JAYA',
            'tujuan_pengiriman' => 'SOJITZ JAPAN',
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'warehouse_lokasi' => 'atas',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => '2026-12-04',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
    }

    public function test_admin_cannot_group_shipments_with_different_truck_or_driver(): void
    {
        $s1 = $this->makeSubmittedShipment('803283240', 'B 9734 UIY', 'GUMROWI');
        $s2 = $this->makeSubmittedShipment('803283241', 'B 1111 XYZ', 'SOPIR LAIN');

        $this->actingAs($this->admin)
            ->post(route('gate-pass.create-draft'), ['shipment_ids' => [$s1->id, $s2->id]])
            ->assertRedirect(route('gate-pass.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('gate_passes', 0);
    }

    public function test_full_six_role_multi_shipment_gate_pass_workflow_with_three_qr_stamps(): void
    {
        $s1 = $this->makeSubmittedShipment('803283240');
        $s2 = $this->makeSubmittedShipment('803283241');

        // 1. Admin mengelompokkan 2 shipment (truk & driver sama) -> Draft Gate Pass
        $this->actingAs($this->admin)
            ->post(route('gate-pass.create-draft'), ['shipment_ids' => [$s1->id, $s2->id]])
            ->assertRedirect(route('gate-pass.show', $s1->id))
            ->assertSessionHas('success');

        $gatePass = GatePass::firstOrFail();
        $this->assertEquals(GatePass::STATUS_DRAFT, $gatePass->status);
        $this->assertEquals(2, $gatePass->shipments()->count());

        // Manager tidak bisa melompati Supervisor
        $this->actingAs($this->manager)
            ->post(route('gate-pass.sign-stage', [$gatePass->id, SignatureStamp::ROLE_AUTHORIZED_BY]))
            ->assertSessionHas('error');

        // 2. Supervisor menandatangani Requested by & Issued by (QR #1)
        $this->actingAs($this->supervisor)
            ->post(route('gate-pass.sign-stage', [$gatePass->id, SignatureStamp::ROLE_REQUESTED_ISSUED]))
            ->assertSessionHas('success');

        $this->assertEquals(GatePass::STATUS_SUPERVISOR_SIGNED, $gatePass->fresh()->status);

        // 3. Manager menandatangani Authorized by (QR #2)
        $this->actingAs($this->manager)
            ->post(route('gate-pass.sign-stage', [$gatePass->id, SignatureStamp::ROLE_AUTHORIZED_BY]))
            ->assertSessionHas('success');

        $this->assertEquals(GatePass::STATUS_AUTHORIZED, $gatePass->fresh()->status);

        // Preview-only lock: sebelum Security TTD, Admin/Supervisor/Manager TIDAK bisa unduh PDF
        $this->actingAs($this->admin)
            ->get(route('gate-pass.pdf', $s1->id))
            ->assertRedirect(route('gate-pass.show', $s1->id))
            ->assertSessionHas('error');
        $this->actingAs($this->manager)
            ->get(route('shipments.download-pdf', $s1->id))
            ->assertRedirect(route('gate-pass.show', $s1->id))
            ->assertSessionHas('error');

        // Namun semua bisa Preview
        $this->actingAs($this->security)
            ->get(route('gate-pass.preview', $s1->id))
            ->assertStatus(200)
            ->assertSee('BUDI SUPERVISOR')
            ->assertSee('DADAN MANAGER');

        // 4. Security menandatangani Security checked by (QR #3) -> PDF resmi v1 terbit
        $this->actingAs($this->security)
            ->post(route('gate-pass.sign-stage', [$gatePass->id, SignatureStamp::ROLE_SECURITY_CHECKED]))
            ->assertSessionHas('success');

        $gatePass->refresh();
        $this->assertEquals(GatePass::STATUS_SECURITY_CHECKED, $gatePass->status);
        $this->assertEquals('published', $gatePass->pdf_status);
        $this->assertDatabaseCount('signature_stamps', 3);
        $this->assertDatabaseCount('stamp_documents', 1);

        // Setelah Security TTD, Admin/Supervisor/Manager bisa download PDF
        $this->actingAs($this->admin)
            ->get(route('shipments.download-pdf', $s1->id))
            ->assertStatus(200);
        $this->actingAs($this->supervisor)
            ->get(route('gate-pass.pdf', $s1->id))
            ->assertStatus(200);

        // 5. Ketiga QR URL verifikasi masing-masing menampilkan data penandatangan & perannya
        $spvStamp = $gatePass->stampForRole(SignatureStamp::ROLE_REQUESTED_ISSUED);
        $mgrStamp = $gatePass->stampForRole(SignatureStamp::ROLE_AUTHORIZED_BY);
        $secStamp = $gatePass->stampForRole(SignatureStamp::ROLE_SECURITY_CHECKED);

        $this->assertNotNull($spvStamp);
        $this->assertNotNull($mgrStamp);
        $this->assertNotNull($secStamp);
        $this->assertCount(3, array_unique([$spvStamp->token, $mgrStamp->token, $secStamp->token]));

        $this->get(route('verification.show', $spvStamp->token))
            ->assertStatus(200)
            ->assertSee('BUDI SUPERVISOR')
            ->assertSee('Requested &amp; Issued by (Supervisor)', false);

        $this->get(route('verification.show', $mgrStamp->token))
            ->assertStatus(200)
            ->assertSee('DADAN MANAGER')
            ->assertSee('Authorized by (Manager)', false);

        $this->get(route('verification.show', $secStamp->token))
            ->assertStatus(200)
            ->assertSee('AGUS SECURITY')
            ->assertSee('Security checked by (Security)', false);
    }

    public function test_only_superadmin_can_approve_user_signatures(): void
    {
        $pending = UserSignature::create([
            'user_id' => $this->manager->id,
            'file_path' => 'user-signatures/pending.png',
            'file_hash' => hash('sha256', 'dummy'),
            'source_type' => UserSignature::SOURCE_DRAWN,
            'status' => UserSignature::STATUS_PENDING,
            'is_active' => false,
            'uploaded_by' => $this->manager->id,
            'uploaded_at' => now(),
        ]);

        // Manager / Admin tidak boleh menyetujui TTD
        $this->actingAs($this->manager)
            ->post(route('settings.signatures.approve', $pending->id))
            ->assertRedirect(route('dashboard'));
        $this->assertEquals(UserSignature::STATUS_PENDING, $pending->fresh()->status);

        // Superadmin menyetujui TTD & diarahkan langsung ke list approval (bukan Tanda Tangan Saya)
        $this->actingAs($this->superadmin)
            ->get(route('signatures.index'))
            ->assertRedirect(route('settings.signatures.index'));

        $this->actingAs($this->superadmin)
            ->post(route('settings.signatures.approve', $pending->id))
            ->assertRedirect(route('settings.signatures.index'));
        $this->assertEquals(UserSignature::STATUS_APPROVED, $pending->fresh()->status);
        $this->assertTrue($pending->fresh()->is_active);
        $this->assertFalse($this->superadmin->canSignGatePass());
        $this->assertFalse($this->superadmin->canSignRequestedIssued());
        $this->assertFalse($this->superadmin->canSignSecurity());
    }
}
