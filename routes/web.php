<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;

// Rutas públicas
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Redirigir raíz a dashboard si está autenticado, sino a login
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Rutas protegidas (auth + permisos por ruta)
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Notificaciones in-app (campana)
    Route::get('/notificaciones/{id}/leer', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notificaciones/marcar-todas-leidas', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');

    // Módulo Vehículos
    Route::get('/vehiculos-buscar', [\App\Http\Controllers\VehicleController::class, 'search'])->name('vehiculos.search')->middleware('permission:vehicles.view');
    Route::get('/vehiculos', [\App\Http\Controllers\VehicleController::class, 'index'])->name('vehiculos.index')->middleware('permission:vehicles.view');
    Route::get('/vehiculos/create', function ($id = null) {
        return view('vehiculos.create');
    })->name('vehiculos.create')->middleware('permission:vehicles.create');
    Route::get('/vehiculos/{id}/edit', function ($id) {
        return view('vehiculos.edit', ['id' => $id]);
    })->name('vehiculos.edit')->middleware('permission:vehicles.edit');
    Route::get('/vehiculos/{id}', [\App\Http\Controllers\VehicleController::class, 'show'])->name('vehiculos.show')->middleware('permission:vehicles.view');
    Route::get('/vehiculos/{id}/historial-pdf', [\App\Http\Controllers\VehicleController::class, 'exportHistorialPdf'])->name('vehiculos.historial-pdf')->middleware('permission:vehicles.view');
    Route::get('/vehiculos/{id}/ficha-completa', [\App\Http\Controllers\VehicleController::class, 'fichaCompleta'])->name('vehiculos.ficha-completa')->middleware('permission:vehicles.view');
    Route::delete('/vehiculos/{id}', [\App\Http\Controllers\VehicleController::class, 'destroy'])->name('vehiculos.destroy')->middleware('permission:vehicles.delete');
    Route::post('/vehiculos/export/{format}', [\App\Http\Controllers\VehicleController::class, 'export'])->name('vehiculos.export')->middleware('permission:vehicles.export');

    // Kilometraje (lecturas semanales, gráficos)
    Route::get('/kilometraje', [\App\Http\Controllers\MileageController::class, 'index'])->name('kilometraje.index')->middleware('permission:mileage.view');
    Route::post('/kilometraje', [\App\Http\Controllers\MileageController::class, 'store'])->name('kilometraje.store')->middleware('permission:mileage.create');
    Route::get('/kilometraje/import', [\App\Http\Controllers\MileageController::class, 'importForm'])->name('kilometraje.import')->middleware('permission:mileage.import');
    Route::post('/kilometraje/import', [\App\Http\Controllers\MileageController::class, 'importProcess'])->name('kilometraje.import.process')->middleware('permission:mileage.import');
    Route::get('/kilometraje/lecturas', [\App\Http\Controllers\MileageController::class, 'readingsIndex'])->name('kilometraje.readings')->middleware('permission:mileage.view');
    Route::get('/kilometraje/lecturas/{reading}/editar', [\App\Http\Controllers\MileageController::class, 'editReading'])->name('kilometraje.readings.edit')->middleware('permission:mileage.edit');
    Route::put('/kilometraje/lecturas/{reading}', [\App\Http\Controllers\MileageController::class, 'updateReading'])->name('kilometraje.readings.update')->middleware('permission:mileage.edit');
    Route::get('/kilometraje/graficos', [\App\Http\Controllers\MileageController::class, 'charts'])->name('kilometraje.charts')->middleware('permission:mileage.view');
    Route::get('/kilometraje/grafico-vehiculo/{vehicle}', [\App\Http\Controllers\MileageController::class, 'chartDataVehicle'])->name('kilometraje.chart.vehicle')->middleware('permission:mileage.view');
    Route::get('/kilometraje/grafico-comparar', [\App\Http\Controllers\MileageController::class, 'chartDataCompare'])->name('kilometraje.chart.compare')->middleware('permission:mileage.view');

    // Módulo Mantenimientos
    Route::get('/tablero', fn () => view('tablero.index'))->name('tablero.index')->middleware('permission:maintenances.view');
    Route::get('/mantenimientos', [\App\Http\Controllers\MaintenanceController::class, 'index'])->name('mantenimientos.index')->middleware('permission:maintenances.view');
    Route::get('/mantenimientos/calendario', [\App\Http\Controllers\MaintenanceController::class, 'calendario'])->name('mantenimientos.calendario')->middleware('permission:maintenances.view');
    Route::get('/mantenimientos/tareas-pendientes', [\App\Http\Controllers\MaintenanceController::class, 'pendingTasks'])->name('mantenimientos.tareas-pendientes')->middleware('permission:maintenances.pending_tasks');
    Route::get('/mantenimientos/hora-hombre', [\App\Http\Controllers\MaintenanceController::class, 'editHourlyRate'])->name('mantenimientos.hora-hombre');
    Route::post('/mantenimientos/hora-hombre', [\App\Http\Controllers\MaintenanceController::class, 'updateHourlyRate'])->name('mantenimientos.hora-hombre.update');
    Route::get('/mantenimientos/{maintenance}/registrar-trabajo', [\App\Http\Controllers\MaintenanceController::class, 'showRegistrarTrabajo'])->name('mantenimientos.registrar-trabajo')->middleware('permission:maintenances.record_work');
    Route::post('/mantenimientos/{maintenance}/registrar-trabajo', [\App\Http\Controllers\MaintenanceController::class, 'storeRegistrarTrabajo'])->name('mantenimientos.registrar-trabajo.store')->middleware('permission:maintenances.record_work');
    Route::post('/mantenimientos/{maintenance}/registrar-trabajo/diagnostico', [\App\Http\Controllers\MaintenanceController::class, 'storeInitialDiagnosis'])->name('mantenimientos.registrar-trabajo.diagnostico')->middleware('permission:maintenances.record_work');
    Route::post('/mantenimientos/{maintenance}/registrar-trabajo/lineas', [\App\Http\Controllers\MaintenanceController::class, 'storeWorkLog'])->name('mantenimientos.registrar-trabajo.lineas')->middleware('permission:maintenances.record_work');
    Route::post('/mantenimientos/{maintenance}/registrar-trabajo/externos', [\App\Http\Controllers\MaintenanceController::class, 'storeExternalWork'])->name('mantenimientos.registrar-trabajo.externos.store')->middleware('permission:maintenances.record_work');
    Route::post('/mantenimientos/{maintenance}/registrar-trabajo/externos/{log}', [\App\Http\Controllers\MaintenanceController::class, 'updateExternalWork'])->name('mantenimientos.registrar-trabajo.externos.update');
    Route::delete('/mantenimientos/{maintenance}/registrar-trabajo/externos/{log}', [\App\Http\Controllers\MaintenanceController::class, 'destroyExternalWork'])->name('mantenimientos.registrar-trabajo.externos.destroy');
    Route::delete('/mantenimientos/{maintenance}/registrar-trabajo/externos/{log}/archivos/{file}', [\App\Http\Controllers\MaintenanceController::class, 'destroyExternalImage'])->name('mantenimientos.registrar-trabajo.externos.archivos.destroy');
    Route::delete('/mantenimientos/{maintenance}/archivos/{attachment}', [\App\Http\Controllers\MaintenanceController::class, 'destroyAttachment'])->name('mantenimientos.archivos.destroy');
    Route::post('/mantenimientos/{maintenance}/mecanicos-apoyo', [\App\Http\Controllers\MaintenanceController::class, 'updateSupportTechnicians'])->name('mantenimientos.mecanicos-apoyo')->middleware('permission:maintenances.edit');
    Route::post('/mantenimientos/{maintenance}/estado', [\App\Http\Controllers\MaintenanceController::class, 'updateStatus'])->name('mantenimientos.estado')->middleware('permission:maintenances.record_work');
    Route::post('/mantenimientos/{maintenance}/pedir-decision', [\App\Http\Controllers\MaintenanceController::class, 'requestDecision'])->name('mantenimientos.pedir-decision');
    Route::post('/mantenimientos/{maintenance}/decidir', [\App\Http\Controllers\MaintenanceController::class, 'decide'])->name('mantenimientos.decidir');
    Route::post('/mantenimientos/{maintenance}/reabrir', [\App\Http\Controllers\MaintenanceController::class, 'reopen'])->name('mantenimientos.reabrir');
    Route::post('/mantenimientos/{maintenance}/registrar-trabajo/repuestos', [\App\Http\Controllers\MaintenanceController::class, 'addSparePartTechnician'])->name('mantenimientos.registrar-trabajo.repuestos.add')->middleware('permission:maintenances.record_work');
    Route::delete('/mantenimientos/{maintenance}/registrar-trabajo/repuestos/{pivotId}', [\App\Http\Controllers\MaintenanceController::class, 'removeSparePartTechnician'])->name('mantenimientos.registrar-trabajo.repuestos.remove')->middleware('permission:maintenances.record_work');
    Route::post('/mantenimientos/{maintenance}/registrar-trabajo/compras', [\App\Http\Controllers\MaintenanceController::class, 'addPurchasedPartTechnician'])->name('mantenimientos.registrar-trabajo.compras.add')->middleware('permission:maintenances.record_work');
    Route::delete('/mantenimientos/{maintenance}/registrar-trabajo/compras/{purchaseItem}', [\App\Http\Controllers\MaintenanceController::class, 'removePurchasedPartTechnician'])->name('mantenimientos.registrar-trabajo.compras.remove')->middleware('permission:maintenances.record_work');
    Route::post('/mantenimientos/{id}/aprobar', [\App\Http\Controllers\MaintenanceController::class, 'approve'])->name('mantenimientos.approve')->middleware('permission:maintenances.approve');
    Route::post('/mantenimientos/{id}/repuestos', [\App\Http\Controllers\MaintenanceController::class, 'addSparePart'])->name('mantenimientos.repuestos.add')->middleware('permission:maintenances.edit');
    Route::delete('/mantenimientos/{id}/repuestos/{pivotId}', [\App\Http\Controllers\MaintenanceController::class, 'removeSparePart'])->name('mantenimientos.repuestos.remove')->middleware('permission:maintenances.edit');
    Route::post('/mantenimientos/{id}/checklist/{itemId}/toggle', [\App\Http\Controllers\MaintenanceController::class, 'toggleChecklistItem'])->name('mantenimientos.checklist.toggle')->middleware('permission:maintenances.edit');
    Route::delete('/mantenimientos/{id}', [\App\Http\Controllers\MaintenanceController::class, 'destroy'])->name('mantenimientos.destroy')->middleware('permission:maintenances.delete');
    Route::post('/mantenimientos/export/{format}', [\App\Http\Controllers\MaintenanceController::class, 'export'])->name('mantenimientos.export')->middleware('permission:maintenances.export');
    Route::get('/mantenimientos/create', function () {
        return view('mantenimientos.create');
    })->name('mantenimientos.create')->middleware('permission:maintenances.create');
    Route::get('/mantenimientos/{id}/edit', function ($id) {
        return view('mantenimientos.edit', ['id' => $id]);
    })->name('mantenimientos.edit')->middleware('permission:maintenances.edit');
    Route::get('/mantenimientos/{id}', function ($id) {
        return view('mantenimientos.show', ['id' => $id]);
    })->name('mantenimientos.show')->middleware('permission:maintenances.view');

    // Plantillas de mantenimiento
    Route::get('/plantillas', [\App\Http\Controllers\MaintenanceTemplateController::class, 'index'])->name('plantillas.index')->middleware('permission:maintenances.view');
    Route::get('/plantillas/create', [\App\Http\Controllers\MaintenanceTemplateController::class, 'create'])->name('plantillas.create')->middleware('permission:maintenances.create');
    Route::post('/plantillas', [\App\Http\Controllers\MaintenanceTemplateController::class, 'store'])->name('plantillas.store')->middleware('permission:maintenances.create');
    Route::get('/plantillas/{id}/edit', [\App\Http\Controllers\MaintenanceTemplateController::class, 'edit'])->name('plantillas.edit')->middleware('permission:maintenances.create');
    Route::match(['put', 'patch'], '/plantillas/{id}', [\App\Http\Controllers\MaintenanceTemplateController::class, 'update'])->name('plantillas.update')->middleware('permission:maintenances.create');
    Route::delete('/plantillas/{id}', [\App\Http\Controllers\MaintenanceTemplateController::class, 'destroy'])->name('plantillas.destroy')->middleware('permission:maintenances.create');

    // Plan de mantención preventiva (por km o tiempo)
    Route::get('/plan-mantencion', [\App\Http\Controllers\MaintenancePlanController::class, 'index'])->name('plan-mantencion.index')->middleware('permission:vehicles.view');
    Route::post('/plan-mantencion/items', [\App\Http\Controllers\MaintenancePlanController::class, 'storeItem'])->name('plan-mantencion.items.store')->middleware('permission:vehicles.edit');
    Route::put('/plan-mantencion/items/{item}', [\App\Http\Controllers\MaintenancePlanController::class, 'updateItem'])->name('plan-mantencion.items.update')->middleware('permission:vehicles.edit');
    Route::post('/plan-mantencion/items/{item}/activo', [\App\Http\Controllers\MaintenancePlanController::class, 'toggleItem'])->name('plan-mantencion.items.toggle')->middleware('permission:vehicles.edit');
    Route::post('/vehiculos/{vehicle}/plan/{item}/ajuste', [\App\Http\Controllers\MaintenancePlanController::class, 'saveSetting'])->name('plan-mantencion.ajuste')->middleware('permission:vehicles.edit');
    Route::post('/vehiculos/{vehicle}/plan/{item}/realizado', [\App\Http\Controllers\MaintenancePlanController::class, 'storeRecord'])->name('plan-mantencion.realizado')->middleware('permission:vehicles.edit');

    // Ítems de checklist de mantenimiento
    Route::get('/checklist', [\App\Http\Controllers\MaintenanceChecklistItemController::class, 'index'])->name('checklist.index')->middleware('permission:maintenances.view');
    Route::get('/checklist/create', [\App\Http\Controllers\MaintenanceChecklistItemController::class, 'create'])->name('checklist.create')->middleware('permission:maintenances.create');
    Route::post('/checklist', [\App\Http\Controllers\MaintenanceChecklistItemController::class, 'store'])->name('checklist.store')->middleware('permission:maintenances.create');
    Route::get('/checklist/{id}/edit', [\App\Http\Controllers\MaintenanceChecklistItemController::class, 'edit'])->name('checklist.edit')->middleware('permission:maintenances.create');
    Route::match(['put', 'patch'], '/checklist/{id}', [\App\Http\Controllers\MaintenanceChecklistItemController::class, 'update'])->name('checklist.update')->middleware('permission:maintenances.create');
    Route::delete('/checklist/{id}', [\App\Http\Controllers\MaintenanceChecklistItemController::class, 'destroy'])->name('checklist.destroy')->middleware('permission:maintenances.create');

    // Módulo Conductores
    Route::get('/conductores', [\App\Http\Controllers\DriverController::class, 'index'])->name('conductores.index')->middleware('permission:drivers.view');
    Route::get('/conductores/create', [\App\Http\Controllers\DriverController::class, 'create'])->name('conductores.create')->middleware('permission:drivers.create');
    Route::get('/conductores/{id}/edit', [\App\Http\Controllers\DriverController::class, 'edit'])->name('conductores.edit')->middleware('permission:drivers.edit');
    Route::get('/conductores/{driver}/documentos/{document}/ver', [\App\Http\Controllers\DriverController::class, 'viewDocument'])->name('conductores.documentos.ver')->middleware('permission:drivers.view');
    Route::get('/conductores/{driver}/documentos/{document}/descargar', [\App\Http\Controllers\DriverController::class, 'downloadDocument'])->name('conductores.documentos.descargar')->middleware('permission:drivers.view');
    Route::get('/conductores/{id}', [\App\Http\Controllers\DriverController::class, 'show'])->name('conductores.show')->middleware('permission:drivers.view');
    Route::delete('/conductores/{id}', [\App\Http\Controllers\DriverController::class, 'destroy'])->name('conductores.destroy')->middleware('permission:drivers.delete');

    Route::get('/asistente', function () {
        abort_unless(auth()->user()?->isAdministrator(), 403);
        abort_unless(config('ai.enabled'), 404);

        return view('assistant.index');
    })->name('assistant');

    // Reportes avanzados
    Route::get('/reportes', [\App\Http\Controllers\ReportController::class, 'index'])->name('reportes.index')->middleware('permission:reports.view');
    Route::get('/reportes/estado-flota-pdf', [\App\Http\Controllers\ReportController::class, 'estadoFlotaPdf'])->name('reportes.estado-flota-pdf')->middleware('permission:reports.view');
    Route::get('/reportes/dashboard-ejecutivo-pdf', [\App\Http\Controllers\ReportController::class, 'dashboardEjecutivoPdf'])->name('reportes.dashboard-ejecutivo-pdf')->middleware('permission:reports.view');

    // Módulo Alertas
    Route::get('/alertas-resumen', [\App\Http\Controllers\AlertController::class, 'summary'])->name('alerts.summary')->middleware('permission:alerts.view');
    Route::get('/alertas/licencias-aviso', [\App\Http\Controllers\AlertController::class, 'licenseScreenAlert'])->name('alerts.license-screen');
    Route::get('/alertas/documentos-aviso', [\App\Http\Controllers\AlertController::class, 'circulationScreenAlert'])->name('alerts.circulation-screen');
    Route::get('/alertas', [\App\Http\Controllers\AlertController::class, 'index'])->name('alerts.index')->middleware('permission:alerts.view');
    Route::post('/alertas/{id}/cerrar', [\App\Http\Controllers\AlertController::class, 'close'])->name('alerts.close')->middleware('permission:alerts.close');
    Route::post('/alertas/{id}/posponer', [\App\Http\Controllers\AlertController::class, 'snooze'])->name('alerts.snooze')->middleware('permission:alerts.snooze');

    // Módulo Repuestos
    Route::get('/repuestos', [\App\Http\Controllers\SparePartController::class, 'index'])->name('repuestos.index')->middleware('permission:spare_parts.view');
    Route::get('/repuestos/create', [\App\Http\Controllers\SparePartController::class, 'create'])->name('repuestos.create')->middleware('permission:spare_parts.create');
    Route::post('/repuestos', [\App\Http\Controllers\SparePartController::class, 'store'])->name('repuestos.store')->middleware('permission:spare_parts.create');
    Route::get('/repuestos/{id}/edit', [\App\Http\Controllers\SparePartController::class, 'edit'])->name('repuestos.edit')->middleware('permission:spare_parts.edit');
    Route::match(['put', 'patch'], '/repuestos/{id}', [\App\Http\Controllers\SparePartController::class, 'update'])->name('repuestos.update')->middleware('permission:spare_parts.edit');
    Route::delete('/repuestos/{id}', [\App\Http\Controllers\SparePartController::class, 'destroy'])->name('repuestos.destroy')->middleware('permission:spare_parts.delete');
    Route::get('/repuestos/{id}/ajustar', [\App\Http\Controllers\StockController::class, 'showAdjustForm'])->name('repuestos.ajustar')->middleware('permission:spare_parts.adjust_stock');
    Route::post('/repuestos/{id}/ajustar', [\App\Http\Controllers\StockController::class, 'storeAdjustment'])->name('repuestos.ajustar.store')->middleware('permission:spare_parts.adjust_stock');
    Route::post('/repuestos/{id}/stock', [\App\Http\Controllers\StockController::class, 'updateSettings'])->name('repuestos.stock.update')->middleware('permission:spare_parts.edit');
    Route::get('/repuestos/{id}', [\App\Http\Controllers\SparePartController::class, 'show'])->name('repuestos.show')->middleware('permission:spare_parts.view');

    // Movimientos de inventario
    Route::get('/inventario/movimientos', [\App\Http\Controllers\InventoryMovementController::class, 'index'])->name('inventario.movimientos.index')->middleware('permission:inventory.view_movements');

    // Módulo Proveedores
    Route::get('/proveedores', [\App\Http\Controllers\SupplierController::class, 'index'])->name('proveedores.index')->middleware('permission:suppliers.view');
    Route::get('/proveedores/create', [\App\Http\Controllers\SupplierController::class, 'create'])->name('proveedores.create')->middleware('permission:suppliers.create');
    Route::post('/proveedores', [\App\Http\Controllers\SupplierController::class, 'store'])->name('proveedores.store')->middleware('permission:suppliers.create');
    Route::get('/proveedores/{id}/edit', [\App\Http\Controllers\SupplierController::class, 'edit'])->name('proveedores.edit')->middleware('permission:suppliers.edit');
    Route::match(['put', 'patch'], '/proveedores/{id}', [\App\Http\Controllers\SupplierController::class, 'update'])->name('proveedores.update')->middleware('permission:suppliers.edit');
    Route::delete('/proveedores/{id}', [\App\Http\Controllers\SupplierController::class, 'destroy'])->name('proveedores.destroy')->middleware('permission:suppliers.delete');

    // Módulo Compras
    Route::get('/compras', [\App\Http\Controllers\PurchaseController::class, 'index'])->name('compras.index')->middleware('permission:purchases.view');
    Route::get('/compras/create', [\App\Http\Controllers\PurchaseController::class, 'create'])->name('compras.create')->middleware('permission:purchases.create');
    Route::post('/compras', [\App\Http\Controllers\PurchaseController::class, 'store'])->name('compras.store')->middleware('permission:purchases.create');
    Route::get('/compras/{id}', [\App\Http\Controllers\PurchaseController::class, 'show'])->name('compras.show')->middleware('permission:purchases.view');
    Route::get('/compras/{id}/edit', [\App\Http\Controllers\PurchaseController::class, 'edit'])->name('compras.edit')->middleware('permission:purchases.edit');
    Route::match(['put', 'patch'], '/compras/{id}', [\App\Http\Controllers\PurchaseController::class, 'update'])->name('compras.update')->middleware('permission:purchases.edit');
    Route::delete('/compras/{id}', [\App\Http\Controllers\PurchaseController::class, 'destroy'])->name('compras.destroy')->middleware('permission:purchases.delete');
    Route::post('/compras/{id}/recibir', [\App\Http\Controllers\PurchaseController::class, 'receive'])->name('compras.receive')->middleware('permission:purchases.receive');
    Route::post('/compras/export/{format}', [\App\Http\Controllers\PurchaseController::class, 'export'])->name('compras.export')->middleware('permission:purchases.export');
    Route::post('/compras/quick-supplier', [\App\Http\Controllers\PurchaseController::class, 'quickStoreSupplier'])->name('compras.quick-supplier')->middleware('permission:suppliers.create');
    Route::post('/compras/quick-spare-part', [\App\Http\Controllers\PurchaseController::class, 'quickStoreSparePart'])->name('compras.quick-spare-part')->middleware('permission:spare_parts.create');

    // Módulo Certificaciones
    Route::get('/vehiculos/{vehicleId}/certificaciones/create', [\App\Http\Controllers\CertificationController::class, 'create'])->name('certificaciones.create')->middleware('permission:certifications.create');
    Route::post('/certificaciones', [\App\Http\Controllers\CertificationController::class, 'store'])->name('certificaciones.store')->middleware('permission:certifications.create');
    Route::get('/certificaciones/{id}/edit', [\App\Http\Controllers\CertificationController::class, 'edit'])->name('certificaciones.edit')->middleware('permission:certifications.edit');
    Route::match(['put', 'patch'], '/certificaciones/{id}', [\App\Http\Controllers\CertificationController::class, 'update'])->name('certificaciones.update')->middleware('permission:certifications.edit');
    Route::delete('/certificaciones/{id}', [\App\Http\Controllers\CertificationController::class, 'destroy'])->name('certificaciones.destroy')->middleware('permission:certifications.delete');
    Route::get('/certificaciones/{id}/ver/{slot}', [\App\Http\Controllers\CertificationController::class, 'view'])->name('certificaciones.view')->where('slot', '[12]')->middleware('permission:certifications.view');
    Route::get('/certificaciones/{id}/archivo/{slot}', [\App\Http\Controllers\CertificationController::class, 'download'])->name('certificaciones.download')->where('slot', '[12]')->middleware('permission:certifications.view');

    // Auditoría (solo administrator y supervisor)
    Route::get('/auditoria', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit.index')->middleware('permission:audit.view');
    Route::get('/accesos', [\App\Http\Controllers\AccessLogController::class, 'index'])->name('access_logs.index')->middleware('permission:audit.view');

    // Roles y permisos (administrator y supervisor)
    Route::get('/roles', [\App\Http\Controllers\RoleController::class, 'index'])->name('roles.index')->middleware('permission:roles.manage');
    Route::get('/roles/{role}/edit', [\App\Http\Controllers\RoleController::class, 'edit'])->name('roles.edit')->middleware('permission:roles.manage');
    Route::match(['put', 'patch'], '/roles/{role}', [\App\Http\Controllers\RoleController::class, 'update'])->name('roles.update')->middleware('permission:roles.manage');

    // Gestión de usuarios (solo administrator)
    Route::get('/usuarios', [\App\Http\Controllers\UserController::class, 'index'])->name('usuarios.index')->middleware('permission:users.manage');
    Route::get('/usuarios/create', [\App\Http\Controllers\UserController::class, 'create'])->name('usuarios.create')->middleware('permission:users.manage');
    Route::post('/usuarios', [\App\Http\Controllers\UserController::class, 'store'])->name('usuarios.store')->middleware('permission:users.manage');
    Route::get('/usuarios/{usuario}/edit', [\App\Http\Controllers\UserController::class, 'edit'])->name('usuarios.edit')->middleware('permission:users.manage');
    Route::match(['put', 'patch'], '/usuarios/{usuario}', [\App\Http\Controllers\UserController::class, 'update'])->name('usuarios.update')->middleware('permission:users.manage');
    Route::delete('/usuarios/{usuario}', [\App\Http\Controllers\UserController::class, 'destroy'])->name('usuarios.destroy')->middleware('permission:users.manage');

    // DA-I — ranking (sesión web, CSRF en POST; solo autenticados)
    Route::prefix('api/game')->group(function () {
        Route::get('/ranking', [\App\Http\Controllers\Api\GameRankingController::class, 'index'])
            ->middleware('throttle:game-ranking-read');
        Route::post('/ranking', [\App\Http\Controllers\Api\GameRankingController::class, 'store'])
            ->middleware('throttle:game-ranking-write');
    });
});