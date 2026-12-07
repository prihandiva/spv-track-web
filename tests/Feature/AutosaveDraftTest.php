<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutosaveDraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_autosave_draft_creates_and_updates_partial_shipment_in_database(): void
    {
        $operator = User::create([
            'nama_warehouse' => 'Operator Test',
            'username' => 'op.auto',
            'email' => 'op.auto@spvtrack.test',
            'password' => bcrypt('password'),
            'role' => 'operator',
        ]);

        // 1. Jika belum ada field bermakna yang diisi, jangan buat baris kosong
        $this->actingAs($operator)
            ->postJson(route('field-app.autosave'), [
                'jenis_produk' => 'fiber',
                'jenis_pengiriman' => 'export',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => false, 'skipped' => true]);

        $this->assertDatabaseCount('shipments', 0);

        // 2. Baru mengisi sebagian (mis. No. Packing List saja, tanpa karyawan/field bawah) -> buat Draft di DB
        $res1 = $this->actingAs($operator)
            ->postJson(route('field-app.autosave'), [
                'jenis_produk' => 'fiber',
                'jenis_pengiriman' => 'export',
                'packing_list_no' => '803283240',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $shipmentId = $res1->json('shipment_id');
        $this->assertNotNull($shipmentId);
        $this->assertDatabaseHas('shipments', [
            'id' => $shipmentId,
            'status' => 'draft',
            'packing_list_no' => '803283240',
            'karyawan_id' => null,
        ]);

        // 3. Ketikan lanjutan dengan draft_shipment_id -> memperbarui draft yang sama (tidak duplikat)
        $karyawan = Karyawan::create([
            'nama' => 'Petugas A',
            'nomor_induk' => 'NIK-A',
            'position' => 'operator',
            'status' => 'aktif',
        ]);

        $this->actingAs($operator)
            ->postJson(route('field-app.autosave'), [
                'draft_shipment_id' => $shipmentId,
                'jenis_produk' => 'fiber',
                'jenis_pengiriman' => 'export',
                'packing_list_no' => '803283240',
                'plat_nomor' => 'B9588UIY',
                'nama_sopir' => 'ahmad',
                'karyawan_ids' => [$karyawan->id],
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'shipment_id' => $shipmentId]);

        $this->assertDatabaseCount('shipments', 1);
        $this->assertDatabaseHas('shipments', [
            'id' => $shipmentId,
            'plat_nomor' => 'B 9588 UIY',
            'nama_sopir' => 'AHMAD',
            'karyawan_id' => $karyawan->id,
        ]);

        // 4. Shipment berstatus submitted tidak bisa ditimpa oleh autosave
        Shipment::where('id', $shipmentId)->update(['status' => 'submitted']);
        $this->actingAs($operator)
            ->postJson(route('field-app.autosave'), [
                'draft_shipment_id' => $shipmentId,
                'packing_list_no' => '999999999',
            ])
            ->assertStatus(403);
    }
}
