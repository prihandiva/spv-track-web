<?php

namespace Tests\Feature;

use App\Models\GateVehicle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GateMasterAndSidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_sidebar_hides_outbound_menus_and_blocks_shipments_route(): void
    {
        $security = User::factory()->create(['role' => 'security', 'name' => 'WAWAN']);

        $this->actingAs($security)
            ->get(route('gate-entry.index'))
            ->assertOk()
            ->assertSee('Gate Entry')
            ->assertSee('Gate Pass')
            ->assertSee('Tanda Tangan Saya')
            ->assertDontSee('Papan Staging (TV)')
            ->assertDontSee('Field App');

        $this->actingAs($security)
            ->get(route('shipments.index'))
            ->assertRedirect();

        $this->actingAs($security)
            ->get(route('staging-board.index'))
            ->assertRedirect();
    }

    public function test_superadmin_sidebar_shows_split_master_groups_and_can_crud_gate_master(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superadmin)
            ->get(route('settings.gate-masters.index', ['type' => 'vehicles']))
            ->assertOk()
            ->assertSee('Master Umum (Gate)')
            ->assertSee('Master Outbound')
            ->assertSee('Master Inbound')
            ->assertSee('Sistem');

        $this->actingAs($superadmin)
            ->post(route('settings.gate-masters.store', ['type' => 'vehicles']), [
                'plate_number' => 'b9876xyz',
                'default_transporter' => 'pt test logistik',
                'default_goods_type' => 'caustic',
            ])
            ->assertRedirect(route('settings.gate-masters.index', ['type' => 'vehicles']));

        $vehicle = GateVehicle::where('plate_number', 'B 9876 XYZ')->first();
        $this->assertNotNull($vehicle);
        $this->assertSame('PT TEST LOGISTIK', $vehicle->default_transporter);

        $this->actingAs($superadmin)
            ->put(route('settings.gate-masters.update', ['type' => 'vehicles', 'id' => $vehicle->id]), [
                'plate_number' => 'd1234abc',
                'default_transporter' => 'pt baru',
                'default_goods_type' => 'pulp',
            ])
            ->assertRedirect(route('settings.gate-masters.index', ['type' => 'vehicles']));

        $vehicle->refresh();
        $this->assertSame('D 1234 ABC', $vehicle->plate_number);
        $this->assertSame('PT BARU', $vehicle->default_transporter);

        $this->actingAs($superadmin)
            ->delete(route('settings.gate-masters.destroy', ['type' => 'vehicles', 'id' => $vehicle->id]))
            ->assertRedirect(route('settings.gate-masters.index', ['type' => 'vehicles']));

        $this->assertDatabaseMissing('gate_vehicles', ['id' => $vehicle->id]);

        $this->actingAs($superadmin)
            ->get(route('settings.inbound-masters.index'))
            ->assertOk()
            ->assertSee('Rencana Master Inbound (Fase 3)');
    }

    public function test_non_superadmin_cannot_access_gate_masters(): void
    {
        $security = User::factory()->create(['role' => 'security']);

        $this->actingAs($security)
            ->get(route('settings.gate-masters.index'))
            ->assertRedirect();
    }
}
