<x-layout title="Persetujuan Tanda Tangan User">
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] flex items-center justify-between gap-4">
            <div>
                <h1 class="text-lg sm:text-xl font-black text-gray-800">Persetujuan Tanda Tangan User</h1>
                <p class="text-xs text-gray-500 mt-1">Hanya tanda tangan berstatus approved yang dapat digunakan untuk stempel Gate Pass oleh Supervisor, Manager, dan Security.</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)]">
            <h2 class="text-sm font-extrabold text-gray-800 mb-3">Antrean Menunggu Persetujuan ({{ $pendingSignatures->count() }})</h2>
            @if($pendingSignatures->isEmpty())
                <p class="text-xs text-gray-500">Tidak ada pengajuan tanda tangan yang menunggu persetujuan.</p>
            @else
                <div class="space-y-4">
                    @foreach($pendingSignatures as $sig)
                        <div class="p-4 rounded-xl border border-gray-200 flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <img src="{{ route('signatures.preview', $sig->id) }}" alt="TTD {{ $sig->user?->nama_warehouse }}"
                                     class="h-16 w-auto bg-white border border-gray-200 rounded-lg p-1.5">
                                <div class="text-xs">
                                    <p class="font-bold text-gray-800">{{ $sig->user?->nama_warehouse ?? 'User #'.$sig->user_id }}</p>
                                    <p class="text-gray-500">{{ $sig->user?->posisi ?: '-' }} &bull; {{ $sig->user?->nomor_karyawan ?: '-' }}</p>
                                    <p class="text-gray-400 mt-0.5">Sumber: {{ strtoupper($sig->source_type) }} &bull; {{ $sig->uploaded_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <form action="{{ route('settings.signatures.approve', $sig->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                                        Setujui &amp; Aktifkan
                                    </button>
                                </form>
                                <form action="{{ route('settings.signatures.reject', $sig->id) }}" method="POST" class="flex items-center gap-1.5">
                                    @csrf
                                    <input type="text" name="reason" required minlength="3" placeholder="Alasan tolak..."
                                           class="rounded-xl border-gray-200 text-xs px-2.5 py-1.5 w-40">
                                    <button type="submit" class="px-3 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold cursor-pointer">
                                        Tolak
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)]">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h2 class="text-sm font-extrabold text-gray-800">Riwayat Persetujuan &amp; Penolakan TTD ({{ $recentSignatures->count() }})</h2>
                    <p class="text-[11px] text-gray-500 mt-0.5">Seluruh tanda tangan yang sudah disetujui maupun ditolak.</p>
                </div>
            </div>

            @if($recentSignatures->isEmpty())
                <p class="text-xs text-gray-500">Belum ada riwayat tanda tangan yang disetujui atau ditolak.</p>
            @else
                <div class="space-y-3">
                    @foreach($recentSignatures as $sig)
                        @php
                            $isApproved = $sig->status === \App\Models\UserSignature::STATUS_APPROVED;
                            $isActive = $isApproved && $sig->is_active;
                        @endphp
                        <div class="p-4 rounded-xl border {{ $isApproved ? ($isActive ? 'border-emerald-200 bg-emerald-50/30' : 'border-gray-200 bg-gray-50/40') : 'border-red-200 bg-red-50/30' }} flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <img src="{{ route('signatures.preview', $sig->id) }}" alt="TTD {{ $sig->user?->nama_warehouse }}"
                                     class="h-16 w-auto bg-white border border-gray-200 rounded-lg p-1.5 shrink-0">
                                <div class="text-xs space-y-0.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-bold text-gray-800">{{ $sig->user?->nama_warehouse ?? 'User #'.$sig->user_id }}</p>
                                        @if($isActive)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">
                                                Disetujui &bull; Aktif
                                            </span>
                                        @elseif($isApproved)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700">
                                                Disetujui &bull; Digantikan
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700">
                                                Ditolak
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-gray-500">{{ $sig->user?->posisi ?: '-' }} &bull; {{ $sig->user?->nomor_karyawan ?: '-' }}</p>
                                    <p class="text-gray-400">
                                        Sumber: {{ strtoupper($sig->source_type) }}
                                        &bull; Diajukan: {{ $sig->uploaded_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-' }} WIB
                                    </p>
                                    @if(! $isApproved && $sig->rejected_reason)
                                        <p class="text-red-700 font-medium">Alasan tolak: {{ $sig->rejected_reason }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="text-xs md:text-right text-gray-500 shrink-0">
                                <p class="font-semibold text-gray-700">
                                    {{ $isApproved ? 'Disetujui oleh' : 'Ditolak oleh' }}:
                                    {{ $sig->approver?->nama_warehouse ?? $sig->approver?->name ?? '-' }}
                                </p>
                                <p class="text-[11px] text-gray-400 mt-0.5">
                                    {{ $sig->approved_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-' }} WIB
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-layout>
