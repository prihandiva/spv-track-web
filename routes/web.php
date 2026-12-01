<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExternalWarehouseController;
use App\Http\Controllers\FieldAppController;
use App\Http\Controllers\GatePassController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\SodiumInspectionController;
use App\Http\Controllers\SopSettingController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\UserController;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Logout Route (POST & GET fallback)
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// Protected Routes (Session Required)
Route::middleware('auth')->group(function () {

    // 1. Dashboard (All roles: superadmin, admin, operator)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Monitoring Shipments (Viewable by all roles)
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');

    // 3. Downloads & Laporan (Admin & Superadmin)
    Route::middleware('role:admin,superadmin')->group(function () {
        Route::get('/shipments/download-batch-zip', [ShipmentController::class, 'downloadBatchZip'])->name('shipments.download-batch-zip');
        Route::get('/shipments/batch-zip-preview', [ShipmentController::class, 'previewBatchZip'])->name('shipments.batch-zip-preview');
        Route::get('/shipments/{shipment}/download-evidence', [ShipmentController::class, 'downloadZip'])->name('shipments.download-evidence')->whereNumber('shipment');
        Route::get('/shipments/{shipment}/report', [ShipmentController::class, 'printReport'])->name('shipments.report')->whereNumber('shipment');
        Route::get('/shipments/{shipment}/download-pdf', [ShipmentController::class, 'downloadPdf'])->name('shipments.download-pdf')->whereNumber('shipment');

        // Laporan & Audit Staging
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export-excel', [LaporanController::class, 'exportExcel'])->name('laporan.export-excel');
        Route::get('/laporan/print-rekap', [LaporanController::class, 'printRekap'])->name('laporan.print-rekap');
        Route::get('/laporan/download-rekap-pdf', [LaporanController::class, 'downloadRekapPdf'])->name('laporan.download-rekap-pdf');

        // Gate Pass Digital (Monitoring, Preview, Print, Download PDF)
        Route::get('/gate-pass', [GatePassController::class, 'index'])->name('gate-pass.index');
        Route::get('/shipments/{shipment}/gate-pass', [GatePassController::class, 'show'])->name('gate-pass.show')->whereNumber('shipment');
        Route::get('/shipments/{shipment}/gate-pass/preview', [GatePassController::class, 'preview'])->name('gate-pass.preview')->whereNumber('shipment');
        Route::get('/shipments/{shipment}/gate-pass/pdf', [GatePassController::class, 'downloadPdf'])->name('gate-pass.pdf')->whereNumber('shipment');
    });

    // Gate Pass Approval & QR Signing (Hanya Superadmin / Manager)
    Route::post('/shipments/{shipment}/gate-pass/approve', [GatePassController::class, 'approve'])
        ->name('gate-pass.approve')
        ->whereNumber('shipment')
        ->middleware('role:superadmin');

    // 3b. Petugas Lapangan / Karyawan (Hanya Superadmin)
    Route::middleware('role:superadmin')->group(function () {
        Route::patch('/karyawan/{karyawan}/toggle-status', [KaryawanController::class, 'toggleStatus'])->name('karyawan.toggle-status');
        Route::resource('karyawan', KaryawanController::class);
    });

    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show')->whereNumber('shipment');
    Route::get('/shipments/{shipment}/evidence/{evidence}', [ShipmentController::class, 'serveEvidence'])->name('shipments.evidence.show')->whereNumber('shipment')->whereNumber('evidence');
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->name('shipments.destroy')->whereNumber('shipment')->middleware('role:superadmin');

    // 4. Create & Edit Shipment (Form Staging Input)
    Route::middleware('role:operator,superadmin')->group(function () {
        Route::get('/field-app/create', [FieldAppController::class, 'create'])->name('field-app.create');
        Route::post('/field-app', [FieldAppController::class, 'store'])->name('field-app.store');
    });

    // Edit & Update Shipment (Operator untuk draft; Admin & Superadmin untuk submitted & draft)
    Route::get('/field-app/{shipment}/edit', [FieldAppController::class, 'edit'])->name('field-app.edit');
    Route::put('/field-app/{shipment}', [FieldAppController::class, 'update'])->name('field-app.update');

    // 5. Field App Execution, Uploads & Timeline
    Route::get('/field-app/{shipment}/timeline', [FieldAppController::class, 'timeline'])->name('field-app.timeline');
    Route::post('/field-app/{shipment}/upload-photo', [FieldAppController::class, 'uploadPhoto'])->name('field-app.upload-photo');
    Route::post('/field-app/{shipment}/submit', [FieldAppController::class, 'submit'])->name('field-app.submit');
    Route::post('/field-app/ocr/shipment-order', [FieldAppController::class, 'ocrShipmentOrder'])->name('field-app.ocr.shipment-order');

    // 5b. Form Tambahan: Inspeksi Kontainer & Inspeksi Bale
    Route::get('/field-app/{shipment}/container-inspection', [InspectionController::class, 'editContainer'])->name('field-app.container-inspection');
    Route::post('/field-app/{shipment}/container-inspection', [InspectionController::class, 'saveContainer'])->name('field-app.container-inspection.save');
    Route::get('/field-app/{shipment}/bale-inspection', [InspectionController::class, 'editBale'])->name('field-app.bale-inspection');
    Route::post('/field-app/{shipment}/bale-inspection', [InspectionController::class, 'saveBale'])->name('field-app.bale-inspection.save');
    Route::post('/field-app/{shipment}/scan-bale-barcode', [InspectionController::class, 'scanBaleBarcode'])->name('field-app.scan-bale-barcode');

    // Cetak & Download PDF Form Satuan (Container & Bale)
    Route::get('/shipments/{shipment}/container-inspection/print', [InspectionController::class, 'printContainer'])->name('shipments.container-inspection.print');
    Route::get('/shipments/{shipment}/container-inspection/pdf', [InspectionController::class, 'downloadContainerPdf'])->name('shipments.container-inspection.pdf');
    Route::get('/shipments/{shipment}/bale-inspection/print', [InspectionController::class, 'printBale'])->name('shipments.bale-inspection.print');
    Route::get('/shipments/{shipment}/bale-inspection/pdf', [InspectionController::class, 'downloadBalePdf'])->name('shipments.bale-inspection.pdf');

    // 5c. Form Khusus Komoditas Sodium (Container Check List & Sodium Picking & Loading Check List)
    Route::get('/field-app/{shipment}/sodium-container-inspection', [SodiumInspectionController::class, 'editContainer'])->name('field-app.sodium-container-inspection');
    Route::post('/field-app/{shipment}/sodium-container-inspection', [SodiumInspectionController::class, 'saveContainer'])->name('field-app.sodium-container-inspection.save');
    Route::get('/field-app/{shipment}/sodium-picking-inspection', [SodiumInspectionController::class, 'editPicking'])->name('field-app.sodium-picking-inspection');
    Route::post('/field-app/{shipment}/sodium-picking-inspection', [SodiumInspectionController::class, 'savePicking'])->name('field-app.sodium-picking-inspection.save');

    Route::get('/shipments/{shipment}/sodium-container-inspection/print', [SodiumInspectionController::class, 'printContainer'])->name('shipments.sodium-container-inspection.print');
    Route::get('/shipments/{shipment}/sodium-container-inspection/pdf', [SodiumInspectionController::class, 'downloadContainerPdf'])->name('shipments.sodium-container-inspection.pdf');
    Route::get('/shipments/{shipment}/sodium-picking-inspection/print', [SodiumInspectionController::class, 'printPicking'])->name('shipments.sodium-picking-inspection.print');
    Route::get('/shipments/{shipment}/sodium-picking-inspection/pdf', [SodiumInspectionController::class, 'downloadPickingPdf'])->name('shipments.sodium-picking-inspection.pdf');

    // 6. Pengaturan & Master Data (HANYA SUPERADMIN)
    Route::prefix('pengaturan')->name('settings.')->middleware('role:superadmin')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index');

        // Pengguna (User Management)
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Redirect legacy role URL to user management
        Route::redirect('/role', '/pengaturan/pengguna');

        // Master SOP 27 Titik
        Route::get('/sop', [SopSettingController::class, 'index'])->name('sop.index');
        Route::post('/sop', [SopSettingController::class, 'store'])->name('sop.store');
        Route::put('/sop/{sopPhotoPoint}', [SopSettingController::class, 'update'])->name('sop.update');
        Route::patch('/sop/{sopPhotoPoint}/toggle', [SopSettingController::class, 'toggle'])->name('sop.toggle');
        Route::patch('/sop/{sopPhotoPoint}/move', [SopSettingController::class, 'move'])->name('sop.move');
        Route::delete('/sop/{sopPhotoPoint}', [SopSettingController::class, 'destroy'])->name('sop.destroy');
        Route::post('/sop/reset-defaults', [SopSettingController::class, 'resetDefaults'])->name('sop.reset-defaults');

        // Master Warehouse Eksternal (Hanya aksi yang digunakan di view modal: index, store, update, destroy, toggle-status)
        Route::patch('/warehouse-eksternal/{externalWarehouse}/toggle-status', [ExternalWarehouseController::class, 'toggleStatus'])->name('external-warehouses.toggle-status');
        Route::resource('warehouse-eksternal', ExternalWarehouseController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('external-warehouses')
            ->parameters(['warehouse-eksternal' => 'externalWarehouse']);

        // Master Varian & Spesifikasi Produk (Fiber, Sodium, Yarn, Sliver)
        Route::patch('/varian-produk/{productVariant}/toggle-status', [ProductVariantController::class, 'toggleStatus'])->name('product-variants.toggle-status');
        Route::resource('varian-produk', ProductVariantController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('product-variants')
            ->parameters(['varian-produk' => 'productVariant']);

        // Parameter Sistem & Warehouse
        Route::get('/sistem', [SystemSettingController::class, 'index'])->name('system.index');
        Route::put('/sistem', [SystemSettingController::class, 'update'])->name('system.update');
    });
});

// Server Time API (Public / Utility)
Route::get('/api/server-time', function () {
    $now = Carbon::now('Asia/Jakarta');

    return response()->json([
        'timestamp' => $now->getTimestampMs(),
        'date' => $now->locale('id')->isoFormat('dddd, DD MMMM YYYY'),
        'time' => $now->format('H:i:s'),
        'timezone' => 'WIB',
    ]);
})->name('api.server-time');
