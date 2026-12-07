<?php

namespace Tests\Feature;

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\EmklController;
use App\Http\Controllers\ExternalWarehouseController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\SopSettingController;
use App\Http\Controllers\UserController;
use App\Models\Customer;
use App\Models\Emkl;
use App\Models\EvidenceItem;
use App\Models\ExternalWarehouse;
use App\Models\GatePass;
use App\Models\Karyawan;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\SopPhotoPoint;
use App\Models\User;
use App\Services\MasterExcelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SoftDeleteAndMasterExcelTest extends TestCase
{
    use RefreshDatabase;

    protected User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->superadmin = User::create([
            'nama_warehouse' => 'DADAN NURHIDAYAT',
            'username' => 'dadan',
            'email' => 'dadan@spvtrack.com',
            'password' => bcrypt('password'),
            'role' => 'superadmin',
        ]);
    }

    public function test_customers_table_starts_empty_without_seeder(): void
    {
        $this->assertSame(0, Customer::count());
    }

    public function test_superadmin_shipment_destroy_uses_soft_delete_and_preserves_evidence_and_can_restore(): void
    {
        $karyawan = Karyawan::create([
            'nama' => 'Operator Soft',
            'nomor_induk' => 'NIK-SD-01',
            'position' => 'operator',
            'status' => 'aktif',
        ]);

        $shipment = Shipment::create([
            'user_id' => $this->superadmin->id,
            'karyawan_id' => $karyawan->id,
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'packing_list_no' => '803999001',
            'shipment_group' => '869999001',
            'shipment_no' => '860999001',
            'plat_nomor' => 'B 9001 SPV',
            'nomor_container_atau_plat' => 'MSKU9001001',
            'tujuan_pengiriman' => 'GALAXY TECHNOLOGY COMPANY LIMITED',
            'agen_forwarding' => 'CEVA AIR & OCEAN INDONESIA',
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => '2026-12-03',
            'warehouse_lokasi' => 'atas',
            'status' => 'submitted',
        ]);

        $evidence = $shipment->evidenceItems()->create([
            'file_path' => 'shipments/'.$shipment->id.'/sample.jpg',
            'file_name' => 'sample.jpg',
            'tipe_item' => 'foto',
            'captured_at' => now(),
            'uploaded_by' => $this->superadmin->id,
        ]);

        $this->actingAs($this->superadmin)
            ->delete(route('shipments.destroy', $shipment->id))
            ->assertRedirect(route('shipments.index'));

        $this->assertSoftDeleted('shipments', ['id' => $shipment->id]);
        $this->assertDatabaseHas('evidence_items', ['id' => $evidence->id]);

        $this->actingAs($this->superadmin)
            ->post(route('shipments.restore', $shipment->id))
            ->assertRedirect(route('shipments.index'));

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'deleted_at' => null,
        ]);
    }

    public function test_soft_deleted_master_data_remains_visible_on_historical_shipments_via_with_trashed(): void
    {
        $operator = User::create([
            'nama_warehouse' => 'Gudang Arsip',
            'username' => 'gudang_arsip',
            'email' => 'arsip@spvtrack.com',
            'password' => bcrypt('password'),
            'role' => 'operator',
        ]);

        $karyawan = Karyawan::create([
            'nama' => 'Budi Arsip',
            'nomor_induk' => 'NIK-ARSIP',
            'position' => 'operator',
            'status' => 'aktif',
        ]);

        $variant = ProductVariant::create([
            'commodity' => 'fiber',
            'code' => 'VN-ARSIP-01',
            'name' => 'Variant Arsip Test',
            'short_spec' => '1.3 / 38',
            'default_unit' => 'Bale',
            'is_active' => true,
        ]);

        $point = SopPhotoPoint::create([
            'urutan' => 99,
            'nama_titik' => 'Titik Arsip',
            'jenis_pengiriman' => 'both',
            'tipe_item' => 'foto',
            'wajib' => false,
        ]);

        $customer = Customer::create([
            'customer_no' => '106589',
            'sales_organization' => '0810',
            'name' => 'Galaxy Technology Company Limited',
            'status' => 'aktif',
        ]);

        $emkl = Emkl::create([
            'nama' => 'EMKL ARSIP TEST',
            'status' => 'aktif',
        ]);

        $shipment = Shipment::create([
            'user_id' => $operator->id,
            'karyawan_id' => $karyawan->id,
            'product_variant_id' => $variant->id,
            'product_variant_code' => $variant->code,
            'product_variant_name' => $variant->name,
            'product_variant_spec' => $variant->short_spec,
            'jenis_produk' => 'fiber',
            'jenis_pengiriman' => 'export',
            'packing_list_no' => '803888001',
            'shipment_group' => '869888001',
            'shipment_no' => '860888001',
            'plat_nomor' => 'B 8888 SPV',
            'nomor_container_atau_plat' => 'MSKU8888001',
            'tujuan_pengiriman' => $customer->name,
            'agen_forwarding' => $emkl->nama,
            'cuaca' => 'kering',
            'waktu' => 'siang',
            'tanggal_staging' => '2026-12-03',
            'warehouse_lokasi' => 'atas',
            'status' => 'submitted',
        ]);
        $shipment->karyawans()->sync([$karyawan->id]);

        $evidence = EvidenceItem::create([
            'shipment_id' => $shipment->id,
            'sop_photo_point_id' => $point->id,
            'file_path' => 'shipments/'.$shipment->id.'/p99.jpg',
            'file_name' => 'p99.jpg',
            'tipe_item' => 'foto',
            'uploaded_by' => $operator->id,
        ]);

        GatePass::create([
            'shipment_id' => $shipment->id,
            'commodity' => 'fiber',
            'serial_prefix' => 'F',
            'serial_number' => 199999,
            'gate_pass_no' => 'F 199999',
            'status' => 'approved',
            'approved_by' => $operator->id,
        ]);

        // Soft delete ALL master records
        $this->actingAs($this->superadmin)->delete(route('settings.users.destroy', $operator->id));
        $this->actingAs($this->superadmin)->delete(route('karyawan.destroy', $karyawan->id));
        $this->actingAs($this->superadmin)->delete(route('settings.product-variants.destroy', $variant->id));
        $this->actingAs($this->superadmin)->delete(route('settings.sop.destroy', $point->id));
        $this->actingAs($this->superadmin)->delete(route('settings.customers.destroy', $customer->id));
        $this->actingAs($this->superadmin)->delete(route('settings.emkl.destroy', $emkl->id));

        $freshShipment = Shipment::with(['user', 'karyawan', 'karyawans', 'productVariant', 'evidenceItems.sopPhotoPoint', 'gatePass.approver'])->findOrFail($shipment->id);

        $this->assertSame('Gudang Arsip', $freshShipment->user?->nama_warehouse);
        $this->assertSame('BUDI ARSIP', $freshShipment->karyawan?->nama);
        $this->assertSame('BUDI ARSIP', $freshShipment->allKaryawans()->pluck('nama')->first());
        $this->assertSame('VN-ARSIP-01', $freshShipment->productVariant?->code);
        $this->assertSame('Titik Arsip', $freshShipment->evidenceItems->first()?->sopPhotoPoint?->nama_titik);
        $this->assertSame('Gudang Arsip', $freshShipment->gatePass?->approver?->nama_warehouse);
        $this->assertSame('GALAXY TECHNOLOGY COMPANY LIMITED', $freshShipment->tujuan_pengiriman);
        $this->assertSame('EMKL ARSIP TEST', $freshShipment->agen_forwarding);
    }

    public function test_all_master_template_xlsx_downloads_have_empty_data_and_exact_headers(): void
    {
        $routes = [
            ['route' => route('settings.customers.template'), 'headers' => CustomerController::excelColumns()],
            ['route' => route('karyawan.template'), 'headers' => KaryawanController::excelColumns()],
            ['route' => route('settings.emkl.template'), 'headers' => EmklController::excelColumns()],
            ['route' => route('settings.external-warehouses.template'), 'headers' => ExternalWarehouseController::excelColumns()],
            ['route' => route('settings.product-variants.template'), 'headers' => ProductVariantController::excelColumns()],
            ['route' => route('settings.sop.template'), 'headers' => SopSettingController::excelColumns()],
            ['route' => route('settings.users.template'), 'headers' => UserController::excelColumns()],
        ];

        $excelService = app(MasterExcelService::class);

        foreach ($routes as $item) {
            $response = $this->actingAs($this->superadmin)->get($item['route']);
            $response->assertStatus(200);
            $filePath = $response->baseResponse->getFile()->getPathname();
            $uploaded = new UploadedFile($filePath, 'template.xlsx', null, null, true);

            $parsed = $excelService->parseUploadedFile($uploaded, $item['headers'], array_keys($item['headers']));
            $this->assertEmpty($parsed['missing_headers']);
            $this->assertSame(0, $parsed['total_raw_rows'], 'Template harus kosongan tanpa baris data.');
        }
    }

    public function test_customer_import_csv_supports_sap_format_deduplicates_dropdown_and_deactivates_obsolete(): void
    {
        $csv = implode("\n", [
            'Customer No,Sales Organization,Description,Name,Name 2,Street,Street 2,Street 3,Street 4,Street 5,Incoterms (Part 2),Shipping Conditions',
            '106589,0810,,Galaxy Technology Company Limited,,"Industrial Zone, Quang Ha Commune,",,,,,Haiphong port,42',
            '37724,0815,By Products,PT. Kahatex,,"Jl. Cijerah Cigondewah Girang 16,",,,,,Purwakarta,12',
            '106438,0820,TX,PT. Kahatex,,"Jalan Raya Rancaekek KM 23,",,,,,Purwakarta,12',
            '55533,0810,NW,#Zhejiang Kingsafe Import and Export Co.,USE 54507!!!,"Lijiaxiang Industrial Zone,",,,,,Shanghai Port,42',
        ]);

        $file = UploadedFile::fake()->createWithContent('sap_customers.csv', $csv);

        $this->actingAs($this->superadmin)
            ->post(route('settings.customers.import-excel'), [
                'file' => $file,
                'update_existing' => '1',
                'auto_deactivate_obsolete' => '1',
            ])
            ->assertRedirect(route('settings.customers.index'))
            ->assertSessionHas('success');

        $this->assertSame(4, Customer::count());
        $this->assertDatabaseHas('customers', ['customer_no' => '55533', 'status' => 'nonaktif']);
        $this->assertDatabaseHas('customers', ['customer_no' => '37724', 'status' => 'aktif']);

        // Dropdown deduplicates PT. KAHATEX into 1 entry & excludes obsolete #Zhejiang
        $dropdown = Customer::getDropdownOptions();
        $labels = array_column($dropdown, 'label');
        $this->assertCount(2, $dropdown);
        $this->assertContains('GALAXY TECHNOLOGY COMPANY LIMITED', $labels);
        $this->assertContains('PT. KAHATEX', $labels);

        // Mobile API returns deduplicated customer dropdown
        $this->getJson('/api/customers')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');
    }

    public function test_karyawan_and_emkl_import_excel_and_upsert_restores_trashed(): void
    {
        $deletedKaryawan = Karyawan::create([
            'nama' => 'Lama Terhapus',
            'nomor_induk' => 'KRY-IMP-01',
            'position' => 'operator',
            'status' => 'aktif',
        ]);
        $deletedKaryawan->delete();

        $karyawanCsv = implode("\n", [
            'Nama,Nomor Induk,Posisi,Status',
            'Ahmad Baru,KRY-IMP-01,checker,aktif',
            'Siti Baru,KRY-IMP-02,supervisor,aktif',
        ]);
        $kFile = UploadedFile::fake()->createWithContent('karyawan.csv', $karyawanCsv);

        $this->actingAs($this->superadmin)
            ->post(route('karyawan.import-excel'), [
                'file' => $kFile,
                'update_existing' => '1',
            ])
            ->assertRedirect(route('karyawan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('karyawans', [
            'nomor_induk' => 'KRY-IMP-01',
            'nama' => 'AHMAD BARU',
            'position' => 'checker',
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('karyawans', [
            'nomor_induk' => 'KRY-IMP-02',
            'nama' => 'SITI BARU',
            'position' => 'supervisor',
        ]);

        $emklCsv = implode("\n", [
            'Nama,Status,Catatan',
            'PT LOGISTIK BARU,aktif,Mitra Utama',
        ]);
        $eFile = UploadedFile::fake()->createWithContent('emkl.csv', $emklCsv);

        $this->actingAs($this->superadmin)
            ->post(route('settings.emkl.import-excel'), [
                'file' => $eFile,
                'update_existing' => '1',
            ])
            ->assertRedirect(route('settings.emkl.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('emkl', [
            'nama' => 'PT LOGISTIK BARU',
            'status' => 'aktif',
        ]);
    }

    public function test_user_excel_import_supports_all_six_roles(): void
    {
        $userCsv = implode("\n", [
            'Nama Warehouse,Username,Email,Password,Role,Posisi,Departemen,Nomor Karyawan',
            'SUPERVISOR IMPORT,spv_imp,spv_imp@spvtrack.test,secret123,supervisor,Warehouse Supervisor,Logistics,SPV-101',
            'MANAGER IMPORT,mgr_imp,mgr_imp@spvtrack.test,secret123,manager,Logistics Manager,Logistics,MGR-101',
            'SECURITY IMPORT,sec_imp,sec_imp@spvtrack.test,secret123,security,Security Officer,GA,SEC-101',
        ]);
        $uFile = UploadedFile::fake()->createWithContent('users.csv', $userCsv);

        $this->actingAs($this->superadmin)
            ->post(route('settings.users.import-excel'), [
                'file' => $uFile,
                'update_existing' => '1',
            ])
            ->assertRedirect(route('settings.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['email' => 'spv_imp@spvtrack.test', 'role' => 'supervisor', 'nomor_karyawan' => 'SPV-101']);
        $this->assertDatabaseHas('users', ['email' => 'mgr_imp@spvtrack.test', 'role' => 'manager', 'nomor_karyawan' => 'MGR-101']);
        $this->assertDatabaseHas('users', ['email' => 'sec_imp@spvtrack.test', 'role' => 'security', 'nomor_karyawan' => 'SEC-101']);
    }

    public function test_excel_import_with_empty_columns_stores_null_and_flashes_popup_notice(): void
    {
        $userCsv = implode("\n", [
            'Nama Warehouse,Username,Email,Password,Role,Posisi,Departemen,Nomor Karyawan',
            'USER TANPA JABATAN,user_null,user_null@spvtrack.test,secret123,operator,,,',
        ]);
        $uFile = UploadedFile::fake()->createWithContent('users_partial.csv', $userCsv);

        $response = $this->actingAs($this->superadmin)
            ->post(route('settings.users.import-excel'), [
                'file' => $uFile,
                'update_existing' => '1',
            ]);

        $response->assertRedirect(route('settings.users.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('import_empty_notice');

        $notice = session('import_empty_notice');
        $this->assertEquals(1, $notice['total_rows']);
        $this->assertEquals(2, $notice['items'][0]['row']);
        $this->assertEquals(['Posisi', 'Departemen', 'Nomor Karyawan'], $notice['items'][0]['columns']);

        $this->assertDatabaseHas('users', [
            'email' => 'user_null@spvtrack.test',
            'posisi' => null,
            'departemen' => null,
            'nomor_karyawan' => null,
        ]);
    }
}
