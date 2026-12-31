<x-layout title="Mode Darurat & Dokumen Manual">
    <div class="space-y-6 animate-fade-in">
        {{-- Header --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold mb-2">
                    <i class="ph ph-warning-circle text-sm"></i>
                    CONTINGENCY / ARSIP MANUAL TANPA STAMPING ULANG
                </div>
                <h1 class="text-2xl font-bold text-slate-900">Mode Darurat &amp; Dokumen Manual</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Unggah hasil scan/foto formulir kertas selama gangguan sistem agar data tetap tercatat di SPV-Track
                    <strong>tanpa melakukan digital stamping ulang</strong> (waktu kejadian kertas dipisahkan dari waktu unggah server).
                </p>
            </div>
        </div>

        {{-- Alerts --}}
        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 flex items-start gap-2">
                <i class="ph ph-check-circle text-lg mt-0.5"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('warning'))
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 flex items-start gap-2">
                <i class="ph ph-warning text-lg mt-0.5"></i>
                <span>{{ session('warning') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 flex items-start gap-2">
                <i class="ph ph-x-circle text-lg mt-0.5"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <div class="font-semibold mb-1">Periksa kembali input Anda:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Stat Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs font-medium text-slate-500">Periode Darurat Terbuka</div>
                <div class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['open_periods'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs font-medium text-slate-500">Dokumen Manual Aktif</div>
                <div class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['total_active'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs font-medium text-slate-500">Menunggu Cek Manager</div>
                <div class="text-2xl font-bold text-blue-700 mt-1">{{ $stats['pending_ack'] }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <div class="text-xs font-medium text-slate-500">Status Tidak Lengkap</div>
                <div class="text-2xl font-bold text-rose-600 mt-1">{{ $stats['incomplete'] }}</div>
            </div>
        </div>

        @php
            $user = auth()->user();
            $canManagePeriod = $user && in_array($user->role, ['superadmin', 'manager', 'admin'], true);
            $canUpload = $user && in_array($user->role, ['superadmin', 'admin', 'supervisor', 'manager'], true);
        @endphp

        {{-- Action Forms --}}
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            {{-- Form Buka Periode Darurat --}}
            @if($canManagePeriod)
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 bg-slate-50 flex items-center gap-2">
                        <i class="ph ph-siren text-amber-600 text-lg"></i>
                        <h2 class="font-semibold text-slate-800">1. Buka Periode Darurat</h2>
                    </div>
                    <form method="POST" action="{{ route('manual-emergency.periods.store') }}" enctype="multipart/form-data" class="p-5 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Periode Darurat <span class="text-red-500">*</span></label>
                            <input type="text" name="title" value="{{ old('title') }}" required placeholder="Contoh: Server Down 13 Des 2026"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#285491] focus:outline-none">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Lingkup Gangguan <span class="text-red-500">*</span></label>
                                <select name="scope" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#285491] focus:outline-none">
                                    @foreach(\App\Models\EmergencyPeriod::SCOPES as $key => $label)
                                        <option value="{{ $key }}" @selected(old('scope') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Detail Modul/Gudang (Opsional)</label>
                                <input type="text" name="scope_detail" value="{{ old('scope_detail') }}" placeholder="Misal: Gudang Eksternal A"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#285491] focus:outline-none">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Mulai Gangguan (WIB) <span class="text-red-500">*</span></label>
                                <input type="datetime-local" name="started_at" value="{{ old('started_at') }}" required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#285491] focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Selesai Gangguan (WIB) <span class="text-red-500">*</span></label>
                                <input type="datetime-local" name="ended_at" value="{{ old('ended_at') }}" required
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#285491] focus:outline-none">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Unggah (Default H+2)</label>
                                <input type="datetime-local" name="upload_deadline" value="{{ old('upload_deadline') }}"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#285491] focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Bukti Error / Log (Opsional)</label>
                                <input type="file" name="evidence_file" accept=".jpg,.jpeg,.png,.pdf,.txt,.log"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan Gangguan <span class="text-red-500">*</span></label>
                            <textarea name="reason" rows="2" required placeholder="Jelaskan penyebab gangguan (server down, jaringan putus, dsb.)"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#285491] focus:outline-none">{{ old('reason') }}</textarea>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                            <input type="checkbox" name="is_retroactive" value="1" @checked(old('is_retroactive')) class="rounded border-slate-300">
                            <span>Deklarasi retroaktif (dibuka setelah sistem pulih)</span>
                        </label>
                        <div>
                            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold transition">
                                <i class="ph ph-plus-circle"></i> Buka Periode Darurat
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Form Upload Dokumen Manual --}}
            @if($canUpload)
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 bg-slate-50 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <i class="ph ph-upload-simple text-[#285491] text-lg"></i>
                            <h2 class="font-semibold text-slate-800">2. Unggah Dokumen Manual (Scan/Foto)</h2>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[11px] font-bold">NO STAMP</span>
                    </div>
                    @if($openPeriods->isEmpty())
                        <div class="p-6 text-center text-sm text-slate-500">
                            <i class="ph ph-lock-key text-3xl text-slate-300 mb-2 block"></i>
                            Belum ada periode darurat aktif dalam batas waktu unggah.
                            <div class="text-xs mt-1">Buka periode darurat terlebih dahulu agar unggahan manual diizinkan.</div>
                        </div>
                    @else
                        <form method="POST" action="{{ route('manual-emergency.documents.store') }}" enctype="multipart/form-data" class="p-5 space-y-3">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Periode Darurat <span class="text-red-500">*</span></label>
                                    <select name="emergency_period_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        @foreach($openPeriods as $p)
                                            <option value="{{ $p->id }}" @selected(old('emergency_period_id') == $p->id)>
                                                {{ $p->title }} ({{ $p->started_at->format('d/m H:i') }}–{{ $p->ended_at->format('d/m H:i') }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Jenis Dokumen <span class="text-red-500">*</span></label>
                                    <select name="document_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        @foreach(\App\Models\ManualDocument::DOCUMENT_TYPES as $key => $label)
                                            <option value="{{ $key }}" @selected(old('document_type') === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Waktu Kejadian di Kertas (WIB) <span class="text-red-500">*</span></label>
                                    <input type="datetime-local" name="occurred_at" value="{{ old('occurred_at') }}" required
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. GP / No. Dokumen</label>
                                    <input type="text" name="document_number" value="{{ old('document_number') }}" placeholder="Contoh: F 175453"
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Container</label>
                                    <input type="text" name="container_no" value="{{ old('container_no') }}" placeholder="MSKU1234567"
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Seal</label>
                                    <input type="text" name="seal_no" value="{{ old('seal_no') }}"
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Plat Nomor</label>
                                    <input type="text" name="plate_no" value="{{ old('plate_no') }}"
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">No. Packing List</label>
                                    <input type="text" name="packing_list_no" value="{{ old('packing_list_no') }}"
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Customer</label>
                                    <input type="text" name="customer_name" value="{{ old('customer_name') }}"
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Penandatangan di Kertas</label>
                                    <input type="text" name="signer_name" value="{{ old('signer_name') }}" placeholder="Nama sesuai TTD basah"
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Lokasi Arsip Fisik (Box/Map)</label>
                                    <input type="text" name="physical_archive_location" value="{{ old('physical_archive_location') }}" placeholder="Map Darurat Des 2026"
                                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tempel ke Shipment Digital (Hybrid)</label>
                                    <select name="shipment_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        <option value="">— Tidak ditautkan —</option>
                                        @foreach($recentShipments as $s)
                                            <option value="{{ $s->id }}" @selected(old('shipment_id') == $s->id)>
                                                {{ $s->shipment_no ?: ('#'.$s->id) }} · {{ $s->nomor_container_atau_plat ?: '-' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kelengkapan Kertas <span class="text-red-500">*</span></label>
                                    <select name="completeness_status" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                        <option value="lengkap" @selected(old('completeness_status') === 'lengkap')>Lengkap &amp; Terbaca</option>
                                        <option value="tidak_lengkap" @selected(old('completeness_status') === 'tidak_lengkap')>Tidak Lengkap / Kurang Jelas</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">File Scan / Foto Dokumen (PDF/JPG/PNG, maks 15 MB) <span class="text-red-500">*</span></label>
                                <input type="file" name="document_file" required accept=".pdf,.jpg,.jpeg,.png"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan (Opsional)</label>
                                <textarea name="notes" rows="2" placeholder="Catatan tambahan jika ada bagian kosong atau Berita Acara"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('notes') }}</textarea>
                            </div>
                            <div>
                                <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#285491] hover:bg-[#1e4273] text-white text-sm font-semibold transition">
                                    <i class="ph ph-cloud-arrow-up"></i> Arsipkan Dokumen Manual
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        {{-- Daftar Periode Darurat --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="font-semibold text-slate-800">Daftar Periode Darurat</h2>
                <span class="text-xs text-slate-500">{{ $periods->count() }} periode</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3 text-left">Judul &amp; Alasan</th>
                            <th class="px-4 py-3 text-left">Lingkup</th>
                            <th class="px-4 py-3 text-left">Rentang Gangguan (WIB)</th>
                            <th class="px-4 py-3 text-left">Batas Unggah</th>
                            <th class="px-4 py-3 text-center">Dokumen</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($periods as $period)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-800">
                                        {{ $period->title }}
                                        @if($period->is_retroactive)
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold">RETROAKTIF</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-500 mt-0.5">{{ \Illuminate\Support\Str::limit($period->reason, 90) }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700">{{ $period->scopeLabel() }}</td>
                                <td class="px-4 py-3 text-xs text-slate-700 whitespace-nowrap">
                                    {{ $period->started_at->format('d/m/Y H:i') }}<br>
                                    <span class="text-slate-400">s/d</span> {{ $period->ended_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 whitespace-nowrap">{{ $period->upload_deadline->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 text-center text-xs">
                                    <span class="font-semibold text-slate-800">{{ $period->active_documents_count }}</span>
                                    <span class="text-slate-400">({{ $period->acknowledged_documents_count }} cek)</span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if($period->status === 'open')
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold">Terbuka</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold">Ditutup</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if($canManagePeriod && $period->status === 'open')
                                        <form method="POST" action="{{ route('manual-emergency.periods.close', $period) }}" class="inline" onsubmit="return confirm('Tutup periode darurat ini? Unggahan manual baru tidak akan diizinkan.');">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                                Tutup
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-slate-400 text-sm">Belum ada periode darurat yang dicatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Daftar Dokumen Manual --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <h2 class="font-semibold text-slate-800">Arsip Dokumen Manual</h2>
                <form method="GET" action="{{ route('manual-emergency.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari No GP / Container / Seal..."
                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <select name="document_type" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        <option value="">Semua Jenis</option>
                        @foreach(\App\Models\ManualDocument::DOCUMENT_TYPES as $key => $label)
                            <option value="{{ $key }}" @selected(request('document_type') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        <option value="">Semua Status</option>
                        <option value="active" @selected(request('status') === 'active')>Aktif</option>
                        <option value="pending_ack" @selected(request('status') === 'pending_ack')>Menunggu Cek Manager</option>
                        <option value="acknowledged" @selected(request('status') === 'acknowledged')>Sudah Diperiksa</option>
                        <option value="incomplete" @selected(request('status') === 'incomplete')>Tidak Lengkap</option>
                        <option value="voided" @selected(request('status') === 'voided')>VOID</option>
                    </select>
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#285491] text-white text-xs font-semibold">Filter</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3 text-left">Sumber / Jenis</th>
                            <th class="px-4 py-3 text-left">Nomor &amp; Identitas</th>
                            <th class="px-4 py-3 text-left">Waktu Kejadian vs Unggah</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($documents as $doc)
                            <tr class="hover:bg-slate-50/70 {{ $doc->isVoided() ? 'opacity-60' : '' }}">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">MANUAL</span>
                                        <span class="font-semibold text-slate-800">{{ $doc->typeLabel() }}</span>
                                    </div>
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $doc->period?->title }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-semibold text-slate-800">{{ $doc->document_number ?: 'Tanpa Nomor' }}</div>
                                    <div class="text-slate-500">
                                        Cont: {{ $doc->container_no ?: '-' }} · Seal: {{ $doc->seal_no ?: '-' }} · Plat: {{ $doc->plate_no ?: '-' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap">
                                    <div><span class="text-slate-400">Kertas:</span> <strong>{{ $doc->occurred_at->format('d/m/Y H:i') }}</strong></div>
                                    <div><span class="text-slate-400">Unggah:</span> {{ $doc->recorded_at->format('d/m/Y H:i') }} WIB</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if($doc->isVoided())
                                        <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-semibold">VOID</span>
                                    @elseif($doc->isAcknowledged())
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-semibold">Sudah Diperiksa</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 font-semibold">Menunggu Cek</span>
                                    @endif
                                    @if($doc->completeness_status === 'tidak_lengkap')
                                        <span class="ml-1 px-2 py-0.5 rounded-full bg-orange-100 text-orange-700 font-semibold">Tidak Lengkap</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('manual-emergency.show', $doc) }}" class="text-xs font-semibold text-[#285491] hover:underline">Detail</a>
                                    <a href="{{ route('manual-emergency.download', $doc) }}" class="text-xs font-semibold text-slate-600 hover:underline">Unduh</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400 text-sm">Belum ada dokumen manual yang diunggah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($documents->hasPages())
                <div class="px-5 py-3 border-t border-slate-100">
                    {{ $documents->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layout>
