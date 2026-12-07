<?php

namespace App\Http\Controllers;

use App\Helpers\FormatHelper;
use App\Models\Emkl;
use App\Services\MasterExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class EmklController extends Controller
{
    public function index(Request $request): View
    {
        $showingTrashed = $request->boolean('trashed');
        $query = ($showingTrashed ? Emkl::onlyTrashed() : Emkl::query())->orderBy('nama');

        if ($search = trim((string) $request->input('search'))) {
            $term = '%'.strtolower($search).'%';
            $query->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(nama) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(COALESCE(catatan, \'\')) LIKE ?', [$term]);
            });
        }

        if (! $showingTrashed && ($status = $request->input('status'))) {
            if (in_array($status, ['aktif', 'nonaktif'], true)) {
                $query->where('status', $status);
            }
        }

        $emkls = $query->paginate(15)->withQueryString();
        $totalEmkls = Emkl::count();
        $totalAktif = Emkl::where('status', 'aktif')->count();
        $totalNonaktif = Emkl::where('status', 'nonaktif')->count();
        $totalTerhapus = Emkl::onlyTrashed()->count();

        return view('settings.emkl.index', compact(
            'emkls',
            'totalEmkls',
            'totalAktif',
            'totalNonaktif',
            'totalTerhapus',
            'showingTrashed'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('nama')) {
            $request->merge(['nama' => FormatHelper::toUpper($request->input('nama'))]);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique('emkl', 'nama')->whereNull('deleted_at')],
            'status' => ['required', 'in:aktif,nonaktif'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama EMKL / Agen Forwarding wajib diisi.',
            'nama.unique' => 'Nama EMKL ini sudah terdaftar.',
        ]);

        $emkl = Emkl::create($validated);

        return redirect()->route('settings.emkl.index')
            ->with('success', "EMKL \"{$emkl->nama}\" berhasil ditambahkan ke master data.");
    }

    public function update(Request $request, Emkl $emkl): RedirectResponse
    {
        if ($request->filled('nama')) {
            $request->merge(['nama' => FormatHelper::toUpper($request->input('nama'))]);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255', Rule::unique('emkl', 'nama')->whereNull('deleted_at')->ignore($emkl->id)],
            'status' => ['required', 'in:aktif,nonaktif'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama EMKL / Agen Forwarding wajib diisi.',
            'nama.unique' => 'Nama EMKL ini sudah digunakan oleh data lain.',
        ]);

        $emkl->update($validated);

        return redirect()->route('settings.emkl.index')
            ->with('success', "Data EMKL \"{$emkl->nama}\" berhasil diperbarui.");
    }

    public function toggleStatus(Emkl $emkl): RedirectResponse
    {
        $newStatus = $emkl->status === 'aktif' ? 'nonaktif' : 'aktif';
        $emkl->update(['status' => $newStatus]);
        $label = $newStatus === 'aktif' ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "EMKL \"{$emkl->nama}\" berhasil {$label}.");
    }

    public function destroy(Emkl $emkl): RedirectResponse
    {
        $nama = $emkl->nama;
        $emkl->delete();

        return redirect()->route('settings.emkl.index')
            ->with('success', "EMKL \"{$nama}\" berhasil diarsipkan (soft delete). Data shipment lama tetap tersimpan sebagai teks.");
    }

    public function restore(int $id): RedirectResponse
    {
        $emkl = Emkl::onlyTrashed()->findOrFail($id);
        $emkl->restore();

        return redirect()->route('settings.emkl.index')
            ->with('success', "EMKL \"{$emkl->nama}\" berhasil dipulihkan dari arsip.");
    }

    public static function excelColumns(): array
    {
        return [
            'nama' => 'Nama',
            'status' => 'Status',
            'catatan' => 'Catatan',
        ];
    }

    public function downloadTemplate(Request $request, MasterExcelService $excel)
    {
        if ($request->input('format') === 'csv') {
            return $excel->downloadTemplateCsv('Template_Master_EMKL', self::excelColumns());
        }

        return $excel->downloadTemplateXlsx('Template_Master_EMKL', self::excelColumns());
    }

    public function exportExcel(MasterExcelService $excel)
    {
        $rows = Emkl::orderBy('nama')->get()->map(fn (Emkl $e) => [
            'nama' => $e->nama,
            'status' => $e->status ?: 'aktif',
            'catatan' => $e->catatan ?? '',
        ]);

        return $excel->downloadDataXlsx('Master_EMKL_'.now('Asia/Jakarta')->format('Ymd'), self::excelColumns(), $rows);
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
                'status' => $status,
                'catatan' => trim((string) ($row['catatan'] ?? '')) ?: null,
            ];

            $existing = Emkl::withTrashed()->where('nama', $nama)->first();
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
                Emkl::create($payload);
                $created++;
            }
        }

        $redirect = redirect()->route('settings.emkl.index')
            ->with('success', "Import EMKL selesai: {$created} baru, {$updated} diperbarui/dipulihkan, {$skipped} dilewati.");
        if ($emptyNotice = $excel->buildEmptyColumnsPopupNotice($parsed['rows'])) {
            $redirect->with('import_empty_notice', $emptyNotice);
        }

        return $redirect;
    }
}
