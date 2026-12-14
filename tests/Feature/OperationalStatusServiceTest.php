<?php

namespace Tests\Feature;

use App\Models\GatePass;
use App\Models\Shipment;
use App\Models\User;
use App\Services\OperationalStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class OperationalStatusServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_all_standard_status_labels_from_service(): void
    {
        $user = User::factory()->create(['role' => 'superadmin']);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertOk();

        foreach (OperationalStatusService::allDefinitions() as $def) {
            $response->assertSee($def['label']);
        }
    }

    public function test_shipment_and_gate_pass_resolve_identical_labels(): void
    {
        $user = User::factory()->create(['role' => 'superadmin']);

        $draftShipment = Shipment::create([
            'user_id' => $user->id,
            'tanggal_staging' => now()->toDateString(),
            'warehouse_lokasi' => 'WH Internal',
            'status' => 'draft',
            'jenis_pengiriman' => 'export',
            'jenis_produk' => 'fiber',
            'waktu' => 'pagi',
            'cuaca' => 'cerah',
        ]);
        $this->assertSame('Draft', $draftShipment->operationalStatusInfo()['label']);

        $submittedShipment = Shipment::create([
            'user_id' => $user->id,
            'tanggal_staging' => now()->toDateString(),
            'warehouse_lokasi' => 'WH Internal',
            'status' => 'submitted',
            'jenis_pengiriman' => 'export',
            'jenis_produk' => 'fiber',
            'waktu' => 'pagi',
            'cuaca' => 'cerah',
            'submitted_at' => now(),
        ]);
        $this->assertSame('Submitted', $submittedShipment->operationalStatusInfo()['label']);

        $gp = GatePass::create([
            'shipment_id' => $submittedShipment->id,
            'serial_prefix' => 'F',
            'serial_number' => 100001,
            'gate_pass_no' => 'F 100001',
            'status' => GatePass::STATUS_DRAFT,
        ]);
        $this->assertSame('Draft GP', $gp->statusInfo()['label']);
        $this->assertSame($gp->statusInfo()['label'], $submittedShipment->fresh()->operationalStatusInfo()['label']);

        OperationalStatusService::transitionGatePass($gp, GatePass::STATUS_SUPERVISOR_SIGNED);
        $this->assertSame('TTD Supervisor', $gp->fresh()->statusInfo()['label']);

        OperationalStatusService::transitionGatePass($gp, GatePass::STATUS_AUTHORIZED);
        $this->assertSame('TTD Manager', $gp->fresh()->statusInfo()['label']);

        OperationalStatusService::transitionGatePass($gp, GatePass::STATUS_SECURITY_CHECKED);
        $this->assertSame('TTD Security', $gp->fresh()->statusInfo()['label']);
    }

    public function test_invalid_gate_pass_transition_throws_exception(): void
    {
        $user = User::factory()->create(['role' => 'superadmin']);
        $shipment = Shipment::create([
            'user_id' => $user->id,
            'tanggal_staging' => now()->toDateString(),
            'warehouse_lokasi' => 'WH Internal',
            'status' => 'submitted',
            'jenis_pengiriman' => 'export',
            'jenis_produk' => 'fiber',
            'waktu' => 'pagi',
            'cuaca' => 'cerah',
            'submitted_at' => now(),
        ]);
        $gp = GatePass::create([
            'shipment_id' => $shipment->id,
            'serial_prefix' => 'F',
            'serial_number' => 100002,
            'gate_pass_no' => 'F 100002',
            'status' => GatePass::STATUS_DRAFT,
        ]);

        $this->expectException(InvalidArgumentException::class);
        OperationalStatusService::transitionGatePass($gp, GatePass::STATUS_SECURITY_CHECKED);
    }

    public function test_admin_can_edit_and_save_draft_gate_pass_before_supervisor_signs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $shipment = Shipment::create([
            'user_id' => $admin->id,
            'tanggal_staging' => now()->toDateString(),
            'warehouse_lokasi' => 'WH Internal',
            'status' => 'submitted',
            'jenis_pengiriman' => 'export',
            'jenis_produk' => 'fiber',
            'waktu' => 'pagi',
            'cuaca' => 'kering',
            'submitted_at' => now(),
        ]);
        $gp = GatePass::create([
            'shipment_id' => $shipment->id,
            'serial_prefix' => 'F',
            'serial_number' => 100003,
            'gate_pass_no' => 'F 100003',
            'status' => GatePass::STATUS_DRAFT,
        ]);

        $this->actingAs($admin)->get(route('gate-pass.show', $shipment))
            ->assertOk()
            ->assertSee('Simpan Perubahan Draft');

        $this->actingAs($admin)->post(route('gate-pass.update-draft', $gp), [
            'checklist_items' => ['spv_material', 'non_returnable_material'],
            'to_recipient' => 'PT TUJUAN REVISI',
            'truck_no' => 'B 1234 XY',
            'driver_name' => 'BUDI',
            'qty' => 84,
            'unit' => 'Bale',
            'description_text' => "- FIBER\nMSKU1234567",
            'purpose' => 'EXP',
            'remarks' => 'Revisi oleh Admin',
        ])->assertRedirect(route('gate-pass.show', $shipment));

        $gp->refresh();
        $this->assertSame(GatePass::STATUS_DRAFT, $gp->status);
        $this->assertSame('PT TUJUAN REVISI', $gp->to_recipient);
        $this->assertSame('B 1234 XY', $gp->truck_no);
        $this->assertSame(84, $gp->qty);
    }
}
