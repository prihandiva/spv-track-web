<x-layout :title="'Parameter Sistem'">

    @php
        $appName = $settings['app_name']->value ?? 'SPV-Track Logistic Monitoring';
        $companyNameSetting = $settings['company_name']->value ?? ($activeProfile->company_name ?? 'PT. South Pacific Viscose');
        $warehouseName = $settings['warehouse_default_name']->value ?? 'Warehouse A (Fiber & Sodium)';

        $locations = $settings['warehouse_locations']->value ?? '["Atas", "Tengah", "Bawah"]';
        if (is_string($locations) && str_starts_with($locations, '[')) {
            $locationsArr = json_decode($locations, true) ?: ['Atas', 'Tengah', 'Bawah'];
            $locationsStr = implode(', ', $locationsArr);
        } else {
            $locationsStr = (string) $locations;
        }

        $products = $settings['product_types']->value ?? '["Fiber", "Sodium", "Sliver", "Yarn"]';
        if (is_string($products) && str_starts_with($products, '[')) {
            $productsArr = json_decode($products, true) ?: ['Fiber', 'Sodium', 'Sliver', 'Yarn'];
            $productsStr = implode(', ', $productsArr);
        } else {
            $productsStr = (string) $products;
        }

        $watermark = filter_var($settings['watermark_evidence']->value ?? '1', FILTER_VALIDATE_BOOLEAN);
        $zipFormat = $settings['zip_naming_format']->value ?? '{NOMOR_CONTAINER}_EVIDENCE';
        $gateSlaHours = (int) ($settings['gate_sla_hours']->value ?? \App\Models\GateEntry::SLA_HOURS);

        $gpFiberPrefix = $settings['gate_pass_fiber_prefix']->value ?? 'F';
        $gpFiberNext = $settings['gate_pass_fiber_next_number']->value ?? '175452';
        $gpFiberDigits = $settings['gate_pass_fiber_digits']->value ?? '6';
        $gpSodiumPrefix = $settings['gate_pass_sodium_prefix']->value ?? 'S';
        $gpSodiumNext = $settings['gate_pass_sodium_next_number']->value ?? '94704';
        $gpSodiumDigits = $settings['gate_pass_sodium_digits']->value ?? '5';
        $gpYarnPrefix = $settings['gate_pass_yarn_prefix']->value ?? 'Y';
        $gpYarnNext = $settings['gate_pass_yarn_next_number']->value ?? '100001';
        $gpYarnDigits = $settings['gate_pass_yarn_digits']->value ?? '6';
        $gpSliverPrefix = $settings['gate_pass_sliver_prefix']->value ?? 'SL';
        $gpSliverNext = $settings['gate_pass_sliver_next_number']->value ?? '100001';
        $gpSliverDigits = $settings['gate_pass_sliver_digits']->value ?? '6';

        $initialTab = in_array(request('tab'), ['branding', 'general', 'documents'], true)
            ? request('tab')
            : ($errors->hasAny(['mother_company_name', 'logo', 'logo_max_height_pdf', 'logo_max_height_web']) ? 'branding' : 'branding');
    @endphp

    <div
        x-data="{
            tab: '{{ $initialTab }}',
            showNewProfileModal: {{ $errors->hasAny(['mother_company_name', 'logo', 'company_email']) ? 'true' : 'false' }},
            stressTestLongName: false,
            activeLogo: @js($activeProfile->logo_url ?? ''),
            activeMother: @js($activeProfile->mother_company_name ?? 'Lenzing'),
            activeMotherDisplay: @js($activeProfile->display_mother_company ?? 'Lenzing Group'),
            activeCompany: @js($activeProfile->company_name ?? 'PT. South Pacific Viscose'),
            activeStandards: @js($activeProfile->display_standards_label ?? 'Lenzing Standards'),
            activeTagline: @js($activeProfile->company_tagline ?? ''),
            activeAddress: @js($activeProfile->company_address ?? ''),
            activePdfH: {{ (int) ($activeProfile->logo_max_height_pdf ?? 42) }},
            activeWebH: {{ (int) ($activeProfile->logo_max_height_web ?? 36) }},

            // New profile modal form preview
            newMother: @js(old('mother_company_name', '')),
            newMotherDisplay: @js(old('mother_company_display', '')),
            newCompany: @js(old('company_name', $activeProfile->company_name ?? 'PT. South Pacific Viscose')),
            newStandards: @js(old('standards_label', '')),
            newTagline: @js(old('company_tagline', '')),
            newAddress: @js(old('company_address', $activeProfile->company_address ?? '')),
            newPdfH: {{ (int) old('logo_max_height_pdf', 42) }},
            newWebH: {{ (int) old('logo_max_height_web', 36) }},
            newLogoPreview: null,
            newLogoDims: '',
            newLogoName: '',

            // Edit profile modal (unreferenced only)
            showEditModal: false,
            editAction: '',
            editMother: '',
            editMotherDisplay: '',
            editCompany: '',
            editShort: '',
            editStandards: '',
            editTagline: '',
            editAddress: '',
            editPhone: '',
            editEmail: '',
            editWebsite: '',
            editFooter: '',
            editNotes: '',
            editPdfH: 42,
            editWebH: 36,
            editLogoPreview: null,

            // Gate Pass live preview
            gp: {
                fiberPrefix: @js(old('gate_pass_fiber_prefix', $gpFiberPrefix)),
                fiberNext: @js(old('gate_pass_fiber_next_number', $gpFiberNext)),
                fiberDigits: {{ (int) old('gate_pass_fiber_digits', $gpFiberDigits) }},
                sodiumPrefix: @js(old('gate_pass_sodium_prefix', $gpSodiumPrefix)),
                sodiumNext: @js(old('gate_pass_sodium_next_number', $gpSodiumNext)),
                sodiumDigits: {{ (int) old('gate_pass_sodium_digits', $gpSodiumDigits) }},
                yarnPrefix: @js(old('gate_pass_yarn_prefix', $gpYarnPrefix)),
                yarnNext: @js(old('gate_pass_yarn_next_number', $gpYarnNext)),
                yarnDigits: {{ (int) old('gate_pass_yarn_digits', $gpYarnDigits) }},
                sliverPrefix: @js(old('gate_pass_sliver_prefix', $gpSliverPrefix)),
                sliverNext: @js(old('gate_pass_sliver_next_number', $gpSliverNext)),
                sliverDigits: {{ (int) old('gate_pass_sliver_digits', $gpSliverDigits) }},
            },
            padNum(prefix, num, digits) {
                const d = Math.max(1, Math.min(10, parseInt(digits || 1, 10)));
                const s = String(num || 0).padStart(d, '0');
                return (String(prefix || '').toUpperCase().trim() + ' ' + s).trim();
            },
            onNewLogoChange(e) {
                const file = e.target.files?.[0];
                if (!file) return;
                this.newLogoName = file.name;
                const reader = new FileReader();
                reader.onload = (ev) => {
                    this.newLogoPreview = ev.target.result;
                    const img = new Image();
                    img.onload = () => {
                        this.newLogoDims = img.naturalWidth + ' × ' + img.naturalHeight + ' px';
                    };
                    img.src = ev.target.result;
                };
                reader.readAsDataURL(file);
            },
            openEditModal(profile) {
                this.editAction = profile.updateUrl;
                this.editMother = profile.mother_company_name || '';
                this.editMotherDisplay = profile.mother_company_display || '';
                this.editCompany = profile.company_name || '';
                this.editShort = profile.company_short_name || '';
                this.editStandards = profile.standards_label || '';
                this.editTagline = profile.company_tagline || '';
                this.editAddress = profile.company_address || '';
                this.editPhone = profile.company_phone || '';
                this.editEmail = profile.company_email || '';
                this.editWebsite = profile.company_website || '';
                this.editFooter = profile.document_footer_text || '';
                this.editNotes = profile.notes || '';
                this.editPdfH = profile.logo_max_height_pdf || 42;
                this.editWebH = profile.logo_max_height_web || 36;
                this.editLogoPreview = profile.logo_url || null;
                this.showEditModal = true;
            },
            setTab(t) {
                this.tab = t;
                const url = new URL(window.location);
                url.searchParams.set('tab', t);
                window.history.replaceState({}, '', url);
            }
        }"
        class="space-y-6"
    >

        <!-- Header Hero Card -->
        <div class="bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-6 border border-gray-100 shadow-[0_2px_12px_rgba(40,84,145,0.05)]">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-spv-blue to-blue-700 text-white flex items-center justify-center shadow-md shrink-0">
                        <i class="ph-bold ph-sliders text-2xl"></i>
                    </div>
                    <div>
                        <h1 class="text-xl lg:text-2xl font-black text-gray-900 tracking-tight">Parameter Sistem & Identitas Perusahaan</h1>
                        <p class="text-xs sm:text-sm text-gray-500 mt-1 max-w-2xl">
                            Kelola branding mother company (dengan histori permanen untuk dokumen lama), parameter operasional warehouse, serta penomoran seri Gate Pass.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200/70 text-emerald-700 text-[11px] font-bold">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        Profil Aktif: {{ $activeProfile->mother_company_name }}
                    </span>
                    <button type="button" @click="showNewProfileModal = true"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold shadow-sm transition-all">
                        <i class="ph-bold ph-plus-circle text-base"></i>
                        Ganti / Tambah Mother Company
                    </button>
                </div>
            </div>
        </div>

        <!-- Global Settings Tabs -->
        @include('settings.tabs', ['active' => 'system'])

        <!-- Flash Alerts -->
        @if(session('success'))
            <div class="flex items-start gap-3 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold shadow-sm">
                <i class="ph-fill ph-check-circle text-lg text-emerald-600 shrink-0 mt-0.5"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="flex items-start gap-3 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs font-semibold shadow-sm">
                <i class="ph-fill ph-warning-circle text-lg text-red-600 shrink-0 mt-0.5"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs shadow-sm">
                <div class="font-bold flex items-center gap-2 mb-1">
                    <i class="ph-fill ph-warning text-base text-red-600"></i>
                    Mohon periksa kembali isian berikut:
                </div>
                <ul class="list-disc list-inside space-y-0.5 text-[11px]">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Internal Sub-Tabs (Redesign UX) -->
        <div class="flex flex-wrap items-center gap-2 bg-gray-100/80 p-1.5 rounded-2xl border border-gray-200/60 w-fit">
            <button type="button" @click="setTab('branding')"
                    :class="tab === 'branding' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-600 hover:text-gray-900'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all">
                <i class="ph-bold ph-buildings text-base"></i>
                <span>Identitas & Branding</span>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-spv-blue">{{ $companyProfiles->count() }}</span>
            </button>
            <button type="button" @click="setTab('general')"
                    :class="tab === 'general' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-600 hover:text-gray-900'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all">
                <i class="ph-bold ph-warehouse text-base"></i>
                <span>Umum & Operasional</span>
            </button>
            <button type="button" @click="setTab('documents')"
                    :class="tab === 'documents' ? 'bg-white text-spv-blue shadow-sm' : 'text-gray-600 hover:text-gray-900'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all">
                <i class="ph-bold ph-file-pdf text-base"></i>
                <span>Gate Pass & Ekspor</span>
            </button>
        </div>

        <!-- =============================================================== -->
        <!-- TAB 1: IDENTITAS & BRANDING (COMPANY PROFILES / IMMUTABLE)      -->
        <!-- =============================================================== -->
        <div x-show="tab === 'branding'" x-cloak class="space-y-6">

            <!-- Active Profile + Live Preview Grid -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">

                <!-- Left: Active Profile Card -->
                <div class="xl:col-span-5 bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)] flex flex-col justify-between gap-5">
                    <div>
                        <div class="flex items-start justify-between gap-3 mb-4">
                            <div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold uppercase tracking-wider">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Aktif untuk Dokumen Baru
                                </span>
                                <h2 class="text-lg font-black text-gray-900 mt-2 leading-tight break-words">{{ $activeProfile->mother_company_name }}</h2>
                                <p class="text-xs font-semibold text-gray-500 break-words">{{ $activeProfile->company_name }}</p>
                            </div>
                            <div class="shrink-0 bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 flex items-center justify-center min-w-[96px] min-h-[56px]">
                                @if($activeProfile->logo_url)
                                    <img src="{{ $activeProfile->logo_url }}" alt="{{ $activeProfile->mother_company_name }}"
                                         class="object-contain w-auto max-w-[120px]"
                                         style="max-height: {{ min(44, (int) $activeProfile->logo_max_height_web) }}px;">
                                @else
                                    <span class="text-[10px] font-bold text-gray-400">Tanpa Logo</span>
                                @endif
                            </div>
                        </div>

                        <dl class="grid grid-cols-2 gap-3 text-xs">
                            <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                                <dt class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Label Standar</dt>
                                <dd class="font-bold text-gray-800 mt-0.5 break-words">{{ $activeProfile->display_standards_label }}</dd>
                            </div>
                            <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                                <dt class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Tinggi Logo PDF / Web</dt>
                                <dd class="font-mono font-bold text-gray-800 mt-0.5">{{ $activeProfile->logo_max_height_pdf }}px / {{ $activeProfile->logo_max_height_web }}px</dd>
                            </div>
                            <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                                <dt class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Berlaku Sejak</dt>
                                <dd class="font-bold text-gray-800 mt-0.5">{{ $activeProfile->effective_from?->format('d M Y') ?? '-' }}</dd>
                            </div>
                            <div class="p-3 rounded-xl bg-gray-50 border border-gray-100">
                                <dt class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Dokumen Terikat</dt>
                                <dd class="font-bold text-spv-blue mt-0.5">{{ number_format($activeProfile->referenced_count) }} dokumen</dd>
                            </div>
                        </dl>

                        @if($activeProfile->company_address)
                            <div class="mt-3 p-3 rounded-xl bg-gray-50 border border-gray-100 text-xs">
                                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Alamat Kop Surat</div>
                                <div class="text-gray-700 mt-0.5">{{ $activeProfile->company_address }}</div>
                            </div>
                        @endif
                    </div>

                    <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-100 flex items-start gap-2.5 text-[11px] text-blue-900">
                        <i class="ph-fill ph-lock-key text-base text-spv-blue shrink-0 mt-0.5"></i>
                        <p class="leading-relaxed">
                            <strong>Jaminan Histori Permanen:</strong> Saat Anda menambah atau mengaktifkan mother company baru, seluruh PDF, Berita Acara, dan Gate Pass lama yang sudah terbit <strong>tidak akan berubah sedikitpun</strong>.
                        </p>
                    </div>
                </div>

                <!-- Right: Live Preview (Web Header + PDF Kop Surat) -->
                <div class="xl:col-span-7 bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)] space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                                <i class="ph-bold ph-eye text-spv-blue"></i>
                                Simulasi Render Web & Kop Surat PDF
                            </h3>
                            <p class="text-[11px] text-gray-500">Pastikan logo proporsional dan nama perusahaan tidak saling menumpuk.</p>
                        </div>
                        <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-800 text-[11px] font-bold cursor-pointer select-none">
                            <input type="checkbox" x-model="stressTestLongName" class="rounded border-amber-300 text-amber-600 focus:ring-amber-500">
                            Uji Nama Panjang
                        </label>
                    </div>

                    <!-- Preview 1: PDF Kop Surat -->
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                        <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                            <i class="ph-bold ph-file-pdf text-red-500"></i>
                            Preview Header PDF / Print Form (Layout Tabel Fleksibel)
                        </div>
                        <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-4 overflow-hidden">
                            <table class="w-full border-collapse">
                                <tr>
                                    <td class="align-middle pr-3" style="word-break: break-word; overflow-wrap: break-word;">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-gray-400"
                                             x-text="stressTestLongName ? 'PT. SOUTH PACIFIC VISCOSE — GLOBAL INDUSTRIAL HOLDINGS & MANUFACTURING GROUP TBK.' : activeCompany"></div>
                                        <div class="text-sm font-black text-[#1d3f72] leading-snug mt-0.5">
                                            BERITA ACARA & LAPORAN INSPEKSI
                                        </div>
                                        <div class="text-[10px] text-gray-500 mt-0.5"
                                             x-text="(stressTestLongName ? 'Nusantara International Strategic Fiber & Chemical Holdings Corporation' : activeMotherDisplay) + (activeAddress ? ' • ' + activeAddress : '')"></div>
                                    </td>
                                    <td class="align-middle text-right shrink-0" style="width: 145px;">
                                        <template x-if="activeLogo">
                                            <img :src="activeLogo" alt="Logo Preview"
                                                 style="width: auto; height: auto; max-width: 135px; display: inline-block; object-fit: contain;"
                                                 :style="'max-height:' + activePdfH + 'px'">
                                        </template>
                                        <template x-if="!activeLogo">
                                            <div class="inline-flex items-center justify-center px-3 py-2 rounded border border-dashed border-gray-300 text-[10px] text-gray-400">LOGO</div>
                                        </template>
                                    </td>
                                </tr>
                            </table>
                            <div class="border-t-2 border-[#1d3f72] mt-3 pt-2 flex items-center justify-between text-[10px] text-gray-500">
                                <span x-text="stressTestLongName ? 'Standards: Nusantara International Strategic Fiber Holdings Standards' : activeStandards"></span>
                                <span class="font-mono">DOC-REF: SPV/2026/0001</span>
                            </div>
                        </div>
                    </div>

                    <!-- Preview 2: Web Sidebar/Header -->
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                        <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                            <i class="ph-bold ph-browser text-spv-blue"></i>
                            Preview Header Website / Login
                        </div>
                        <div class="bg-white rounded-lg border border-gray-200 shadow-sm px-4 py-3 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3 min-w-0">
                                <template x-if="activeLogo">
                                    <img :src="activeLogo" alt="Logo Web"
                                         class="w-auto object-contain shrink-0 max-w-[140px]"
                                         :style="'max-height:' + activeWebH + 'px'">
                                </template>
                                <div class="h-7 w-px bg-gray-200 shrink-0"></div>
                                <div class="min-w-0">
                                    <div class="text-xs font-black text-gray-900 truncate">{{ $appName }}</div>
                                    <div class="text-[10px] text-gray-500 leading-tight break-words"
                                         x-text="stressTestLongName ? 'Member of Nusantara International Strategic Fiber & Chemical Holdings' : ('Member of ' + activeMotherDisplay)"></div>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold shrink-0">Online</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- History Table of Company Profiles -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)] overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Riwayat Profil Perusahaan & Mother Company</h3>
                        <p class="text-[11px] text-gray-500">Profil yang sudah dipakai oleh dokumen terbit otomatis terkunci (tidak bisa diubah/dihapus).</p>
                    </div>
                    <button type="button" @click="showNewProfileModal = true"
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-spv-blue text-xs font-bold transition-colors shrink-0">
                        <i class="ph-bold ph-plus"></i>
                        Tambah Profil Baru
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/80 border-b border-gray-100 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                <th class="px-6 py-3">Logo</th>
                                <th class="px-4 py-3">Mother Company & Perusahaan</th>
                                <th class="px-4 py-3">Dimensi / Max Render</th>
                                <th class="px-4 py-3">Efektif Sejak</th>
                                <th class="px-4 py-3">Dokumen Terikat</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs">
                            @foreach($companyProfiles as $profile)
                                <tr class="hover:bg-gray-50/70 transition-colors {{ $profile->is_active ? 'bg-blue-50/20' : '' }}">
                                    <td class="px-6 py-3.5">
                                        <div class="w-24 h-12 rounded-lg bg-white border border-gray-200 flex items-center justify-center p-1.5">
                                            @if($profile->logo_url)
                                                <img src="{{ $profile->logo_url }}" alt="{{ $profile->mother_company_name }}" class="max-h-9 max-w-full object-contain">
                                            @else
                                                <span class="text-[10px] text-gray-400 font-semibold">No Logo</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="font-bold text-gray-900">{{ $profile->mother_company_name }}</div>
                                        <div class="text-[11px] text-gray-500">{{ $profile->company_name }}</div>
                                        <div class="text-[10px] font-mono text-gray-400 mt-0.5">{{ $profile->profile_code }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 text-[11px] text-gray-600">
                                        <div class="font-mono font-semibold">
                                            {{ $profile->logo_width_px && $profile->logo_height_px ? "{$profile->logo_width_px}×{$profile->logo_height_px} px" : '-' }}
                                        </div>
                                        <div class="text-[10px] text-gray-400">PDF: {{ $profile->logo_max_height_pdf }}px • Web: {{ $profile->logo_max_height_web }}px</div>
                                    </td>
                                    <td class="px-4 py-3.5 text-[11px] text-gray-700 whitespace-nowrap">
                                        {{ $profile->effective_from?->format('d M Y H:i') ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 text-[11px] font-bold">
                                            @if($profile->referenced_count > 0)
                                                <i class="ph-fill ph-lock-simple text-amber-600"></i>
                                            @endif
                                            {{ number_format($profile->referenced_count) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if($profile->is_active)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span> Aktif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-gray-100 text-gray-600 text-[10px] font-bold uppercase">
                                                Arsip
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            @if(! $profile->is_active)
                                                <form action="{{ route('settings.system.profiles.activate', $profile) }}" method="POST"
                                                      onsubmit="return confirm('Aktifkan profil {{ addslashes($profile->mother_company_name) }} untuk dokumen BARU? Dokumen lama tetap memakai profil aslinya.');">
                                                    @csrf
                                                    <button type="submit"
                                                            class="px-3 py-1.5 rounded-lg bg-spv-blue hover:bg-blue-800 text-white text-[11px] font-bold transition-colors">
                                                        Aktifkan
                                                    </button>
                                                </form>
                                            @endif
                                            @if($profile->referenced_count === 0)
                                                <button type="button"
                                                        @click="openEditModal(@js([
                                                            'updateUrl' => route('settings.system.profiles.update', $profile),
                                                            'mother_company_name' => $profile->mother_company_name,
                                                            'mother_company_display' => $profile->mother_company_display,
                                                            'company_name' => $profile->company_name,
                                                            'company_short_name' => $profile->company_short_name,
                                                            'standards_label' => $profile->standards_label,
                                                            'company_tagline' => $profile->company_tagline,
                                                            'company_address' => $profile->company_address,
                                                            'company_phone' => $profile->company_phone,
                                                            'company_email' => $profile->company_email,
                                                            'company_website' => $profile->company_website,
                                                            'document_footer_text' => $profile->document_footer_text,
                                                            'notes' => $profile->notes,
                                                            'logo_max_height_pdf' => $profile->logo_max_height_pdf,
                                                            'logo_max_height_web' => $profile->logo_max_height_web,
                                                            'logo_url' => $profile->logo_url,
                                                        ]))"
                                                        class="px-3 py-1.5 rounded-lg border border-gray-200 hover:bg-gray-100 text-gray-700 text-[11px] font-bold transition-colors">
                                                    Edit
                                                </button>
                                            @else
                                                <span class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200/70 text-amber-700 text-[10px] font-bold"
                                                      title="Terkunci karena sudah dipakai oleh dokumen terbit">
                                                    Terkunci
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- FORM PARAMETER SISTEM (TAB 2 & TAB 3)                           -->
        <!-- =============================================================== -->
        <form action="{{ route('settings.system.update') }}" method="POST" x-show="tab === 'general' || tab === 'documents'" x-cloak>
            @csrf
            @method('PUT')

            <!-- TAB 2: UMUM & OPERASIONAL -->
            <div x-show="tab === 'general'" class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- Identitas Aplikasi & Warehouse -->
                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)] space-y-4">
                    <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-spv-blue flex items-center justify-center">
                            <i class="ph-fill ph-app-window text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">Identitas Aplikasi & Warehouse</h3>
                            <p class="text-[11px] text-gray-500">Nama aplikasi dan lokasi operasional utama.</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Nama Aplikasi <span class="text-red-500">*</span></label>
                        <input type="text" name="app_name" value="{{ old('app_name', $appName) }}" required
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Nama Perusahaan Default (Sinkron Profil Aktif) <span class="text-red-500">*</span></label>
                        <input type="text" name="company_name" value="{{ old('company_name', $companyNameSetting) }}" required
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                        <p class="text-[10px] text-gray-400 mt-1">Untuk mengganti mother company & logo beserta histori dokumen, gunakan tab <strong>Identitas & Branding</strong>.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Nama Warehouse Utama <span class="text-red-500">*</span></label>
                        <input type="text" name="warehouse_default_name" value="{{ old('warehouse_default_name', $warehouseName) }}" required
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Daftar Lokasi Staging Warehouse Internal <span class="text-red-500">*</span></label>
                        <input type="text" name="warehouse_locations" value="{{ old('warehouse_locations', $locationsStr) }}" required
                               placeholder="Pisahkan dengan koma: Atas, Tengah, Bawah"
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Komoditas Produk Kargo <span class="text-red-500">*</span></label>
                        <input type="text" name="product_types" value="{{ old('product_types', $productsStr) }}" required
                               placeholder="Pisahkan dengan koma: Fiber, Sodium"
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Batas SLA Dwelling Time Truk (Jam)</label>
                        <input type="number" name="gate_sla_hours" value="{{ old('gate_sla_hours', $gateSlaHours) }}" min="1" max="168"
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                        <p class="text-[10px] text-gray-400 mt-1">Truk aktif yang berada di dalam SPV melebihi batas jam ini akan memicu alert merah di Gate Entry, Inbound, Weighbridge, dan Dashboard (default: 16 jam).</p>
                    </div>
                </div>

                <!-- Shortcut Master Data & Opsi Dinamis -->
                <div class="space-y-6">
                    <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)] space-y-3">
                        <h3 class="text-sm font-bold text-gray-900 mb-2">Pintasan Modul Master Data</h3>
                        <a href="{{ route('settings.external-warehouses.index') }}"
                           class="p-3.5 rounded-xl bg-blue-50/70 hover:bg-blue-50 border border-blue-200/70 flex items-center justify-between gap-3 transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-spv-blue text-white flex items-center justify-center shrink-0">
                                    <i class="ph-bold ph-warehouse"></i>
                                </div>
                                <div>
                                    <div class="text-xs font-bold text-gray-900">Master Data Warehouse Eksternal</div>
                                    <div class="text-[11px] text-gray-500">Rekanan PT logistik, depo, kontak PIC.</div>
                                </div>
                            </div>
                            <i class="ph-bold ph-arrow-right text-spv-blue"></i>
                        </a>
                        <a href="{{ route('settings.product-variants.index') }}"
                           class="p-3.5 rounded-xl bg-emerald-50/70 hover:bg-emerald-50 border border-emerald-200/70 flex items-center justify-between gap-3 transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                                    <i class="ph-bold ph-tag"></i>
                                </div>
                                <div>
                                    <div class="text-xs font-bold text-gray-900">Master Varian & Spesifikasi Produk</div>
                                    <div class="text-[11px] text-gray-500">Production Type Fiber, Yarn, Sodium, Sliver.</div>
                                </div>
                            </div>
                            <i class="ph-bold ph-arrow-right text-emerald-700"></i>
                        </a>
                    </div>

                    <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)] space-y-4">
                        <div class="flex items-center gap-2.5 pb-3 border-b border-gray-100">
                            <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center">
                                <i class="ph-fill ph-sliders-horizontal text-lg"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900">Opsi Waktu / Shift & Cuaca</h3>
                                <p class="text-[11px] text-gray-500">Format 1 baris: <code class="px-1 bg-gray-100 rounded">value|label|icon</code></p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Opsi Waktu / Shift</label>
                                <textarea name="waktu_options_text" rows="5"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-mono no-uppercase focus:border-spv-blue focus:ring-spv-blue">{{ old('waktu_options_text', $waktuOptionsText ?? '') }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Opsi Cuaca Shipment</label>
                                <textarea name="cuaca_options_text" rows="5"
                                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-mono no-uppercase focus:border-spv-blue focus:ring-spv-blue">{{ old('cuaca_options_text', $cuacaOptionsText ?? '') }}</textarea>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Opsi Cuaca Checklist Sodium & Truk (pisahkan koma)</label>
                            <input type="text" name="cuaca_checklist_options" value="{{ old('cuaca_checklist_options', $cuacaChecklistText ?? '') }}"
                                class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs focus:border-spv-blue focus:ring-spv-blue"
                                placeholder="HUJAN LEBAT, HUJAN GERIMIS, KERING">
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: GATE PASS & EKSPOR -->
            <div x-show="tab === 'documents'" class="space-y-6">
                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)]">
                    <div class="flex items-center gap-3 pb-4 mb-5 border-b border-gray-100">
                        <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center">
                            <i class="ph-fill ph-hash text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-900">Penomoran Seri Gate Pass (Auto-Generate)</h3>
                            <p class="text-[11px] text-gray-500">Preview nomor akan diperbarui otomatis saat Anda mengetik.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Fiber -->
                        <div class="p-4 rounded-xl bg-blue-50/40 border border-blue-100 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-extrabold text-spv-blue uppercase tracking-wider">FIBER</span>
                                <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-white border border-blue-200 text-spv-blue"
                                      x-text="'Preview: ' + padNum(gp.fiberPrefix, gp.fiberNext, gp.fiberDigits)"></span>
                            </div>
                            <div class="grid grid-cols-3 gap-2.5">
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-600 mb-1">Prefix</label>
                                    <input type="text" name="gate_pass_fiber_prefix" x-model="gp.fiberPrefix" maxlength="10" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-600 mb-1">Angka Berikutnya</label>
                                    <input type="number" name="gate_pass_fiber_next_number" x-model="gp.fiberNext" min="1" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-600 mb-1">Digit</label>
                                    <input type="number" name="gate_pass_fiber_digits" x-model="gp.fiberDigits" min="1" max="10" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono">
                                </div>
                            </div>
                        </div>

                        <!-- Sodium -->
                        <div class="p-4 rounded-xl bg-emerald-50/40 border border-emerald-100 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-extrabold text-emerald-800 uppercase tracking-wider">SODIUM</span>
                                <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-white border border-emerald-200 text-emerald-700"
                                      x-text="'Preview: ' + padNum(gp.sodiumPrefix, gp.sodiumNext, gp.sodiumDigits)"></span>
                            </div>
                            <div class="grid grid-cols-3 gap-2.5">
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-600 mb-1">Prefix</label>
                                    <input type="text" name="gate_pass_sodium_prefix" x-model="gp.sodiumPrefix" maxlength="10" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-600 mb-1">Angka Berikutnya</label>
                                    <input type="number" name="gate_pass_sodium_next_number" x-model="gp.sodiumNext" min="1" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-600 mb-1">Digit</label>
                                    <input type="number" name="gate_pass_sodium_digits" x-model="gp.sodiumDigits" min="1" max="10" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono">
                                </div>
                            </div>
                        </div>

                        <!-- Yarn -->
                        <div class="p-4 rounded-xl bg-purple-50/40 border border-purple-100 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-extrabold text-purple-800 uppercase tracking-wider">YARN</span>
                                <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-white border border-purple-200 text-purple-700"
                                      x-text="'Preview: ' + padNum(gp.yarnPrefix, gp.yarnNext, gp.yarnDigits)"></span>
                            </div>
                            <div class="grid grid-cols-3 gap-2.5">
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-600 mb-1">Prefix</label>
                                    <input type="text" name="gate_pass_yarn_prefix" x-model="gp.yarnPrefix" maxlength="10" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-600 mb-1">Angka Berikutnya</label>
                                    <input type="number" name="gate_pass_yarn_next_number" x-model="gp.yarnNext" min="1" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-600 mb-1">Digit</label>
                                    <input type="number" name="gate_pass_yarn_digits" x-model="gp.yarnDigits" min="1" max="10" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono">
                                </div>
                            </div>
                        </div>

                        <!-- Sliver -->
                        <div class="p-4 rounded-xl bg-amber-50/40 border border-amber-100 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-extrabold text-amber-800 uppercase tracking-wider">SLIVER</span>
                                <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-white border border-amber-200 text-amber-700"
                                      x-text="'Preview: ' + padNum(gp.sliverPrefix, gp.sliverNext, gp.sliverDigits)"></span>
                            </div>
                            <div class="grid grid-cols-3 gap-2.5">
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-600 mb-1">Prefix</label>
                                    <input type="text" name="gate_pass_sliver_prefix" x-model="gp.sliverPrefix" maxlength="10" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-600 mb-1">Angka Berikutnya</label>
                                    <input type="number" name="gate_pass_sliver_next_number" x-model="gp.sliverNext" min="1" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono font-bold">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-gray-600 mb-1">Digit</label>
                                    <input type="number" name="gate_pass_sliver_digits" x-model="gp.sliverDigits" min="1" max="10" class="w-full px-3 py-2 bg-white border border-gray-200 rounded-xl text-xs font-mono">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_2px_10px_rgba(40,84,145,0.04)] grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1.5">Pola Format Berkas Batch ZIP <span class="text-red-500">*</span></label>
                        <input type="text" name="zip_naming_format" value="{{ old('zip_naming_format', $zipFormat) }}" required
                               class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none transition-all">
                        <p class="text-[10px] text-gray-400 mt-1">Tag tersedia: <code class="font-bold text-spv-blue">{NOMOR_CONTAINER}</code>, <code class="font-bold text-spv-blue">{TIMESTAMP}</code></p>
                    </div>
                    <label class="flex items-start gap-3 p-4 rounded-xl bg-gray-50 border border-gray-200/70 cursor-pointer hover:bg-blue-50/20 transition-colors">
                        <input type="checkbox" name="watermark_evidence" value="1" {{ $watermark ? 'checked' : '' }}
                               class="mt-1 rounded text-spv-blue focus:ring-spv-blue w-4 h-4 border-gray-300">
                        <div>
                            <p class="text-xs font-bold text-gray-800">Sertakan Watermark WIB & Metadata pada Ekspor PDF</p>
                            <p class="text-[11px] text-gray-500 mt-0.5">Menyematkan tanggal, waktu WIB, nomor kontainer, dan identitas petugas pada cetakan PDF.</p>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Sticky Save Footer for General & Documents Tabs -->
            <div class="mt-6 flex items-center justify-end">
                <button type="submit"
                        class="w-full sm:w-auto flex items-center justify-center gap-2 bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold px-6 py-3 rounded-xl shadow-[0_4px_12px_rgba(40,84,145,0.25)] hover:-translate-y-0.5 transition-all">
                    <i class="ph-bold ph-floppy-disk text-base"></i>
                    Simpan Seluruh Parameter ke Database
                </button>
            </div>
        </form>

        <!-- =============================================================== -->
        <!-- MODAL: TAMBAH / GANTI PROFIL MOTHER COMPANY BARU                -->
        <!-- =============================================================== -->
        <div x-show="showNewProfileModal" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/50 backdrop-blur-sm"
             @keydown.escape.window="showNewProfileModal = false">
            <div @click.outside="showNewProfileModal = false"
                 class="bg-white rounded-3xl shadow-2xl border border-gray-100 w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden">

                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                    <div>
                        <h3 class="text-base font-black text-gray-900">Profil Mother Company Baru</h3>
                        <p class="text-[11px] text-gray-500">Dokumen lama tetap terkunci pada profil sebelumnya dan tidak akan berubah.</p>
                    </div>
                    <button type="button" @click="showNewProfileModal = false" class="w-8 h-8 rounded-xl hover:bg-gray-200/70 flex items-center justify-center text-gray-500">
                        <i class="ph-bold ph-x text-lg"></i>
                    </button>
                </div>

                <form action="{{ route('settings.system.profiles.store') }}" method="POST" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-6 space-y-5">
                    @csrf

                    <!-- Mini Live PDF Preview Inside Modal -->
                    <div class="rounded-2xl border border-blue-100 bg-blue-50/30 p-4">
                        <div class="text-[10px] font-bold text-spv-blue uppercase tracking-wider mb-2">Live Preview Kop Surat PDF</div>
                        <div class="bg-white rounded-xl border border-gray-200 p-3.5">
                            <table class="w-full border-collapse">
                                <tr>
                                    <td class="align-middle pr-3" style="word-break: break-word; overflow-wrap: break-word;">
                                        <div class="text-[10px] font-bold uppercase text-gray-400" x-text="newCompany || 'PT. South Pacific Viscose'"></div>
                                        <div class="text-xs font-black text-[#1d3f72]">BERITA ACARA & LAPORAN INSPEKSI</div>
                                        <div class="text-[10px] text-gray-500" x-text="(newMotherDisplay || newMother || 'Nama Mother Company') + (newAddress ? ' • ' + newAddress : '')"></div>
                                    </td>
                                    <td class="align-middle text-right" style="width: 140px;">
                                        <template x-if="newLogoPreview">
                                            <img :src="newLogoPreview" alt="Preview" style="width: auto; height: auto; max-width: 130px; display: inline-block; object-fit: contain;" :style="'max-height:' + newPdfH + 'px'">
                                        </template>
                                        <template x-if="!newLogoPreview">
                                            <span class="inline-block px-3 py-2 rounded border border-dashed border-gray-300 text-[10px] text-gray-400">Preview Logo</span>
                                        </template>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Nama Mother Company Baru <span class="text-red-500">*</span></label>
                            <input type="text" name="mother_company_name" x-model="newMother" required placeholder="Misal: Nusantara Fiber Group"
                                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Nama Tampilan / Grup (Opsional)</label>
                            <input type="text" name="mother_company_display" x-model="newMotherDisplay" placeholder="Misal: Nusantara Fiber Holdings Ltd."
                                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Nama Entitas Perusahaan <span class="text-red-500">*</span></label>
                            <input type="text" name="company_name" x-model="newCompany" required
                                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Singkatan Perusahaan</label>
                            <input type="text" name="company_short_name" value="{{ old('company_short_name', $activeProfile->company_short_name ?? 'PT. SPV') }}" placeholder="PT. SPV"
                                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Label Standar Inspeksi</label>
                            <input type="text" name="standards_label" x-model="newStandards" placeholder="Otomatis: [Mother Company] Standards"
                                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Tagline (Opsional)</label>
                            <input type="text" name="company_tagline" x-model="newTagline" placeholder="Misal: Sustainable by nature"
                                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none">
                        </div>
                    </div>

                    <!-- Logo Upload Dropzone + Height Sliders -->
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                        <div class="md:col-span-7">
                            <label class="block text-xs font-bold text-gray-700 mb-1">Upload Logo Mother Company</label>
                            <label class="flex flex-col items-center justify-center p-5 rounded-2xl border-2 border-dashed border-gray-300 bg-gray-50 hover:bg-blue-50/40 hover:border-spv-blue cursor-pointer transition-all text-center">
                                <i class="ph-bold ph-upload-simple text-2xl text-spv-blue mb-1"></i>
                                <span class="text-xs font-bold text-gray-700" x-text="newLogoName || 'Klik untuk pilih file logo'"></span>
                                <span class="text-[10px] text-gray-400 mt-1">PNG transparan (disarankan) / JPG / WEBP • Maks 2 MB • Rasio lanskap ideal 2.5:1 s/d 5:1</span>
                                <span class="text-[10px] font-mono text-emerald-700 mt-1" x-show="newLogoDims" x-text="'Terdeteksi: ' + newLogoDims + ' (otomatis dioptimalkan untuk PDF)'"></span>
                                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="hidden" @change="onNewLogoChange($event)">
                            </label>
                        </div>
                        <div class="md:col-span-5 space-y-4 p-4 rounded-2xl bg-gray-50 border border-gray-200">
                            <div>
                                <div class="flex justify-between text-[11px] font-bold text-gray-700 mb-1">
                                    <span>Tinggi Logo PDF</span>
                                    <span class="font-mono text-spv-blue" x-text="newPdfH + ' px'"></span>
                                </div>
                                <input type="range" name="logo_max_height_pdf" min="24" max="64" x-model="newPdfH" class="w-full accent-spv-blue">
                            </div>
                            <div>
                                <div class="flex justify-between text-[11px] font-bold text-gray-700 mb-1">
                                    <span>Tinggi Logo Web</span>
                                    <span class="font-mono text-spv-blue" x-text="newWebH + ' px'"></span>
                                </div>
                                <input type="range" name="logo_max_height_web" min="20" max="56" x-model="newWebH" class="w-full accent-spv-blue">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-700 mb-1">Alamat Kop Surat</label>
                            <textarea name="company_address" rows="2" x-model="newAddress"
                                      class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue focus:border-spv-blue outline-none"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Telepon</label>
                            <input type="text" name="company_phone" value="{{ old('company_phone') }}"
                                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Email</label>
                            <input type="email" name="company_email" value="{{ old('company_email') }}"
                                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Website</label>
                            <input type="text" name="company_website" value="{{ old('company_website') }}" placeholder="https://..."
                                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Tanggal Efektif</label>
                            <input type="datetime-local" name="effective_from" value="{{ old('effective_from', now()->format('Y-m-d\TH:i')) }}"
                                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-700 mb-1">Teks Footer Dokumen PDF</label>
                            <input type="text" name="document_footer_text" value="{{ old('document_footer_text', $activeProfile->document_footer_text ?? '') }}"
                                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-700 mb-1">Catatan Perubahan (Audit)</label>
                            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Misal: Akuisisi per tanggal ..."
                                   class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                    </div>

                    <label class="flex items-center gap-3 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 cursor-pointer">
                        <input type="checkbox" name="activate_now" value="1" checked class="rounded border-emerald-300 text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                        <span class="text-xs font-bold text-emerald-900">Langsung aktifkan profil ini untuk seluruh dokumen baru (dokumen lama tidak berubah)</span>
                    </label>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                        <button type="button" @click="showNewProfileModal = false" class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 hover:bg-gray-50">Batal</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-spv-blue hover:bg-blue-800 text-white text-xs font-bold shadow-sm inline-flex items-center gap-2">
                            <i class="ph-bold ph-floppy-disk"></i>
                            Simpan Profil Perusahaan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- MODAL: EDIT PROFIL (HANYA JIKA BELUM DIPAKAI DOKUMEN TERBIT)    -->
        <!-- =============================================================== -->
        <div x-show="showEditModal" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/50 backdrop-blur-sm"
             @keydown.escape.window="showEditModal = false">
            <div @click.outside="showEditModal = false"
                 class="bg-white rounded-3xl shadow-2xl border border-gray-100 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                    <h3 class="text-base font-black text-gray-900">Edit Profil Perusahaan (Belum Terpakai)</h3>
                    <button type="button" @click="showEditModal = false" class="w-8 h-8 rounded-xl hover:bg-gray-200/70 flex items-center justify-center text-gray-500">
                        <i class="ph-bold ph-x text-lg"></i>
                    </button>
                </div>
                <form :action="editAction" method="POST" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Mother Company <span class="text-red-500">*</span></label>
                            <input type="text" name="mother_company_name" x-model="editMother" required class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Nama Tampilan / Grup</label>
                            <input type="text" name="mother_company_display" x-model="editMotherDisplay" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Nama Perusahaan <span class="text-red-500">*</span></label>
                            <input type="text" name="company_name" x-model="editCompany" required class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Label Standar</label>
                            <input type="text" name="standards_label" x-model="editStandards" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Tinggi Logo PDF (px)</label>
                            <input type="number" name="logo_max_height_pdf" x-model="editPdfH" min="24" max="64" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Tinggi Logo Web (px)</label>
                            <input type="number" name="logo_max_height_web" x-model="editWebH" min="20" max="56" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-700 mb-1">Ganti Logo (Opsional)</label>
                            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="w-full text-xs">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-bold text-gray-700 mb-1">Alamat</label>
                            <textarea name="company_address" rows="2" x-model="editAddress" class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs"></textarea>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100">
                        <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-700">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-spv-blue text-white text-xs font-bold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

    </div>

</x-layout>
