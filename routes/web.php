<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmklController;
use App\Http\Controllers\ExternalWarehouseController;
use App\Http\Controllers\FieldAppController;
use App\Http\Controllers\GatePassController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\ManualEmergencyController;
use App\Http\Controllers\PicklistController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\SodiumInspectionController;
use App\Http\Controllers\TruckChecklistController;
use App\Http\Controllers\SopSettingController;
use App\Http\Controllers\StagingBoardController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserSignatureController;
use App\Http\Controllers\VerificationController;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Logout Route (POST & GET fallback)
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout'])->name('logout');

// Public Gate Pass QR Verification (untuk Security / Eksternal tanpa login)
Route::get('/verify/gate-pass/{token}', [GatePassController::class, 'verify'])->name('gate-pass.verify');

// Public Manual Document Verification (tanpa digital stamp / QR)
Route::get('/verify/manual/{documentNumber}', [ManualEmergencyController::class, 'publicVerify'])
    ->name('manual-emergency.verify')
    ->middleware('throttle:30,1');

// Halaman Verifikasi Publik Tanda Tangan Elektronik (tanpa login, rate limited)
Route::get('/v/{token}', [VerificationController::class, 'show'])
    ->name('verification.show')
    ->middleware('throttle:30,1');
Route::get('/v/{token}/ttd', [VerificationController::class, 'ttdImage'])
    ->name('verification.ttd')
    ->middleware('throttle:60,1');
Route::post('/v/{token}/check-pdf', [VerificationController::class, 'checkPdf'])
    ->name('verification.check-pdf')
    ->middleware('throttle:30,1');

