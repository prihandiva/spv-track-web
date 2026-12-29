<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmklController;
use App\Http\Controllers\ExternalWarehouseController;
use App\Http\Controllers\FieldAppController;
use App\Http\Controllers\GateEntryController;
use App\Http\Controllers\GateMasterController;
use App\Http\Controllers\InboundController;
use App\Http\Controllers\WeighbridgeController;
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
use App\Http\Controllers\SopSettingController;
use App\Http\Controllers\StagingBoardController;
use App\Http\Controllers\SystemMonitoringController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\TruckChecklistController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserSignatureController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

// =========================================================================
// Guest & Public Routes
// =========================================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Verifikasi Publik Gate Pass (tanpa login)
Route::get('/verify/gate-pass/{token}', [GatePassController::class, 'verify'])->name('gate-pass.verify');

// Verifikasi Publik Dokumen Manual (Mode Darurat)
Route::get('/verify/manual/{documentNumber}', [ManualEmergencyController::class, 'publicVerify'])
    ->name('manual-emergency.verify')
    ->middleware('throttle:30,1');

// Verifikasi Publik Tanda Tangan Elektronik (tanpa login, rate limited)
Route::get('/v/{token}', [VerificationController::class, 'show'])
    ->name('verification.show')
    ->middleware('throttle:30,1');
Route::get('/v/{token}/ttd', [VerificationController::class, 'ttdImage'])
    ->name('verification.ttd')
    ->middleware('throttle:60,1');
Route::post('/v/{token}/check-pdf', [VerificationController::class, 'checkPdf'])
    ->name('verification.check-pdf')
    ->middleware('throttle:30,1');

