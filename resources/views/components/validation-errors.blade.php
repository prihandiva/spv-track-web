@if($errors->any() || session('error'))
    <div x-data="{ open: true }" x-show="open" x-transition
         class="mb-4 rounded-xl bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-xs shadow-sm flex items-start justify-between gap-3">
        <div class="space-y-1">
            @if(session('error'))
                <p class="font-bold flex items-center gap-1.5 text-red-700">
                    <i class="ph-fill ph-warning-circle text-base shrink-0"></i>
                    <span>{{ session('error') }}</span>
                </p>
            @endif
            @if($errors->any())
                <p class="font-bold flex items-center gap-1.5 text-red-700">
                    <i class="ph-fill ph-warning-circle text-base shrink-0"></i>
                    <span>Mohon periksa kembali input Anda:</span>
                </p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
        <button type="button" @click="open = false" class="p-1 rounded-lg text-red-500 hover:bg-red-100 shrink-0" title="Tutup">
            <i class="ph-bold ph-x text-sm"></i>
        </button>
    </div>
@endif
