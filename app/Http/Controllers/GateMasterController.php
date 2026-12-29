<?php

namespace App\Http\Controllers;

use App\Helpers\FormatHelper;
use App\Models\GateDriver;
use App\Models\GateGoodsType;
use App\Models\GateParty;
use App\Models\GateTransporter;
use App\Models\GateUserCategory;
use App\Models\GateVehicle;
use App\Models\InboundPhotoPoint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GateMasterController extends Controller
{
    public const VALID_TYPES = [
        'categories',
        'drivers',
        'vehicles',
        'transporters',
        'parties',
        'goods',
    ];

    public function index(Request $request): View
    {
        $type = (string) $request->query('type', 'categories');
        if (! in_array($type, self::VALID_TYPES, true)) {
            $type = 'categories';
        }

        $search = trim((string) $request->query('search', ''));
        $upperSearch = mb_strtoupper($search, 'UTF-8');
        $categoryFilter = trim((string) $request->query('category', ''));

        $counts = [
            'categories' => GateUserCategory::count(),
            'drivers' => GateDriver::count(),
            'vehicles' => GateVehicle::count(),
            'transporters' => GateTransporter::count(),
            'parties' => GateParty::count(),
            'goods' => GateGoodsType::count(),
        ];

        $items = match ($type) {
            'categories' => GateUserCategory::query()
                ->when($upperSearch !== '', fn ($q) => $q->where('name', 'like', "%{$upperSearch}%"))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString(),
            'drivers' => GateDriver::query()
                ->when($upperSearch !== '', fn ($q) => $q->where(function ($sub) use ($upperSearch) {
                    $sub->where('driver_name', 'like', "%{$upperSearch}%")
                        ->orWhere('driver_ktp', 'like', "%{$upperSearch}%")
                        ->orWhere('phone', 'like', "%{$upperSearch}%");
                }))
                ->orderBy('driver_name')
                ->paginate(25)
                ->withQueryString(),
            'vehicles' => GateVehicle::query()
                ->when($upperSearch !== '', fn ($q) => $q->where(function ($sub) use ($upperSearch) {
                    $sub->where('plate_number', 'like', "%{$upperSearch}%")
                        ->orWhere('default_transporter', 'like', "%{$upperSearch}%")
                        ->orWhere('default_goods_type', 'like', "%{$upperSearch}%");
                }))
                ->orderBy('plate_number')
                ->paginate(25)
                ->withQueryString(),
            'transporters' => GateTransporter::query()
                ->when($upperSearch !== '', fn ($q) => $q->where('name', 'like', "%{$upperSearch}%"))
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString(),
            'parties' => GateParty::query()
                ->when($upperSearch !== '', fn ($q) => $q->where('name', 'like', "%{$upperSearch}%"))
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString(),
            'goods' => GateGoodsType::query()
                ->when($upperSearch !== '', fn ($q) => $q->where('name', 'like', "%{$upperSearch}%"))
                ->when($categoryFilter !== '', fn ($q) => $q->where('default_user_category', mb_strtoupper($categoryFilter, 'UTF-8')))
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString(),
        };

        return view('settings.gate-masters.index', [
            'type' => $type,
            'search' => $search,
            'categoryFilter' => $categoryFilter,
            'items' => $items,
            'counts' => $counts,
            'categories' => GateUserCategory::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $this->ensureValidType($type);

        match ($type) {
            'categories' => $this->storeCategory($request),
            'drivers' => $this->storeDriver($request),
            'vehicles' => $this->storeVehicle($request),
            'transporters' => $this->storeSimpleName($request, GateTransporter::class, 'gate_transporters'),
            'parties' => $this->storeSimpleName($request, GateParty::class, 'gate_parties'),
            'goods' => $this->storeGoods($request),
        };

        if ($request->boolean('redirect_back')) {
            return back()->with('success', 'Data master berhasil ditambahkan.');
        }

        return redirect()
            ->route('settings.gate-masters.index', ['type' => $type])
            ->with('success', 'Data master Gate berhasil ditambahkan.');
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $this->ensureValidType($type);

        match ($type) {
            'categories' => $this->updateCategory($request, $id),
            'drivers' => $this->updateDriver($request, $id),
            'vehicles' => $this->updateVehicle($request, $id),
            'transporters' => $this->updateSimpleName($request, GateTransporter::class, 'gate_transporters', $id),
            'parties' => $this->updateSimpleName($request, GateParty::class, 'gate_parties', $id),
            'goods' => $this->updateGoods($request, $id),
        };

        if ($request->boolean('redirect_back')) {
            return back()->with('success', 'Data master berhasil diperbarui.');
        }

        return redirect()
            ->route('settings.gate-masters.index', ['type' => $type])
            ->with('success', 'Data master Gate berhasil diperbarui.');
    }

    public function destroy(Request $request, string $type, int $id): RedirectResponse
    {
        $this->ensureValidType($type);

        $modelClass = match ($type) {
            'categories' => GateUserCategory::class,
            'drivers' => GateDriver::class,
            'vehicles' => GateVehicle::class,
            'transporters' => GateTransporter::class,
            'parties' => GateParty::class,
            'goods' => GateGoodsType::class,
        };

        $record = $modelClass::findOrFail($id);
        $record->delete();

        if ($request->boolean('redirect_back')) {
            return back()->with('success', 'Data master berhasil dihapus.');
        }

        return redirect()
            ->route('settings.gate-masters.index', ['type' => $type])
            ->with('success', 'Data master Gate berhasil dihapus.');
    }

    public function inboundIndex(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $filter = (string) $request->query('filter', 'all');

        $query = GateGoodsType::query()->orderBy('name');
        if ($search !== '') {
            $upper = mb_strtoupper($search, 'UTF-8');
            $query->where(function ($q) use ($upper) {
                $q->where('name', 'like', "%{$upper}%")
                    ->orWhere('default_user_category', 'like', "%{$upper}%");
            });
        }

        if ($filter === 'bonded') {
            $query->where('requires_bonded_approval', true);
        } elseif ($filter === 'direct') {
            $query->where('requires_bonded_approval', false);
        } elseif ($filter === 'wb_exempt') {
            $query->where('requires_wb_weighing', false);
        }

        $items = $query->paginate(25)->withQueryString();
        $stats = [
            'total' => GateGoodsType::count(),
            'bonded' => GateGoodsType::where('requires_bonded_approval', true)->count(),
            'direct' => GateGoodsType::where('requires_bonded_approval', false)->count(),
            'wb_exempt' => GateGoodsType::where('requires_wb_weighing', false)->count(),
        ];

        return view('settings.inbound-masters.index', [
            'items' => $items,
            'stats' => $stats,
            'search' => $search,
            'filter' => $filter,
            'type' => 'goods',
            'categories' => GateUserCategory::orderBy('sort_order')->orderBy('name')->get(),
            'photoPoints' => InboundPhotoPoint::orderBy('urutan')->orderBy('id')->get(),
        ]);
    }

    public function storeInboundPhotoPoint(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'urutan' => ['nullable', 'integer', 'min:1'],
            'nama_titik' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'goods_type' => ['nullable', 'string', 'max:150'],
        ], [
            'nama_titik.required' => 'Nama titik foto Inbound wajib diisi.',
        ]);

        InboundPhotoPoint::create([
            'urutan' => $validated['urutan'] ?? ((int) InboundPhotoPoint::max('urutan') + 1),
            'nama_titik' => $validated['nama_titik'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'goods_type' => $validated['goods_type'] ?? null,
            'wajib' => $request->boolean('wajib'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Titik foto dinamis Inbound berhasil ditambahkan.');
    }

    public function updateInboundPhotoPoint(Request $request, InboundPhotoPoint $photoPoint): RedirectResponse
    {
        $validated = $request->validate([
            'urutan' => ['nullable', 'integer', 'min:1'],
            'nama_titik' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'goods_type' => ['nullable', 'string', 'max:150'],
        ], [
            'nama_titik.required' => 'Nama titik foto Inbound wajib diisi.',
        ]);

        $photoPoint->update([
            'urutan' => $validated['urutan'] ?? $photoPoint->urutan,
            'nama_titik' => $validated['nama_titik'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'goods_type' => $validated['goods_type'] ?? null,
            'wajib' => $request->boolean('wajib'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Titik foto dinamis Inbound berhasil diperbarui.');
    }

    public function destroyInboundPhotoPoint(InboundPhotoPoint $photoPoint): RedirectResponse
    {
        $photoPoint->delete();

        return back()->with('success', 'Titik foto dinamis Inbound berhasil dihapus.');
    }

    public function toggleGoodsFlag(Request $request, GateGoodsType $goodsType): RedirectResponse
    {
        $field = (string) $request->input('field', 'requires_bonded_approval');
        if (! in_array($field, ['requires_bonded_approval', 'requires_wb_weighing'], true)) {
            abort(422, 'Field tidak valid.');
        }

        $goodsType->update([
            $field => ! (bool) $goodsType->{$field},
        ]);

        return back()->with('success', "Aturan alur untuk {$goodsType->name} berhasil diperbarui.");
    }

    private function ensureValidType(string $type): void
    {
        abort_unless(in_array($type, self::VALID_TYPES, true), 404);
    }

    private function storeCategory(Request $request): void
    {
        $name = FormatHelper::toUpper((string) $request->input('name'));
        $request->merge(['name' => $name]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:gate_user_categories,name'],
            'flow_direction' => ['required', 'in:outbound,inbound,other'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        GateUserCategory::create([
            'name' => $validated['name'],
            'flow_direction' => $validated['flow_direction'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);
    }

    private function updateCategory(Request $request, int $id): void
    {
        $category = GateUserCategory::findOrFail($id);
        $name = FormatHelper::toUpper((string) $request->input('name'));
        $request->merge(['name' => $name]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('gate_user_categories', 'name')->ignore($category->id)],
            'flow_direction' => ['required', 'in:outbound,inbound,other'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'name' => $validated['name'],
            'flow_direction' => $validated['flow_direction'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);
    }

    private function storeDriver(Request $request): void
    {
        $validated = $request->validate([
            'driver_name' => ['required', 'string', 'max:150'],
            'driver_ktp' => ['nullable', 'string', 'max:50'],
            'driver_id_card' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $key = $this->driverKey($validated['driver_name'], $validated['driver_ktp'] ?? null);
        abort_if(GateDriver::where('normalized_key', $key)->exists(), 422, 'Driver dengan nama & KTP tersebut sudah ada.');

        GateDriver::create([
            'driver_name' => $validated['driver_name'],
            'driver_ktp' => $validated['driver_ktp'] ?? null,
            'driver_id_card' => $validated['driver_id_card'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'normalized_key' => $key,
        ]);
    }

    private function updateDriver(Request $request, int $id): void
    {
        $driver = GateDriver::findOrFail($id);
        $validated = $request->validate([
            'driver_name' => ['required', 'string', 'max:150'],
            'driver_ktp' => ['nullable', 'string', 'max:50'],
            'driver_id_card' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $key = $this->driverKey($validated['driver_name'], $validated['driver_ktp'] ?? null);
        abort_if(
            GateDriver::where('normalized_key', $key)->where('id', '!=', $driver->id)->exists(),
            422,
            'Driver dengan nama & KTP tersebut sudah ada.'
        );

        $driver->update([
            'driver_name' => $validated['driver_name'],
            'driver_ktp' => $validated['driver_ktp'] ?? null,
            'driver_id_card' => $validated['driver_id_card'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'normalized_key' => $key,
        ]);
    }

    private function storeVehicle(Request $request): void
    {
        $plate = FormatHelper::formatPlatNomor((string) $request->input('plate_number'));
        $request->merge([
            'plate_number' => $plate,
            'default_transporter' => $request->filled('default_transporter') ? FormatHelper::toUpper((string) $request->input('default_transporter')) : null,
            'default_goods_type' => $request->filled('default_goods_type') ? FormatHelper::toUpper((string) $request->input('default_goods_type')) : null,
        ]);

        $validated = $request->validate([
            'plate_number' => ['required', 'string', 'max:30', 'unique:gate_vehicles,plate_number'],
            'default_transporter' => ['nullable', 'string', 'max:150'],
            'default_goods_type' => ['nullable', 'string', 'max:150'],
        ]);

        GateVehicle::create($validated);
    }

    private function updateVehicle(Request $request, int $id): void
    {
        $vehicle = GateVehicle::findOrFail($id);
        $plate = FormatHelper::formatPlatNomor((string) $request->input('plate_number'));
        $request->merge([
            'plate_number' => $plate,
            'default_transporter' => $request->filled('default_transporter') ? FormatHelper::toUpper((string) $request->input('default_transporter')) : null,
            'default_goods_type' => $request->filled('default_goods_type') ? FormatHelper::toUpper((string) $request->input('default_goods_type')) : null,
        ]);

        $validated = $request->validate([
            'plate_number' => ['required', 'string', 'max:30', Rule::unique('gate_vehicles', 'plate_number')->ignore($vehicle->id)],
            'default_transporter' => ['nullable', 'string', 'max:150'],
            'default_goods_type' => ['nullable', 'string', 'max:150'],
        ]);

        $vehicle->update($validated);
    }

    /**
     * @param  class-string<GateTransporter|GateParty>  $modelClass
     */
    private function storeSimpleName(Request $request, string $modelClass, string $table): void
    {
        $name = FormatHelper::toUpper((string) preg_replace('/\s+/', ' ', (string) $request->input('name')));
        $request->merge(['name' => $name]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', "unique:{$table},name"],
        ]);

        $modelClass::create($validated);
    }

    /**
     * @param  class-string<GateTransporter|GateParty>  $modelClass
     */
    private function updateSimpleName(Request $request, string $modelClass, string $table, int $id): void
    {
        $record = $modelClass::findOrFail($id);
        $name = FormatHelper::toUpper((string) preg_replace('/\s+/', ' ', (string) $request->input('name')));
        $request->merge(['name' => $name]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique($table, 'name')->ignore($record->id)],
        ]);

        $record->update($validated);
    }

    private function storeGoods(Request $request): void
    {
        $name = FormatHelper::toUpper((string) preg_replace('/\s+/', ' ', (string) $request->input('name')));
        $request->merge(['name' => $name]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:gate_goods_types,name'],
            'default_user_category' => ['nullable', 'string', 'max:50'],
            'requires_bonded_approval' => ['nullable', 'boolean'],
            'requires_wb_weighing' => ['nullable', 'boolean'],
        ]);

        GateGoodsType::create([
            'name' => $validated['name'],
            'default_user_category' => $validated['default_user_category'] ?? null,
            'requires_bonded_approval' => $request->boolean('requires_bonded_approval'),
            'requires_wb_weighing' => $request->boolean('requires_wb_weighing', true),
        ]);
    }

    private function updateGoods(Request $request, int $id): void
    {
        $goods = GateGoodsType::findOrFail($id);
        $name = FormatHelper::toUpper((string) preg_replace('/\s+/', ' ', (string) $request->input('name')));
        $request->merge(['name' => $name]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('gate_goods_types', 'name')->ignore($goods->id)],
            'default_user_category' => ['nullable', 'string', 'max:50'],
            'requires_bonded_approval' => ['nullable', 'boolean'],
            'requires_wb_weighing' => ['nullable', 'boolean'],
        ]);

        $goods->update([
            'name' => $validated['name'],
            'default_user_category' => $validated['default_user_category'] ?? null,
            'requires_bonded_approval' => $request->boolean('requires_bonded_approval'),
            'requires_wb_weighing' => $request->boolean('requires_wb_weighing'),
        ]);
    }

    private function driverKey(string $name, ?string $ktp): string
    {
        $cleanName = FormatHelper::toUpper((string) preg_replace('/\s+/', ' ', $name));
        $cleanKtp = FormatHelper::toUpper((string) preg_replace('/\s+/', '', (string) $ktp));

        return $cleanName . '|' . $cleanKtp;
    }
}
