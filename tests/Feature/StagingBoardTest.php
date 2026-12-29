<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StagingBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_staging_board_renders_and_returns_live_json_data(): void
    {
        $user = User::create([
            'name' => 'Admin TV',
            'username' => 'admintv',
            'email' => 'admintv@spvtrack.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $karyawan = Karyawan::create([
            'nama' => 'Operator A',
            'nomor_induk' => 'NIK-TV',
            'position' => 'operator',
            'status' => 'aktif',
        ]);

        Shipment::create([
            'user_id' => $user->id,
            'karyawan_id' => $karyawan->id,
            'packing_list_no' => '803289999',
            'nomor_container_atau_plat' => 'OOCU1234567',
            'plat_nomor' => 'B 9588 UIY',
            'nama_sopir' => 'AHMAD',
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'warehouse_lokasi' => 'atas',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => now('Asia/Jakarta')->toDateString(),
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('staging-board.index'))
            ->assertStatus(200)
            ->assertSee('PAPAN INFORMASI STAGING')
            ->assertSee('Full Screen')
            ->assertSee('B 9588 UIY');

        $this->actingAs($user)
            ->getJson(route('staging-board.data', ['scope' => 'today']))
            ->assertStatus(200)
            ->assertJsonFragment([
                'shipment_no' => '803289999',
                'plate_no' => 'B 9588 UIY',
                'driver_name' => 'AHMAD',
                'status_label' => 'SUBMITTED',
            ]);

        $this->actingAs($user)
            ->getJson(route('staging-board.data', ['scope' => 'today', 'area' => 'inbound']))
            ->assertStatus(200)
            ->assertJsonFragment(['area' => 'inbound']);

        $this->actingAs($user)
            ->getJson(route('staging-board.data', ['scope' => 'today', 'area' => 'gate']))
            ->assertStatus(200)
            ->assertJsonFragment(['area' => 'gate']);
    }
}
