<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\SystemSetting;
use App\Services\BrandingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SystemSettingController extends Controller
{
    /**
     * Display the system and warehouse parameter settings page.
     */
    public function index(): View
    {
        $settings = SystemSetting::all()->keyBy('key');
        $companyProfiles = CompanyProfile::query()
            ->withCount([
                'shipments' => fn ($q) => $q->withTrashed(),
                'gatePasses',
            ])
            ->with('creator:id,name')
            ->orderByDesc('is_active')
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get();
        $activeProfile = $companyProfiles->firstWhere('is_active', true) ?? BrandingService::active();

        $waktuOptionsText = collect(\App\Services\SystemOptionService::waktuOptions())
            ->map(fn ($o) => implode('|', [$o['value'] ?? '', $o['label'] ?? '', $o['icon'] ?? '']))
            ->implode("\n");
        $cuacaOptionsText = collect(\App\Services\SystemOptionService::cuacaOptions())
            ->map(fn ($o) => implode('|', [$o['value'] ?? '', $o['label'] ?? '', $o['icon'] ?? '']))
            ->implode("\n");
        $cuacaChecklistText = implode(', ', \App\Services\SystemOptionService::cuacaChecklistValues());

        return view('settings.system.index', compact(
            'settings',
            'companyProfiles',
            'activeProfile',
            'waktuOptionsText',
            'cuacaOptionsText',
            'cuacaChecklistText'
        ));
    }

    /**
     * Update system and warehouse settings in database.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'warehouse_default_name' => ['required', 'string', 'max:255'],
            'warehouse_locations' => ['required', 'string'],
            'product_types' => ['required', 'string'],
            'waktu_options_text' => ['nullable', 'string'],
            'cuaca_options_text' => ['nullable', 'string'],
            'cuaca_checklist_options' => ['nullable', 'string'],
            'zip_naming_format' => ['required', 'string', 'max:100'],
            'gate_sla_hours' => ['nullable', 'integer', 'min:1', 'max:168'],
            'gate_pass_fiber_prefix' => ['nullable', 'string', 'max:10'],
            'gate_pass_fiber_next_number' => ['nullable', 'integer', 'min:1'],
            'gate_pass_fiber_digits' => ['nullable', 'integer', 'min:1', 'max:10'],
            'gate_pass_sodium_prefix' => ['nullable', 'string', 'max:10'],
            'gate_pass_sodium_next_number' => ['nullable', 'integer', 'min:1'],
            'gate_pass_sodium_digits' => ['nullable', 'integer', 'min:1', 'max:10'],
            'gate_pass_yarn_prefix' => ['nullable', 'string', 'max:10'],
            'gate_pass_yarn_next_number' => ['nullable', 'integer', 'min:1'],
            'gate_pass_yarn_digits' => ['nullable', 'integer', 'min:1', 'max:10'],
            'gate_pass_sliver_prefix' => ['nullable', 'string', 'max:10'],
            'gate_pass_sliver_next_number' => ['nullable', 'integer', 'min:1'],
            'gate_pass_sliver_digits' => ['nullable', 'integer', 'min:1', 'max:10'],
        ], [
            'app_name.required' => 'Nama aplikasi wajib diisi.',
            'company_name.required' => 'Nama perusahaan wajib diisi.',
            'warehouse_default_name.required' => 'Nama warehouse utama wajib diisi.',
            'warehouse_locations.required' => 'Daftar lokasi staging warehouse wajib diisi.',
            'product_types.required' => 'Daftar jenis produk wajib diisi.',
            'zip_naming_format.required' => 'Pola penamaan berkas ZIP wajib diisi.',
        ]);

        // General settings
        SystemSetting::set('app_name', $validated['app_name']);
        SystemSetting::set('company_name', $validated['company_name']);
        SystemSetting::set('warehouse_default_name', $validated['warehouse_default_name']);
        if (! empty($validated['gate_sla_hours'])) {
            SystemSetting::set('gate_sla_hours', (int) $validated['gate_sla_hours']);
        }

        \App\Models\OperationalAuditLog::record(
            'settings',
            'update_setting',
            null,
            'Pembaruan Parameter Sistem (termasuk SLA Dwelling Time: '.($validated['gate_sla_hours'] ?? \App\Models\GateEntry::slaHours()).' jam)',
            ['gate_sla_hours' => $validated['gate_sla_hours'] ?? null],
            'Parameter Sistem'
        );

        // Process locations (split comma)
        $locations = array_values(array_filter(array_map('trim', explode(',', $validated['warehouse_locations']))));
        SystemSetting::set('warehouse_locations', $locations);


        // Process product types (split comma)
        $products = array_values(array_filter(array_map('trim', explode(',', $validated['product_types']))));
        SystemSetting::set('product_types', $products);

        // Process dynamic waktu_options & cuaca_options (1 baris = value|label|icon)
        if ($request->filled('waktu_options_text')) {
            $waktuRows = $this->parseOptionLines($validated['waktu_options_text'] ?? '');
            if (! empty($waktuRows)) {
                SystemSetting::set('waktu_options', $waktuRows);
            }
        }
        if ($request->filled('cuaca_options_text')) {
            $cuacaRows = $this->parseOptionLines($validated['cuaca_options_text'] ?? '');
            if (! empty($cuacaRows)) {
                SystemSetting::set('cuaca_options', $cuacaRows);
            }
        }
        if ($request->filled('cuaca_checklist_options')) {
            $cuacaChecklist = array_values(array_filter(array_map(
                fn ($v) => strtoupper(trim($v)),
                explode(',', $validated['cuaca_checklist_options'] ?? '')
            )));
            if (! empty($cuacaChecklist)) {
                SystemSetting::set('cuaca_checklist_options', $cuacaChecklist);
            }
        }

        // Evidence & Watermark
        SystemSetting::set('watermark_evidence', $request->has('watermark_evidence') ? '1' : '0');

        // Export settings
        SystemSetting::set('zip_naming_format', $validated['zip_naming_format']);

        // Gate Pass serial number settings per commodity
        foreach (['fiber', 'sodium', 'yarn', 'sliver'] as $gpCommodity) {
            if ($request->filled("gate_pass_{$gpCommodity}_prefix")) {
                SystemSetting::set("gate_pass_{$gpCommodity}_prefix", strtoupper(trim($validated["gate_pass_{$gpCommodity}_prefix"])));
            }
            if ($request->filled("gate_pass_{$gpCommodity}_next_number")) {
                SystemSetting::set("gate_pass_{$gpCommodity}_next_number", (int) $validated["gate_pass_{$gpCommodity}_next_number"]);
            }
            if ($request->filled("gate_pass_{$gpCommodity}_digits")) {
                SystemSetting::set("gate_pass_{$gpCommodity}_digits", (int) $validated["gate_pass_{$gpCommodity}_digits"]);
            }
        }

        return redirect()->route('settings.system.index')
            ->with('success', 'Seluruh konfigurasi parameter sistem dan warehouse berhasil disimpan ke database.');
    }

    /**
     * Store a new immutable company / mother company branding profile.
     */
    public function storeCompanyProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mother_company_name' => ['required', 'string', 'max:150'],
            'mother_company_display' => ['nullable', 'string', 'max:180'],
            'standards_label' => ['nullable', 'string', 'max:180'],
            'company_name' => ['required', 'string', 'max:200'],
            'company_short_name' => ['nullable', 'string', 'max:60'],
            'company_tagline' => ['nullable', 'string', 'max:200'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_phone' => ['nullable', 'string', 'max:80'],
            'company_email' => ['nullable', 'email', 'max:120'],
            'company_website' => ['nullable', 'string', 'max:150'],
            'document_footer_text' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'logo_max_height_pdf' => ['nullable', 'integer', 'min:24', 'max:64'],
            'logo_max_height_web' => ['nullable', 'integer', 'min:20', 'max:56'],
            'effective_from' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'activate_now' => ['nullable', 'boolean'],
        ], [
            'mother_company_name.required' => 'Nama mother company wajib diisi.',
            'company_name.required' => 'Nama perusahaan wajib diisi.',
            'logo.image' => 'File logo harus berupa gambar.',
            'logo.mimes' => 'Format logo harus PNG, JPG, JPEG, atau WEBP.',
            'logo.max' => 'Ukuran file logo maksimal 2 MB.',
        ]);

        $logoData = [
            'path' => null,
            'width' => null,
            'height' => null,
        ];
        if ($request->hasFile('logo')) {
            $logoData = BrandingService::storeNormalizedLogo($request->file('logo'));
        }

        $activateNow = $request->boolean('activate_now', true);
        $slug = Str::upper(Str::slug(Str::limit($validated['mother_company_name'], 24, ''), '_'));
        $profileCode = ($slug ?: 'BRAND') . '_' . now()->format('YmdHis');

        DB::transaction(function () use ($validated, $logoData, $activateNow, $profileCode, $request) {
            if ($activateNow) {
                CompanyProfile::query()->where('is_active', true)->update(['is_active' => false]);
            }

            CompanyProfile::create([
                'profile_code' => $profileCode,
                'mother_company_name' => trim($validated['mother_company_name']),
                'mother_company_display' => filled($validated['mother_company_display'] ?? null) ? trim($validated['mother_company_display']) : null,
                'standards_label' => filled($validated['standards_label'] ?? null) ? trim($validated['standards_label']) : null,
                'company_name' => trim($validated['company_name']),
                'company_short_name' => filled($validated['company_short_name'] ?? null) ? trim($validated['company_short_name']) : null,
                'company_tagline' => filled($validated['company_tagline'] ?? null) ? trim($validated['company_tagline']) : null,
                'company_address' => filled($validated['company_address'] ?? null) ? trim($validated['company_address']) : null,
                'company_phone' => filled($validated['company_phone'] ?? null) ? trim($validated['company_phone']) : null,
                'company_email' => filled($validated['company_email'] ?? null) ? trim($validated['company_email']) : null,
                'company_website' => filled($validated['company_website'] ?? null) ? trim($validated['company_website']) : null,
                'document_footer_text' => filled($validated['document_footer_text'] ?? null) ? trim($validated['document_footer_text']) : null,
                'logo_path' => $logoData['path'],
                'logo_width_px' => $logoData['width'],
                'logo_height_px' => $logoData['height'],
                'logo_max_height_pdf' => (int) ($validated['logo_max_height_pdf'] ?? 42),
                'logo_max_height_web' => (int) ($validated['logo_max_height_web'] ?? 36),
                'effective_from' => $validated['effective_from'] ?? now(),
                'is_active' => $activateNow,
                'notes' => filled($validated['notes'] ?? null) ? trim($validated['notes']) : null,
                'created_by' => $request->user()?->id,
            ]);

            if ($activateNow) {
                SystemSetting::set('company_name', trim($validated['company_name']));
            }
        });

        BrandingService::clearCache();

        $msg = $activateNow
            ? 'Profil identitas perusahaan baru berhasil dibuat dan diaktifkan untuk seluruh dokumen baru. Dokumen lama yang sudah terbit tetap tidak berubah.'
            : 'Profil identitas perusahaan baru berhasil disimpan sebagai arsip/draf.';

        return redirect()->route('settings.system.index', ['tab' => 'branding'])->with('success', $msg);
    }

    /**
     * Update a company profile ONLY if no issued documents reference it (preserves immutability).
     */
    public function updateCompanyProfile(Request $request, CompanyProfile $profile): RedirectResponse
    {
        if ($profile->isReferenced()) {
            return redirect()->route('settings.system.index', ['tab' => 'branding'])
                ->with('error', "Profil '{$profile->mother_company_name}' sudah digunakan oleh dokumen yang terbit sehingga terkunci demi menjaga histori. Silakan buat profil baru untuk perubahan identitas.");
        }

        $validated = $request->validate([
            'mother_company_name' => ['required', 'string', 'max:150'],
            'mother_company_display' => ['nullable', 'string', 'max:180'],
            'standards_label' => ['nullable', 'string', 'max:180'],
            'company_name' => ['required', 'string', 'max:200'],
            'company_short_name' => ['nullable', 'string', 'max:60'],
            'company_tagline' => ['nullable', 'string', 'max:200'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_phone' => ['nullable', 'string', 'max:80'],
            'company_email' => ['nullable', 'email', 'max:120'],
            'company_website' => ['nullable', 'string', 'max:150'],
            'document_footer_text' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'logo_max_height_pdf' => ['nullable', 'integer', 'min:24', 'max:64'],
            'logo_max_height_web' => ['nullable', 'integer', 'min:20', 'max:56'],
            'effective_from' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $data = [
            'mother_company_name' => trim($validated['mother_company_name']),
            'mother_company_display' => filled($validated['mother_company_display'] ?? null) ? trim($validated['mother_company_display']) : null,
            'standards_label' => filled($validated['standards_label'] ?? null) ? trim($validated['standards_label']) : null,
            'company_name' => trim($validated['company_name']),
            'company_short_name' => filled($validated['company_short_name'] ?? null) ? trim($validated['company_short_name']) : null,
            'company_tagline' => filled($validated['company_tagline'] ?? null) ? trim($validated['company_tagline']) : null,
            'company_address' => filled($validated['company_address'] ?? null) ? trim($validated['company_address']) : null,
            'company_phone' => filled($validated['company_phone'] ?? null) ? trim($validated['company_phone']) : null,
            'company_email' => filled($validated['company_email'] ?? null) ? trim($validated['company_email']) : null,
            'company_website' => filled($validated['company_website'] ?? null) ? trim($validated['company_website']) : null,
            'document_footer_text' => filled($validated['document_footer_text'] ?? null) ? trim($validated['document_footer_text']) : null,
            'logo_max_height_pdf' => (int) ($validated['logo_max_height_pdf'] ?? $profile->logo_max_height_pdf),
            'logo_max_height_web' => (int) ($validated['logo_max_height_web'] ?? $profile->logo_max_height_web),
            'effective_from' => $validated['effective_from'] ?? $profile->effective_from,
            'notes' => filled($validated['notes'] ?? null) ? trim($validated['notes']) : null,
        ];

        if ($request->hasFile('logo')) {
            $logoData = BrandingService::storeNormalizedLogo($request->file('logo'));
            $data['logo_path'] = $logoData['path'];
            $data['logo_width_px'] = $logoData['width'];
            $data['logo_height_px'] = $logoData['height'];
        }

        $profile->update($data);

        if ($profile->is_active) {
            SystemSetting::set('company_name', $profile->company_name);
            BrandingService::clearCache();
        }

        return redirect()->route('settings.system.index', ['tab' => 'branding'])
            ->with('success', "Profil '{$profile->mother_company_name}' berhasil diperbarui.");
    }

    /**
     * Switch the active company profile for future documents without touching old documents.
     */
    public function activateCompanyProfile(CompanyProfile $profile): RedirectResponse
    {
        DB::transaction(function () use ($profile) {
            CompanyProfile::query()->where('is_active', true)->update(['is_active' => false]);
            $profile->update(['is_active' => true]);
            SystemSetting::set('company_name', $profile->company_name);
        });

        BrandingService::clearCache();

        return redirect()->route('settings.system.index', ['tab' => 'branding'])
            ->with('success', "Profil '{$profile->mother_company_name}' ({$profile->company_name}) kini aktif untuk dokumen baru. Seluruh dokumen lama tetap memakai identitas aslinya.");
    }

    // =========================================================================
    // FUNGSI : parseOptionLines
    // TUJUAN : Mengubah teks multi-baris format "value|label|icon" menjadi
    //          array terstruktur untuk disimpan sebagai JSON di system_settings.
    // ALUR   : Pisahkan per baris -> abaikan baris kosong -> pecah dengan '|'
    //          -> normalisasi value (lowercase) & kembalikan daftar opsi valid.
    // =========================================================================
    /**
     * @return list<array{value: string, label: string, short: string, icon: string}>
     */
    private function parseOptionLines(string $rawText): array
    {
        $rows = [];
        foreach (preg_split('/\r\n|\r|\n/', $rawText) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            $value = strtolower($parts[0] ?? '');
            if ($value === '') {
                continue;
            }
            $label = ($parts[1] ?? '') !== '' ? $parts[1] : ucfirst($value);
            $icon = $parts[2] ?? '';
            $rows[] = [
                'value' => $value,
                'label' => $label,
                'short' => ucfirst($value),
                'icon' => $icon,
            ];
        }

        return $rows;
    }
}
