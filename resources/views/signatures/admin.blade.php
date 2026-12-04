<x-layout title="Persetujuan Tanda Tangan User">
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] flex items-center justify-between gap-4">
            <div>
                <h1 class="text-lg sm:text-xl font-black text-gray-800">Persetujuan Tanda Tangan User</h1>
                <p class="text-xs text-gray-500 mt-1">Hanya tanda tangan berstatus approved yang dapat digunakan untuk stempel Gate Pass.</p>
            </div>
            <a href="{{ route('signatures.index') }}" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-gray-700 text-xs font-bold">
                Tanda Tangan Saya
            </a>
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
    </div>
</x-layout>
