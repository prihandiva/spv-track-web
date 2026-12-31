<x-layout title="Tanda Tangan Saya">
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg sm:text-xl font-black text-gray-800">Tanda Tangan Saya</h1>
                <p class="text-xs text-gray-500 mt-1">
                    Kelola gambar tanda tangan transparan untuk otorisasi Gate Pass. Mengganti TTD tidak mengubah stamp yang sudah terbit.
                </p>
            </div>
            @if(auth()->user()?->isSuperadmin())
                <a href="{{ route('settings.signatures.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-gray-700 text-xs font-bold shrink-0">
                    <i class="ph-bold ph-check-square"></i>
                    <span>Persetujuan TTD User</span>
                </a>
            @endif
        </div>

        <!-- TTD Aktif Saat Ini -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)]">
            <h2 class="text-sm font-extrabold text-gray-800 mb-3">Tanda Tangan Aktif (Disetujui)</h2>
            @if($activeSignature)
                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="p-3 rounded-xl border border-emerald-200 bg-white inline-flex items-center justify-center"
                         style="background-image: linear-gradient(45deg, #f8fafc 25%, transparent 25%), linear-gradient(-45deg, #f8fafc 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #f8fafc 75%), linear-gradient(-45deg, transparent 75%, #f8fafc 75%); background-size: 16px 16px; background-position: 0 0, 0 8px, 8px -8px, -8px 0;">
                        <img src="{{ route('signatures.preview', $activeSignature->id) }}"
                             alt="Tanda tangan aktif {{ $user->name }}"
                             class="max-h-28 w-auto object-contain">
                    </div>
                    <div class="text-xs text-gray-600 space-y-1">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">
                            Aktif &amp; Approved
                        </span>
                        <p>Sumber: <strong class="uppercase">{{ $activeSignature->source_type }}</strong></p>
                        <p>Disetujui: <strong>{{ $activeSignature->approved_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</strong></p>
                        <p class="font-mono text-[11px] text-gray-400 break-all">SHA-256: {{ $activeSignature->file_hash }}</p>
                    </div>
                </div>
            @else
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs">
                    Anda belum memiliki TTD aktif berstatus <strong>approved</strong>. Silakan gambar atau unggah tanda tangan di bawah, lalu tunggu persetujuan admin.
                </div>
            @endif
        </div>

        <!-- Tabs: A. Gambar Langsung | B. Unggah Foto -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)]"
             x-data="{ tab: 'draw' }">
            <div class="flex gap-2 border-b border-gray-100 pb-3 mb-5">
                <button type="button" @click="tab = 'draw'"
                        :class="tab === 'draw' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-gray-700 hover:bg-slate-200'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                    A. Gambar Langsung (Utama)
                </button>
                <button type="button" @click="tab = 'upload'"
                        :class="tab === 'upload' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-gray-700 hover:bg-slate-200'"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                    B. Unggah Foto TTD
                </button>
            </div>

            <!-- Panel A: Kanvas Signature Pad -->
            <div x-show="tab === 'draw'" class="space-y-4">
                <p class="text-xs text-gray-500">
                    Gambar tanda tangan Anda pada kotak di bawah menggunakan mouse, stylus, atau jari (mendukung <code>http://localhost</code>).
                </p>

                <div class="border-2 border-dashed border-gray-300 rounded-2xl bg-white p-2 overflow-hidden">
                    <canvas id="sig-canvas" class="w-full h-[220px] sm:h-[260px] touch-none block cursor-crosshair"></canvas>
                </div>

                <div id="draw-preview-wrap" class="hidden p-3 rounded-xl border border-gray-200">
                    <p class="text-[11px] font-bold text-gray-500 mb-2">Pratinjau PNG Transparan:</p>
                    <div class="p-3 rounded-lg inline-block"
                         style="background-image: linear-gradient(45deg, #e2e8f0 25%, transparent 25%), linear-gradient(-45deg, #e2e8f0 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #e2e8f0 75%), linear-gradient(-45deg, transparent 75%, #e2e8f0 75%); background-size: 16px 16px; background-position: 0 0, 0 8px, 8px -8px, -8px 0;">
                        <img id="draw-preview-img" src="" alt="Pratinjau TTD" class="max-h-24 w-auto">
                    </div>
                </div>

                <form id="draw-form" action="{{ route('signatures.store-drawn') }}" method="POST" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="hidden" name="signature_data_uri" id="signature_data_uri">
                    <button type="button" id="btn-clear-sig"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-gray-700 text-xs font-bold cursor-pointer">
                        Hapus
                    </button>
                    <button type="button" id="btn-preview-sig"
                            class="px-4 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-bold cursor-pointer">
                        Pratinjau
                    </button>
                    <button type="submit" id="btn-save-sig"
                            class="ml-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                        Simpan Tanda Tangan
                    </button>
                </form>
            </div>

            <!-- Panel B: Unggah Foto -->
            <div x-show="tab === 'upload'" x-cloak class="space-y-4">
                <p class="text-xs text-gray-500">
                    Unggah foto tanda tangan di kertas putih (PNG/JPG/WebP, maks 2 MB). Sistem otomatis menghapus latar putih menjadi transparan.
                </p>

                <form id="upload-form" action="{{ route('signatures.store-uploaded') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <input type="hidden" name="processed_data_uri" id="processed_data_uri">

                    <div>
                        <label for="signature_file" class="block text-xs font-bold text-gray-700 mb-1">Pilih File Gambar <span class="text-red-500">*</span></label>
                        <input id="signature_file" name="signature_file" type="file" accept="image/png,image/jpeg,image/webp" required
                               class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-gray-700 hover:file:bg-slate-200">
                    </div>

                    <div id="upload-preview-wrap" class="hidden space-y-2">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs font-bold text-gray-700">Pratinjau Latar Transparan:</span>
                            <label class="text-xs text-gray-600 flex items-center gap-2">
                                <span>Ambang Hapus Putih:</span>
                                <input id="bg-threshold" type="range" min="140" max="245" value="205" class="w-28">
                            </label>
                        </div>
                        <div class="p-4 rounded-xl border border-gray-200 inline-block"
                             style="background-image: linear-gradient(45deg, #e2e8f0 25%, transparent 25%), linear-gradient(-45deg, #e2e8f0 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #e2e8f0 75%), linear-gradient(-45deg, transparent 75%, #e2e8f0 75%); background-size: 16px 16px; background-position: 0 0, 0 8px, 8px -8px, -8px 0;">
                            <canvas id="upload-preview-canvas" class="max-h-36 w-auto block"></canvas>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                            Konfirmasi &amp; Simpan TTD
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Riwayat TTD -->
        <div class="bg-white rounded-2xl p-5 sm:p-6 border border-gray-100 shadow-[0_1px_6px_rgba(40,84,145,0.05)]">
            <h2 class="text-sm font-extrabold text-gray-800 mb-3">Riwayat Tanda Tangan</h2>
            @if($signatures->isEmpty())
                <p class="text-xs text-gray-500">Belum ada riwayat tanda tangan.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead>
                            <tr class="border-b border-gray-200 text-gray-500">
                                <th class="py-2 pr-3">Pratinjau</th>
                                <th class="py-2 pr-3">Sumber</th>
                                <th class="py-2 pr-3">Status</th>
                                <th class="py-2 pr-3">Diunggah</th>
                                <th class="py-2">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($signatures as $sig)
                                <tr>
                                    <td class="py-2.5 pr-3">
                                        <img src="{{ route('signatures.preview', $sig->id) }}" alt="TTD" class="h-10 w-auto bg-white border border-gray-200 rounded p-1">
                                    </td>
                                    <td class="py-2.5 pr-3 uppercase font-semibold">{{ $sig->source_type }}</td>
                                    <td class="py-2.5 pr-3">
                                        @if($sig->is_active && $sig->status === 'approved')
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">Aktif</span>
                                        @elseif($sig->status === 'approved')
                                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-gray-600 font-semibold">Arsip</span>
                                        @elseif($sig->status === 'pending')
                                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-bold">Menunggu Approval</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full bg-red-50 text-red-700 font-bold">Ditolak</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pr-3 text-gray-600">{{ $sig->uploaded_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</td>
                                    <td class="py-2.5 text-gray-500">{{ $sig->rejected_reason ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
    <script>
        (function () {
            const canvas = document.getElementById('sig-canvas');
            const clearBtn = document.getElementById('btn-clear-sig');
            const previewBtn = document.getElementById('btn-preview-sig');
            const previewWrap = document.getElementById('draw-preview-wrap');
            const previewImg = document.getElementById('draw-preview-img');
            const drawForm = document.getElementById('draw-form');
            const dataInput = document.getElementById('signature_data_uri');

            let sigPad = null;
            let fallbackDrawing = false;
            let fallbackHasInk = false;

            function resizeCanvas() {
                const ratio = Math.max(window.devicePixelRatio || 1, 1);
                const rect = canvas.getBoundingClientRect();
                if (rect.width === 0 || rect.height === 0) return;
                canvas.width = rect.width * ratio;
                canvas.height = rect.height * ratio;
                const ctx = canvas.getContext('2d');
                ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
                if (sigPad) {
                    sigPad.clear();
                }
            }

            if (window.SignaturePad) {
                sigPad = new window.SignaturePad(canvas, {
                    minWidth: 1.2,
                    maxWidth: 3.0,
                    penColor: '#0f172a',
                    backgroundColor: 'rgba(0,0,0,0)'
                });
            } else {
                // Fallback native pointer drawing jika offline tanpa CDN
                const ctx = canvas.getContext('2d');
                canvas.addEventListener('pointerdown', (e) => {
                    fallbackDrawing = true;
                    fallbackHasInk = true;
                    const r = canvas.getBoundingClientRect();
                    ctx.beginPath();
                    ctx.moveTo(e.clientX - r.left, e.clientY - r.top);
                });
                canvas.addEventListener('pointermove', (e) => {
                    if (!fallbackDrawing) return;
                    const r = canvas.getBoundingClientRect();
                    ctx.lineWidth = 2.4;
                    ctx.lineCap = 'round';
                    ctx.strokeStyle = '#0f172a';
                    ctx.lineTo(e.clientX - r.left, e.clientY - r.top);
                    ctx.stroke();
                });
                window.addEventListener('pointerup', () => { fallbackDrawing = false; });
            }

            window.addEventListener('resize', resizeCanvas);
            resizeCanvas();

            function isCanvasEmpty() {
                return sigPad ? sigPad.isEmpty() : !fallbackHasInk;
            }

            clearBtn.addEventListener('click', () => {
                if (sigPad) {
                    sigPad.clear();
                } else {
                    const ctx = canvas.getContext('2d');
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                    fallbackHasInk = false;
                }
                previewWrap.classList.add('hidden');
            });

            previewBtn.addEventListener('click', () => {
                if (isCanvasEmpty()) {
                    alert('Silakan gambar tanda tangan terlebih dahulu.');
                    return;
                }
                previewImg.src = canvas.toDataURL('image/png');
                previewWrap.classList.remove('hidden');
            });

            drawForm.addEventListener('submit', (e) => {
                if (isCanvasEmpty()) {
                    e.preventDefault();
                    alert('Silakan gambar tanda tangan terlebih dahulu.');
                    return;
                }
                dataInput.value = canvas.toDataURL('image/png');
            });

            // Upload foto: pratinjau hapus latar putih di canvas
            const fileInput = document.getElementById('signature_file');
            const uploadPreviewWrap = document.getElementById('upload-preview-wrap');
            const uploadCanvas = document.getElementById('upload-preview-canvas');
            const thresholdInput = document.getElementById('bg-threshold');
            const processedInput = document.getElementById('processed_data_uri');
            let loadedImage = null;

            function renderProcessedUpload() {
                if (!loadedImage) return;
                const maxW = 600, maxH = 300;
                const scale = Math.min(maxW / loadedImage.width, maxH / loadedImage.height, 1);
                const w = Math.max(1, Math.round(loadedImage.width * scale));
                const h = Math.max(1, Math.round(loadedImage.height * scale));
                uploadCanvas.width = w;
                uploadCanvas.height = h;
                const ctx = uploadCanvas.getContext('2d');
                ctx.clearRect(0, 0, w, h);
                ctx.drawImage(loadedImage, 0, 0, w, h);

                const imgData = ctx.getImageData(0, 0, w, h);
                const d = imgData.data;
                const thresh = parseInt(thresholdInput.value, 10) || 205;
                for (let i = 0; i < d.length; i += 4) {
                    const lum = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
                    if (lum >= thresh) {
                        d[i + 3] = 0;
                    } else {
                        d[i] = Math.round(d[i] * 0.65);
                        d[i + 1] = Math.round(d[i + 1] * 0.65);
                        d[i + 2] = Math.round(d[i + 2] * 0.65);
                    }
                }
                ctx.putImageData(imgData, 0, 0);
                processedInput.value = uploadCanvas.toDataURL('image/png');
            }

            fileInput.addEventListener('change', () => {
                const file = fileInput.files && fileInput.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (ev) => {
                    const img = new Image();
                    img.onload = () => {
                        loadedImage = img;
                        uploadPreviewWrap.classList.remove('hidden');
                        renderProcessedUpload();
                    };
                    img.src = ev.target.result;
                };
                reader.readAsDataURL(file);
            });

            thresholdInput.addEventListener('input', renderProcessedUpload);
        })();
    </script>
</x-layout>
