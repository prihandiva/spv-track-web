<?php

namespace App\Http\Controllers;

use App\Helpers\FormatHelper;
use App\Models\Karyawan;
use App\Models\Shipment;
use App\Services\MasterExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class KaryawanController extends Controller
{
    /**
     * Display a listing of the petugas.
     */
    public function index(Request $request): View
    {
        $showingTrashed = $request->boolean('trashed');
        $query = ($showingTrashed ? Karyawan::onlyTrashed() : Karyawan::query())
            ->withCount('shipments')
            ->latest();

        if ($search = $request->input('search')) {
            $term = '%'.strtolower($search).'%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(nama) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(nomor_induk) LIKE ?', [$term]);
            });
        }

        if (! $showingTrashed && ($status = $request->input('status'))) {
            if (in_array($status, ['aktif', 'nonaktif'], true)) {
                $query->where('status', $status);
            }
        }

        if ($position = $request->input('position')) {
            if (in_array($position, ['operator', 'helper', 'checker', 'inspektor', 'supervisor'], true)) {
                $query->where('position', $position);
            }
        }

        $karyawans = $query->paginate(10)->withQueryString();

        $totalPetugas = Karyawan::count();
        $totalAktif = Karyawan::where('status', 'aktif')->count();
        $totalNonaktif = Karyawan::where('status', 'nonaktif')->count();
        $totalTerhapus = Karyawan::onlyTrashed()->count();
        $totalShipmentsHandled = Shipment::whereNotNull('karyawan_id')->count();

        return view('karyawan.index', compact(
            'karyawans',
            'totalPetugas',
            'totalAktif',
            'totalNonaktif',
            'totalTerhapus',
            'showingTrashed',
            'totalShipmentsHandled'
        ));
    }

    /**
     * Show the form for creating a new petugas.
     */
    public function create(): View
    {
        return view('karyawan.create');
    }

    /**
     * Store a newly created petugas in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('nama')) {
            $request->merge(['nama' => FormatHelper::toUpper($request->input('nama'))]);
        }
        if ($request->filled('nomor_induk')) {
            $request->merge(['nomor_induk' => FormatHelper::toUpper($request->input('nomor_induk'))]);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nomor_induk' => ['required', 'string', 'max:50', Rule::unique('karyawans', 'nomor_induk')->whereNull('deleted_at')],
            'position' => ['nullable', 'string', 'in:operator,helper,checker,inspektor,supervisor'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ], [
            'nama.required' => 'Nama petugas wajib diisi.',
            'nomor_induk.required' => 'Nomor induk / NIK wajib diisi.',
            'nomor_induk.unique' => 'Nomor induk / NIK ini sudah terdaftar.',
            'position.in' => 'Posisi harus berupa operator, helper, checker, inspektor, atau supervisor.',
            'status.required' => 'Status petugas wajib dipilih.',
        ]);

        $validated['position'] = ! empty($validated['position']) ? $validated['position'] : 'operator';

        $karyawan = Karyawan::create($validated);

        return redirect()->route('karyawan.index')
            ->with('success', "Petugas {$karyawan->nama} ({$karyawan->nomor_induk} - {$karyawan->position_label}) berhasil ditambahkan.");
    }

    /**
     * Display the specified petugas and their shipments.
     */
    public function show(Karyawan $karyawan): View
    {
        $karyawan->loadCount('shipments');
        $shipments = $karyawan->shipments()
            ->with(['evidenceItems'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $totalSubmitted = $karyawan->shipments()->where('status', 'submitted')->count();
        $totalDraft = $karyawan->shipments()->where('status', 'draft')->count();

        return view('karyawan.show', compact('karyawan', 'shipments', 'totalSubmitted', 'totalDraft'));
    }

    /**
     * Show the form for editing the specified petugas.
     */
    public function edit(Karyawan $karyawan): View
    {
        return view('karyawan.edit', compact('karyawan'));
    }

    /**
     * Update the specified petugas in storage.
     */
    public function update(Request $request, Karyawan $karyawan): RedirectResponse
    {
        if ($request->filled('nama')) {
            $request->merge(['nama' => FormatHelper::toUpper($request->input('nama'))]);
        }
        if ($request->filled('nomor_induk')) {
            $request->merge(['nomor_induk' => FormatHelper::toUpper($request->input('nomor_induk'))]);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nomor_induk' => [
                'required',
                'string',
                'max:50',
                Rule::unique('karyawans', 'nomor_induk')->whereNull('deleted_at')->ignore($karyawan->id),
            ],
            'position' => ['nullable', 'string', 'in:operator,helper,checker,inspektor,supervisor'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ], [
            'nama.required' => 'Nama petugas wajib diisi.',
            'nomor_induk.required' => 'Nomor induk / NIK wajib diisi.',
            'nomor_induk.unique' => 'Nomor induk / NIK ini sudah digunakan oleh petugas lain.',
            'position.in' => 'Posisi harus berupa operator, helper, checker, inspektor, atau supervisor.',
            'status.required' => 'Status petugas wajib dipilih.',
        ]);

        $validated['position'] = ! empty($validated['position']) ? $validated['position'] : ($karyawan->position ?? 'operator');

        $karyawan->update($validated);

        return redirect()->route('karyawan.index')
            ->with('success', "Data petugas {$karyawan->nama} berhasil diperbarui.");
    }

    /**
     * Soft delete the specified petugas (historical shipments remain intact via withTrashed).
     */
    public function destroy(Karyawan $karyawan): RedirectResponse
    {
        $nama = $karyawan->nama;
        $karyawan->delete();

        return redirect()->route('karyawan.index')
            ->with('success', "Petugas {$nama} berhasil diarsipkan (soft delete). Riwayat staging tetap terjaga.");
    }

    /**
     * Restore a soft-deleted petugas.
     */
    public function restore(int $id): RedirectResponse
    {
        $karyawan = Karyawan::onlyTrashed()->findOrFail($id);
        $karyawan->restore();

        return redirect()->route('karyawan.index')
            ->with('success', "Petugas {$karyawan->nama} berhasil dipulihkan dari arsip.");
    }

    public static function excelColumns(): array
    {
        return [
            'nama' => 'Nama',
            'nomor_induk' => 'Nomor Induk',
            'position' => 'Posisi',
            'status' => 'Status',
        ];
    }

    public function downloadTemplate(Request $request, MasterExcelService $excel)
    {
        if ($request->input('format') === 'csv') {
            return $excel->downloadTemplateCsv('Template_Master_Karyawan', self::excelColumns());
        }

        return $excel->downloadTemplateXlsx('Template_Master_Karyawan', self::excelColumns());
    }

    public function exportExcel(MasterExcelService $excel)
    {
        $rows = Karyawan::orderBy('nama')->get()->map(fn (Karyawan $k) => [
            'nama' => $k->nama,
            'nomor_induk' => $k->nomor_induk,
            'position' => $k->position ?: 'operator',
            'status' => $k->status ?: 'aktif',
        ]);

        return $excel->downloadDataXlsx('Master_Karyawan_'.now('Asia/Jakarta')->format('Ymd'), self::excelColumns(), $rows);
    }

    public function importExcel(Request $request, MasterExcelService $excel): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx atau .csv) terlebih dahulu.',
            'file.mimes' => 'Format file harus .xlsx atau .csv sesuai template.',
        ]);

        try {
            $parsed = $excel->parseUploadedFile($request->file('file'), self::excelColumns(), ['nama', 'nomor_induk']);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $updateExisting = $request->boolean('update_existing', true);
        $allowedPositions = ['operator', 'helper', 'checker', 'inspektor', 'supervisor'];
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($parsed['rows'] as $row) {
            $nama = FormatHelper::toUpper($row['nama'] ?? '');
            $nomorInduk = FormatHelper::toUpper($row['nomor_induk'] ?? '');
            if ($nama === '' || $nomorInduk === '') {
                $skipped++;
                continue;
            }

            $pos = strtolower(trim($row['position'] ?? 'operator'));
            if (! in_array($pos, $allowedPositions, true)) {
                $pos = 'operator';
            }

            $status = strtolower(trim($row['status'] ?? 'aktif')) === 'nonaktif' ? 'nonaktif' : 'aktif';

            $existing = Karyawan::withTrashed()->where('nomor_induk', $nomorInduk)->first();
            if ($existing) {
                if (! $updateExisting && ! $existing->trashed()) {
                    $skipped++;
                    continue;
                }
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $existing->update([
                    'nama' => $nama,
                    'position' => $pos,
                    'status' => $status,
                ]);
                $updated++;
            } else {
                Karyawan::create([
                    'nama' => $nama,
                    'nomor_induk' => $nomorInduk,
                    'position' => $pos,
                    'status' => $status,
                ]);
                $created++;
            }
        }

        $redirect = redirect()->route('karyawan.index')
            ->with('success', "Import Karyawan selesai: {$created} baru, {$updated} diperbarui/dipulihkan, {$skipped} dilewati.");
        if ($emptyNotice = $excel->buildEmptyColumnsPopupNotice($parsed['rows'])) {
            $redirect->with('import_empty_notice', $emptyNotice);
        }

        return $redirect;
    }

    /**
     * Toggle active/inactive status for the specified petugas.
     */
    public function toggleStatus(Karyawan $karyawan): RedirectResponse
    {
        $newStatus = $karyawan->status === 'aktif' ? 'nonaktif' : 'aktif';
        $karyawan->update(['status' => $newStatus]);

        $statusLabel = $newStatus === 'aktif' ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Status petugas {$karyawan->nama} berhasil {$statusLabel}.");
    }
}
