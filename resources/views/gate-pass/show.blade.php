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
                <a href="{{ route('shipments.show', $shipment->id) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-gray-700 text-xs font-bold transition-all">
                    <i class="ph-bold ph-package"></i>
                    <span>Detail Shipment</span>
                </a>
                <a href="{{ route('gate-pass.preview', $shipment->id) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-gray-200 hover:border-spv-blue text-gray-700 hover:text-spv-blue text-xs font-bold transition-all">
                    <i class="ph-bold ph-eye"></i>
                    <span>Preview</span>
                </a>
                @if($gatePass && ($gatePass->isPrintable() || $user?->isSuperadmin()))
                    <a href="{{ route('gate-pass.pdf', $shipment->id) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold transition-all shadow-xs">
                        <i class="ph-bold ph-file-pdf"></i>
                        <span>Download PDF</span>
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

                <!-- Item Table -->
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 pt-3 border-t border-gray-100">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Qty</label>
                        <input type="number" name="qty" value="{{ $qtyVal }}" min="0"
                               class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Unit <span class="text-red-500">*</span></label>
                        <input type="text" name="unit" value="{{ $unitVal }}" required
                               class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Purpose</label>
                        <input type="text" name="purpose" value="{{ $purposeVal }}" placeholder="EXP / LOKAL"
                               class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono font-bold uppercase">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Description (Jenis Barang, Spec, Container, SJ, Seal) <span class="text-red-500">*</span></label>
                        <textarea name="description_text" rows="5" required
                                  class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-mono leading-relaxed focus:ring-2 focus:ring-spv-blue outline-none">{{ $descTextVal }}</textarea>
                        <p class="text-[10px] text-gray-400 mt-1">Setiap baris akan dicetak rapi ke baris tabel Description pada SURAT JALAN / GATE PASS.</p>
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-xs font-bold text-gray-700 mb-1">Remarks (Opsional)</label>
                        <textarea name="remarks" rows="2"
                                  class="w-full px-3.5 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs focus:ring-2 focus:ring-spv-blue outline-none">{{ $remarksVal }}</textarea>
                    </div>
                </div>

                @if($gatePass && $gatePass->status === \App\Models\GatePass::STATUS_DRAFT && $user?->canSignRequestedIssued())
                    <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-[11px] text-gray-500">
                            Supervisor: <strong class="text-gray-800">{{ $user->nama_warehouse }}</strong>
                            ({{ $user->posisi ?: 'Posisi belum diisi' }} &bull; NIK: {{ $user->nomor_karyawan ?: '-' }})
                        </div>
                        <button type="submit"
                                @if(! $hasSignerProfile) disabled @endif
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold text-white transition-all shadow-sm {{ $hasSignerProfile ? 'bg-blue-600 hover:bg-blue-700 cursor-pointer' : 'bg-gray-300 cursor-not-allowed' }}">
                            <i class="ph-bold ph-pen-nib text-base"></i>
                            <span>TTD Supervisor (Requested &amp; Issued by)</span>
                        </button>
                    </div>
                @elseif((! $gatePass || $gatePass->status === \App\Models\GatePass::STATUS_SUPERVISOR_SIGNED) && $canSign && ! $isApproved)
                    <div class="pt-4 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-[11px] text-gray-500">
                            Manager: <strong class="text-gray-800">{{ $user->nama_warehouse }}</strong>
                            ({{ $user->posisi ?: 'Posisi belum diisi' }} &bull; NIK: {{ $user->nomor_karyawan ?: '-' }})
                        </div>
                        <button type="submit"
                                @if(! $hasSignerProfile) disabled @endif
                                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold text-white transition-all shadow-sm {{ $hasSignerProfile ? 'bg-emerald-600 hover:bg-emerald-700 cursor-pointer' : 'bg-gray-300 cursor-not-allowed' }}">
                            <i class="ph-bold ph-seal-check text-base"></i>
                            <span>TTD Manager (Authorized by)</span>
                        </button>
                    </div>
                @elseif($isApproved && ! $gatePass->isSecurityChecked())
                    <div class="pt-3 border-t border-gray-100">
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-semibold">
                            <i class="ph-bold ph-check-circle mr-1"></i>
                            Authorized by Manager selesai. Menunggu tanda tangan Security (pos keluar) sebelum PDF resmi dapat diunduh.
                        </div>
                    </div>
                @elseif($gatePass && $gatePass->isSecurityChecked())
                    <div class="pt-3 border-t border-gray-100">
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-semibold">
                            <i class="ph-bold ph-lock-simple mr-1"></i>
                            Seluruh tahap tanda tangan (Supervisor, Manager, Security) selesai &amp; snapshot terkunci.
                        </div>
                    </div>
                @endif
            </form>

            @if($gatePass && $gatePass->isApproved() && ! $gatePass->isSecurityChecked() && $user?->canSignSecurity())
                <form action="{{ route('gate-pass.sign-stage', [$gatePass->id, \App\Models\SignatureStamp::ROLE_SECURITY_CHECKED]) }}" method="POST" class="mt-4 pt-4 border-t border-gray-100 flex items-center justify-between gap-3">
                    @csrf
                    <div class="text-[11px] text-gray-500">
                        Security: <strong class="text-gray-800">{{ $user->nama_warehouse }}</strong>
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
                        @if($latestStampDoc)
                            <div class="flex justify-between">
                                <span class="text-gray-400">Versi PDF Resmi:</span>
                                <span class="font-mono font-semibold text-emerald-700">v{{ $latestStampDoc->version }}</span>
                            </div>
                        @endif
                    </div>

                    @if($signatureStamp && $gatePass->pdf_status === 'published')
                        <form action="{{ route('gate-pass.retry-pdf', $shipment->id) }}" method="POST" class="mt-3 pt-3 border-t border-gray-100">
                            @csrf
                            <button type="submit" class="w-full py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-gray-700 font-bold text-xs cursor-pointer">
                                Cetak Ulang PDF (Buat Versi Baru)
                            </button>
                        </form>
                    @endif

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
                        Stempel barcode QR Approval akan digenerate otomatis setelah Manager (Superadmin) menekan tombol <strong>Approve &amp; Tanda Tangani Gate Pass</strong>.
                    </div>
                @endif
            </div>
        </div>
    </div>

</x-layout>