// Protected Routes (Session Required)
Route::middleware('auth')->group(function () {

    // 1. Dashboard (All roles: superadmin, admin, operator)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // 1b. Manajemen Tanda Tangan Saya (Semua user terautentikasi)
    Route::get('/tanda-tangan-saya', [UserSignatureController::class, 'index'])->name('signatures.index');
    Route::post('/tanda-tangan-saya/drawn', [UserSignatureController::class, 'storeDrawn'])->name('signatures.store-drawn');
    Route::post('/tanda-tangan-saya/upload', [UserSignatureController::class, 'storeUploaded'])->name('signatures.store-uploaded');
    Route::get('/tanda-tangan-saya/{signature}/preview', [UserSignatureController::class, 'preview'])->name('signatures.preview')->whereNumber('signature');

    // 2. Monitoring Shipments (Viewable by all roles)
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/staging-board', [StagingBoardController::class, 'index'])->name('staging-board.index');
    Route::get('/staging-board/data', [StagingBoardController::class, 'data'])->name('staging-board.data');

    // 3. Downloads & Laporan (Admin, Supervisor, Manager, Superadmin)
    Route::middleware('role:admin,supervisor,manager,superadmin')->group(function () {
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
    });

    // Gate Pass Digital (Admin, Supervisor, Manager, Security, Superadmin)
    Route::middleware('role:admin,supervisor,manager,security,superadmin')->group(function () {
        Route::get('/gate-pass', [GatePassController::class, 'index'])->name('gate-pass.index');
        Route::post('/gate-pass/draft', [GatePassController::class, 'createDraft'])
            ->name('gate-pass.create-draft')
            ->middleware('role:admin,superadmin');
        Route::post('/gate-pass/{gatePass}/draft', [GatePassController::class, 'updateDraft'])
            ->name('gate-pass.update-draft')
            ->whereNumber('gatePass')
            ->middleware('role:admin,supervisor,superadmin');
        Route::get('/shipments/{shipment}/gate-pass', [GatePassController::class, 'show'])->name('gate-pass.show')->whereNumber('shipment');
        Route::get('/shipments/{shipment}/gate-pass/preview', [GatePassController::class, 'preview'])->name('gate-pass.preview')->whereNumber('shipment');
        Route::get('/shipments/{shipment}/gate-pass/pdf', [GatePassController::class, 'downloadPdf'])->name('gate-pass.pdf')->whereNumber('shipment');
        Route::get('/shipments/{shipment}/gate-pass/versions/{version}', [GatePassController::class, 'previewVersion'])
            ->name('gate-pass.version-preview')
            ->whereNumber(['shipment', 'version']);
        Route::get('/shipments/{shipment}/gate-pass/versions/{version}/stream', [GatePassController::class, 'streamVersion'])
            ->name('gate-pass.version-stream')
            ->whereNumber(['shipment', 'version']);
        Route::post('/gate-pass/{gatePass}/sign/{roleSlot}', [GatePassController::class, 'signStage'])
            ->name('gate-pass.sign-stage')
            ->whereNumber('gatePass');
        Route::post('/shipments/{shipment}/gate-pass/retry-pdf', [GatePassController::class, 'retryPdf'])
            ->name('gate-pass.retry-pdf')
            ->whereNumber('shipment');
    });

    // Gate Pass Approval & QR Signing (Manager - backward compatible endpoint)
    Route::post('/shipments/{shipment}/gate-pass/approve', [GatePassController::class, 'approve'])
        ->name('gate-pass.approve')
        ->whereNumber('shipment')
        ->middleware('role:manager');
    Route::post('/shipments/{shipment}/gate-pass/revoke', [VerificationController::class, 'revoke'])
        ->name('gate-pass.revoke')
        ->whereNumber('shipment')
        ->middleware('role:admin,superadmin');

    // 3b. Petugas Lapangan / Karyawan (Hanya Superadmin)
    Route::middleware('role:superadmin')->group(function () {
        Route::get('/karyawan/template', [KaryawanController::class, 'downloadTemplate'])->name('karyawan.template');
        Route::get('/karyawan/export-excel', [KaryawanController::class, 'exportExcel'])->name('karyawan.export-excel');
        Route::post('/karyawan/import-excel', [KaryawanController::class, 'importExcel'])->name('karyawan.import-excel');
        Route::post('/karyawan/{id}/restore', [KaryawanController::class, 'restore'])->name('karyawan.restore')->whereNumber('id');
        Route::patch('/karyawan/{karyawan}/toggle-status', [KaryawanController::class, 'toggleStatus'])->name('karyawan.toggle-status');
        Route::resource('karyawan', KaryawanController::class);
    });

    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show')->whereNumber('shipment');
    Route::get('/shipments/{shipment}/evidence/{evidence}', [ShipmentController::class, 'serveEvidence'])->name('shipments.evidence.show')->whereNumber('shipment')->whereNumber('evidence');
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->name('shipments.destroy')->whereNumber('shipment')->middleware('role:superadmin');
    Route::post('/shipments/{id}/restore', [ShipmentController::class, 'restore'])->name('shipments.restore')->whereNumber('id')->middleware('role:superadmin');

    // 4. Create & Edit Shipment (Form Staging Input)
    Route::middleware('role:operator,superadmin')->group(function () {
        Route::get('/field-app/create', [FieldAppController::class, 'create'])->name('field-app.create');
        Route::post('/field-app', [FieldAppController::class, 'store'])->name('field-app.store');
    });
    Route::post('/field-app/autosave-draft', [FieldAppController::class, 'autosaveDraft'])->name('field-app.autosave');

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

    // 5d. Form Khusus Komoditas Yarn & Sliver (Picklist Allocation)
    Route::get('/field-app/{shipment}/yarn-picklist', [PicklistController::class, 'editYarn'])->name('field-app.yarn-picklist');
    Route::post('/field-app/{shipment}/yarn-picklist', [PicklistController::class, 'saveYarn'])->name('field-app.yarn-picklist.save');
    Route::get('/shipments/{shipment}/yarn-picklist/print', [PicklistController::class, 'printYarn'])->name('shipments.yarn-picklist.print');
    Route::get('/shipments/{shipment}/yarn-picklist/pdf', [PicklistController::class, 'downloadYarnPdf'])->name('shipments.yarn-picklist.pdf');

    Route::get('/field-app/{shipment}/sliver-picklist', [PicklistController::class, 'editSliver'])->name('field-app.sliver-picklist');
    Route::post('/field-app/{shipment}/sliver-picklist', [PicklistController::class, 'saveSliver'])->name('field-app.sliver-picklist.save');
    Route::get('/shipments/{shipment}/sliver-picklist/print', [PicklistController::class, 'printSliver'])->name('shipments.sliver-picklist.print');
    Route::get('/shipments/{shipment}/sliver-picklist/pdf', [PicklistController::class, 'downloadSliverPdf'])->name('shipments.sliver-picklist.pdf');

    // 5e. Truck Check List (Fiber Lokal Non-Kontainer)
    Route::get('/field-app/{shipment}/truck-checklist', [TruckChecklistController::class, 'edit'])->name('field-app.truck-checklist');
    Route::post('/field-app/{shipment}/truck-checklist', [TruckChecklistController::class, 'save'])->name('field-app.truck-checklist.save');
    Route::get('/shipments/{shipment}/truck-checklist/print', [TruckChecklistController::class, 'print'])->name('shipments.truck-checklist.print');
    Route::get('/shipments/{shipment}/truck-checklist/pdf', [TruckChecklistController::class, 'downloadPdf'])->name('shipments.truck-checklist.pdf');

    // 6. Mode Darurat & Unggah Dokumen Manual (tanpa digital stamping ulang)
    Route::prefix('mode-darurat')->name('manual-emergency.')->middleware('role:superadmin,manager,supervisor,admin')->group(function () {
        Route::get('/', [ManualEmergencyController::class, 'index'])->name('index');
        Route::post('/periods', [ManualEmergencyController::class, 'storePeriod'])->name('periods.store');
        Route::post('/periods/{period}/close', [ManualEmergencyController::class, 'closePeriod'])->name('periods.close');
        Route::post('/documents', [ManualEmergencyController::class, 'storeDocument'])->name('documents.store');
        Route::get('/documents/{manualDocument}', [ManualEmergencyController::class, 'showDocument'])->name('show')->whereNumber('manualDocument');
        Route::get('/documents/{manualDocument}/download', [ManualEmergencyController::class, 'downloadDocument'])->name('download')->whereNumber('manualDocument');
        Route::post('/documents/{manualDocument}/acknowledge', [ManualEmergencyController::class, 'acknowledge'])->name('acknowledge')->whereNumber('manualDocument');
        Route::post('/documents/{manualDocument}/void', [ManualEmergencyController::class, 'void'])->name('void')->whereNumber('manualDocument');
    });

    // 7. Pengaturan & Master Data (HANYA SUPERADMIN)
    Route::prefix('pengaturan')->name('settings.')->middleware('role:superadmin')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index');

        // Pengguna (User Management)
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');

        // Persetujuan Tanda Tangan User
        Route::get('/tanda-tangan', [UserSignatureController::class, 'adminIndex'])->name('signatures.index');
        Route::post('/tanda-tangan/{signature}/approve', [UserSignatureController::class, 'approve'])->name('signatures.approve')->whereNumber('signature');
        Route::post('/tanda-tangan/{signature}/reject', [UserSignatureController::class, 'reject'])->name('signatures.reject')->whereNumber('signature');
        Route::get('/pengguna/template', [UserController::class, 'downloadTemplate'])->name('users.template');
        Route::get('/pengguna/export-excel', [UserController::class, 'exportExcel'])->name('users.export-excel');
        Route::post('/pengguna/import-excel', [UserController::class, 'importExcel'])->name('users.import-excel');
        Route::post('/pengguna/{id}/restore', [UserController::class, 'restore'])->name('users.restore')->whereNumber('id');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Redirect legacy role URL to user management
        Route::redirect('/role', '/pengaturan/pengguna');

        // Master SOP 27 Titik
        Route::get('/sop', [SopSettingController::class, 'index'])->name('sop.index');
        Route::get('/sop/template', [SopSettingController::class, 'downloadTemplate'])->name('sop.template');
        Route::get('/sop/export-excel', [SopSettingController::class, 'exportExcel'])->name('sop.export-excel');
        Route::post('/sop/import-excel', [SopSettingController::class, 'importExcel'])->name('sop.import-excel');
        Route::post('/sop/{id}/restore', [SopSettingController::class, 'restore'])->name('sop.restore')->whereNumber('id');
        Route::post('/sop', [SopSettingController::class, 'store'])->name('sop.store');
        Route::put('/sop/{sopPhotoPoint}', [SopSettingController::class, 'update'])->name('sop.update');
        Route::patch('/sop/{sopPhotoPoint}/toggle', [SopSettingController::class, 'toggle'])->name('sop.toggle');
        Route::patch('/sop/{sopPhotoPoint}/move', [SopSettingController::class, 'move'])->name('sop.move');
        Route::delete('/sop/{sopPhotoPoint}', [SopSettingController::class, 'destroy'])->name('sop.destroy');
        Route::post('/sop/reset-defaults', [SopSettingController::class, 'resetDefaults'])->name('sop.reset-defaults');

        // Master Customer (Tujuan Pengiriman)
        Route::get('/customer/template', [CustomerController::class, 'downloadTemplate'])->name('customers.template');
        Route::get('/customer/export-excel', [CustomerController::class, 'exportExcel'])->name('customers.export-excel');
        Route::post('/customer/import-excel', [CustomerController::class, 'importExcel'])->name('customers.import-excel');
        Route::post('/customer/{id}/restore', [CustomerController::class, 'restore'])->name('customers.restore')->whereNumber('id');
        Route::patch('/customer/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');
        Route::resource('customer', CustomerController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('customers')
            ->parameters(['customer' => 'customer']);

        // Master EMKL (Agen Forwarding)
        Route::get('/emkl/template', [EmklController::class, 'downloadTemplate'])->name('emkl.template');
        Route::get('/emkl/export-excel', [EmklController::class, 'exportExcel'])->name('emkl.export-excel');
        Route::post('/emkl/import-excel', [EmklController::class, 'importExcel'])->name('emkl.import-excel');
        Route::post('/emkl/{id}/restore', [EmklController::class, 'restore'])->name('emkl.restore')->whereNumber('id');
        Route::patch('/emkl/{emkl}/toggle-status', [EmklController::class, 'toggleStatus'])->name('emkl.toggle-status');
        Route::resource('emkl', EmklController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('emkl')
            ->parameters(['emkl' => 'emkl']);

        // Master Warehouse Eksternal
        Route::get('/warehouse-eksternal/template', [ExternalWarehouseController::class, 'downloadTemplate'])->name('external-warehouses.template');
        Route::get('/warehouse-eksternal/export-excel', [ExternalWarehouseController::class, 'exportExcel'])->name('external-warehouses.export-excel');
        Route::post('/warehouse-eksternal/import-excel', [ExternalWarehouseController::class, 'importExcel'])->name('external-warehouses.import-excel');
        Route::post('/warehouse-eksternal/{id}/restore', [ExternalWarehouseController::class, 'restore'])->name('external-warehouses.restore')->whereNumber('id');
        Route::patch('/warehouse-eksternal/{externalWarehouse}/toggle-status', [ExternalWarehouseController::class, 'toggleStatus'])->name('external-warehouses.toggle-status');
        Route::resource('warehouse-eksternal', ExternalWarehouseController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->names('external-warehouses')
            ->parameters(['warehouse-eksternal' => 'externalWarehouse']);

        // Master Varian & Spesifikasi Produk (Fiber, Sodium, Yarn, Sliver)
        Route::get('/varian-produk/template', [ProductVariantController::class, 'downloadTemplate'])->name('product-variants.template');
        Route::get('/varian-produk/export-excel', [ProductVariantController::class, 'exportExcel'])->name('product-variants.export-excel');
        Route::post('/varian-produk/import-excel', [ProductVariantController::class, 'importExcel'])->name('product-variants.import-excel');
        Route::post('/varian-produk/{id}/restore', [ProductVariantController::class, 'restore'])->name('product-variants.restore')->whereNumber('id');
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
