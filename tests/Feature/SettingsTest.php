<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SopPhotoPoint;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Roles are already seeded in migration, ensure we have references
        Role::firstOrCreate(
            ['name' => 'superadmin'],
            [
                'display_name' => 'Super Administrator',
                'description' => 'Akses penuh',
                'permissions' => ['users.view', 'roles.view', 'settings.view', 'sop.view'],
                'is_system' => true,
            ]
        );

        Role::firstOrCreate(
            ['name' => 'admin'],
            [
                'display_name' => 'Admin Warehouse',
                'description' => 'Akses operasional',
                'permissions' => ['shipment.view', 'report.view'],
                'is_system' => true,
            ]
        );

        Role::firstOrCreate(
            ['name' => 'operator'],
            [
                'display_name' => 'Operator Lapangan',
                'description' => 'Akses lapangan',
                'permissions' => ['field_app.access', 'sop.view'],
                'is_system' => true,
            ]
        );

        $superadmin = User::create([
            'name' => 'Warehouse A',
            'email' => 'admin@spvtrack.com',
            'password' => bcrypt('password'),
            'role' => 'superadmin',
        ]);
        $this->actingAs($superadmin);

        SopPhotoPoint::create([
            'urutan' => 1,
            'nama_titik' => 'Plat Nomor',
            'deskripsi' => 'Foto plat nomor truck/container',
            'tipe_item' => 'foto',
            'wajib' => true,
            'jenis_pengiriman' => 'both',
        ]);

        SopPhotoPoint::create([
            'urutan' => 2,
            'nama_titik' => 'Foto di Loading Area',
            'deskripsi' => 'Photo staging area',
            'tipe_item' => 'foto',
            'wajib' => false,
            'jenis_pengiriman' => 'both',
        ]);
    }

    public function test_settings_hub_page_is_accessible(): void
    {
        $response = $this->get(route('settings.index'));

        $response->assertStatus(200);
        $response->assertSee('Pusat Pengaturan &amp; Master Data', false);
        $response->assertSee('Manajemen Pengguna');
        $response->assertSee('Master Titik SOP');
    }

    public function test_users_page_lists_users(): void
    {
        $response = $this->get(route('settings.users.index'));

        $response->assertStatus(200);
        $response->assertSee('Warehouse A');
        $response->assertSee('admin@spvtrack.com');
        $response->assertSee('name="username"', false);
        $response->assertSee('ph-eye', false);
    }

    public function test_can_create_new_user(): void
    {
        $response = $this->post(route('settings.users.store'), [
            'name' => 'Operator Staging B',
            'username' => 'operator.b',
            'email' => 'operator.b@spvtrack.com',
            'password' => 'secret123',
            'role' => 'operator',
            'logistics_scope' => 'outbound',
        ]);

        $response->assertRedirect(route('settings.users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'username' => 'operator.b',
            'email' => 'operator.b@spvtrack.com',
            'name' => 'Operator Staging B',
            'role' => 'operator',
        ]);
    }

    public function test_can_update_user(): void
    {
        $user = User::create([
            'name' => 'Staff Lama',
            'email' => 'staff@spvtrack.com',
            'password' => bcrypt('password'),
            'role' => 'operator',
        ]);

        $response = $this->put(route('settings.users.update', $user), [
            'name' => 'Staff Diperbarui',
            'email' => 'staff.baru@spvtrack.com',
            'role' => 'admin',
            'logistics_scope' => 'outbound',
        ]);

        $response->assertRedirect(route('settings.users.index'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Staff Diperbarui',
            'email' => 'staff.baru@spvtrack.com',
            'role' => 'admin',
        ]);
    }

    public function test_cannot_delete_last_superadmin(): void
    {
        $superadmin = User::where('role', 'superadmin')->first();

        $response = $this->delete(route('settings.users.destroy', $superadmin));

        $response->assertRedirect(route('settings.users.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $superadmin->id]);
    }

    public function test_can_delete_regular_user(): void
    {
        $user = User::create([
            'name' => 'Operator Buang',
            'email' => 'hapus@spvtrack.com',
            'password' => bcrypt('password'),
            'role' => 'operator',
        ]);

        $response = $this->delete(route('settings.users.destroy', $user));

        $response->assertRedirect(route('settings.users.index'));
        $response->assertSessionHas('success');
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_legacy_role_url_redirects_to_users_management(): void
    {
        $response = $this->get('/pengaturan/role');
        $response->assertRedirect('/pengaturan/pengguna');
    }

    public function test_sop_points_page_lists_points_and_can_toggle(): void
    {
        $response = $this->get(route('settings.sop.index'));
        $response->assertStatus(200);
        $response->assertSee('Plat Nomor');

        $point = SopPhotoPoint::where('urutan', 2)->first();
        $this->assertFalse($point->wajib);

        $toggleResponse = $this->patch(route('settings.sop.toggle', $point), [
            'field' => 'wajib',
        ]);

        $toggleResponse->assertSessionHas('success');
        $point->refresh();
        $this->assertTrue($point->wajib);
    }

    public function test_can_create_and_update_sop_point(): void
    {
        $response = $this->post(route('settings.sop.store'), [
            'urutan' => 28,
            'nama_titik' => 'Foto Segel Tambahan',
            'deskripsi' => 'Foto segel nomor 2',
            'jenis_pengiriman' => 'export',
            'tipe_item' => 'foto',
            'wajib' => 1,
        ]);

        $response->assertRedirect(route('settings.sop.index'));
        $this->assertDatabaseHas('sop_photo_points', [
            'urutan' => 28,
            'nama_titik' => 'Foto Segel Tambahan',
            'jenis_pengiriman' => 'export',
            'wajib' => true,
        ]);

        $newPoint = SopPhotoPoint::where('urutan', 28)->first();

        $updateResponse = $this->put(route('settings.sop.update', $newPoint), [
            'urutan' => 28,
            'nama_titik' => 'Foto Segel Revisi',
            'deskripsi' => 'Deskripsi baru',
            'jenis_pengiriman' => 'both',
            'tipe_item' => 'foto',
        ]);

        $updateResponse->assertRedirect(route('settings.sop.index'));
        $this->assertDatabaseHas('sop_photo_points', [
            'id' => $newPoint->id,
            'nama_titik' => 'Foto Segel Revisi',
            'jenis_pengiriman' => 'both',
        ]);
    }

    public function test_can_reset_sop_points_to_defaults(): void
    {
        $response = $this->post(route('settings.sop.reset-defaults'));

        $response->assertRedirect(route('settings.sop.index'));
        $response->assertSessionHas('success');

        $this->assertGreaterThanOrEqual(27, SopPhotoPoint::count());
    }

    public function test_sop_page_has_simplified_modal_and_media_types_jpg_mp4(): void
    {
        $response = $this->get(route('settings.sop.index'));
        $response->assertStatus(200);

        // Asserts media types are only Foto (JPG) and Video (MP4)
        $response->assertSee('Foto (JPG)');
        $response->assertSee('Video (MP4)');
        $response->assertDontSee('Dokumen Checklist');

        // Asserts OCR and AI deteksi checkboxes are removed from the form view
        $response->assertDontSee('Jalankan OCR Validasi Nomor Container');
        $response->assertDontSee('Jalankan AI Deteksi Keberadaan Orang');
        $response->assertDontSee('Jalankan AI Deteksi Area & Barcode Bale');

        // Asserts Wajib / Opsional checklist exists
        $response->assertSee('Wajib Diisi oleh Petugas Lapangan');

        // Can store a new optional video point
        $createResponse = $this->post(route('settings.sop.store'), [
            'urutan' => 29,
            'nama_titik' => 'Video Walkaround Container',
            'deskripsi' => 'Rekaman video keliling kontainer',
            'jenis_pengiriman' => 'both',
            'tipe_item' => 'video',
            'wajib' => 0,
        ]);

        $createResponse->assertRedirect(route('settings.sop.index'));
        $this->assertDatabaseHas('sop_photo_points', [
            'urutan' => 29,
            'nama_titik' => 'Video Walkaround Container',
            'tipe_item' => 'video',
            'wajib' => false,
        ]);
    }

    public function test_system_settings_page_is_accessible_and_can_be_updated(): void
    {
        SystemSetting::set('app_name', 'Old Name');

        $response = $this->get(route('settings.system.index'));
        $response->assertStatus(200);
        $response->assertDontSee('Validasi AI &amp; OCR Asinkron', false);
        $response->assertDontSee('AI Deteksi Orang');
        $response->assertDontSee('AI Deteksi Area &amp; Barcode Bale', false);

        $updateResponse = $this->put(route('settings.system.update'), [
            'app_name' => 'SPV-Track Pro 2026',
            'company_name' => 'South Pacific Viscose PT',
            'warehouse_default_name' => 'Warehouse Sentral',
            'warehouse_locations' => 'Atas, Tengah, Bawah, Sayap Timur',
            'product_types' => 'Fiber, Sodium, Chemical',
            'zip_naming_format' => '{NOMOR_CONTAINER}_FINAL',
            'watermark_evidence' => '1',
        ]);

        $updateResponse->assertRedirect(route('settings.system.index'));
        $updateResponse->assertSessionHas('success');

        $this->assertEquals('SPV-Track Pro 2026', SystemSetting::get('app_name'));
        $this->assertEquals('South Pacific Viscose PT', SystemSetting::get('company_name'));
        $locations = SystemSetting::get('warehouse_locations');
        $this->assertContains('Sayap Timur', $locations);
    }
}
