<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Emkl;
use App\Models\ExternalWarehouse;
use App\Models\GateDriver;
use App\Models\GateGoodsType;
use App\Models\GateParty;
use App\Models\GateTransporter;
use App\Models\GateUserCategory;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\SopPhotoPoint;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Display settings hub overview.
     */
    public function index(): View
    {
        $totalUsers = User::count();
        $totalSuperadmin = User::where('role', 'superadmin')->count();
        $totalAdmin = User::where('role', 'admin')->count();
        $totalSupervisor = User::where('role', 'supervisor')->count();
        $totalManager = User::where('role', 'manager')->count();
        $totalBondedZone = User::where('role', 'bondedzone')->count();
        $totalSecurity = User::where('role', 'security')->count();
        $totalOperator = User::where('role', 'operator')->count();

        $gateMastersStats = [
            'categories' => GateUserCategory::count(),
            'goods' => GateGoodsType::count(),
            'transporters' => GateTransporter::count(),
            'suppliers' => GateParty::count(),
            'drivers' => GateDriver::count(),
            'bonded_goods' => GateGoodsType::where('requires_bonded_approval', true)->count(),
            'wb_exempt_goods' => GateGoodsType::where('requires_wb_weighing', false)->count(),
        ];

        $totalSop = SopPhotoPoint::count();
        $totalSopWajib = SopPhotoPoint::where('wajib', true)->count();
        $totalSopFoto = SopPhotoPoint::where('tipe_item', 'foto')->count();
        $totalSopVideo = SopPhotoPoint::where('tipe_item', 'video')->count();

        $totalExternalWarehouses = ExternalWarehouse::count();
        $totalExternalWarehousesActive = ExternalWarehouse::where('status', 'aktif')->count();

        $totalCustomers = Customer::count();
        $totalCustomersActive = Customer::where('status', 'aktif')->count();

        $totalEmkls = Emkl::count();
        $totalEmklsActive = Emkl::where('status', 'aktif')->count();

        $totalProductVariants = ProductVariant::count();

        $settings = SystemSetting::all();

        $activeRoles = User::query()
            ->select('role')
            ->distinct()
            ->orderBy('role')
            ->pluck('role')
            ->map(fn ($r) => ucfirst((string) $r))
            ->values();
        $totalRoles = $activeRoles->count();
        $rolesLabel = $activeRoles->implode(', ');

        $productTypesLabel = collect(\App\Services\SystemOptionService::commodityValues())
            ->map(fn ($c) => ucfirst((string) $c))
            ->implode(', ');

        return view('settings.index', compact(
            'totalUsers',
            'totalSuperadmin',
            'totalAdmin',
            'totalSupervisor',
            'totalManager',
            'totalBondedZone',
            'totalSecurity',
            'totalOperator',
            'gateMastersStats',
            'totalSop',
            'totalSopWajib',
            'totalSopFoto',
            'totalSopVideo',
            'totalExternalWarehouses',
            'totalExternalWarehousesActive',
            'totalCustomers',
            'totalCustomersActive',
            'totalEmkls',
            'totalEmklsActive',
            'totalProductVariants',
            'settings',
            'totalRoles',
            'rolesLabel',
            'productTypesLabel'
        ));
    }
}
