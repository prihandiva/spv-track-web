<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Shipment;
use App\Models\SodiumContainerInspection;
use App\Models\SodiumPickingInspection;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SodiumInspectionController extends Controller
{
    public function editContainer(Shipment $shipment): View|RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->canEditShipment($shipment)) {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Akses ditolak: Anda hanya diperbolehkan mengisi formulir inspeksi kontainer Sodium untuk shipment milik akun Anda.');
        }

        $shipment->load(['productVariant', 'sodiumContainerInspection', 'sodiumPickingInspection', 'karyawan', 'karyawans']);
        $karyawans = Karyawan::where('status', 'aktif')->orderBy('nama')->get();
        $variantAttrs = $shipment->productVariant?->attributes ?? [];
        $defaultPetugas = $shipment->allKaryawans()->pluck('nama')->first() ?: ($shipment->karyawan?->nama ?? $user->nama_warehouse);
        $supervisorDefault = $karyawans->firstWhere('position', 'supervisor')?->nama ?? '';

        $inspection = $shipment->sodiumContainerInspection ?: new SodiumContainerInspection([
            'truck_id' => $shipment->plat_nomor,
            'transporter' => $shipment->agen_forwarding,
            'customer' => $shipment->tujuan_pengiriman,
            'container_no' => $shipment->nomor_container_atau_plat,
            'loading_date' => $shipment->tanggal_staging ?: now('Asia/Jakarta'),
            'packing_list_no' => $shipment->packing_list_no,
            'production_date' => $shipment->sodiumPickingInspection?->tanggal_produksi,
            'quantity_bags' => $shipment->sodiumPickingInspection?->jumlah_bags,
            'ext_clean' => true,
            'ext_doors_operational' => true,
            'ext_doors_accessories' => true,
            'ext_ventilator' => true,
            'ext_no_old_label' => true,
            'ext_no_damage_corrosion' => true,
            'int_clean_no_odor' => true,
            'int_no_damage_rust' => true,
            'taking_pictures' => true,
            'weighing_truck' => true,
            'packaging_kg' => $variantAttrs['packaging_kg'] ?? ($shipment->sodiumPickingInspection?->packaging_kg ?? 1000),
            'driver_name' => $shipment->nama_sopir,
            'supervisor_name' => $supervisorDefault,
            'loading_checker_name' => $defaultPetugas,
            'loading_start_time' => $shipment->waktu_kedatangan_container?->format('H:i'),
            'loading_finish_time' => $shipment->waktu_keberangkatan_container?->format('H:i'),
            'kesimpulan' => 'layak',
        ]);

        return view('inspections.sodium-container', compact('shipment', 'inspection', 'karyawans'));
    }

    public function saveContainer(Request $request, Shipment $shipment): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->canEditShipment($shipment)) {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Akses ditolak: Anda tidak memiliki izin menyimpan form inspeksi ini.');
        }

        $validated = $request->validate([
            'truck_id' => 'required|string|max:100',
            'transporter' => 'nullable|string|max:255',
            'customer' => 'required|string|max:255',
            'container_no' => 'required|string|max:100',
            'loading_date' => 'required|date',
            'packing_list_no' => 'required|string|max:100',
            'production_date' => 'nullable|date',
            'quantity_bags' => 'required|integer|min:1',
            'ext_clean' => 'required|boolean',
            'ext_doors_operational' => 'required|boolean',
            'ext_doors_accessories' => 'required|boolean',
            'ext_ventilator' => 'required|boolean',
            'ext_no_old_label' => 'required|boolean',
            'ext_no_damage_corrosion' => 'required|boolean',
            'int_clean_no_odor' => 'required|boolean',
            'int_no_damage_rust' => 'required|boolean',
            'taking_pictures' => 'required|boolean',
            'weighing_truck' => 'required|boolean',
            'packaging_kg' => 'required|in:25,50,1000,2000',
            'transporter_checker' => 'nullable|string|max:150',
            'driver_name' => 'required|string|max:150',
            'supervisor_name' => 'nullable|string|max:150',
            'loading_checker_name' => 'required|string|max:150',
            'loading_start_time' => 'nullable|string|max:10',
            'loading_finish_time' => 'nullable|string|max:10',
            'kesimpulan' => 'required|in:layak,layak_dengan_catatan,tidak_layak',
            'catatan' => 'nullable|string|max:1000',
        ]);

        if (empty($validated['loading_start_time'])) {
            $validated['loading_start_time'] = $shipment->waktu_kedatangan_container?->format('H:i');
        }
        if (empty($validated['loading_finish_time'])) {
            $validated['loading_finish_time'] = $shipment->waktu_keberangkatan_container?->format('H:i');
        }

        SodiumContainerInspection::updateOrCreate(
            ['shipment_id' => $shipment->id],
            $validated
        );

        $shipment->logActivity(
            action: 'sodium_container_inspection_saved',
            title: 'Form Container Check List (Sodium) Disimpan',
            description: "Qty: {$validated['quantity_bags']} Bags, Packaging: {$validated['packaging_kg']} kg, Status: ".strtoupper($validated['kesimpulan']),
            user: $user
        );

        return redirect()->route($shipment->status === 'submitted' ? 'shipments.show' : 'field-app.timeline', $shipment->id)
            ->with('success', 'Form Container Check List (Sodium) berhasil disimpan.');
    }

    public function editPicking(Shipment $shipment): View|RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->canEditShipment($shipment)) {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Akses ditolak: Anda hanya diperbolehkan mengisi formulir Sodium Picking & Loading Check List untuk shipment milik akun Anda.');
        }

        $shipment->load(['productVariant', 'sodiumContainerInspection', 'sodiumPickingInspection', 'karyawan', 'karyawans']);
        $karyawans = Karyawan::where('status', 'aktif')->orderBy('nama')->get();
        $variantAttrs = $shipment->productVariant?->attributes ?? [];
        $defaultPetugas = $shipment->allKaryawans()->pluck('nama')->first() ?: ($shipment->karyawan?->nama ?? $user->nama_warehouse);
        $supervisorDefault = $karyawans->firstWhere('position', 'supervisor')?->nama ?? '';

        $defaultCuaca = match (strtolower((string) $shipment->cuaca)) {
            'hujan' => 'HUJAN LEBAT',
            'gerimis' => 'HUJAN GERIMIS',
            default => 'KERING',
        };

        $containerVal = trim((string) ($shipment->nomor_container_atau_plat ?? ''));
        $defaultTruckType = ($containerVal !== '' && $containerVal !== '0') ? 'CONTAINER' : 'TRONTON';

        $inspection = $shipment->sodiumPickingInspection ?: new SodiumPickingInspection([
            'no_polisi' => $shipment->plat_nomor,
            'angkutan' => $shipment->agen_forwarding,
            'pelanggan' => $shipment->tujuan_pengiriman,
            'tanggal_muat' => $shipment->tanggal_staging ?: now('Asia/Jakarta'),
            'surat_jalan' => $shipment->packing_list_no,
            'jenis_truck' => $defaultTruckType,
            'jumlah_bags' => $shipment->sodiumContainerInspection?->quantity_bags,
            'grade' => $variantAttrs['grade'] ?? 'A',
            'packaging_kg' => $variantAttrs['packaging_kg'] ?? ($shipment->sodiumContainerInspection?->packaging_kg ?? 1000),
            'tanggal_produksi' => $shipment->sodiumContainerInspection?->production_date,
            'kondisi_truck' => 'BAIK',
            'timbang_kosong' => 'SUDAH',
            'cuaca_saat_muat' => $defaultCuaca,
            'kerapihan_tutup_terpal' => 'BAIK',
            'timbang_isi' => 'SUDAH',
            'sopir_nama' => $shipment->nama_sopir,
            'foreman_nama' => $supervisorDefault,
            'loading_date' => $shipment->tanggal_staging ?: now('Asia/Jakarta'),
            'loading_start_time' => $shipment->waktu_kedatangan_container?->format('H:i'),
            'loading_finish_time' => $shipment->waktu_keberangkatan_container?->format('H:i'),
            'loading_checker_name' => $defaultPetugas,
            'kesimpulan' => 'layak',
        ]);

        return view('inspections.sodium-picking', compact('shipment', 'inspection', 'karyawans'));
    }

    public function savePicking(Request $request, Shipment $shipment): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->canEditShipment($shipment)) {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Akses ditolak: Anda tidak memiliki izin menyimpan form inspeksi ini.');
        }

        $validated = $request->validate([
            'no_polisi' => 'required|string|max:100',
            'angkutan' => 'nullable|string|max:255',
            'pelanggan' => 'required|string|max:255',
            'tanggal_muat' => 'required|date',
            'surat_jalan' => 'required|string|max:100',
            'jenis_truck' => 'required|in:ENGKEL,TRONTON,GANDENGAN,BUILT UP,CONTAINER,BOX',
            'jumlah_bags' => 'required|integer|min:1',
            'jumlah_ton' => 'nullable|numeric|min:0',
            'grade' => 'required|in:A,B',
            'packaging_kg' => 'required|in:25,50,1000,2000',
            'tanggal_produksi' => 'nullable|date',
            'kondisi_truck' => 'required|in:BAIK,SEDANG,BURUK',
            'timbang_kosong' => 'required|in:SUDAH,BELUM',
            'cuaca_saat_muat' => ['required', \Illuminate\Validation\Rule::in(\App\Services\SystemOptionService::cuacaChecklistValues())],
            'operator_jumlah_bags' => 'nullable|integer|min:0',
            'operator_jumlah_ton' => 'nullable|numeric|min:0',
            'operator_packaging_kg' => 'nullable|in:25,50,1000,2000',
            'kerapihan_tutup_terpal' => 'required|in:BAIK,SEDANG,BURUK',
            'timbang_isi' => 'required|in:SUDAH,BELUM',
            'lain_lain' => 'nullable|string|max:1000',
            'sopir_nama' => 'required|string|max:150',
            'operator_forklift_nama' => 'nullable|string|max:150',
            'foreman_nama' => 'nullable|string|max:150',
            'loading_date' => 'nullable|date',
            'loading_start_time' => 'nullable|string|max:10',
            'loading_finish_time' => 'nullable|string|max:10',
            'loading_checker_name' => 'required|string|max:150',
            'kesimpulan' => 'required|in:layak,layak_dengan_catatan,tidak_layak',
        ]);

        if (empty($validated['operator_jumlah_bags'])) {
            $validated['operator_jumlah_bags'] = $validated['jumlah_bags'];
        }
        if (empty($validated['operator_jumlah_ton']) && isset($validated['jumlah_ton'])) {
            $validated['operator_jumlah_ton'] = $validated['jumlah_ton'];
        }
        if (empty($validated['operator_packaging_kg'])) {
            $validated['operator_packaging_kg'] = $validated['packaging_kg'];
        }
        if (empty($validated['loading_date'])) {
            $validated['loading_date'] = $validated['tanggal_muat'];
        }
        if (empty($validated['loading_start_time'])) {
            $validated['loading_start_time'] = $shipment->waktu_kedatangan_container?->format('H:i');
        }
        if (empty($validated['loading_finish_time'])) {
            $validated['loading_finish_time'] = $shipment->waktu_keberangkatan_container?->format('H:i');
        }

        SodiumPickingInspection::updateOrCreate(
            ['shipment_id' => $shipment->id],
            $validated
        );

        $shipment->logActivity(
            action: 'sodium_picking_inspection_saved',
            title: 'Form Sodium Picking & Loading Check List Disimpan',
            description: "Grade {$validated['grade']} • {$validated['jumlah_bags']} Bags (@ {$validated['packaging_kg']} kg)",
            user: $user
        );

        return redirect()->route($shipment->status === 'submitted' ? 'shipments.show' : 'field-app.timeline', $shipment->id)
            ->with('success', 'Form Sodium Picking & Loading Check List berhasil disimpan.');
    }

    public function printContainer(Shipment $shipment): View
    {
        $shipment->load(['sodiumContainerInspection', 'sodiumPickingInspection', 'productVariant']);
        $inspection = $shipment->sodiumContainerInspection;

        return view('inspections.print-sodium-container', compact('shipment', 'inspection') + ['isPdf' => false]);
    }

    public function downloadContainerPdf(Shipment $shipment)
    {
        $shipment->load(['sodiumContainerInspection', 'sodiumPickingInspection', 'productVariant']);
        $inspection = $shipment->sodiumContainerInspection;
        $fileBase = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($shipment->packing_list_no ?: $shipment->id));

        $pdf = Pdf::loadView('inspections.print-sodium-container', compact('shipment', 'inspection') + ['isPdf' => true])
            ->setPaper('a4', 'portrait')
            ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true, 'defaultFont' => 'DejaVu Sans']);

        return $pdf->download("Sodium_Container_Check_{$fileBase}.pdf");
    }

    public function printPicking(Shipment $shipment): View
    {
        $shipment->load(['sodiumContainerInspection', 'sodiumPickingInspection', 'productVariant']);
        $inspection = $shipment->sodiumPickingInspection;

        return view('inspections.print-sodium-picking', compact('shipment', 'inspection') + ['isPdf' => false]);
    }

    public function downloadPickingPdf(Shipment $shipment)
    {
        $shipment->load(['sodiumContainerInspection', 'sodiumPickingInspection', 'productVariant']);
        $inspection = $shipment->sodiumPickingInspection;
        $fileBase = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($shipment->packing_list_no ?: $shipment->id));

        $pdf = Pdf::loadView('inspections.print-sodium-picking', compact('shipment', 'inspection') + ['isPdf' => true])
            ->setPaper('a4', 'portrait')
            ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true, 'defaultFont' => 'DejaVu Sans']);

        return $pdf->download("Sodium_Picking_Check_{$fileBase}.pdf");
    }
}
