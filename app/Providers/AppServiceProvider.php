<?php

namespace App\Providers;

use App\Models\Shipment;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (request()->header('x-forwarded-proto') === 'https' || str_contains(request()->header('host', ''), 'ngrok') || request()->isSecure()) {
            URL::forceScheme('https');
        }

        // Bagikan jumlah shipment yang sedang dalam proses staging aktif (status = draft) secara dinamis
        View::composer(['components.layout', 'settings.tabs'], function ($view) {
            $activeStagingCount = 0;
            $pendingGatePassCount = 0;
            $sopPointsCount = 0;
            $activeGateEntryCount = 0;
            $activeWeighbridgeCount = 0;
            $activeInboundCount = 0;
            try {
                if (Schema::hasTable('shipments')) {
                    $activeStagingCount = Shipment::where('status', 'draft')->count();
                    if (Schema::hasTable('gate_passes')) {
                        $pendingGatePassCount = Shipment::where('status', 'submitted')
                            ->where(function ($q) {
                                $q->whereDoesntHave('gatePass')
                                    ->orWhereHas('gatePass', fn ($gq) => $gq->where('status', '!=', 'approved'));
                            })
                            ->count();
                    }
                }
                if (Schema::hasTable('sop_photo_points')) {
                    $sopPointsCount = \App\Models\SopPhotoPoint::count();
                }
                if (Schema::hasTable('gate_entries')) {
                    $activeStatuses = [
                        \App\Models\GateEntry::STATUS_CHECKED_IN,
                        \App\Models\GateEntry::STATUS_APPROVED,
                        \App\Models\GateEntry::STATUS_IN_PROCESS,
                        \App\Models\GateEntry::STATUS_READY_OUT,
                    ];
                    $activeGateEntryCount = \App\Models\GateEntry::whereIn('status', $activeStatuses)->count();
                    $activeInboundCount = \App\Models\GateEntry::whereIn('status', $activeStatuses)
                        ->where(fn ($q) => $q->where('purpose', \App\Models\GateEntry::PURPOSE_BONGKAR)->orWhereIn('user_category', ['RAW MATERIAL', 'RM']))
                        ->count();

                    $exemptGoods = Schema::hasTable('gate_goods_types')
                        ? \App\Models\GateGoodsType::where('requires_wb_weighing', false)->pluck('name')->push('PULP')->unique()->all()
                        : ['PULP'];
                    $activeWeighbridgeCount = \App\Models\GateEntry::whereIn('status', $activeStatuses)
                        ->whereNull('wb_out_at')
                        ->whereNotIn('goods_type', $exemptGoods)
                        ->count();
                }
            } catch (\Throwable $e) {
                // Fail-safe jika database belum siap
            }
            $view->with([
                'activeStagingCount' => $activeStagingCount,
                'pendingGatePassCount' => $pendingGatePassCount,
                'sopPointsCount' => $sopPointsCount,
                'activeGateEntryCount' => $activeGateEntryCount,
                'activeWeighbridgeCount' => $activeWeighbridgeCount,
                'activeInboundCount' => $activeInboundCount,
            ]);
        });

        // Bagikan parameter sistem & branding perusahaan secara dinamis (ter-cache) ke seluruh view
        View::composer('*', function ($view) {
            try {
                $brandingData = \App\Services\BrandingService::toViewData();
                $view->with($brandingData);

                if (Schema::hasTable('system_settings')) {
                    $appName = \App\Models\SystemSetting::get('app_name', 'SPV-Track');
                    $warehouseDefaultName = \App\Models\SystemSetting::get('warehouse_default_name', 'Warehouse A (Fiber & Sodium)');

                    $locations = \App\Models\SystemSetting::get('warehouse_locations', ['Atas', 'Tengah', 'Bawah']);
                    if (is_string($locations)) {
                        $locations = json_decode($locations, true) ?: array_values(array_filter(array_map('trim', explode(',', $locations))));
                    }

                    $productTypes = \App\Models\SystemSetting::get('product_types', ['Fiber', 'Sodium', 'Sliver', 'Yarn']);
                    if (is_string($productTypes)) {
                        $productTypes = json_decode($productTypes, true) ?: array_values(array_filter(array_map('trim', explode(',', $productTypes))));
                    }

                    $view->with([
                        'appName' => $appName,
                        'warehouseDefaultName' => $warehouseDefaultName,
                        'systemWarehouseLocations' => $locations,
                        'systemProductTypes' => $productTypes,
                    ]);
                }
            } catch (\Throwable $e) {
                // Fail-safe jika database belum siap / migrasi
            }
        });
    }
}

