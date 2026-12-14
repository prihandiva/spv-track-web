<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Shipment;
use App\Models\TruckChecklist;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TruckChecklistController extends Controller
{
    public function edit(Shipment $shipment): View|RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->canEditShipment($shipment)) {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Akses ditolak: Anda hanya diperbolehkan mengisi formulir Truck Check List untuk shipment milik akun Anda.');
        }

        $shipment->load(['productVariant', 'truckChecklist', 'baleInspection', 'karyawan', 'karyawans']);
        $karyawans = Karyawan::where('status', 'aktif')->orderBy('nama')->get();
        $defaultChecker = $shipment->allKaryawans()->pluck('nama')->first() ?: ($shipment->karyawan?->nama ?? $user->nama_warehouse);
        $supervisorDefault = $karyawans->firstWhere('position', 'supervisor')?->nama ?? '';

        // Parse denier/mm from product_variant_spec like "1.7 / 40" if available
        $denierDefault = null;
        $mmDefault = null;
        if ($shipment->product_variant_spec && preg_match('/([0-9.,]+)\s*\/\s*([0-9.,]+)/', $shipment->product_variant_spec, $m)) {
            $denierDefault = $m[1];
            $mmDefault = $m[2];
        }

        $defaultCuaca = match (strtolower((string) $shipment->cuaca)) {
            'hujan' => 'HUJAN LEBAT',
            'gerimis' => 'HUJAN GERIMIS',
            default => 'KERING',
        };

        $inspection = $shipment->truckChecklist ?: new TruckChecklist([
            'no_polisi' => $shipment->plat_nomor,
            'angkutan' => $shipment->agen_forwarding,
            'pelanggan' => $shipment->tujuan_pengiriman,
            'tanggal_muat' => $shipment->tanggal_staging ?: now('Asia/Jakarta'),
            'surat_jalan' => $shipment->packing_list_no,
            'jenis_truck' => 'TRONTON',
            'jenis_bak' => 'BESI',
            'kondisi_bak' => 'BAIK',
            'kebersihan_bak' => 'BAIK',
            'tingkat_kekeringan_bak' => 'BAIK',
            'alas_terpal' => 'PAKAI',
            'kondisi_terpal' => 'BAIK',
            'timbang_kosong' => 'SUDAH',
            'quality_denier' => $denierDefault,
            'quality_mm' => $mmDefault,
            'quality_type' => 'RND',
            'jumlah_bales' => $shipment->baleInspection?->jumlah_bale,
            'kesobekan' => 'TIDAK ADA',
            'kerapihan_tutup_terpal' => 'BAIK',
            'timbang_isi' => 'SUDAH',
            'cuaca_saat_muat' => $defaultCuaca,
            'sopir_nama' => $shipment->nama_sopir,
            'supervisor_nama' => $supervisorDefault,
            'loading_checker_nama' => $defaultChecker,
            'loading_date' => $shipment->tanggal_staging ?: now('Asia/Jakarta'),
            'loading_start_time' => $shipment->waktu_kedatangan_container?->format('H:i'),
            'loading_finish_time' => $shipment->waktu_keberangkatan_container?->format('H:i'),
            'kesimpulan' => 'layak',
        ]);

        return view('inspections.truck', compact('shipment', 'inspection'));
    }

    public function save(Request $request, Shipment $shipment): RedirectResponse
    {
        $user = auth()->user();
        if (! $user || ! $user->canEditShipment($shipment)) {
            return redirect()->route('shipments.show', $shipment->id)
                ->with('error', 'Akses ditolak: Anda tidak memiliki izin menyimpan Truck Check List.');
        }

        $validated = $request->validate([
            'no_polisi' => 'required|string|max:100',
            'angkutan' => 'nullable|string|max:255',
            'pelanggan' => 'required|string|max:255',
            'tanggal_muat' => 'required|date',
            'surat_jalan' => 'required|string|max:100',
            'jenis_truck' => 'required|in:ENGKEL,TRONTON,GANDENG,BUILT UP',
            'jenis_bak' => 'required|in:KAYU,BESI',
            'kondisi_bak' => 'required|in:BAIK,SEDANG,BURUK',
            'kondisi_bak_catatan' => 'nullable|string|max:255',
            'kebersihan_bak' => 'required|in:BAIK,SEDANG,BURUK',
            'kebersihan_bak_catatan' => 'nullable|string|max:255',
            'tingkat_kekeringan_bak' => 'required|in:BAIK,SEDANG,BURUK',
            'tingkat_kekeringan_bak_catatan' => 'nullable|string|max:255',
            'alas_terpal' => 'required|in:PAKAI,TIDAK',
            'kondisi_terpal' => 'required|in:BAIK,SEDANG,BURUK',
            'kondisi_terpal_catatan' => 'nullable|string|max:255',
            'timbang_kosong' => 'required|in:SUDAH,BELUM',
            'sebelum_muat_lain_lain' => 'nullable|string|max:500',
            'quality_denier' => 'nullable|string|max:30',
            'quality_mm' => 'nullable|string|max:30',
            'quality_type' => 'nullable|in:HITEN,RND,RTS',
            'jumlah_bales' => 'nullable|integer|min:1',
            'kesobekan' => 'required|in:ADA,TIDAK ADA',
            'kesobekan_jumlah_bale' => 'nullable|integer|min:0',
            'kerapihan_tutup_terpal' => 'required|in:BAIK,SEDANG,BURUK',
            'kerapihan_tutup_terpal_catatan' => 'nullable|string|max:255',
            'timbang_isi' => 'required|in:SUDAH,BELUM',
            'cuaca_saat_muat' => ['required', \Illuminate\Validation\Rule::in(\App\Services\SystemOptionService::cuacaChecklistValues())],
            'sesudah_muat_lain_lain' => 'nullable|string|max:500',
            'sopir_nama' => 'required|string|max:150',
            'supervisor_nama' => 'nullable|string|max:150',
            'loading_checker_nama' => 'required|string|max:150',
            'forklift_operator_nama' => 'nullable|string|max:150',
            'loading_start_time' => 'nullable|string|max:10',
            'loading_finish_time' => 'nullable|string|max:10',
            'kesimpulan' => 'required|in:layak,layak_dengan_catatan,tidak_layak',
        ]);

        $validated['loading_date'] = $validated['tanggal_muat'];
        if (empty($validated['loading_start_time'])) {
            $validated['loading_start_time'] = $shipment->waktu_kedatangan_container?->format('H:i');
        }
        if (empty($validated['loading_finish_time'])) {
            $validated['loading_finish_time'] = $shipment->waktu_keberangkatan_container?->format('H:i');
        }

        TruckChecklist::updateOrCreate(
            ['shipment_id' => $shipment->id],
            $validated
        );

        $shipment->logActivity(
            action: 'truck_checklist_saved',
            title: 'Form Truck Check List Disimpan',
            description: "{$validated['jenis_truck']} ({$validated['jenis_bak']}) • Status: ".strtoupper($validated['kesimpulan']),
            user: $user
        );

        return redirect()->route($shipment->status === 'submitted' ? 'shipments.show' : 'field-app.timeline', $shipment->id)
            ->with('success', 'Form Truck Check List berhasil disimpan.');
    }

    public function print(Shipment $shipment): View
    {
        $shipment->load(['truckChecklist', 'baleInspection', 'productVariant']);
        $inspection = $shipment->truckChecklist;

        return view('inspections.print-truck', compact('shipment', 'inspection') + ['isPdf' => false]);
    }

    public function downloadPdf(Shipment $shipment)
    {
        $shipment->load(['truckChecklist', 'baleInspection', 'productVariant']);
        $inspection = $shipment->truckChecklist;
        $fileBase = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($shipment->packing_list_no ?: $shipment->id));

        $pdf = Pdf::loadView('inspections.print-truck', compact('shipment', 'inspection') + ['isPdf' => true])
            ->setPaper('a4', 'portrait')
            ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true, 'defaultFont' => 'DejaVu Sans']);

        return $pdf->download("Truck_Checklist_{$fileBase}.pdf");
    }
}
