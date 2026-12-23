<x-layout title="Master Inbound (Fase 3)">
    <div class="p-4 sm:p-6 max-w-5xl mx-auto space-y-5">
        <div>
            <h1 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <i class="ph-fill ph-arrow-square-in text-spv-green text-2xl"></i>
                Master Inbound
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Pengaturan Master Data khusus alur penerimaan barang (Inbound / Raw Material) — akan diaktifkan pada Fase 3.
            </p>
        </div>

        @include('settings.tabs', ['active' => 'inbound-masters'])

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-spv-green flex items-center justify-center shrink-0">
                    <i class="ph-fill ph-blueprint text-xl"></i>
                </div>
                <div class="space-y-1">
                    <h2 class="text-sm font-bold text-slate-800">Rencana Master Inbound (Fase 3)</h2>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Halaman ini disiapkan sebagai pusat master data Inbound agar terpisah dari Master Umum (Gate) dan Master Outbound:
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 space-y-1.5">
                    <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="ph-bold ph-camera text-spv-blue"></i>
                        Titik SOP Foto Inbound
                    </p>
                    <p class="text-xs text-slate-600">
                        Master titik foto dokumentasi pembongkaran khusus barang yang ditangani Warehouse (mis. Raw Material Chemical &amp; Packaging).
                    </p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 space-y-1.5">
                    <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="ph-bold ph-factory text-amber-600"></i>
                        Aturan Jalur Warehouse vs Produksi
                    </p>
                    <p class="text-xs text-slate-600">
                        Penanda barang mana yang wajib proses foto di Warehouse vs barang direct produksi (mis. Sulfur &amp; Batubara) yang cukup selesai via timbang WB untuk keperluan GR.
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-layout>
