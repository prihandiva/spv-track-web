<?php

namespace App\Services;

use App\Models\SystemSetting;
use Throwable;

class SystemOptionService
{
    /**
     * Fallback aman bila tabel system_settings belum terisi (mis. environment uji baru).
     * Sumber utama tetap baris JSON di tabel system_settings.
     */
    private const DEFAULT_WAKTU = [
        ['value' => 'pagi', 'label' => 'Pagi (06.30 - 11.59)', 'short' => 'Pagi', 'icon' => '🌅'],
        ['value' => 'siang', 'label' => 'Siang (12.00 - 17.00)', 'short' => 'Siang', 'icon' => '☀️'],
        ['value' => 'sore', 'label' => 'Sore (17.01 - 20.00)', 'short' => 'Sore', 'icon' => '🌇'],
        ['value' => 'malam', 'label' => 'Malam (20.01 - 06.29)', 'short' => 'Malam', 'icon' => '🌙'],
    ];

    private const DEFAULT_CUACA = [
        ['value' => 'kering', 'label' => 'Kering', 'icon' => '☀️'],
        ['value' => 'mendung', 'label' => 'Mendung', 'icon' => '☁️'],
        ['value' => 'gerimis', 'label' => 'Gerimis', 'icon' => '🌦️'],
        ['value' => 'hujan', 'label' => 'Hujan', 'icon' => '🌧️'],
    ];

    private const DEFAULT_COMMODITIES = ['fiber', 'sodium', 'sliver', 'yarn'];

    private const DEFAULT_CUACA_CHECKLIST = ['HUJAN LEBAT', 'HUJAN GERIMIS', 'KERING'];

    // =========================================================================
    // FUNGSI : readJsonSetting
    // TUJUAN : Membaca nilai JSON array dari tabel system_settings secara aman.
    // ALUR   : 1. Ambil key dari SystemSetting::get().
    //          2. Decode JSON bila masih berupa string.
    //          3. Kembalikan $fallback jika kosong/invalid/tabel belum siap.
    // =========================================================================
    /**
     * @param  list<mixed>  $fallback
     * @return list<mixed>
     */
    private static function readJsonSetting(string $key, array $fallback): array
    {
        try {
            $raw = SystemSetting::get($key);
            if (is_array($raw) && ! empty($raw)) {
                return array_values($raw);
            }
            if (is_string($raw) && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && ! empty($decoded)) {
                    return array_values($decoded);
                }
            }
        } catch (Throwable) {
            // Gunakan fallback bila DB belum dimigrasi saat bootstrap/test.
        }

        return $fallback;
    }

    // =========================================================================
    // FUNGSI : waktuOptions
    // TUJUAN : Mengambil daftar opsi waktu/shift dari database system_settings.
    // ALUR   : Membaca key 'waktu_options' dengan fallback DEFAULT_WAKTU.
    // =========================================================================
    /**
     * @return list<array{value: string, label: string, short?: string, icon?: string}>
     */
    public static function waktuOptions(): array
    {
        return self::readJsonSetting('waktu_options', self::DEFAULT_WAKTU);
    }

    // =========================================================================
    // FUNGSI : waktuValues
    // TUJUAN : Daftar nilai valid kolom 'waktu' untuk validasi Rule::in().
    // ALUR   : Mengekstrak field 'value' dari waktuOptions().
    // =========================================================================
    /**
     * @return list<string>
     */
    public static function waktuValues(): array
    {
        return array_values(array_map(fn ($o) => (string) $o['value'], self::waktuOptions()));
    }

    // =========================================================================
    // FUNGSI : waktuForJs
    // TUJUAN : Format opsi waktu untuk komponen Alpine/JS di Blade.
    // ALUR   : Menggabungkan icon + label menjadi [{value, label}].
    // =========================================================================
    /**
     * @return list<array{value: string, label: string}>
     */
    public static function waktuForJs(): array
    {
        return array_map(fn ($o) => [
            'value' => (string) $o['value'],
            'label' => trim((($o['icon'] ?? '') . ' ' . ($o['label'] ?? $o['value']))),
        ], self::waktuOptions());
    }

    // =========================================================================
    // FUNGSI : cuacaOptions
    // TUJUAN : Mengambil daftar opsi cuaca dari database system_settings.
    // ALUR   : Membaca key 'cuaca_options' dengan fallback DEFAULT_CUACA.
    // =========================================================================
    /**
     * @return list<array{value: string, label: string, icon?: string}>
     */
    public static function cuacaOptions(): array
    {
        return self::readJsonSetting('cuaca_options', self::DEFAULT_CUACA);
    }

    // =========================================================================
    // FUNGSI : cuacaValues
    // TUJUAN : Daftar nilai valid kolom 'cuaca' untuk validasi Rule::in().
    // ALUR   : Mengekstrak field 'value' dari cuacaOptions().
    // =========================================================================
    /**
     * @return list<string>
     */
    public static function cuacaValues(): array
    {
        return array_values(array_map(fn ($o) => (string) $o['value'], self::cuacaOptions()));
    }

    // =========================================================================
    // FUNGSI : cuacaForJs
    // TUJUAN : Format opsi cuaca untuk komponen Alpine/JS di Blade.
    // ALUR   : Menggabungkan icon + label menjadi [{value, label}].
    // =========================================================================
    /**
     * @return list<array{value: string, label: string}>
     */
    public static function cuacaForJs(): array
    {
        return array_map(fn ($o) => [
            'value' => (string) $o['value'],
            'label' => trim((($o['icon'] ?? '') . ' ' . ($o['label'] ?? $o['value']))),
        ], self::cuacaOptions());
    }

    // =========================================================================
    // FUNGSI : cuacaMap
    // TUJUAN : Peta key => label cuaca untuk radio button & tampilan form Blade.
    // ALUR   : Mengonversi cuacaOptions() menjadi array asosiatif [value => label].
    // =========================================================================
    /**
     * @return array<string, string>
     */
    public static function cuacaMap(): array
    {
        $map = [];
        foreach (self::cuacaOptions() as $o) {
            $map[(string) $o['value']] = (string) ($o['label'] ?? ucfirst((string) $o['value']));
        }

        return $map;
    }

    // =========================================================================
    // FUNGSI : commodityValues
    // TUJUAN : Daftar slug komoditas valid dari system_settings 'product_types'.
    // ALUR   : Membaca product_types lalu menormalkan ke huruf kecil (strtolower).
    // =========================================================================
    /**
     * @return list<string>
     */
    public static function commodityValues(): array
    {
        $raw = self::readJsonSetting('product_types', self::DEFAULT_COMMODITIES);

        return array_values(array_unique(array_map(
            fn ($item) => strtolower(trim((string) $item)),
            $raw
        )));
    }

    // =========================================================================
    // FUNGSI : cuacaChecklistValues
    // TUJUAN : Daftar opsi cuaca valid untuk Sodium Picking & Truck Checklist.
    // ALUR   : Membaca key 'cuaca_checklist_options' dari system_settings dan
    //          menormalkan ke huruf besar (strtoupper).
    // =========================================================================
    /**
     * @return list<string>
     */
    public static function cuacaChecklistValues(): array
    {
        $raw = self::readJsonSetting('cuaca_checklist_options', self::DEFAULT_CUACA_CHECKLIST);

        return array_values(array_unique(array_map(
            fn ($item) => strtoupper(trim((string) $item)),
            $raw
        )));
    }
}
