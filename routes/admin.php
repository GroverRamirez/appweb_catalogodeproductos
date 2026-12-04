<?php

use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CashRegisterController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\ClientPaymentController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ImportProductsController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductCostController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SaleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:access-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('categories', CategoryController::class)
            ->except(['show'])
            ->middlewareFor('index', 'permission:categories.view')
            ->middlewareFor(['create', 'store'], 'permission:categories.create')
            ->middlewareFor(['edit', 'update'], 'permission:categories.update')
            ->middlewareFor('destroy', 'permission:categories.delete');

        Route::resource('brands', BrandController::class)
            ->except(['show'])
            ->middlewareFor('index', 'permission:brands.view')
            ->middlewareFor(['create', 'store'], 'permission:brands.create')
            ->middlewareFor(['edit', 'update'], 'permission:brands.update')
            ->middlewareFor('destroy', 'permission:brands.delete');

        // Must be registered BEFORE the resource to avoid {product} wildcard conflict
        Route::post('products/import', ImportProductsController::class)
            ->middleware('permission:products.create')
            ->name('products.import');

        // Carga masiva de costos — también antes del resource por el wildcard
        Route::get('products/costs', [ProductCostController::class, 'edit'])
            ->middleware('permission:inventory.view')
            ->name('products.costs.edit');
        Route::patch('products/costs', [ProductCostController::class, 'update'])
            ->middleware('permission:inventory.adjust')
            ->name('products.costs.update');

        // Kardex del producto. Ver el historial es parte de ver el inventario;
        // moverlo a mano pide el permiso de ajuste, igual que la carga de costos.
        Route::get('products/{product}/inventario', [ProductController::class, 'inventory'])
            ->middleware('permission:inventory.view')
            ->name('products.inventory');
        Route::post('products/{product}/inventario', [ProductController::class, 'adjust'])
            ->middleware('permission:inventory.adjust')
            ->name('products.adjust');

        Route::patch('products/{product}/activo', [ProductController::class, 'toggleActive'])
            ->middleware('permission:products.update')
            ->name('products.toggle-active');

        Route::get('products/labels', [ProductController::class, 'labels'])
            ->middleware('permission:products.view')
            ->name('products.labels');

        // Sin destroy: un producto se desactiva, no se elimina.
        Route::resource('products', ProductController::class)
            ->except(['show', 'destroy'])
            ->middlewareFor('index', 'permission:products.view')
            ->middlewareFor(['create', 'store'], 'permission:products.create')
            ->middlewareFor(['edit', 'update'], 'permission:products.update');

        Route::resource('suppliers', SupplierController::class)
            ->except(['show'])
            ->middlewareFor('index', 'permission:inventory.view')
            ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'permission:inventory.adjust');

        // Deben ir antes del resource para no chocar con el wildcard {purchase}
        Route::get('purchases/suggested', [PurchaseController::class, 'suggested'])
            ->middleware('permission:inventory.view')
            ->name('purchases.suggested');
        Route::get('purchases/suggested/export', [PurchaseController::class, 'exportSuggestedCsv'])
            ->middleware('permission:inventory.view')
            ->name('purchases.suggested.export');
        Route::patch('purchases/{purchase}/void', [PurchaseController::class, 'void'])
            ->middleware('permission:inventory.adjust')
            ->name('purchases.void');
        Route::get('purchases/reference-check', [PurchaseController::class, 'referenceCheck'])
            ->middleware('permission:inventory.adjust')
            ->name('purchases.reference-check');
        Route::resource('purchases', PurchaseController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->middlewareFor(['index', 'show'], 'permission:inventory.view')
            ->middlewareFor(['create', 'store'], 'permission:inventory.adjust');

        // Debe ir antes del resource para no chocar con el wildcard {client}
        Route::get('clients/search', [ClientController::class, 'search'])
            ->middleware('permission:clients.view')
            ->name('clients.search');
        Route::resource('clients', ClientController::class)
            ->middlewareFor(['index', 'show'], 'permission:clients.view')
            ->middlewareFor(['create', 'store'], 'permission:clients.create')
            ->middlewareFor(['edit', 'update'], 'permission:clients.update')
            ->middlewareFor('destroy', 'permission:clients.delete');
        Route::post('clients/{client}/payments', [ClientPaymentController::class, 'store'])
            ->middleware('permission:sales.create')
            ->name('clients.payments.store');

        // Debe ir antes del resource para no chocar con el wildcard {sale}
        Route::get('sales/client-lookup', [SaleController::class, 'clientLookup'])
            ->middleware('permission:sales.create')
            ->name('sales.client-lookup');
        Route::get('sales/{sale}/pdf', [SaleController::class, 'receiptPdf'])
            ->middleware('permission:sales.view')
            ->name('sales.pdf');
        Route::get('sales/{sale}/proforma', [SaleController::class, 'proforma'])
            ->middleware('permission:sales.view')
            ->name('sales.proforma');
        Route::patch('sales/{sale}/void', [SaleController::class, 'void'])
            ->middleware('permission:sales.void')
            ->name('sales.void');
        Route::resource('sales', SaleController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->middlewareFor(['index', 'show'], 'permission:sales.view')
            ->middlewareFor(['create', 'store'], 'permission:sales.create');

        Route::prefix('caja')->name('cash-registers.')->group(function () {
            Route::get('/', [CashRegisterController::class, 'index'])
                ->middleware('permission:sales.view')
                ->name('index');
            Route::get('/actual', [CashRegisterController::class, 'current'])
                ->middleware('permission:sales.create')
                ->name('current');
            Route::post('/apertura', [CashRegisterController::class, 'open'])
                ->middleware('permission:sales.create')
                ->name('open');
            Route::post('/movimiento', [CashRegisterController::class, 'storeMovement'])
                ->middleware('permission:sales.create')
                ->name('movement');
            Route::post('/{session}/cierre', [CashRegisterController::class, 'close'])
                ->middleware('permission:sales.create')
                ->name('close');
            Route::get('/{session}', [CashRegisterController::class, 'show'])
                ->middleware('permission:sales.view')
                ->name('show');
        });

        Route::resource('banners', BannerController::class)
            ->except(['show'])
            ->middlewareFor('index', 'permission:banners.view')
            ->middlewareFor(['create', 'store'], 'permission:banners.create')
            ->middlewareFor(['edit', 'update'], 'permission:banners.update')
            ->middlewareFor('destroy', 'permission:banners.delete');

        Route::resource('coupons', CouponController::class)
            ->except(['show'])
            ->middlewareFor('index', 'permission:coupons.view')
            ->middlewareFor(['create', 'store'], 'permission:coupons.create')
            ->middlewareFor(['edit', 'update'], 'permission:coupons.update')
            ->middlewareFor('destroy', 'permission:coupons.delete');

        Route::get('inquiries', [InquiryController::class, 'index'])
            ->middleware('permission:inquiries.view')
            ->name('inquiries.index');
        Route::get('inquiries/export.csv', [InquiryController::class, 'export'])
            ->middleware('permission:inquiries.view')
            ->name('inquiries.export');
        Route::get('inquiries/{inquiry}', [InquiryController::class, 'show'])
            ->middleware('permission:inquiries.view')
            ->name('inquiries.show');
        Route::get('inquiries/{inquiry}/proforma', [InquiryController::class, 'proforma'])
            ->middleware('permission:inquiries.view')
            ->name('inquiries.proforma');
        Route::patch('inquiries/{inquiry}', [InquiryController::class, 'update'])
            ->middleware('permission:inquiries.update')
            ->name('inquiries.update');
        Route::patch('inquiries/{inquiry}/payment-status', [InquiryController::class, 'updatePaymentStatus'])
            ->middleware('permission:inquiries.update')
            ->name('inquiries.payment-status');
        Route::post('inquiries/{inquiry}/notas', [InquiryController::class, 'storeNote'])
            ->middleware('permission:inquiries.update')
            ->name('inquiries.notes.store');
        Route::delete('inquiries/{inquiry}', [InquiryController::class, 'destroy'])
            ->middleware('permission:inquiries.delete')
            ->name('inquiries.destroy');

        Route::resource('roles', RoleController::class)
            ->except(['show'])
            ->middleware('role:propietario')
            ->middlewareFor('index', 'permission:roles.view')
            ->middlewareFor(['create', 'store'], 'permission:roles.create')
            ->middlewareFor(['edit', 'update'], 'permission:roles.update')
            ->middlewareFor('destroy', 'permission:roles.delete');

        Route::patch('users/{user}/activo', [UserController::class, 'toggleActive'])
            ->middleware(['role:propietario', 'permission:users.update'])
            ->name('users.toggle-active');

        // Sin destroy: un usuario se desactiva, no se elimina, para no perder
        // quién registró cada venta, compra o movimiento.
        Route::resource('users', UserController::class)
            ->except(['show', 'destroy'])
            ->middleware('role:propietario')
            ->middlewareFor('index', 'permission:users.view')
            ->middlewareFor(['create', 'store'], 'permission:users.create')
            ->middlewareFor(['edit', 'update'], 'permission:users.update');

        Route::get('reportes', [ReportController::class, 'index'])
            ->middleware('permission:reports.view')
            ->name('reports.index');
        Route::get('reportes/export.csv', [ReportController::class, 'export'])
            ->middleware('permission:reports.view')
            ->name('reports.export');
        // Exportaciones del mismo reporte: quien puede verlo en pantalla puede
        // llevarselo, y quien no, tampoco puede pedirlo por URL.
        Route::get('reportes/export.pdf', [ReportController::class, 'pdf'])
            ->middleware('permission:reports.view')
            ->name('reports.pdf');
        Route::get('reportes/export.xlsx', [ReportController::class, 'excel'])
            ->middleware('permission:reports.view')
            ->name('reports.excel');

        Route::get('settings', [SettingsController::class, 'edit'])
            ->middleware('permission:settings.view')
            ->name('settings.edit');
        Route::patch('settings', [SettingsController::class, 'update'])
            ->middleware('permission:settings.update')
            ->name('settings.update');

        // Copias de seguridad de la base: solo quien tenga backups.manage
        // (por defecto, el propietario). Los archivos viven fuera de public y
        // solo salen por la ruta de descarga, nunca por URL directa.
        Route::middleware('permission:backups.manage')
            ->prefix('settings/backups')
            ->name('backups.')
            ->group(function () {
                Route::get('/', [BackupController::class, 'index'])->name('index');
                Route::post('/', [BackupController::class, 'store'])->name('store');
                Route::get('{backup}', [BackupController::class, 'download'])->name('download');
                Route::delete('{backup}', [BackupController::class, 'destroy'])->name('destroy');
            });
    });
