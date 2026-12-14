<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use App\Services\MasterExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ProductVariantController extends Controller
{
    public function index(Request $request): View
    {
        $commodity = strtolower((string) $request->input('commodity', 'fiber'));
        $allowedCommodities = \App\Services\SystemOptionService::commodityValues();
        if (! in_array($commodity, $allowedCommodities, true)) {
            $commodity = 'fiber';
        }

        $showingTrashed = $request->boolean('trashed');
        $query = ($showingTrashed ? ProductVariant::onlyTrashed() : ProductVariant::query())
            ->where('commodity', $commodity)
            ->orderBy('sort_order')
            ->orderBy('code');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('short_spec', 'like', "%{$search}%");
            });
        }

        if (! $showingTrashed && ($status = $request->input('status'))) {
            if ($status === 'aktif') {
                $query->where('is_active', true);
            } elseif ($status === 'nonaktif') {
                $query->where('is_active', false);
            }
        }

        $variants = $query->paginate(20)->withQueryString();

        $countsByCommodity = [
            'fiber' => ProductVariant::where('commodity', 'fiber')->count(),
            'sodium' => ProductVariant::where('commodity', 'sodium')->count(),
            'yarn' => ProductVariant::where('commodity', 'yarn')->count(),
            'sliver' => ProductVariant::where('commodity', 'sliver')->count(),
        ];
        $totalTerhapus = ProductVariant::onlyTrashed()->where('commodity', $commodity)->count();

        return view('settings.product-variants.index', compact('variants', 'commodity', 'countsByCommodity', 'showingTrashed', 'totalTerhapus'));
    }

    public function store(Request $request): RedirectResponse
    {
        $commodity = strtolower(trim((string) $request->input('commodity', 'fiber')));
        $request->merge(['commodity' => $commodity]);

        $validated = $request->validate([
            'commodity' => ['required', Rule::in(\App\Services\SystemOptionService::commodityValues())],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('product_variants', 'code')->where(fn ($q) => $q->where('commodity', $commodity)->whereNull('deleted_at')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'short_spec' => ['nullable', 'string', 'max:100'],
            'default_unit' => ['required', 'string', 'max:50'],
            'sd_mat_a_grade' => ['nullable', 'string', 'max:50'],
            'sd_mat_sl' => ['nullable', 'string', 'max:50'],
            'sd_mat_lg' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'code.required' => 'Kode varian / ProdType wajib diisi.',
            'code.unique' => 'Kode varian ini sudah terdaftar pada komoditas tersebut.',
            'name.required' => 'Nama / deskripsi varian wajib diisi.',
            'default_unit.required' => 'Satuan default (Unit) wajib diisi.',
        ]);

        $attributes = array_filter([
            'sd_mat_a_grade' => $validated['sd_mat_a_grade'] ?? null,
            'sd_mat_sl' => $validated['sd_mat_sl'] ?? null,
            'sd_mat_lg' => $validated['sd_mat_lg'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        ProductVariant::create([
            'commodity' => $validated['commodity'],
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'short_spec' => trim((string) ($validated['short_spec'] ?? '')) ?: null,
            'default_unit' => trim($validated['default_unit']),
            'attributes' => ! empty($attributes) ? $attributes : null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        return redirect()->route('settings.product-variants.index', ['commodity' => $validated['commodity']])
            ->with('success', "Varian {$validated['code']} berhasil ditambahkan ke master data.");
    }

    public function update(Request $request, ProductVariant $productVariant): RedirectResponse
    {
        $commodity = strtolower(trim((string) $request->input('commodity', $productVariant->commodity)));
        $request->merge(['commodity' => $commodity]);

        $validated = $request->validate([
            'commodity' => ['required', Rule::in(\App\Services\SystemOptionService::commodityValues())],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('product_variants', 'code')
                    ->where(fn ($q) => $q->where('commodity', $commodity)->whereNull('deleted_at'))
                    ->ignore($productVariant->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'short_spec' => ['nullable', 'string', 'max:100'],
            'default_unit' => ['required', 'string', 'max:50'],
            'sd_mat_a_grade' => ['nullable', 'string', 'max:50'],
            'sd_mat_sl' => ['nullable', 'string', 'max:50'],
            'sd_mat_lg' => ['nullable', 'string', 'max:50'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $existingAttrs = is_array($productVariant->attributes) ? $productVariant->attributes : [];
        foreach (['sd_mat_a_grade', 'sd_mat_sl', 'sd_mat_lg'] as $attrKey) {
            if (array_key_exists($attrKey, $validated)) {
                $val = trim((string) ($validated[$attrKey] ?? ''));
                if ($val !== '') {
                    $existingAttrs[$attrKey] = $val;
                } else {
                    unset($existingAttrs[$attrKey]);
                }
            }
        }

        $productVariant->update([
            'commodity' => $validated['commodity'],
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'short_spec' => trim((string) ($validated['short_spec'] ?? '')) ?: null,
            'default_unit' => trim($validated['default_unit']),
            'attributes' => ! empty($existingAttrs) ? $existingAttrs : null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()->route('settings.product-variants.index', ['commodity' => $validated['commodity']])
            ->with('success', "Varian {$productVariant->code} berhasil diperbarui.");
    }

    public function toggleStatus(ProductVariant $productVariant): RedirectResponse
    {
        $productVariant->update(['is_active' => ! $productVariant->is_active]);
        $label = $productVariant->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('settings.product-variants.index', ['commodity' => $productVariant->commodity])
            ->with('success', "Varian {$productVariant->code} berhasil {$label}.");
    }

    public function destroy(ProductVariant $productVariant): RedirectResponse
    {
        $commodity = $productVariant->commodity;
        $code = $productVariant->code;
        $productVariant->delete();

        return redirect()->route('settings.product-variants.index', ['commodity' => $commodity])
            ->with('success', "Varian {$code} berhasil diarsipkan (soft delete).");
    }

    public function restore(int $id): RedirectResponse
    {
        $variant = ProductVariant::onlyTrashed()->findOrFail($id);
        $variant->restore();

        return redirect()->route('settings.product-variants.index', ['commodity' => $variant->commodity])
            ->with('success', "Varian {$variant->code} berhasil dipulihkan dari arsip.");
    }

    public static function excelColumns(): array
    {
        return [
            'commodity' => 'Komoditas',
            'code' => 'Kode',
            'name' => 'Nama Varian',
            'short_spec' => 'Spek Singkat',
            'default_unit' => 'Unit Default',
            'sd_mat_a_grade' => 'SD Mat A Grade',
            'sd_mat_sl' => 'SD Mat SL',
            'sd_mat_lg' => 'SD Mat LG',
            'sort_order' => 'Urutan',
            'status' => 'Status',
        ];
    }

    public function downloadTemplate(Request $request, MasterExcelService $excel)
    {
        if ($request->input('format') === 'csv') {
            return $excel->downloadTemplateCsv('Template_Master_Varian_Produk', self::excelColumns());
        }

        return $excel->downloadTemplateXlsx('Template_Master_Varian_Produk', self::excelColumns());
    }

    public function exportExcel(Request $request, MasterExcelService $excel)
    {
        $query = ProductVariant::orderBy('commodity')->orderBy('sort_order')->orderBy('code');
        if ($c = $request->input('commodity')) {
            $query->where('commodity', strtolower(trim((string) $c)));
        }

        $rows = $query->get()->map(function (ProductVariant $v) {
            $attrs = is_array($v->attributes) ? $v->attributes : [];

            return [
                'commodity' => $v->commodity,
                'code' => $v->code,
                'name' => $v->name,
                'short_spec' => $v->short_spec ?? '',
                'default_unit' => $v->default_unit,
                'sd_mat_a_grade' => $attrs['sd_mat_a_grade'] ?? '',
                'sd_mat_sl' => $attrs['sd_mat_sl'] ?? '',
                'sd_mat_lg' => $attrs['sd_mat_lg'] ?? '',
                'sort_order' => (string) $v->sort_order,
                'status' => $v->is_active ? 'aktif' : 'nonaktif',
            ];
        });

        return $excel->downloadDataXlsx('Master_Varian_Produk_'.now('Asia/Jakarta')->format('Ymd'), self::excelColumns(), $rows);
    }

    public function importExcel(Request $request, MasterExcelService $excel): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:10240'],
        ]);

        try {
            $parsed = $excel->parseUploadedFile($request->file('file'), self::excelColumns(), ['commodity', 'code', 'name']);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $updateExisting = $request->boolean('update_existing', true);
        $allowedCommodities = \App\Services\SystemOptionService::commodityValues();
        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($parsed['rows'] as $row) {
            $commodity = strtolower(trim($row['commodity'] ?? ''));
            $code = strtoupper(trim($row['code'] ?? ''));
            $name = trim($row['name'] ?? '');

            if (! in_array($commodity, $allowedCommodities, true) || $code === '' || $name === '') {
                $skipped++;
                continue;
            }

            $attrs = array_filter([
                'sd_mat_a_grade' => trim((string) ($row['sd_mat_a_grade'] ?? '')) ?: null,
                'sd_mat_sl' => trim((string) ($row['sd_mat_sl'] ?? '')) ?: null,
                'sd_mat_lg' => trim((string) ($row['sd_mat_lg'] ?? '')) ?: null,
            ], fn ($v) => $v !== null);

            $isActive = strtolower(trim($row['status'] ?? 'aktif')) !== 'nonaktif';

            $payload = [
                'commodity' => $commodity,
                'code' => $code,
                'name' => $name,
                'short_spec' => trim((string) ($row['short_spec'] ?? '')) ?: null,
                'default_unit' => trim((string) ($row['default_unit'] ?? '')) ?: 'Bale',
                'attributes' => ! empty($attrs) ? $attrs : null,
                'sort_order' => is_numeric($row['sort_order'] ?? '') ? (int) $row['sort_order'] : 0,
                'is_active' => $isActive,
            ];

            $existing = ProductVariant::withTrashed()
                ->where('commodity', $commodity)
                ->where('code', $code)
                ->first();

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
                ProductVariant::create($payload);
                $created++;
            }
        }

        $redirect = back()->with('success', "Import Varian Produk selesai: {$created} baru, {$updated} diperbarui/dipulihkan, {$skipped} dilewati.");
        if ($emptyNotice = $excel->buildEmptyColumnsPopupNotice($parsed['rows'])) {
            $redirect->with('import_empty_notice', $emptyNotice);
        }

        return $redirect;
    }
}
