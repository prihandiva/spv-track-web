<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Services\SystemOptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemOptionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_reads_waktu_and_cuaca_options_from_system_settings(): void
    {
        $this->assertContains('pagi', SystemOptionService::waktuValues());
        $this->assertContains('siang', SystemOptionService::waktuValues());
        $this->assertContains('sore', SystemOptionService::waktuValues());
        $this->assertContains('malam', SystemOptionService::waktuValues());
        $this->assertContains('kering', SystemOptionService::cuacaValues());

        // Tambah opsi baru di DB tanpa ubah kode
        SystemSetting::updateOrCreate(
            ['key' => 'waktu_options'],
            [
                'value' => json_encode([
                    ['value' => 'pagi', 'label' => 'Pagi', 'icon' => '🌅'],
                    ['value' => 'subuh', 'label' => 'Subuh', 'icon' => '🌄'],
                ]),
                'type' => 'json',
                'group' => 'operations',
            ]
        );

        $this->assertSame(['pagi', 'subuh'], SystemOptionService::waktuValues());
    }

    public function test_reads_commodity_values_from_product_types_setting(): void
    {
        SystemSetting::updateOrCreate(
            ['key' => 'product_types'],
            [
                'value' => json_encode(['Fiber', 'Sodium', 'Yarn', 'Sliver', 'Rayon']),
                'type' => 'json',
                'group' => 'operations',
            ]
        );

        $this->assertContains('rayon', SystemOptionService::commodityValues());
    }

    public function test_superadmin_can_view_and_update_dynamic_options_in_system_settings(): void
    {
        $superadmin = \App\Models\User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superadmin)
            ->get(route('settings.system.index'))
            ->assertOk()
            ->assertSee('waktu_options')
            ->assertSee('cuaca_options');

        $this->actingAs($superadmin)->put(route('settings.system.update'), [
            'app_name' => 'SPV-Track',
            'company_name' => 'PT South Pacific Viscose',
            'warehouse_default_name' => 'WH Internal',
            'warehouse_locations' => 'Atas, Tengah, Bawah',
            'product_types' => 'Fiber, Sodium, Yarn, Sliver',
            'zip_naming_format' => '{NOMOR_CONTAINER}_EVIDENCE',
            'waktu_options_text' => "pagi|Pagi (06.30 - 11.59)|🌅\nshift_khusus|Shift Khusus|⭐",
            'cuaca_options_text' => "kering|Kering|☀️\nhujan|Hujan|🌧️",
            'cuaca_checklist_options' => 'HUJAN LEBAT, KERING, BERANGIN',
        ])->assertRedirect(route('settings.system.index'));

        $this->assertSame(['pagi', 'shift_khusus'], SystemOptionService::waktuValues());
        $this->assertSame(['kering', 'hujan'], SystemOptionService::cuacaValues());
        $this->assertSame(['HUJAN LEBAT', 'KERING', 'BERANGIN'], SystemOptionService::cuacaChecklistValues());
    }
}
