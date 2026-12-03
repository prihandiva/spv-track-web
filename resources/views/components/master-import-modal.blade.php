@props([
    'openVar' => 'importModalOpen',
    'title' => 'Master Data',
    'columns' => [],
    'templateUrl' => '#',
    'exportUrl' => null,
    'importUrl' => '#',
    'notes' => null,
])

<template x-teleport="body">
    <div x-cloak
         x-show="{{ $openVar }}"
         x-transition.opacity.duration.150ms
         class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4"
         @click="{{ $openVar }} = false"
         @keydown.escape.window="{{ $openVar }} = false"
         role="dialog"
         aria-modal="true">
        <div x-show="{{ $openVar }}"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             @click.stop
             class="bg-white rounded-2xl sm:rounded-3xl shadow-2xl border border-gray-100 w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">

            <!-- Header -->
            <div class="px-6 py-4 bg-gradient-to-r from-[#1a3c6e] to-[#285491] text-white flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center">
                        <i class="ph-bold ph-microsoft-excel-logo text-2xl text-emerald-300"></i>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold leading-tight">Template Import Excel — {{ $title }}</h3>
                        <p class="text-[11px] text-white/75 mt-0.5">Unduh template kosongan dengan header kolom resmi, isi di Excel, lalu unggah kembali.</p>
                    </div>
                </div>
                <button type="button" @click="{{ $openVar }} = false" class="p-1.5 rounded-lg text-white/70 hover:text-white hover:bg-white/10 transition-colors">
                    <i class="ph-bold ph-x text-lg"></i>
                </button>
            </div>

            <!-- Body -->
            <div class="p-5 sm:p-6 overflow-y-auto space-y-5 text-xs">

                <!-- Step 1: Download Template Kosongan -->
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <p class="font-extrabold text-emerald-900 text-xs flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-full bg-emerald-600 text-white text-[10px] inline-flex items-center justify-center font-black">1</span>
                                Unduh Template Excel (Header Kosongan)
                            </p>
                            <p class="text-[11px] text-emerald-800/80 mt-1">
                                File berisi baris header kolom saja (kosong) agar format unggahan sesuai 100%.
                            </p>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap shrink-0">
                            <a href="{{ $templateUrl }}"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition-all">
                                <i class="ph-bold ph-download-simple text-sm"></i>
                                Download Template (.xlsx)
                            </a>
                            <a href="{{ $templateUrl }}?format=csv"
                               class="inline-flex items-center gap-1 px-2.5 py-2 rounded-xl bg-white hover:bg-emerald-50 text-emerald-700 border border-emerald-300 font-bold text-[11px] transition-all"
                               title="Unduh versi CSV UTF-8">
                                .CSV
                            </a>
                            @if($exportUrl)
                                <a href="{{ $exportUrl }}"
                                   class="inline-flex items-center gap-1 px-2.5 py-2 rounded-xl bg-white hover:bg-blue-50 text-spv-blue border border-blue-200 font-bold text-[11px] transition-all"
                                   title="Export seluruh data aktif saat ini ke Excel">
                                    <i class="ph-bold ph-export text-xs"></i>
                                    Export Data
                                </a>
                            @endif
                        </div>
                    </div>

                    @if(!empty($columns))
                        <div class="mt-3 pt-3 border-t border-emerald-200/70">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-800 mb-2">Daftar Header Kolom pada Template ({{ count($columns) }} Kolom):</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($columns as $colLabel)
                                    <span class="px-2 py-0.5 rounded-md bg-white border border-emerald-200 text-emerald-900 font-mono font-semibold text-[11px]">{{ $colLabel }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($notes)
                        <p class="text-[11px] text-emerald-800 mt-2.5 leading-relaxed">{!! $notes !!}</p>
                    @endif
                </div>

                <!-- Step 2: Upload Form -->
                <form action="{{ $importUrl }}" method="POST" enctype="multipart/form-data" class="rounded-2xl border border-gray-200 bg-gray-50/70 p-4 space-y-4">
                    @csrf
                    <div>
                        <p class="font-extrabold text-gray-800 text-xs flex items-center gap-1.5 mb-2">
                            <span class="w-5 h-5 rounded-full bg-spv-blue text-white text-[10px] inline-flex items-center justify-center font-black">2</span>
                            Unggah File Excel yang Sudah Diisi (.xlsx / .csv)
                        </p>
                        <input type="file"
                               name="file"
                               accept=".xlsx,.csv,.txt"
                               required
                               class="block w-full text-xs text-gray-700 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-spv-blue file:text-white hover:file:bg-blue-800 bg-white border border-gray-300 rounded-xl p-1.5 cursor-pointer">
                    </div>

                    <div class="space-y-2 pt-1">
                        <label class="flex items-start gap-2 cursor-pointer select-none">
                            <input type="checkbox" name="update_existing" value="1" checked class="mt-0.5 rounded border-gray-300 text-spv-blue focus:ring-spv-blue">
                            <span class="text-[11px] text-gray-700">
                                <strong>Perbarui / Pulihkan (Upsert):</strong> Jika kode/nama sudah ada atau pernah di-soft-delete, otomatis perbarui &amp; aktifkan kembali.
                            </span>
                        </label>
                        {{ $slot }}
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-200">
                        <button type="button" @click="{{ $openVar }} = false" class="px-4 py-2 rounded-xl border border-gray-200 bg-white text-gray-600 font-bold text-xs hover:bg-gray-100 transition-all">
                            Batal
                        </button>
                        <button type="submit" class="inline-flex items-center gap-1.5 px-5 py-2 rounded-xl bg-spv-blue hover:bg-blue-800 text-white font-bold text-xs shadow-sm transition-all">
                            <i class="ph-bold ph-upload-simple text-sm"></i>
                            Upload &amp; Import Data
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</template>
