<?php

namespace App\Http\Controllers;

use App\Helpers\FormatHelper;
use App\Models\ExternalWarehouse;
use App\Models\Shipment;
use App\Services\MasterExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ExternalWarehouseController extends Controller
{
    /**
     * Display a listing of external warehouses.
     */
    public function index(Request $request): View
    {
        $showingTrashed = $request->boolean('trashed');
        $query = ($showingTrashed ? ExternalWarehouse::onlyTrashed() : ExternalWarehouse::query())->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode', 'like', "%{$search}%")
                    ->orWhere('pic_nama', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%");
            });
        }

        if (! $showingTrashed && ($status = $request->input('status'))) {
            if (in_array($status, ['aktif', 'nonaktif'], true)) {
                $query->where('status', $status);
            }
        }

        $warehouses = $query->paginate(10)->withQueryString();

        $totalWarehouses = ExternalWarehouse::count();
        $totalAktif = ExternalWarehouse::where('status', 'aktif')->count();
        $totalNonaktif = ExternalWarehouse::where('status', 'nonaktif')->count();
        $totalTerhapus = ExternalWarehouse::onlyTrashed()->count();

        return view('settings.external-warehouses.index', compact(
            'warehouses',
            'totalWarehouses',
            'totalAktif',
            'totalNonaktif',
            'totalTerhapus',
            'showingTrashed'
        ));
    }

    /**
     * Store a newly created external warehouse in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('nama')) {
            $request->merge(['nama' => FormatHelper::toUpper($request->input('nama'))]);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique('external_warehouses', 'nama')->whereNull('deleted_at')],
            'kode' => ['nullable', 'string', 'max:50'],
            'alamat' => ['nullable', 'string'],
            'pic_nama' => ['nullable', 'string', 'max:150'],
            'pic_kontak' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:aktif,nonaktif'],
            'catatan' => ['nullable', 'string'],
        ], [
            'nama.required' => 'Nama PT / Warehouse Eksternal wajib diisi.',
            'nama.unique' => 'Nama PT / Warehouse Eksternal ini sudah terdaftar.',
            'status.required' => 'Status aktif/nonaktif wajib dipilih.',
            'status.in' => 'Pilihan status tidak valid.',
        ]);

        $warehouse = ExternalWarehouse::create($validated);

        return redirect()->route('settings.external-warehouses.index')
            ->with('success', "Warehouse Eksternal \"{$warehouse->nama}\" berhasil ditambahkan ke master data.");
    }

    /**
     * Update the specified external warehouse in storage.
     */
    public function update(Request $request, ExternalWarehouse $externalWarehouse): RedirectResponse
    {
        if ($request->filled('nama')) {
            $request->merge(['nama' => FormatHelper::toUpper($request->input('nama'))]);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique('external_warehouses', 'nama')->whereNull('deleted_at')->ignore($externalWarehouse->id)],
            'kode' => ['nullable', 'string', 'max:50'],
            'alamat' => ['nullable', 'string'],
            'pic_nama' => ['nullable', 'string', 'max:150'],
            'pic_kontak' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'in:aktif,nonaktif'],
            'catatan' => ['nullable', 'string'],
        ], [
            'nama.required' => 'Nama PT / Warehouse Eksternal wajib diisi.',
            'nama.unique' => 'Nama PT / Warehouse Eksternal ini sudah digunakan oleh data lain.',
            'status.required' => 'Status aktif/nonaktif wajib dipilih.',
            'status.in' => 'Pilihan status tidak valid.',
        ]);

        $oldName = $externalWarehouse->nama;
        $externalWarehouse->update($validated);

        // Jika nama PT diubah, sinkronkan lokasi pada shipments terkait jika perlu
        if ($oldName !== $externalWarehouse->nama) {
            Shipment::where('warehouse_type', 'external')
                ->where('warehouse_lokasi', $oldName)
                ->update(['warehouse_lokasi' => $externalWarehouse->nama]);
        }

        return redirect()->route('settings.external-warehouses.index')
            ->with('success', "Data Warehouse Eksternal \"{$externalWarehouse->nama}\" berhasil diperbarui.");
    }

    /**
     * Toggle the active status of an external warehouse.
     */
    public function toggleStatus(ExternalWarehouse $externalWarehouse): RedirectResponse
    {
        $newStatus = $externalWarehouse->status === 'aktif' ? 'nonaktif' : 'aktif';
        $externalWarehouse->update(['status' => $newStatus]);

        $statusLabel = $newStatus === 'aktif' ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back()
            ->with('success', "Warehouse Eksternal \"{$externalWarehouse->nama}\" berhasil {$statusLabel}.");
    }

    /**
     * Soft delete the specified external warehouse (shipments.warehouse_lokasi string stays intact).
     */
    public function destroy(ExternalWarehouse $externalWarehouse): RedirectResponse
    {
        $nama = $externalWarehouse->nama;
        $externalWarehouse->delete();

        return redirect()->route('settings.external-warehouses.index')
            ->with('success', "Warehouse Eksternal \"{$nama}\" berhasil diarsipkan (soft delete).");
    }

    public function restore(int $id): RedirectResponse
    {
        $warehouse = ExternalWarehouse::onlyTrashed()->findOrFail($id);
        $warehouse->restore();

        return redirect()->route('settings.external-warehouses.index')
            ->with('success', "Warehouse Eksternal \"{$warehouse->nama}\" berhasil dipulihkan dari arsip.");
    }

    public static function excelColumns(): array
    {
        return [
            'nama' => 'Nama',
            'kode' => 'Kode',
            'alamat' => 'Alamat',
            'pic_nama' => 'PIC Nama',
            'pic_kontak' => 'PIC Kontak',
            'status' => 'Status',
            'catatan' => 'Catatan',
        ];
    }

    public function downloadTemplate(Request $request, MasterExcelService $excel)
    {
        if ($request->input('format') === 'csv') {
            return $excel->downloadTemplateCsv('Template_Master_Warehouse_Eksternal', self::excelColumns());
        }

        return $excel->downloadTemplateXlsx('Template_Master_Warehouse_Eksternal', self::excelColumns());
    }

    public function exportExcel(MasterExcelService $excel)
    {
        $rows = ExternalWarehouse::orderBy('nama')->get()->map(fn (ExternalWarehouse $w) => [
            'nama' => $w->nama,
            'kode' => $w->kode ?? '',
            'alamat' => $w->alamat ?? '',
            'pic_nama' => $w->pic_nama ?? '',
            'pic_kontak' => $w->pic_kontak ?? '',
            'status' => $w->status ?: 'aktif',
            'catatan' => $w->catatan ?? '',
        ]);

        return $excel->downloadDataXlsx('Master_Warehouse_Eksternal_'.now('Asia/Jakarta')->format('Ymd'), self::excelColumns(), $rows);
    }

    public function importExcel(Request $request, MasterExcelService $excel): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ]);

        try {
            $parsed = $excel->parseUploadedFile($request->file('file'), self::excelColumns(), ['nama']);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $updateExisting = $request->boolean('update_existing', true);
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($parsed['rows'] as $row) {
            $nama = FormatHelper::toUpper($row['nama'] ?? '');
            if ($nama === '') {
                $skipped++;
                continue;
            }

            $status = strtolower(trim($row['status'] ?? 'aktif')) === 'nonaktif' ? 'nonaktif' : 'aktif';
            $payload = [
                'nama' => $nama,
                'kode' => trim((string) ($row['kode'] ?? '')) ?: null,
                'alamat' => trim((string) ($row['alamat'] ?? '')) ?: null,
                'pic_nama' => trim((string) ($row['pic_nama'] ?? '')) ?: null,
                'pic_kontak' => trim((string) ($row['pic_kontak'] ?? '')) ?: null,
                'status' => $status,
                'catatan' => trim((string) ($row['catatan'] ?? '')) ?: null,
            ];

            $existing = ExternalWarehouse::withTrashed()->where('nama', $nama)->first();
            if ($existing) {
                if (! $updateExisting && ! $existing->trashed()) {
                    $skipped++;
                    continue;
                }
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $existing->update($payload);
                $updated++;
            } else {
                ExternalWarehouse::create($payload);
                $created++;
            }
        }

        $redirect = redirect()->route('settings.external-warehouses.index')
            ->with('success', "Import Warehouse Eksternal selesai: {$created} baru, {$updated} diperbarui/dipulihkan, {$skipped} dilewati.");
        if ($emptyNotice = $excel->buildEmptyColumnsPopupNotice($parsed['rows'])) {
            $redirect->with('import_empty_notice', $emptyNotice);
        }

        return $redirect;
    }
}
