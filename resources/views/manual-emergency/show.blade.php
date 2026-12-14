<x-layout title="Detail Dokumen Manual">
    <div class="space-y-6 animate-fade-in">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <a href="{{ route('manual-emergency.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-[#285491] hover:underline mb-2">
                    <i class="ph ph-arrow-left"></i> Kembali ke Mode Darurat
                </a>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded bg-amber-100 text-amber-800 text-xs font-bold">MANUAL · NO DIGITAL STAMP</span>
                    @if($document->isVoided())
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-xs font-bold">VOID</span>
                    @elseif($document->isAcknowledged())
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold">Sudah Diperiksa Manager</span>
                    @endif
                    @if($document->completeness_status === 'tidak_lengkap')
                        <span class="px-2.5 py-0.5 rounded-full bg-orange-100 text-orange-700 text-xs font-bold">Tidak Lengkap</span>
                    @endif
                </div>
                <h1 class="text-2xl font-bold text-slate-900 mt-1">
                    {{ $document->typeLabel() }} {{ $document->document_number ? '— '.$document->document_number : '' }}
                </h1>
                <p class="text-xs text-slate-500 mt-1">
                    Ditandatangani basah pada dokumen fisik; diarsipkan ke SPV-Track tanpa digital stamping ulang.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('manual-emergency.download', ['manualDocument' => $document, 'inline' => 1]) }}" target="_blank"
                    class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 text-sm font-semibold hover:bg-slate-50 inline-flex items-center gap-1.5">
                    <i class="ph ph-eye"></i> Lihat File
                </a>
                <a href="{{ route('manual-emergency.download', $document) }}"
                    class="px-3.5 py-2 rounded-lg bg-[#285491] text-white text-sm font-semibold hover:bg-[#1e4273] inline-flex items-center gap-1.5">
                    <i class="ph ph-download-simple"></i> Unduh
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if(session('warning'))
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ session('warning') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                <h2 class="font-semibold text-slate-800 border-b border-slate-100 pb-2">Informasi Dokumen &amp; Integritas</h2>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Periode Darurat</dt>
                        <dd class="font-semibold text-slate-800">{{ $document->period?->title }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Sumber Data</dt>
                        <dd class="font-semibold text-amber-700">MANUAL (Tanpa QR / Digital Stamp)</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Waktu Kejadian di Kertas (occurred_at)</dt>
                        <dd class="font-semibold text-slate-900">{{ $document->occurred_at->format('d/m/Y H:i') }} WIB</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Waktu Unggah Sistem (recorded_at)</dt>
                        <dd class="font-semibold text-slate-700">{{ $document->recorded_at->format('d/m/Y H:i:s') }} WIB</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">No. Container</dt>
                        <dd class="font-medium text-slate-800">{{ $document->container_no ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">No. Seal</dt>
                        <dd class="font-medium text-slate-800">{{ $document->seal_no ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Plat Nomor</dt>
                        <dd class="font-medium text-slate-800">{{ $document->plate_no ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">No. Packing List</dt>
                        <dd class="font-medium text-slate-800">{{ $document->packing_list_no ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Customer</dt>
                        <dd class="font-medium text-slate-800">{{ $document->customer_name ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Penandatangan di Kertas</dt>
                        <dd class="font-medium text-slate-800">
                            {{ $document->signer_name ?: '-' }}
                            @if($document->signer_substitute)
                                <span class="text-xs text-slate-500">(pengganti: {{ $document->signer_substitute }})</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Lokasi Arsip Fisik</dt>
                        <dd class="font-medium text-slate-800">{{ $document->physical_archive_location ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Diunggah Oleh (Akun Sistem)</dt>
                        <dd class="font-medium text-slate-800">{{ $document->uploader?->username ?: $document->uploader?->email ?: '-' }}</dd>
                    </div>
                    @if($document->shipment)
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">Ditautkan ke Shipment Digital (Hybrid)</dt>
                            <dd>
                                <a href="{{ route('shipments.show', $document->shipment) }}" class="font-semibold text-[#285491] hover:underline">
                                    {{ $document->shipment->shipment_no ?: ('Shipment #'.$document->shipment->id) }}
                                </a>
                            </dd>
                        </div>
                    @endif
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-slate-500">Berkas Asli &amp; Hash SHA-256 (Append-Only)</dt>
                        <dd class="mt-1">
                            <div class="text-xs font-semibold text-slate-700">{{ $document->file_name }} ({{ $document->fileSizeFormatted() }})</div>
                            <code class="block mt-1 p-2 rounded bg-slate-100 text-[11px] text-slate-700 break-all">{{ $document->file_hash }}</code>
                        </dd>
                    </div>
                    @if($document->notes)
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">Catatan</dt>
                            <dd class="text-slate-700 whitespace-pre-line">{{ $document->notes }}</dd>
                        </div>
                    @endif
                    @if($document->document_number)
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">Tautan Verifikasi Publik</dt>
                            <dd>
                                <a href="{{ route('manual-emergency.verify', $document->document_number) }}" target="_blank" class="text-xs font-semibold text-[#285491] hover:underline">
                                    {{ route('manual-emergency.verify', $document->document_number) }}
                                </a>
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="space-y-4">
                @php
                    $user = auth()->user();
                    $canAck = $user && in_array($user->role, ['superadmin', 'manager'], true);
                    $canVoid = $user && in_array($user->role, ['superadmin', 'manager', 'admin'], true);
                @endphp

                {{-- Panel Pemeriksaan Manager --}}
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <h3 class="font-semibold text-slate-800 mb-3">Pemeriksaan Manager</h3>
                    @if($document->isAcknowledged())
                        <div class="text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg p-3">
                            <div class="font-bold">Sudah Diperiksa (tanpa stamp digital)</div>
                            <div class="mt-1">Oleh: {{ $document->acknowledger?->username ?: '-' }}</div>
                            <div>Waktu: {{ $document->acknowledged_at->format('d/m/Y H:i') }} WIB</div>
                            @if($document->acknowledge_note)
                                <div class="mt-1 italic">"{{ $document->acknowledge_note }}"</div>
                            @endif
                        </div>
                    @elseif($document->isVoided())
                        <div class="text-xs text-slate-500">Dokumen sudah di-void, tidak dapat diperiksa.</div>
                    @elseif($canAck)
                        <form method="POST" action="{{ route('manual-emergency.acknowledge', $document) }}" class="space-y-3">
                            @csrf
                            <textarea name="acknowledge_note" rows="2" placeholder="Catatan pemeriksaan (opsional)"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                            <button type="submit" class="w-full px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                                Tandai Sudah Diperiksa
                            </button>
                        </form>
                    @else
                        <div class="text-xs text-slate-500">Menunggu pemeriksaan oleh Manager.</div>
                    @endif
                </div>

                {{-- Panel Void (Append-Only) --}}
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
                    <h3 class="font-semibold text-slate-800 mb-3">Koreksi / Pembatalan (Void)</h3>
                    @if($document->isVoided())
                        <div class="text-xs text-rose-700 bg-rose-50 border border-rose-200 rounded-lg p-3">
                            <div class="font-bold">STATUS: VOID</div>
                            <div class="mt-1">Oleh: {{ $document->voider?->username ?: '-' }}</div>
                            <div>Waktu: {{ $document->voided_at->format('d/m/Y H:i') }} WIB</div>
                            <div class="mt-1">Alasan: {{ $document->void_reason }}</div>
                        </div>
                    @elseif($canVoid)
                        <form method="POST" action="{{ route('manual-emergency.void', $document) }}" class="space-y-3" onsubmit="return confirm('Tandai dokumen ini VOID? Berkas asli tetap tersimpan untuk audit.');">
                            @csrf
                            <textarea name="void_reason" rows="2" required placeholder="Alasan void (wajib diisi)"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                            <button type="submit" class="w-full px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold">
                                Void Dokumen
                            </button>
                        </form>
                    @else
                        <div class="text-xs text-slate-500">Hanya Admin, Manager, atau Superadmin yang dapat melakukan void.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layout>
