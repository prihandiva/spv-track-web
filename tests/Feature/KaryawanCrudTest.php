<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KaryawanCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $this->actingAs($superadmin);
    }

    public function test_it_can_render_karyawan_index_page(): void
    {
        Karyawan::factory()->create([
            'nama' => 'Budi Santoso',
            'nomor_induk' => 'KRY001',
            'status' => 'aktif',
        ]);

        $response = $this->get(route('karyawan.index'));

        $response->assertStatus(200);
        $response->assertSee('Daftar Petugas Lapangan');
        $response->assertSee('Budi Santoso');
        $response->assertSee('KRY001');
    }

    public function test_it_can_filter_karyawan_by_search_query(): void
    {
        Karyawan::factory()->create([
            'nama' => 'Hendra Wijaya',
            'nomor_induk' => 'KRY777',
        ]);
        Karyawan::factory()->create([
            'nama' => 'Agus Supriyadi',
            'nomor_induk' => 'KRY888',
        ]);

        $response = $this->get(route('karyawan.index', ['search' => 'Hendra']));

        $response->assertStatus(200);
        $response->assertSee('HENDRA WIJAYA');
        $response->assertDontSee('AGUS SUPRIYADI');
    }

    public function test_it_can_filter_karyawan_by_status(): void
    {
        Karyawan::factory()->create([
            'nama' => 'Budi Sedang Bertugas',
            'nomor_induk' => 'KRY-ACT',
            'status' => 'aktif',
        ]);
        Karyawan::factory()->create([
            'nama' => 'Siti Sedang Cuti',
            'nomor_induk' => 'KRY-NON',
            'status' => 'nonaktif',
        ]);

        $response = $this->get(route('karyawan.index', ['status' => 'aktif']));
        $response->assertStatus(200);
        $response->assertSee('BUDI SEDANG BERTUGAS');
        $response->assertDontSee('SITI SEDANG CUTI');

        $responseNon = $this->get(route('karyawan.index', ['status' => 'nonaktif']));
        $responseNon->assertStatus(200);
        $responseNon->assertSee('SITI SEDANG CUTI');
        $responseNon->assertDontSee('BUDI SEDANG BERTUGAS');
    }

    public function test_it_can_render_create_page(): void
    {
        $response = $this->get(route('karyawan.create'));

        $response->assertStatus(200);
        $response->assertSee('Tambah Petugas Lapangan Baru');
    }

    public function test_it_can_store_a_new_karyawan(): void
    {
        $payload = [
            'nama' => 'Dedi Setiawan',
            'nomor_induk' => 'KRY010',
            'status' => 'aktif',
        ];

        $response = $this->post(route('karyawan.store'), $payload);

        $response->assertRedirect(route('karyawan.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('karyawans', [
            'nama' => 'DEDI SETIAWAN',
            'nomor_induk' => 'KRY010',
            'status' => 'aktif',
        ]);
    }

    public function test_it_validates_required_fields_when_storing(): void
    {
        $response = $this->post(route('karyawan.store'), [
            'nama' => '',
            'nomor_induk' => '',
            'status' => '',
        ]);

        $response->assertSessionHasErrors(['nama', 'nomor_induk', 'status']);
    }

    public function test_it_validates_unique_nomor_induk(): void
    {
        Karyawan::factory()->create([
            'nomor_induk' => 'KRY001',
        ]);

        $response = $this->post(route('karyawan.store'), [
            'nama' => 'Petugas Baru',
            'nomor_induk' => 'KRY001',
            'status' => 'aktif',
        ]);

        $response->assertSessionHasErrors(['nomor_induk']);
    }

    public function test_it_can_render_show_page_with_shipments(): void
    {
        $karyawan = Karyawan::factory()->create([
            'nama' => 'Rahmat Hidayat',
            'nomor_induk' => 'KRY015',
        ]);

        $user = User::factory()->create();

        Shipment::create([
            'user_id' => $user->id,
            'karyawan_id' => $karyawan->id,
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'nomor_container_atau_plat' => 'CONT-9999',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => now()->toDateString(),
            'warehouse_lokasi' => 'atas',
            'status' => 'submitted',
        ]);

        $response = $this->get(route('karyawan.show', $karyawan->id));

        $response->assertStatus(200);
        $response->assertSee('RAHMAT HIDAYAT');
        $response->assertSee('KRY015');
        $response->assertSee('CONT-9999');
    }

    public function test_it_can_render_edit_page(): void
    {
        $karyawan = Karyawan::factory()->create([
            'nama' => 'Agus Priyono',
        ]);

        $response = $this->get(route('karyawan.edit', $karyawan->id));

        $response->assertStatus(200);
        $response->assertSee('AGUS PRIYONO');
    }

    public function test_it_can_update_an_existing_karyawan(): void
    {
        $karyawan = Karyawan::factory()->create([
            'nama' => 'Nama Lama',
            'nomor_induk' => 'KRY-OLD',
            'status' => 'aktif',
        ]);

        $response = $this->put(route('karyawan.update', $karyawan->id), [
            'nama' => 'Nama Baru',
            'nomor_induk' => 'KRY-NEW',
            'status' => 'nonaktif',
        ]);

        $response->assertRedirect(route('karyawan.index'));
        $response->assertSessionHas('success');

        $karyawan->refresh();
        $this->assertSame('NAMA BARU', $karyawan->nama);
        $this->assertSame('KRY-NEW', $karyawan->nomor_induk);
        $this->assertSame('nonaktif', $karyawan->status);
    }

    public function test_it_can_toggle_karyawan_status(): void
    {
        $karyawan = Karyawan::factory()->create([
            'status' => 'aktif',
        ]);

        $response = $this->patch(route('karyawan.toggle-status', $karyawan->id));

        $response->assertSessionHas('success');
        $this->assertSame('nonaktif', $karyawan->fresh()->status);

        $this->patch(route('karyawan.toggle-status', $karyawan->id));
        $this->assertSame('aktif', $karyawan->fresh()->status);
    }

    public function test_it_can_delete_karyawan_without_shipments(): void
    {
        $karyawan = Karyawan::factory()->create([
            'nama' => 'Petugas Siap Hapus',
        ]);

        $response = $this->delete(route('karyawan.destroy', $karyawan->id));

        $response->assertRedirect(route('karyawan.index'));
        $response->assertSessionHas('success');
        $this->assertSoftDeleted('karyawans', ['id' => $karyawan->id]);
    }

    public function test_it_soft_deletes_karyawan_with_shipments_while_preserving_history(): void
    {
        $karyawan = Karyawan::factory()->create(['nama' => 'Petugas Arsip']);
        $user = User::factory()->create();

        $shipment = Shipment::create([
            'user_id' => $user->id,
            'karyawan_id' => $karyawan->id,
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'nomor_container_atau_plat' => 'CONT-KEEP',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => now()->toDateString(),
            'warehouse_lokasi' => 'atas',
            'status' => 'submitted',
        ]);

        $response = $this->delete(route('karyawan.destroy', $karyawan->id));

        $response->assertRedirect(route('karyawan.index'));
        $response->assertSessionHas('success');
        $this->assertSoftDeleted('karyawans', ['id' => $karyawan->id]);
        $this->assertEquals('PETUGAS ARSIP', $shipment->fresh()->karyawan?->nama);
    }

    public function test_it_can_store_karyawan_with_position(): void
    {
        $payload = [
            'nama' => 'Siti Nurhaliza',
            'nomor_induk' => 'CHK001',
            'position' => 'checker',
            'status' => 'aktif',
        ];

        $response = $this->post(route('karyawan.store'), $payload);

        $response->assertRedirect(route('karyawan.index'));
        $this->assertDatabaseHas('karyawans', [
            'nama' => 'SITI NURHALIZA',
            'nomor_induk' => 'CHK001',
            'position' => 'checker',
        ]);
    }

    public function test_it_displays_position_on_karyawan_index_and_show(): void
    {
        $karyawan = Karyawan::factory()->create([
            'nama' => 'Agus Helper',
            'nomor_induk' => 'HLP002',
            'position' => 'helper',
        ]);

        $indexResponse = $this->get(route('karyawan.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Helper');

        $showResponse = $this->get(route('karyawan.show', $karyawan->id));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Helper');
    }

    public function test_non_superadmin_cannot_access_karyawan_routes(): void
    {
        $karyawan = Karyawan::factory()->create();

        foreach (['admin', 'operator'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user);

            $this->get(route('karyawan.index'))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('error');

            $this->get(route('karyawan.create'))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('error');

            $this->post(route('karyawan.store'), [
                'nama' => 'Test Blocked',
                'nomor_induk' => 'BLK001',
                'status' => 'aktif',
            ])->assertRedirect(route('dashboard'))->assertSessionHas('error');

            $this->get(route('karyawan.show', $karyawan->id))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('error');

            $this->get(route('karyawan.edit', $karyawan->id))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('error');

            $this->put(route('karyawan.update', $karyawan->id), [
                'nama' => 'Updated Blocked',
                'nomor_induk' => 'BLK002',
                'status' => 'aktif',
            ])->assertRedirect(route('dashboard'))->assertSessionHas('error');

            $this->patch(route('karyawan.toggle-status', $karyawan->id))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('error');

            $this->delete(route('karyawan.destroy', $karyawan->id))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('error');
        }
    }
}
