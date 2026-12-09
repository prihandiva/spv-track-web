<div class="overflow-x-auto">
    <table class="w-full text-left text-xs text-gray-600" style="min-width: 820px;">
        <thead class="bg-gray-50 text-[11px] font-bold uppercase tracking-wider text-gray-400 border-b border-gray-100">
            <tr>
                <th class="py-3 px-4">No. Gate Pass</th>
                <th class="py-3 px-3">Shipment &amp; Surat Jalan</th>
                <th class="py-3 px-3">Komoditas &amp; Varian</th>
                <th class="py-3 px-3">Tujuan &amp; Armada</th>
                <th class="py-3 px-3">Status Otorisasi</th>
                <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($items as $shipment)
                @php
                    $gp = $shipment->resolvedGatePass();
                    $opStatus = $shipment->operationalStatusInfo();
                    $isApproved = $gp && $gp->isApproved();
                    $sjRaw = $shipment->baleInspection?->nomor_surat_jalan
                        ?: ($shipment->sodiumPickingInspection?->surat_jalan ?: $shipment->packing_list_no);
                    $sjLabel = \App\Services\GatePassApprovalService::formatSuratJalan($sjRaw);
                    $needsSecurityAction = $gp && $gp->isApproved() && ! $gp->isSecurityChecked() && auth()->user()?->canSignSecurity();
                    $showProcessTtd = ! $isApproved || $needsSecurityAction;
                @endphp
                <tr class="hover:bg-blue-50/20 transition-colors">
                    <td class="py-3 px-4 whitespace-nowrap">
                        @if($gp?->gate_pass_no)
                            <span class="font-mono font-extrabold text-sm text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg">
                                {{ $gp->gate_pass_no }}
                            </span>
                        @else
                            <span class="text-[11px] font-semibold text-gray-400 italic">Auto saat approve</span>
                        @endif
                    </td>
                    <td class="py-3 px-3">
                        <p class="font-bold text-gray-900 font-mono">{{ $sjLabel }}</p>
                        <p class="text-[11px] text-gray-500 mt-0.5">
                            Container: <strong class="text-gray-700 font-mono">{{ $shipment->nomor_container_atau_plat ?: '-' }}</strong>
                        </p>
                        <p class="text-[10px] text-gray-400">
                            Submitted: {{ $shipment->submitted_at ? $shipment->submitted_at->format('d M Y H:i') : '-' }}
                        </p>
                    </td>
                    <td class="py-3 px-3">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-50 text-spv-blue border border-blue-200">
                            {{ strtoupper((string) $shipment->jenis_produk) }}
                        </span>
                        @if($shipment->product_variant_code || $shipment->product_variant_spec)
                            <p class="text-[11px] font-mono font-bold text-gray-700 mt-1">
                                {{ $shipment->product_variant_code ?: '' }} {{ $shipment->product_variant_spec ? '('.$shipment->product_variant_spec.')' : '' }}
                            </p>
                        @endif
                    </td>
                    <td class="py-3 px-3">
                        <p class="font-semibold text-gray-800">{{ $shipment->tujuan_pengiriman ?: ($shipment->baleInspection?->nama_pelanggan ?: '-') }}</p>
                        <p class="text-[11px] text-gray-500 mt-0.5 font-mono">
                            {{ $shipment->plat_nomor ?: '-' }} &bull; {{ $shipment->nama_sopir ?: '-' }}
                        </p>
                    </td>
                    <td class="py-3 px-3 whitespace-nowrap">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $opStatus['badge_class'] }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $opStatus['dot_class'] }}"></span>
                            {{ $opStatus['label'] }}
                        </span>
                        @if($gp?->gate_pass_no)
                            <p class="text-[10px] text-gray-500 font-mono mt-1">{{ $gp->gate_pass_no }}</p>
                        @elseif(!empty($opStatus['sublabel']))
                            <p class="text-[10px] text-gray-400 mt-1">{{ $opStatus['sublabel'] }}</p>
                        @endif
                    </td>
                    <td class="py-3 px-4 text-right whitespace-nowrap">
                        <div class="flex items-center justify-end gap-1.5">
                            <a href="{{ route('gate-pass.show', $shipment->id) }}"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold {{ $showProcessTtd ? 'bg-spv-blue text-white hover:bg-blue-800 shadow-xs' : 'bg-slate-100 text-gray-700 hover:bg-slate-200' }} transition-all">
                                <i class="ph-bold {{ $showProcessTtd ? 'ph-signature' : 'ph-eye' }}"></i>
                                <span>{{ $showProcessTtd ? 'Proses & TTD' : 'Detail' }}</span>
                            </a>
                            @if($isApproved)
                                <a href="{{ route('gate-pass.preview', $shipment->id) }}" target="_blank"
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold bg-white border border-gray-200 text-gray-700 hover:border-spv-blue hover:text-spv-blue transition-all"
                                   title="Preview & Cetak">
                                    <i class="ph-bold ph-printer"></i>
                                </a>
                                <a href="{{ route('gate-pass.pdf', $shipment->id) }}"
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold bg-red-600 hover:bg-red-700 text-white transition-all"
                                   title="Download PDF Gate Pass">
                                    <i class="ph-bold ph-file-pdf"></i>
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="py-12 text-center text-gray-400">
                        {{ $emptyMessage ?? 'Tidak ada data Gate Pass yang sesuai filter saat ini.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($items->hasPages())
    <div class="p-4 border-t border-gray-100">
        {{ $items->links() }}
    </div>
@endif
