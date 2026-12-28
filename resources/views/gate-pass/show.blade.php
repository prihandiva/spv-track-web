<x-layout :title="'Gate Pass: ' . ($gatePass?->gate_pass_no ?: ($shipment->packing_list_no ?: 'Shipment #' . $shipment->id))">

    @php
        $user = auth()->user();
        $canSign = $user && $user->canSignGatePass();
        $hasSignerProfile = $user && $user->hasCompleteSignerProfile();
        $isApproved = $gatePass && $gatePass->isApproved();

        $selectedChecklist = old('checklist_items', $gatePass?->checklist_items ?? $defaults['checklist_items']);
        $toVal = old('to_recipient', $gatePass?->to_recipient ?? $defaults['to_recipient']);
        $truckVal = old('truck_no', $gatePass?->truck_no ?? $defaults['truck_no']);
        $driverVal = old('driver_name', $gatePass?->driver_name ?? $defaults['driver_name']);
        $qtyVal = old('qty', $gatePass?->qty ?? $defaults['qty']);
        $unitVal = old('unit', $gatePass?->unit ?? $defaults['unit']);
        $descTextVal = old('description_text', implode("\n", $gatePass?->description_lines ?? $defaults['description_lines']));
        $purposeVal = old('purpose', $gatePass?->purpose ?? $defaults['purpose']);
        $remarksVal = old('remarks', $gatePass?->remarks ?? $defaults['remarks']);
    @endphp

    <!-- Header -->
    <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-5 lg:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-start sm:items-center gap-3">
                <a href="{{ route('gate-pass.index') }}"
                   class="flex items-center justify-center w-10 h-10 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-spv-blue text-gray-600 hover:text-spv-blue transition-all shrink-0">
                    <i class="ph-bold ph-arrow-left text-lg"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-black text-gray-800">
                            SURAT JALAN / GATE PASS
                        </h1>
                        @if($gatePass?->gate_pass_no)
                            <span class="px-2.5 py-0.5 rounded-lg text-xs font-mono font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                {{ $gatePass->gate_pass_no }}
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                Menunggu Nomor &amp; Approval
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-gray-500 mt-1">
                        Shipment #{{ $shipment->id }} &bull; Produk: <strong class="uppercase">{{ $shipment->jenis_produk }}</strong>
                        @if($shipment->variant_display_label)
                            &bull; Varian: <strong class="font-mono">{{ $shipment->variant_display_label }}</strong>
                        @endif
                        &bull; EMKL / Vendor: <strong class="text-gray-700">{{ $shipment->agen_forwarding ?: '-' }}</strong>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if(! $user?->isSecurity())
                    <a href="{{ route('shipments.show', $shipment->id) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-gray-700 text-xs font-bold transition-all">
                        <i class="ph-bold ph-package"></i>
                        <span>Detail Shipment</span>
                    </a>
                @endif
                <a href="{{ route('gate-pass.preview', $shipment->id) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-gray-200 hover:border-spv-blue text-gray-700 hover:text-spv-blue text-xs font-bold transition-all">
                    <i class="ph-bold ph-eye"></i>
                    <span>Preview</span>
                </a>
                @if($gatePass && ($gatePass->isPrintable() || $user?->isSuperadmin()))
                    <a href="{{ route('gate-pass.pdf', $shipment->id) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition-all shadow-xs">
                        <i class="ph-bold ph-file-pdf"></i>
                        <span>PDF</span>
                    </a>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-bold"
                          title="PDF resmi dapat diunduh setelah Security menandatangani Gate Pass">
                        <i class="ph-bold ph-lock-simple"></i>
                        <span>Preview Only (Menunggu TTD Security)</span>
                    </span>
                @endif
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-5 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs">
            <p class="font-bold mb-1">Periksa kembali data Gate Pass:</p>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($canSign && ! $hasSignerProfile)
        <div class="mb-5 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <p class="font-bold">Profil Penandatangan Akun Anda Belum Lengkap</p>
                <p class="mt-0.5 text-amber-800">Untuk menandatangani Gate Pass dengan QR Approval, lengkapi <strong>Posisi</strong>, <strong>Departemen</strong>, dan <strong>Nomor Karyawan</strong> pada akun Anda.</p>
            </div>
            <a href="{{ route('settings.users.index') }}" class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold shrink-0 text-center">
                Lengkapi di Manajemen Pengguna
            </a>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Form Gate Pass (2 cols) -->
        <div class="xl:col-span-2 bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)]">
            @php
                $formAction = route('gate-pass.approve', $shipment->id);
                if ($gatePass && $gatePass->status === \App\Models\GatePass::STATUS_DRAFT) {
                    $formAction = route('gate-pass.sign-stage', [$gatePass->id, \App\Models\SignatureStamp::ROLE_REQUESTED_ISSUED]);
                } elseif ($gatePass && $gatePass->status === \App\Models\GatePass::STATUS_SUPERVISOR_SIGNED) {
                    $formAction = route('gate-pass.sign-stage', [$gatePass->id, \App\Models\SignatureStamp::ROLE_AUTHORIZED_BY]);
                }
            @endphp

            @if(isset($gatePassShipments) && $gatePassShipments->count() > 1)
                <div class="mb-4 p-3 rounded-xl bg-blue-50 border border-blue-200 text-xs text-blue-900">
                    <p class="font-bold">Gate Pass Gabungan ({{ $gatePassShipments->count() }} Shipment dalam 1 Truk):</p>
                    <p class="mt-0.5 font-mono">
                        {{ $gatePassShipments->pluck('packing_list_no')->filter()->implode(', ') }}
                    </p>
                </div>
            @endif

            <form action="{{ $formAction }}" method="POST" class="space-y-5">
                @csrf

                <!-- Checklist Kategori Material / Equipment -->
                <div>
                    <label class="block text-xs font-extrabold text-gray-800 uppercase tracking-wider mb-2">
                        Checklist Kategori Gate Pass <span class="text-red-500">*</span>
                    </label>
                    <p class="text-[11px] text-gray-500 mb-3">Secara default <strong>SPV Material</strong> dan <strong>Non-returnable Material</strong> sudah tercentang otomatis.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach(\App\Models\GatePass::CHECKLIST_OPTIONS as $key => $label)
                            <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-gray-200 bg-gray-50/70 hover:bg-blue-50/40 cursor-pointer transition-colors">
                                <input type="checkbox"
                                       name="checklist_items[]"
                                       value="{{ $key }}"
                                       {{ in_array($key, (array) $selectedChecklist, true) ? 'checked' : '' }}
                                       class="w-4 h-4 rounded text-spv-blue border-gray-300 focus:ring-spv-blue">
                                <span class="text-xs font-semibold text-gray-800">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Header Pengiriman -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-gray-100">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1">To (Customer / Tujuan) <span class="text-red-500">*</span></label>
                        <textarea name="to_recipient" rows="2" required
                                  class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue outline-none">{{ $toVal }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Truck / Car No. <span class="text-red-500">*</span></label>
                        <input type="text" name="truck_no" value="{{ $truckVal }}" required
                               class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Name of Driver <span class="text-red-500">*</span></label>
                        <input type="text" name="driver_name" value="{{ $driverVal }}" required
                               class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold uppercase">
                    </div>
                </div>

                <!-- Tabel Item (Dibuat menyerupai tabel SURAT JALAN / GATE PASS) -->
                <div class="pt-3 border-t border-gray-100 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-extrabold text-gray-800 uppercase tracking-wider">Rincian Barang (Sesuai Format Tabel Gate Pass)</span>
                        <span class="text-[11px] text-gray-400">Setiap baris pada Description &amp; Remarks menjadi 1 baris di dokumen cetak</span>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-gray-300 shadow-2xs">
                        <table class="w-full border-collapse text-xs" style="min-width: 620px;">
                            <thead>
                                <tr class="bg-slate-100 text-gray-800 border-b border-gray-300">
                                    <th class="py-2 px-2.5 text-center font-extrabold border-r border-gray-300 w-[12%]">Qty</th>
                                    <th class="py-2 px-2.5 text-center font-extrabold border-r border-gray-300 w-[14%]">Unit <span class="text-red-500">*</span></th>
                                    <th class="py-2 px-3 text-center font-extrabold border-r border-gray-300 w-[44%]">Description <span class="text-red-500">*</span></th>
                                    <th class="py-2 px-3 text-center font-extrabold w-[30%]">Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="align-top bg-white">
                                    <td class="border-r border-gray-300 p-1.5">
                                        <input type="number" name="qty" value="{{ $qtyVal }}" min="0"
                                               placeholder="0"
                                               class="w-full px-2 py-1.5 bg-slate-50/70 border border-gray-200 rounded-lg text-xs font-mono font-bold text-center focus:bg-white focus:ring-2 focus:ring-spv-blue outline-none">
                                    </td>
                                    <td class="border-r border-gray-300 p-1.5">
                                        <input type="text" name="unit" value="{{ $unitVal }}" required
                                               placeholder="BALE"
                                               class="w-full px-2 py-1.5 bg-slate-50/70 border border-gray-200 rounded-lg text-xs font-bold text-center uppercase focus:bg-white focus:ring-2 focus:ring-spv-blue outline-none">
                                    </td>
                                    <td class="border-r border-gray-300 p-0">
                                        <textarea name="description_text" rows="6" required
                                                  placeholder="- FIBER&#10;1.7 / 40&#10;OOCU5386900&#10;SJ803282147&#10;S006176"
                                                  style="background-image: repeating-linear-gradient(to bottom, transparent, transparent 27px, #e5e7eb 27px, #e5e7eb 28px); line-height: 28px;"
                                                  class="w-full px-3 py-0 bg-white border-0 text-xs font-mono font-semibold text-gray-800 focus:ring-2 focus:ring-inset focus:ring-spv-blue outline-none resize-y">{{ $descTextVal }}</textarea>
                                    </td>
                                    <td class="p-0">
                                        <textarea name="remarks" rows="6"
                                                  placeholder="Catatan tambahan (opsional)..."
                                                  style="background-image: repeating-linear-gradient(to bottom, transparent, transparent 27px, #e5e7eb 27px, #e5e7eb 28px); line-height: 28px;"
                                                  class="w-full px-3 py-0 bg-white border-0 text-xs font-mono text-gray-700 focus:ring-2 focus:ring-inset focus:ring-spv-blue outline-none resize-y">{{ $remarksVal }}</textarea>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Purpose (di bawah tabel persis seperti dokumen Gate Pass) -->
                    <div class="flex items-center gap-3 pt-1">
                        <label for="purpose_input" class="text-xs font-extrabold text-gray-800 shrink-0">Purpose :</label>
                        <input id="purpose_input" type="text" name="purpose" value="{{ $purposeVal }}" placeholder="EXP / LOKAL"
                               class="w-full px-3 py-1.5 bg-transparent border-0 border-b-2 border-gray-300 focus:border-spv-blue text-xs font-mono font-bold uppercase outline-none">
                    </div>
                </div>

                @if($gatePass && $gatePass->status === \App\Models\GatePass::STATUS_DRAFT && ($user?->canCreateGatePassDraft() || $user?->canSignRequestedIssued()))
                    <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-[11px] text-gray-500">
                            @if($user?->canSignRequestedIssued())
                                Supervisor: <strong class="text-gray-800">{{ $user->name }}</strong>
                                ({{ $user->posisi ?: 'Posisi belum diisi' }} &bull; NIK: {{ $user->nomor_karyawan ?: '-' }})
                            @else
                                Status: <strong class="text-gray-800">Draft GP</strong> — periksa/edit data sebelum ditandatangani Supervisor.
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="submit"
                                    formaction="{{ route('gate-pass.update-draft', $gatePass->id) }}"
                                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold text-spv-blue bg-blue-50 hover:bg-blue-100 border border-blue-200 transition-all cursor-pointer">
                                <i class="ph-bold ph-floppy-disk text-base"></i>
                                <span>Simpan Perubahan Draft</span>
                            </button>
                            @if($user?->canSignRequestedIssued())
                                <button type="submit"
                                        @if(! $hasSignerProfile) disabled @endif
                                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold text-white transition-all shadow-sm {{ $hasSignerProfile ? 'bg-blue-600 hover:bg-blue-700 cursor-pointer' : 'bg-gray-300 cursor-not-allowed' }}">
                                    <i class="ph-bold ph-pen-nib text-base"></i>
                                    <span>TTD Supervisor (Issued by)</span>
                                </button>
                            @endif
                        </div>
                    </div>
                @elseif($gatePass && $gatePass->status === \App\Models\GatePass::STATUS_SUPERVISOR_SIGNED && $canSign && ! $isApproved)
                    <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-[11px] text-gray-500">
                            Manager: <strong class="text-gray-800">{{ $user->name }}</strong>
                            ({{ $user->posisi ?: 'Posisi belum diisi' }} &bull; NIK: {{ $user->nomor_karyawan ?: '-' }})
                        </div>
                        <button type="submit"
                                @if(! $hasSignerProfile) disabled @endif
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold text-white transition-all shadow-sm {{ $hasSignerProfile ? 'bg-emerald-600 hover:bg-emerald-700 cursor-pointer' : 'bg-gray-300 cursor-not-allowed' }}">
                            <i class="ph-bold ph-seal-check text-base"></i>
                            <span>TTD Manager (Authorized by)</span>
                        </button>
                    </div>
                @elseif(! $gatePass)
                    <div class="pt-3 border-t border-gray-100">
                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800 font-semibold">
                            <i class="ph-bold ph-clock mr-1"></i>
                            Draft Gate Pass belum dibuat oleh Admin. Silakan buat Draft Gate Pass terlebih dahulu di halaman daftar Gate Pass sebelum proses tanda tangan dimulai.
                        </div>
                    </div>
                @elseif($gatePass->status === \App\Models\GatePass::STATUS_DRAFT && $user?->isManager())
                    <div class="pt-3 border-t border-gray-100">
                        <div class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-xs text-blue-800 font-semibold">
                            <i class="ph-bold ph-hourglass-medium mr-1"></i>
                            Gate Pass masih menunggu tanda tangan <strong>Supervisor</strong> terlebih dahulu sebelum dapat diotorisasi oleh Manager.
                        </div>
                    </div>
                @elseif($isApproved && ! $gatePass->isBondedZoneSigned() && ! $gatePass->isSecurityChecked())
                    <div class="pt-3 border-t border-gray-100">
                        <div class="p-3 rounded-xl bg-purple-50 border border-purple-200 text-xs text-purple-800 font-semibold">
                            <i class="ph-bold ph-check-circle mr-1"></i>
                            Authorized by Manager selesai. Menunggu tanda tangan <strong>BondedZone (Acknowledge by)</strong>.
                        </div>
                    </div>
                @elseif($gatePass && $gatePass->isBondedZoneSigned() && ! $gatePass->isSecurityChecked())
                    <div class="pt-3 border-t border-gray-100">
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-semibold">
                            <i class="ph-bold ph-check-circle mr-1"></i>
                            Acknowledge by BondedZone selesai. Menunggu tanda tangan <strong>Security (pos keluar)</strong> sebelum PDF resmi dapat diunduh.
                        </div>
                    </div>
                @elseif($gatePass && $gatePass->isSecurityChecked())
                    <div class="pt-3 border-t border-gray-100">
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-semibold">
                            <i class="ph-bold ph-lock-simple mr-1"></i>
                            Seluruh tahap tanda tangan (Supervisor, Manager, BondedZone, Security) selesai &amp; snapshot terkunci.
                        </div>
                    </div>
                @endif
            </form>

            @if($gatePass && $gatePass->isApproved() && ! $gatePass->isBondedZoneSigned() && ! $gatePass->isSecurityChecked() && $user?->canSignBondedZone())
                <form action="{{ route('gate-pass.sign-stage', [$gatePass->id, \App\Models\SignatureStamp::ROLE_ACKNOWLEDGE_BY]) }}" method="POST" class="mt-4 pt-4 border-t border-gray-100 flex items-center justify-between gap-3">
                    @csrf
                    <div class="text-[11px] text-gray-500">
                        BondedZone: <strong class="text-gray-800">{{ $user->name }}</strong>
                        ({{ $user->posisi ?: 'Bonded Zone' }} &bull; NIK: {{ $user->nomor_karyawan ?: '-' }})
                    </div>
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold text-white bg-purple-600 hover:bg-purple-700 cursor-pointer shadow-sm">
                        <i class="ph-bold ph-stamp text-base"></i>
                        <span>TTD BondedZone (Acknowledge by)</span>
                    </button>
                </form>
            @endif

            @if($gatePass && ($gatePass->isBondedZoneSigned() || $gatePass->isApproved()) && ! $gatePass->isSecurityChecked() && $user?->canSignSecurity())
                <form action="{{ route('gate-pass.sign-stage', [$gatePass->id, \App\Models\SignatureStamp::ROLE_SECURITY_CHECKED]) }}" method="POST" class="mt-4 pt-4 border-t border-gray-100 flex items-center justify-between gap-3">
                    @csrf
                    <div class="text-[11px] text-gray-500">
                        Security: <strong class="text-gray-800">{{ $user->name }}</strong>
                        ({{ $user->posisi ?: 'Security' }} &bull; NIK: {{ $user->nomor_karyawan ?: '-' }})
                    </div>
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold text-white bg-indigo-600 hover:bg-indigo-700 cursor-pointer shadow-sm">
                        <i class="ph-bold ph-shield-check text-base"></i>
                        <span>TTD Security (Security checked by)</span>
                    </button>
                </form>
            @endif
        </div>

        <!-- Status & Stamp Preview Card (1 col) -->
        <div class="space-y-5">
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)]">
                <h2 class="text-sm font-extrabold text-gray-800 mb-3 flex items-center gap-2">
                    <i class="ph-fill ph-qr-code text-emerald-600 text-lg"></i>
                    <span>Stempel Approval (Authorized by)</span>
                </h2>

                @if($isApproved && ($signatureStamp || $stampDataUri))
                    @if($gatePass->pdf_status === 'failed')
                        <div class="mb-3 p-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs space-y-2">
                            <p class="font-bold">PDF belum terbit</p>
                            <p class="text-[11px] text-amber-800">Stamp approval sudah sah, tetapi pembuatan PDF gagal. Klik tombol di bawah untuk mencoba lagi.</p>
                            <form action="{{ route('gate-pass.retry-pdf', $shipment->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full py-2 px-3 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs cursor-pointer">
                                    Terbitkan Ulang PDF
                                </button>
                            </form>
                        </div>
                    @endif

                    @if($stampDataUri)
                        <div class="p-3 rounded-xl bg-emerald-50/50 border border-emerald-200">
                            <img src="{{ $stampDataUri }}" alt="QR Approval Stamp" class="w-full h-auto rounded-lg bg-white border border-gray-100">
                        </div>
                    @endif

                    <div class="mt-3 space-y-1.5 text-xs text-gray-600">
                        <div class="flex justify-between">
                            <span class="text-gray-400">No. Seri:</span>
                            <span class="font-mono font-bold text-emerald-700">{{ $gatePass->gate_pass_no }}</span>
                        </div>
                        @if($signatureStamp)
                            <div class="flex justify-between">
                                <span class="text-gray-400">ID Verifikasi:</span>
                                <span class="font-mono font-bold text-gray-800">{{ $signatureStamp->shortToken() }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <span class="text-gray-400">Ditandatangani:</span>
                            <span class="font-semibold text-gray-800">{{ ($signatureStamp?->approved_at ?? $gatePass->approved_at)?->timezone('Asia/Jakarta')->format('d M Y H:i:s') }} WIB</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Penandatangan:</span>
                            <span class="font-bold text-gray-800">{{ $signatureStamp?->signer_name ?? $gatePass->signer_name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Posisi:</span>
                            <span class="font-medium text-gray-700">{{ $signatureStamp?->signer_position ?? $gatePass->signer_position }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">Departemen:</span>
                            <span class="font-medium text-gray-700">{{ $signatureStamp?->signer_department ?? $gatePass->signer_department }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-400">No. Karyawan:</span>
                            <span class="font-mono font-semibold text-gray-700">{{ $signatureStamp?->signer_nik ?? $gatePass->signer_employee_no }}</span>
                        </div>
                    </div>

                    @if($signatureStamp && auth()->user() && (auth()->user()->isSuperadmin() || auth()->user()->isAdmin()))
                        @php $revocation = $signatureStamp->latestRevocation; @endphp
                        <div class="mt-3 pt-3 border-t border-gray-100">
                            @if($revocation)
                                <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs text-red-800">
                                    <p class="font-bold">Stamp Telah Dicabut</p>
                                    <p class="mt-1">Alasan: {{ $revocation->reason }}</p>
                                    <p class="text-[11px] text-red-600 mt-0.5">{{ $revocation->revoked_at?->timezone('Asia/Jakarta')->format('d M Y H:i:s') }} WIB</p>
                                </div>
                            @else
                                <form action="{{ route('gate-pass.revoke', $shipment->id) }}" method="POST" class="space-y-2"
                                      onsubmit="return confirm('Cabut stamp verifikasi ini? Data asli tetap tersimpan, namun QR publik akan menampilkan status DICABUT.');">
                                    @csrf
                                    <label for="revoke_reason" class="block text-[11px] font-bold text-red-700">Cabut Stamp (Revoke)</label>
                                    <textarea id="revoke_reason" name="reason" rows="2" required minlength="5"
                                              placeholder="Alasan pencabutan (wajib diisi)..."
                                              class="w-full rounded-xl border-gray-200 text-xs p-2 focus:border-red-500 focus:ring-red-500"></textarea>
                                    <button type="submit" class="w-full py-2 px-3 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs cursor-pointer">
                                        Cabut Stamp Verifikasi
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif
                @else
                    <div class="p-5 rounded-xl border border-dashed border-gray-300 bg-gray-50 text-center text-xs text-gray-500">
                        <i class="ph-bold ph-stamp text-3xl text-gray-300 mb-2 block"></i>
                        Semua tahap approval (<strong>Supervisor, Manager, BondedZone, dan Security</strong>) menggunakan TTD digital &amp; QR Code masing-masing. Pratinjau stempel <em>Authorized by</em> akan tampil di sini setelah <strong>Manager</strong> menandatangani.
                    </div>
                @endif
            </div>

            <!-- Timeline Proses Gate Pass (Terbaru di Atas) -->
            <div class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)]">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <h2 class="text-sm font-extrabold text-gray-800 flex items-center gap-2">
                        <i class="ph-fill ph-clock-clockwise text-spv-blue text-lg"></i>
                        <span>Timeline Proses Gate Pass</span>
                    </h2>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                        Terbaru di atas
                    </span>
                </div>

                @php
                    $nextStageLabel = null;
                    if (! $gatePass) {
                        $nextStageLabel = 'Menunggu Admin membuat Draft Gate Pass';
                    } elseif (in_array($gatePass->status, [\App\Models\GatePass::STATUS_DRAFT, 'pending'], true)) {
                        $nextStageLabel = 'Menunggu TTD Supervisor';
                    } elseif ($gatePass->status === \App\Models\GatePass::STATUS_SUPERVISOR_SIGNED) {
                        $nextStageLabel = 'Menunggu TTD Manager';
                    } elseif ($gatePass->isApproved() && ! $gatePass->isSecurityChecked()) {
                        $nextStageLabel = 'Menunggu TTD Security (Pos Keluar)';
                    }
                @endphp

                @if($nextStageLabel)
                    <div class="mb-4 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] font-bold text-amber-800 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse shrink-0"></span>
                        <span>Tahap Berikutnya: {{ $nextStageLabel }}</span>
                    </div>
                @endif

                @if(!empty($timelineEvents))
                    <ol class="relative border-s-2 border-slate-200 ms-3 space-y-4">
                        @foreach($timelineEvents as $ev)
                            @php
                                $toneDot = match ($ev['tone']) {
                                    'teal' => 'bg-teal-600 text-white ring-teal-100',
                                    'slate' => 'bg-slate-600 text-white ring-slate-100',
                                    'blue' => 'bg-blue-600 text-white ring-blue-100',
                                    'emerald' => 'bg-emerald-600 text-white ring-emerald-100',
                                    'indigo' => 'bg-indigo-600 text-white ring-indigo-100',
                                    'red' => 'bg-red-600 text-white ring-red-100',
                                    default => 'bg-gray-600 text-white ring-gray-100',
                                };
                            @endphp
                            <li class="ms-5">
                                <span class="absolute -start-3 flex items-center justify-center w-6 h-6 rounded-full ring-4 {{ $toneDot }}">
                                    <i class="ph-bold {{ $ev['icon'] }} text-xs"></i>
                                </span>
                                <div class="p-3 rounded-xl border {{ $ev['tone'] === 'red' ? 'bg-red-50/70 border-red-200' : 'bg-slate-50/70 border-slate-100' }}">
                                    <div class="flex flex-wrap items-center justify-between gap-1">
                                        <p class="text-xs font-extrabold {{ $ev['tone'] === 'red' ? 'text-red-800' : 'text-gray-800' }}">
                                            {{ $ev['title'] }}
                                        </p>
                                    </div>
                                    <p class="text-[11px] font-mono font-semibold {{ $ev['tone'] === 'red' ? 'text-red-700' : 'text-spv-blue' }} mt-0.5">
                                        {{ $ev['timestamp']->timezone('Asia/Jakarta')->format('d M Y H:i:s') }} WIB
                                    </p>
                                    <p class="text-[11px] text-gray-600 mt-1">
                                        Oleh: <strong class="text-gray-800">{{ $ev['actor'] }}</strong>
                                    </p>
                                    @if(!empty($ev['subtitle']))
                                        <p class="text-[10px] font-mono text-gray-500 mt-0.5">{!! $ev['subtitle'] !!}</p>
                                    @endif
                                    @if(!empty($ev['note']))
                                        <p class="text-[11px] mt-1.5 px-2.5 py-1.5 rounded-lg {{ $ev['tone'] === 'red' ? 'bg-red-100/80 text-red-900 font-semibold' : 'bg-white text-gray-600 border border-gray-100' }}">
                                            {{ $ev['note'] }}
                                        </p>
                                    @endif
                                    @if(!empty($ev['older_versions']) && $ev['older_versions']->isNotEmpty())
                                        <div class="mt-2 pt-2 border-t border-slate-200/80 flex flex-wrap items-center gap-1.5">
                                            @foreach($ev['older_versions'] as $oldDoc)
                                                <a href="{{ route('gate-pass.version-preview', [$shipment->id, $oldDoc->version]) }}"
                                                   target="_blank"
                                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 hover:border-spv-blue text-[11px] font-bold text-slate-700 hover:text-spv-blue transition-all">
                                                    <i class="ph-bold ph-eye text-xs"></i>
                                                    <span>Preview v{{ $oldDoc->version }}</span>
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="text-xs text-gray-400 text-center py-4">Belum ada riwayat waktu yang tercatat.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Card Bantuan (2 Info Card Bersebelahan di Bawah) -->
    <div class="mt-6 bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)]">
        <h2 class="text-sm font-extrabold text-gray-800 mb-4 flex items-center gap-2">
            <i class="ph-fill ph-question text-spv-blue text-lg"></i>
            <span>Bantuan</span>
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Info 1: Panduan Alur & Cabut TTD -->
            <div class="bg-blue-50/70 rounded-2xl p-4 border border-blue-200 text-xs text-blue-950 space-y-2.5">
                <p class="font-extrabold text-spv-blue flex items-center gap-1.5">
                    <i class="ph-fill ph-info text-base"></i>
                    <span>Panduan Alur &amp; Cabut TTD</span>
                </p>
                <ol class="list-decimal pl-4 space-y-1 text-[11px] text-blue-900 leading-relaxed">
                    <li><strong>Operator</strong> mengirim data pengiriman.</li>
                    <li><strong>Admin</strong> membuat Gate Pass &amp; nomor seri.</li>
                    <li><strong>Supervisor</strong> TTD digital (QR Code #1).</li>
                    <li><strong>Manager</strong> TTD digital (QR Code #2).</li>
                    <li><strong>Security</strong> TTD digital (QR Code #3) sebelum PDF resmi diunduh.</li>
                    <li><strong>Cabut TTD</strong> dilakukan Admin jika ada pembatalan/kesalahan.</li>
                </ol>
                <p class="text-[11px] font-semibold text-spv-blue pt-1">
                    Catatan: Semua approval (Supervisor, Manager, Security) memakai TTD digital &amp; QR Code masing-masing, bukan hanya Manager.
                </p>
            </div>

            <!-- Info 2: Bagaimana Proses Cabut TTD Bekerja? -->
            <div class="bg-red-50/60 rounded-2xl p-4 border border-red-200 text-xs text-red-950 space-y-2.5">
                <p class="font-extrabold text-red-800 flex items-center gap-1.5">
                    <i class="ph-fill ph-prohibit text-base"></i>
                    <span>Bagaimana Proses Cabut TTD Bekerja?</span>
                </p>
                <p class="text-[11px] text-red-900 leading-relaxed">
                    Cabut TTD <strong>tidak menghilangkan</strong> gambar Signature Stamp atau Barcode QR yang sudah terbit. Keduanya tetap tampil sebagai arsip.
                </p>
                <ol class="list-decimal pl-4 space-y-1 text-[11px] text-red-900 leading-relaxed">
                    <li>Admin mengisi alasan pembatalan lalu menekan <strong>Cabut Stamp Verifikasi</strong>.</li>
                    <li>Saat QR Code di dokumen di-scan, statusnya langsung berubah menjadi <strong>DICABUT (Tidak Berlaku)</strong> beserta alasannya.</li>
                    <li>Riwayat pencabutan otomatis tercatat di <strong>Timeline Proses Gate Pass</strong>.</li>
                </ol>
            </div>
        </div>
    </div>

</x-layout>
