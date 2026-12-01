<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductVariantController extends Controller
{
    public function index(Request $request): View
    {
        $commodity = strtolower((string) $request->input('commodity', 'fiber'));
        $allowedCommodities = ['fiber', 'sodium', 'yarn', 'sliver'];
        if (! in_array($commodity, $allowedCommodities, true)) {
            $commodity = 'fiber';
        }

        $query = ProductVariant::where('commodity', $commodity)->orderBy('sort_order')->orderBy('code');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('short_spec', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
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

        return view('settings.product-variants.index', compact('variants', 'commodity', 'countsByCommodity'));
    }

    public function store(Request $request): RedirectResponse
    {
        $commodity = strtolower(trim((string) $request->input('commodity', 'fiber')));
        $request->merge(['commodity' => $commodity]);

        $validated = $request->validate([
            'commodity' => ['required', 'in:fiber,sodium,yarn,sliver'],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('product_variants', 'code')->where(fn ($q) => $q->where('commodity', $commodity)),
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
            'commodity' => ['required', 'in:fiber,sodium,yarn,sliver'],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('product_variants', 'code')
                    ->where(fn ($q) => $q->where('commodity', $commodity))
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
            ->with('success', "Varian {$code} berhasil dihapus dari master data.");
    }
}