// =========================================================================
// Protected Routes (Session Required)
// =========================================================================
Route::middleware('auth')->group(function () {

    // 1. Akses Umum Semua Role (superadmin, admin, manager, supervisor, operator, security, bondedzone)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/kpi', [DashboardController::class, 'kpi'])->name('dashboard.kpi');
    Route::get('/bantuan', [\App\Http\Controllers\GuideController::class, 'index'])->name('guide.index');

    Route::get('/tanda-tangan-saya', [UserSignatureController::class, 'index'])->name('signatures.index');
    Route::post('/tanda-tangan-saya/drawn', [UserSignatureController::class, 'storeDrawn'])->name('signatures.store-drawn');
    Route::post('/tanda-tangan-saya/upload', [UserSignatureController::class, 'storeUploaded'])->name('signatures.store-uploaded');
    Route::get('/tanda-tangan-saya/{signature}/preview', [UserSignatureController::class, 'preview'])->name('signatures.preview')->whereNumber('signature');

    // Monitoring Shipments & Staging Board (bukan untuk role security)
    Route::middleware('role:superadmin,admin,supervisor,manager,operator')->group(function () {
        Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
        Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show')->whereNumber('shipment');
        Route::get('/shipments/{shipment}/evidence/{evidence}', [ShipmentController::class, 'serveEvidence'])->name('shipments.evidence.show')->whereNumber(['shipment', 'evidence']);
        Route::get('/staging-board', [StagingBoardController::class, 'index'])->name('staging-board.index');
        Route::get('/staging-board/data', [StagingBoardController::class, 'data'])->name('staging-board.data');
    });

    // 1B. Gate Entry (Pos Security In/Out & Banned Entry)
    Route::middleware('role:security,superadmin,admin,supervisor,manager')->group(function () {
        Route::get('/gate-entry', [GateEntryController::class, 'index'])->name('gate-entry.index');
        Route::get('/gate-entry/export', [GateEntryController::class, 'export'])->name('gate-entry.export');
        Route::get('/gate-entry/export-pdf', [GateEntryController::class, 'exportPdf'])->name('gate-entry.export-pdf');
        Route::get('/gate-entry/check-banned', [GateEntryController::class, 'checkBannedAjax'])->name('gate-entry.check-banned');
        Route::get('/gate-entry/{gateEntry}/wb-photo', [GateEntryController::class, 'serveWbPhoto'])->name('gate-entry.wb-photo')->whereNumber('gateEntry');
    });
    Route::middleware('role:admin,superadmin')->group(function () {
        Route::post('/gate-entry/{gateEntry}/approve-dispatch', [GateEntryController::class, 'approveDispatch'])->name('gate-entry.approve-dispatch')->whereNumber('gateEntry');
    });

    // 1C. Weighbridge (Admin WB Timbang In/Out)
    Route::middleware('role:superadmin,admin')->group(function () {
        Route::get('/weighbridge', [WeighbridgeController::class, 'index'])->name('weighbridge.index');
        Route::get('/weighbridge/export-excel', [WeighbridgeController::class, 'exportExcel'])->name('weighbridge.export-excel');
        Route::get('/weighbridge/export-pdf', [WeighbridgeController::class, 'exportPdf'])->name('weighbridge.export-pdf');
        Route::post('/weighbridge/{gateEntry}/weigh-in', [WeighbridgeController::class, 'weighIn'])->name('weighbridge.weigh-in')->whereNumber('gateEntry');
        Route::post('/weighbridge/{gateEntry}/weigh-out', [WeighbridgeController::class, 'weighOut'])->name('weighbridge.weigh-out')->whereNumber('gateEntry');
    });

    // 1D. Inbound (Unloading RM & BondedZone Approval)
    Route::middleware('role:superadmin,admin,operator,bondedzone')->group(function () {
        Route::get('/inbound', [InboundController::class, 'index'])->name('inbound.index');
        Route::get('/inbound/export-excel', [InboundController::class, 'exportExcel'])->name('inbound.export-excel');
        Route::get('/inbound/export-pdf', [InboundController::class, 'exportPdf'])->name('inbound.export-pdf');
        Route::post('/inbound/{gateEntry}/weigh-in', [WeighbridgeController::class, 'weighIn'])->name('inbound.weigh-in')->whereNumber('gateEntry');
        Route::post('/inbound/{gateEntry}/weigh-out', [WeighbridgeController::class, 'weighOut'])->name('inbound.weigh-out')->whereNumber('gateEntry');
        Route::post('/inbound/{gateEntry}/unloading', [InboundController::class, 'storeUnloading'])->name('inbound.unloading')->whereNumber('gateEntry');
        Route::post('/inbound/{inboundEntry}/bonded-review', [InboundController::class, 'bondedReview'])->name('inbound.bonded-review')->whereNumber('inboundEntry');
        Route::get('/inbound/photo/{inboundEntry}/{type}', [InboundController::class, 'servePhoto'])->name('inbound.photo')->whereNumber('inboundEntry');
        Route::get('/inbound/extra-photo/{photo}', [InboundController::class, 'serveExtraPhoto'])->name('inbound.extra-photo')->whereNumber('photo');
    });

    Route::middleware('role:superadmin,admin,operator,bondedzone,supervisor,manager')->group(function () {
        Route::get('/inbound/{gateEntry}', [InboundController::class, 'show'])->name('inbound.show')->whereNumber('gateEntry');
        Route::get('/inbound/{inboundEntry}/pdf', [InboundController::class, 'downloadEntryPdf'])->name('inbound.entry-pdf')->whereNumber('inboundEntry');
        Route::get('/inbound/{inboundEntry}/zip', [InboundController::class, 'downloadEntryZip'])->name('inbound.entry-zip')->whereNumber('inboundEntry');
    });
    Route::middleware('role:security,superadmin')->group(function () {
        Route::post('/gate-entry', [GateEntryController::class, 'store'])->name('gate-entry.store');
        Route::post('/gate-entry/import', [GateEntryController::class, 'import'])->name('gate-entry.import');
        Route::put('/gate-entry/{gateEntry}', [GateEntryController::class, 'update'])->name('gate-entry.update')->whereNumber('gateEntry');
        Route::post('/gate-entry/{gateEntry}/check-out', [GateEntryController::class, 'checkOut'])->name('gate-entry.check-out')->whereNumber('gateEntry');
        Route::post('/gate-entry/{gateEntry}/cancel', [GateEntryController::class, 'cancel'])->name('gate-entry.cancel')->whereNumber('gateEntry');
        Route::post('/gate-entry/{gateEntry}/ban', [GateEntryController::class, 'banFromEntry'])->name('gate-entry.ban')->whereNumber('gateEntry');
        Route::post('/gate-entry/{gateEntry}/replace-driver', [GateEntryController::class, 'replaceDriver'])->name('gate-entry.replace-driver')->whereNumber('gateEntry');
        Route::post('/gate-entry/banned', [GateEntryController::class, 'storeBanned'])->name('gate-entry.banned.store');
        Route::patch('/gate-entry/banned/{bannedEntry}/toggle', [GateEntryController::class, 'toggleBanned'])->name('gate-entry.banned.toggle')->whereNumber('bannedEntry');
    });

    // 2. Field App — Pembuatan Shipment Baru, Autosave & OCR (operator, superadmin)
    Route::middleware('role:operator,superadmin')->group(function () {
        Route::get('/field-app/create', [FieldAppController::class, 'create'])->name('field-app.create');
        Route::post('/field-app', [FieldAppController::class, 'store'])->name('field-app.store');
        Route::post('/field-app/autosave-draft', [FieldAppController::class, 'autosaveDraft'])->name('field-app.autosave');
        Route::post('/field-app/ocr/shipment-order', [FieldAppController::class, 'ocrShipmentOrder'])->name('field-app.ocr.shipment-order');
    });

    // 3. Field App — Edit, Timeline, Upload Evidence, Submit & Form Inspeksi (operator, admin, superadmin)
    //    (Operator hanya boleh draft miliknya sendiri; pemeriksaan kepemilikan tetap divalidasi di controller/policy)
    Route::middleware('role:operator,admin,superadmin')->group(function () {
        Route::get('/field-app/{shipment}/edit', [FieldAppController::class, 'edit'])->name('field-app.edit');
        Route::put('/field-app/{shipment}', [FieldAppController::class, 'update'])->name('field-app.update');

        Route::get('/field-app/{shipment}/timeline', [FieldAppController::class, 'timeline'])->name('field-app.timeline');
        Route::post('/field-app/{shipment}/upload-photo', [FieldAppController::class, 'uploadPhoto'])->name('field-app.upload-photo');
        Route::post('/field-app/{shipment}/submit', [FieldAppController::class, 'submit'])->name('field-app.submit');

        // Form Inspeksi Kontainer & Bale (Fiber)
        Route::get('/field-app/{shipment}/container-inspection', [InspectionController::class, 'editContainer'])->name('field-app.container-inspection');
        Route::post('/field-app/{shipment}/container-inspection', [InspectionController::class, 'saveContainer'])->name('field-app.container-inspection.save');
        Route::get('/field-app/{shipment}/bale-inspection', [InspectionController::class, 'editBale'])->name('field-app.bale-inspection');
        Route::post('/field-app/{shipment}/bale-inspection', [InspectionController::class, 'saveBale'])->name('field-app.bale-inspection.save');
        Route::post('/field-app/{shipment}/scan-bale-barcode', [InspectionController::class, 'scanBaleBarcode'])->name('field-app.scan-bale-barcode');

        // Form Inspeksi Komoditas Sodium
        Route::get('/field-app/{shipment}/sodium-container-inspection', [SodiumInspectionController::class, 'editContainer'])->name('field-app.sodium-container-inspection');
        Route::post('/field-app/{shipment}/sodium-container-inspection', [SodiumInspectionController::class, 'saveContainer'])->name('field-app.sodium-container-inspection.save');
        Route::get('/field-app/{shipment}/sodium-picking-inspection', [SodiumInspectionController::class, 'editPicking'])->name('field-app.sodium-picking-inspection');
        Route::post('/field-app/{shipment}/sodium-picking-inspection', [SodiumInspectionController::class, 'savePicking'])->name('field-app.sodium-picking-inspection.save');

        // Form Picklist Komoditas Yarn & Sliver
        Route::get('/field-app/{shipment}/yarn-picklist', [PicklistController::class, 'editYarn'])->name('field-app.yarn-picklist');
        Route::post('/field-app/{shipment}/yarn-picklist', [PicklistController::class, 'saveYarn'])->name('field-app.yarn-picklist.save');
        Route::get('/field-app/{shipment}/sliver-picklist', [PicklistController::class, 'editSliver'])->name('field-app.sliver-picklist');
        Route::post('/field-app/{shipment}/sliver-picklist', [PicklistController::class, 'saveSliver'])->name('field-app.sliver-picklist.save');

        // Truck Check List (Fiber Lokal Non-Kontainer)
        Route::get('/field-app/{shipment}/truck-checklist', [TruckChecklistController::class, 'edit'])->name('field-app.truck-checklist');
        Route::post('/field-app/{shipment}/truck-checklist', [TruckChecklistController::class, 'save'])->name('field-app.truck-checklist.save');
    });

    // 4. Cetak & Download PDF Form Satuan (operator, admin, supervisor, manager, superadmin)
    Route::middleware('role:operator,admin,supervisor,manager,superadmin')->group(function () {
        Route::get('/shipments/{shipment}/container-inspection/print', [InspectionController::class, 'printContainer'])->name('shipments.container-inspection.print');
        Route::get('/shipments/{shipment}/container-inspection/pdf', [InspectionController::class, 'downloadContainerPdf'])->name('shipments.container-inspection.pdf');
        Route::get('/shipments/{shipment}/bale-inspection/print', [InspectionController::class, 'printBale'])->name('shipments.bale-inspection.print');
        Route::get('/shipments/{shipment}/bale-inspection/pdf', [InspectionController::class, 'downloadBalePdf'])->name('shipments.bale-inspection.pdf');

        Route::get('/shipments/{shipment}/sodium-container-inspection/print', [SodiumInspectionController::class, 'printContainer'])->name('shipments.sodium-container-inspection.print');
        Route::get('/shipments/{shipment}/sodium-container-inspection/pdf', [SodiumInspectionController::class, 'downloadContainerPdf'])->name('shipments.sodium-container-inspection.pdf');
        Route::get('/shipments/{shipment}/sodium-picking-inspection/print', [SodiumInspectionController::class, 'printPicking'])->name('shipments.sodium-picking-inspection.print');
        Route::get('/shipments/{shipment}/sodium-picking-inspection/pdf', [SodiumInspectionController::class, 'downloadPickingPdf'])->name('shipments.sodium-picking-inspection.pdf');

        Route::get('/shipments/{shipment}/yarn-picklist/print', [PicklistController::class, 'printYarn'])->name('shipments.yarn-picklist.print');
        Route::get('/shipments/{shipment}/yarn-picklist/pdf', [PicklistController::class, 'downloadYarnPdf'])->name('shipments.yarn-picklist.pdf');
        Route::get('/shipments/{shipment}/sliver-picklist/print', [PicklistController::class, 'printSliver'])->name('shipments.sliver-picklist.print');
        Route::get('/shipments/{shipment}/sliver-picklist/pdf', [PicklistController::class, 'downloadSliverPdf'])->name('shipments.sliver-picklist.pdf');

        Route::get('/shipments/{shipment}/truck-checklist/print', [TruckChecklistController::class, 'print'])->name('shipments.truck-checklist.print');
        Route::get('/shipments/{shipment}/truck-checklist/pdf', [TruckChecklistController::class, 'downloadPdf'])->name('shipments.truck-checklist.pdf');
    });

    // 5. Downloads & Laporan Gabungan (admin, supervisor, manager, superadmin)
    Route::middleware('role:admin,supervisor,manager,superadmin')->group(function () {
        Route::get('/shipments/download-batch-zip', [ShipmentController::class, 'downloadBatchZip'])->name('shipments.download-batch-zip');
        Route::get('/shipments/batch-zip-preview', [ShipmentController::class, 'previewBatchZip'])->name('shipments.batch-zip-preview');
        Route::get('/shipments/{shipment}/download-evidence', [ShipmentController::class, 'downloadZip'])->name('shipments.download-evidence')->whereNumber('shipment');
        Route::get('/shipments/{shipment}/report', [ShipmentController::class, 'printReport'])->name('shipments.report')->whereNumber('shipment');
        Route::get('/shipments/{shipment}/download-pdf', [ShipmentController::class, 'downloadPdf'])->name('shipments.download-pdf')->whereNumber('shipment');

        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/inbound', [LaporanController::class, 'inboundReport'])->name('laporan.inbound');
        Route::get('/laporan/weighbridge', [LaporanController::class, 'weighbridgeReport'])->name('laporan.weighbridge');
        Route::get('/laporan/gate-entry', [LaporanController::class, 'gateEntryReport'])->name('laporan.gate-entry');
        Route::get('/laporan/export-excel', [LaporanController::class, 'exportExcel'])->name('laporan.export-excel');
        Route::get('/laporan/print-rekap', [LaporanController::class, 'printRekap'])->name('laporan.print-rekap');
        Route::get('/laporan/download-rekap-pdf', [LaporanController::class, 'downloadRekapPdf'])->name('laporan.download-rekap-pdf');
    });

    Route::middleware('role:superadmin,supervisor,manager')->group(function () {
        Route::get('/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit-logs.index');
    });

    // 6. Gate Pass Digital (admin, supervisor, manager, bondedzone, security, superadmin)
    Route::middleware('role:admin,supervisor,manager,bondedzone,security,superadmin')->group(function () {
        Route::get('/gate-pass', [GatePassController::class, 'index'])->name('gate-pass.index');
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

        // Sub-izin khusus per aksi Gate Pass
        Route::post('/gate-pass/draft', [GatePassController::class, 'createDraft'])
            ->name('gate-pass.create-draft')
            ->middleware('role:admin,superadmin');
        Route::post('/gate-pass/{gatePass}/draft', [GatePassController::class, 'updateDraft'])
            ->name('gate-pass.update-draft')
            ->whereNumber('gatePass')
            ->middleware('role:admin,supervisor,superadmin');
        Route::post('/shipments/{shipment}/gate-pass/approve', [GatePassController::class, 'approve'])
            ->name('gate-pass.approve')
            ->whereNumber('shipment')
            ->middleware('role:manager');
        Route::post('/shipments/{shipment}/gate-pass/revoke', [VerificationController::class, 'revoke'])
            ->name('gate-pass.revoke')
            ->whereNumber('shipment')
            ->middleware('role:admin,superadmin');
    });

    // 7. Mode Darurat & Unggah Dokumen Manual (admin, supervisor, manager, superadmin)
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

    // 8. Akses Khusus Superadmin (Hapus/Restore Shipment, Karyawan, Pengaturan & Master Data)
    Route::middleware('role:superadmin')->group(function () {
        // Soft-delete & restore Shipment
        Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])->name('shipments.destroy')->whereNumber('shipment');
        Route::post('/shipments/{id}/restore', [ShipmentController::class, 'restore'])->name('shipments.restore')->whereNumber('id');

        // Master Petugas Lapangan / Karyawan
        Route::get('/karyawan/template', [KaryawanController::class, 'downloadTemplate'])->name('karyawan.template');
        Route::get('/karyawan/export-excel', [KaryawanController::class, 'exportExcel'])->name('karyawan.export-excel');
        Route::post('/karyawan/import-excel', [KaryawanController::class, 'importExcel'])->name('karyawan.import-excel');
        Route::post('/karyawan/{id}/restore', [KaryawanController::class, 'restore'])->name('karyawan.restore')->whereNumber('id');
        Route::patch('/karyawan/{karyawan}/toggle-status', [KaryawanController::class, 'toggleStatus'])->name('karyawan.toggle-status');
        Route::resource('karyawan', KaryawanController::class);

        // Pengaturan & Master Data
        Route::prefix('pengaturan')->name('settings.')->group(function () {
            Route::get('/', [SettingController::class, 'index'])->name('index');

            // Pengguna (User Management)
            Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
            Route::get('/pengguna/template', [UserController::class, 'downloadTemplate'])->name('users.template');
            Route::get('/pengguna/export-excel', [UserController::class, 'exportExcel'])->name('users.export-excel');
            Route::post('/pengguna/import-excel', [UserController::class, 'importExcel'])->name('users.import-excel');
            Route::post('/pengguna/{id}/restore', [UserController::class, 'restore'])->name('users.restore')->whereNumber('id');
            Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
            Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
            Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');

            // Persetujuan Tanda Tangan User
            Route::get('/tanda-tangan', [UserSignatureController::class, 'adminIndex'])->name('signatures.index');
            Route::post('/tanda-tangan/{signature}/approve', [UserSignatureController::class, 'approve'])->name('signatures.approve')->whereNumber('signature');
            Route::post('/tanda-tangan/{signature}/reject', [UserSignatureController::class, 'reject'])->name('signatures.reject')->whereNumber('signature');

            // Redirect legacy role URL to user management
            Route::redirect('/role', '/pengaturan/pengguna');

            // Master Umum (Gate / Pos Security)
            Route::get('/master-gate', [GateMasterController::class, 'index'])->name('gate-masters.index');
            Route::patch('/master-gate/goods/{goodsType}/toggle-flag', [GateMasterController::class, 'toggleGoodsFlag'])->name('gate-masters.goods.toggle-flag')->whereNumber('goodsType');
            Route::post('/master-gate/{type}', [GateMasterController::class, 'store'])->name('gate-masters.store');
            Route::put('/master-gate/{type}/{id}', [GateMasterController::class, 'update'])->name('gate-masters.update')->whereNumber('id');
            Route::delete('/master-gate/{type}/{id}', [GateMasterController::class, 'destroy'])->name('gate-masters.destroy')->whereNumber('id');

            // Master Inbound (Aturan RM, BondedZone & Titik Foto Dinamis)
            Route::get('/master-inbound', [GateMasterController::class, 'inboundIndex'])->name('inbound-masters.index');
            Route::post('/master-inbound/photo-points', [GateMasterController::class, 'storeInboundPhotoPoint'])->name('inbound-masters.photo-points.store');
            Route::put('/master-inbound/photo-points/{photoPoint}', [GateMasterController::class, 'updateInboundPhotoPoint'])->name('inbound-masters.photo-points.update')->whereNumber('photoPoint');
            Route::delete('/master-inbound/photo-points/{photoPoint}', [GateMasterController::class, 'destroyInboundPhotoPoint'])->name('inbound-masters.photo-points.destroy')->whereNumber('photoPoint');

            // Master SOP 29 Titik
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

            // Monitoring Sistem (Khusus Superadmin)
            Route::get('/monitoring', [SystemMonitoringController::class, 'index'])->name('monitoring.index');

            // Profil Perusahaan & Mother Company (Branding Historis / Immutable)
            Route::post('/sistem/profil-perusahaan', [SystemSettingController::class, 'storeCompanyProfile'])->name('system.profiles.store');
            Route::put('/sistem/profil-perusahaan/{profile}', [SystemSettingController::class, 'updateCompanyProfile'])->name('system.profiles.update');
            Route::post('/sistem/profil-perusahaan/{profile}/aktifkan', [SystemSettingController::class, 'activateCompanyProfile'])->name('system.profiles.activate');
        });
    });
});
