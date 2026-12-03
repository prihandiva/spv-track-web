<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\SliverPicklist;
use App\Models\YarnPicklist;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PicklistController extends Controller
{
    public function editYarn(Shipment $shipment): View|RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->canEditShipment($shipment)) {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Akses ditolak: Anda hanya diperbolehkan mengisi Picklist Yarn Allocation untuk shipment milik akun Anda.');
        }

        $shipment->load(['productVariant', 'yarnPicklist.items', 'karyawan', 'karyawans']);
        $defaultOperator = $shipment->allKaryawans()->pluck('nama')->first() ?: ($shipment->karyawan?->nama ?? $user->nama_warehouse);

        $picklist = $shipment->yarnPicklist ?: new YarnPicklist([
            'customer_name' => $shipment->tujuan_pengiriman,
            'date_loading' => $shipment->tanggal_staging ?: now('Asia/Jakarta'),
            'plat_nomor' => $shipment->plat_nomor,
            'driver_name' => $shipment->nama_sopir,
            'loading_operator_by' => $defaultOperator,
            'loading_date' => $shipment->tanggal_staging ?: now('Asia/Jakarta'),
            'loading_start_time' => $shipment->waktu_kedatangan_container?->format('H:i'),
            'loading_finish_time' => $shipment->waktu_keberangkatan_container?->format('H:i'),
            'kesimpulan' => 'layak',
        ]);

        $variantTypes = ProductVariant::active()->forCommodity('yarn')->orderBy('sort_order')->pluck('name')->all();
        $baseTypes = ! empty($variantTypes) ? $variantTypes : YarnPicklist::DEFAULT_YARN_TYPES;

        if ($picklist->exists && $picklist->items->isNotEmpty()) {
            $items = $picklist->items->map(fn ($i) => [
                'yarn_type' => $i->yarn_type,
                'pallet' => $i->pallet,
                'karung' => $i->karung,
                'cones' => $i->cones,
                'gross' => $i->gross,
                'tare' => $i->tare,
                'nett' => $i->nett,
                'ket' => $i->ket,
            ])->values()->all();
        } else {
            $items = collect($baseTypes)->map(fn ($type) => [
                'yarn_type' => $type,
                'pallet' => 0,
                'karung' => 0,
                'cones' => 0,
                'gross' => null,
                'tare' => null,
                'nett' => null,
                'ket' => null,
            ])->values()->all();
        }

        return view('inspections.yarn-picklist', compact('shipment', 'picklist', 'items'));
    }

    public function saveYarn(Request $request, Shipment $shipment): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->canEditShipment($shipment)) {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Akses ditolak: Anda tidak memiliki izin menyimpan Picklist Yarn.');
        }

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'date_loading' => 'required|date',
            'plat_nomor' => 'nullable|string|max:100',
            'driver_name' => 'nullable|string|max:150',
            'data_entry_check_by' => 'nullable|string|max:150',
            'loading_supervisi_by' => 'nullable|string|max:150',
            'loading_operator_by' => 'nullable|string|max:150',
            'loading_start_time' => 'nullable|string|max:10',
            'loading_finish_time' => 'nullable|string|max:10',
            'kesimpulan' => 'required|in:layak,layak_dengan_catatan,tidak_layak',
            'catatan' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.yarn_type' => 'required|string|max:100',
            'items.*.pallet' => 'nullable|integer|min:0',
            'items.*.karung' => 'nullable|integer|min:0',
            'items.*.cones' => 'nullable|integer|min:0',
            'items.*.gross' => 'nullable|numeric|min:0',
            'items.*.tare' => 'nullable|numeric|min:0',
            'items.*.nett' => 'nullable|numeric|min:0',
            'items.*.ket' => 'nullable|string|max:255',
        ]);

        $itemsPayload = collect($validated['items'])->values()->map(function ($row, $idx) {
            return [
                'yarn_type' => trim($row['yarn_type']),
                'pallet' => (int) ($row['pallet'] ?? 0),
                'karung' => (int) ($row['karung'] ?? 0),
                'cones' => (int) ($row['cones'] ?? 0),
                'gross' => isset($row['gross']) && $row['gross'] !== '' ? (float) $row['gross'] : null,
                'tare' => isset($row['tare']) && $row['tare'] !== '' ? (float) $row['tare'] : null,
                'nett' => isset($row['nett']) && $row['nett'] !== '' ? (float) $row['nett'] : null,
                'ket' => trim((string) ($row['ket'] ?? '')) ?: null,
                'sort_order' => $idx + 1,
            ];
        });

        $totalPallet = $itemsPayload->sum('pallet');
        $totalKarung = $itemsPayload->sum('karung');
        $totalCones = $itemsPayload->sum('cones');
        $totalGross = $itemsPayload->sum(fn ($r) => (float) ($r['gross'] ?? 0));
        $totalTare = $itemsPayload->sum(fn ($r) => (float) ($r['tare'] ?? 0));
        $totalNett = $itemsPayload->sum(fn ($r) => (float) ($r['nett'] ?? 0));

        DB::transaction(function () use ($shipment, $validated, $itemsPayload, $totalPallet, $totalKarung, $totalCones, $totalGross, $totalTare, $totalNett) {
            $picklist = YarnPicklist::updateOrCreate(
                ['shipment_id' => $shipment->id],
                [
                    'customer_name' => trim($validated['customer_name']),
                    'date_loading' => $validated['date_loading'],
                    'plat_nomor' => $validated['plat_nomor'] ?? $shipment->plat_nomor,
                    'driver_name' => $validated['driver_name'] ?? $shipment->nama_sopir,
                    'total_pallet' => $totalPallet,
                    'total_karung' => $totalKarung,
                    'total_cones' => $totalCones,
                    'total_gross' => $totalGross,
                    'total_tare' => $totalTare,
                    'total_nett' => $totalNett,
                    'data_entry_check_by' => $validated['data_entry_check_by'] ?? null,
                    'loading_supervisi_by' => $validated['loading_supervisi_by'] ?? null,
                    'loading_operator_by' => $validated['loading_operator_by'] ?? null,
                    'loading_date' => $validated['date_loading'],
                    'loading_start_time' => ($validated['loading_start_time'] ?? null) ?: $shipment->waktu_kedatangan_container?->format('H:i'),
                    'loading_finish_time' => ($validated['loading_finish_time'] ?? null) ?: $shipment->waktu_keberangkatan_container?->format('H:i'),
                    'kesimpulan' => $validated['kesimpulan'],
                    'catatan' => $validated['catatan'] ?? null,
                ]
            );

            $picklist->items()->delete();
            $picklist->items()->createMany($itemsPayload->all());
        });

        $shipment->logActivity(
            action: 'yarn_picklist_saved',
            title: 'Picklist Yarn Allocation Disimpan',
            description: "Total: {$totalPallet} Pallet • {$totalKarung} Karung • Nett {$totalNett} Kg",
            user: $user
        );

        return redirect()->route($shipment->status === 'submitted' ? 'shipments.show' : 'field-app.timeline', $shipment->id)
            ->with('success', 'Picklist - Yarn Allocation berhasil disimpan.');
    }

    public function printYarn(Shipment $shipment): View
    {
        $shipment->load(['yarnPicklist.items', 'productVariant']);
        $picklist = $shipment->yarnPicklist;

        return view('inspections.print-yarn-picklist', compact('shipment', 'picklist') + ['isPdf' => false]);
    }

    public function downloadYarnPdf(Shipment $shipment)
    {
        $shipment->load(['yarnPicklist.items', 'productVariant']);
        $picklist = $shipment->yarnPicklist;
        $fileBase = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($shipment->packing_list_no ?: $shipment->id));

        $pdf = Pdf::loadView('inspections.print-yarn-picklist', compact('shipment', 'picklist') + ['isPdf' => true])
            ->setPaper('a4', 'portrait')
            ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true, 'defaultFont' => 'DejaVu Sans']);

        return $pdf->download("Picklist_Yarn_{$fileBase}.pdf");
    }

    public function editSliver(Shipment $shipment): View|RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->canEditShipment($shipment)) {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Akses ditolak: Anda hanya diperbolehkan mengisi Picklist Sliver Allocation untuk shipment milik akun Anda.');
        }

        $shipment->load(['productVariant', 'sliverPicklist.items', 'karyawan', 'karyawans']);
        $defaultOperator = $shipment->allKaryawans()->pluck('nama')->first() ?: ($shipment->karyawan?->nama ?? $user->nama_warehouse);

        $picklist = $shipment->sliverPicklist ?: new SliverPicklist([
            'customer_name' => $shipment->tujuan_pengiriman,
            'date_loading' => $shipment->tanggal_staging ?: now('Asia/Jakarta'),
            'plat_nomor' => $shipment->plat_nomor,
            'driver_name' => $shipment->nama_sopir,
            'sliver_type' => $shipment->product_variant_name ?: ($shipment->productVariant?->name ?: 'Sliver Regular'),
            'loading_operator_by' => $defaultOperator,
            'loading_date' => $shipment->tanggal_staging ?: now('Asia/Jakarta'),
            'loading_start_time' => $shipment->waktu_kedatangan_container?->format('H:i'),
            'loading_finish_time' => $shipment->waktu_keberangkatan_container?->format('H:i'),
            'kesimpulan' => 'layak',
        ]);

        $items = ($picklist->exists && $picklist->items->isNotEmpty())
            ? $picklist->items->map(fn ($i) => [
                'bag_no' => $i->bag_no,
                'weight_kgs' => $i->weight_kgs,
                'production_date' => $i->production_date?->format('Y-m-d'),
            ])->values()->all()
            : [];

        return view('inspections.sliver-picklist', compact('shipment', 'picklist', 'items'));
    }

    public function saveSliver(Request $request, Shipment $shipment): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->canEditShipment($shipment)) {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Akses ditolak: Anda tidak memiliki izin menyimpan Picklist Sliver.');
        }

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'date_loading' => 'required|date',
            'plat_nomor' => 'nullable|string|max:100',
            'driver_name' => 'nullable|string|max:150',
            'sliver_type' => 'required|string|max:150',
            'total_bags' => 'required|integer|min:1',
            'total_kgs' => 'required|numeric|min:0.01',
            'remark' => 'nullable|string|max:500',
            'data_entry_check_by' => 'nullable|string|max:150',
            'loading_supervisi_by' => 'nullable|string|max:150',
            'loading_operator_by' => 'nullable|string|max:150',
            'loading_start_time' => 'nullable|string|max:10',
            'loading_finish_time' => 'nullable|string|max:10',
            'kesimpulan' => 'required|in:layak,layak_dengan_catatan,tidak_layak',
            'catatan' => 'nullable|string|max:1000',
            'items' => 'nullable|array',
            'items.*.bag_no' => 'nullable|string|max:100',
            'items.*.weight_kgs' => 'nullable|numeric|min:0',
            'items.*.production_date' => 'nullable|date',
        ]);

        $bagItems = collect($validated['items'] ?? [])
            ->filter(fn ($row) => trim((string) ($row['bag_no'] ?? '')) !== '' && isset($row['weight_kgs']) && $row['weight_kgs'] !== '')
            ->values()
            ->map(fn ($row, $idx) => [
                'bag_no' => trim((string) $row['bag_no']),
                'weight_kgs' => (float) $row['weight_kgs'],
                'production_date' => ! empty($row['production_date']) ? $row['production_date'] : null,
                'sort_order' => $idx + 1,
            ]);

        DB::transaction(function () use ($shipment, $validated, $bagItems) {
            $picklist = SliverPicklist::updateOrCreate(
                ['shipment_id' => $shipment->id],
                [
                    'customer_name' => trim($validated['customer_name']),
                    'date_loading' => $validated['date_loading'],
                    'plat_nomor' => $validated['plat_nomor'] ?? $shipment->plat_nomor,
                    'driver_name' => $validated['driver_name'] ?? $shipment->nama_sopir,
                    'sliver_type' => trim($validated['sliver_type']),
                    'total_bags' => (int) $validated['total_bags'],
                    'total_kgs' => (float) $validated['total_kgs'],
                    'remark' => trim((string) ($validated['remark'] ?? '')) ?: null,
                    'data_entry_check_by' => $validated['data_entry_check_by'] ?? null,
                    'loading_supervisi_by' => $validated['loading_supervisi_by'] ?? null,
                    'loading_operator_by' => $validated['loading_operator_by'] ?? null,
                    'loading_date' => $validated['date_loading'],
                    'loading_start_time' => ($validated['loading_start_time'] ?? null) ?: $shipment->waktu_kedatangan_container?->format('H:i'),
                    'loading_finish_time' => ($validated['loading_finish_time'] ?? null) ?: $shipment->waktu_keberangkatan_container?->format('H:i'),
                    'kesimpulan' => $validated['kesimpulan'],
                    'catatan' => $validated['catatan'] ?? null,
                ]
            );

            $picklist->items()->delete();
            if ($bagItems->isNotEmpty()) {
                $picklist->items()->createMany($bagItems->all());
            }
        });

        $shipment->logActivity(
            action: 'sliver_picklist_saved',
            title: 'Picklist Sliver Allocation Disimpan',
            description: "{$validated['sliver_type']} • {$validated['total_bags']} Bags • {$validated['total_kgs']} Kgs",
            user: $user
        );

        return redirect()->route($shipment->status === 'submitted' ? 'shipments.show' : 'field-app.timeline', $shipment->id)
            ->with('success', 'Picklist - Sliver Allocation berhasil disimpan.');
    }

    public function printSliver(Shipment $shipment): View
    {
        $shipment->load(['sliverPicklist.items', 'productVariant']);
        $picklist = $shipment->sliverPicklist;

        return view('inspections.print-sliver-picklist', compact('shipment', 'picklist') + ['isPdf' => false]);
    }

    public function downloadSliverPdf(Shipment $shipment)
    {
        $shipment->load(['sliverPicklist.items', 'productVariant']);
        $picklist = $shipment->sliverPicklist;
        $fileBase = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($shipment->packing_list_no ?: $shipment->id));

        $pdf = Pdf::loadView('inspections.print-sliver-picklist', compact('shipment', 'picklist') + ['isPdf' => true])
            ->setPaper('a4', 'portrait')
            ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true, 'defaultFont' => 'DejaVu Sans']);

        return $pdf->download("Picklist_Sliver_{$fileBase}.pdf");
    }
}
