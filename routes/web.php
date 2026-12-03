<?php

use App\Http\Controllers\BrandController;
use App\Http\Controllers\BusinessSettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\PermissionManagementController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\SellController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'permission:view dashboard'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->middleware('permission:view users')->name('index');
        Route::get('/create', [UserManagementController::class, 'create'])->middleware('permission:create users')->name('create');
        Route::post('/', [UserManagementController::class, 'store'])->middleware('permission:create users')->name('store');
        Route::get('/{user}/edit', [UserManagementController::class, 'edit'])->middleware('permission:edit users')->name('edit');
        Route::put('/{user}', [UserManagementController::class, 'update'])->middleware('permission:edit users')->name('update');
        Route::patch('/{user}', [UserManagementController::class, 'update'])->middleware('permission:edit users');
        Route::delete('/{user}', [UserManagementController::class, 'destroy'])->middleware('permission:delete users')->name('destroy');
    });

    Route::prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [RoleManagementController::class, 'index'])->middleware('permission:view roles')->name('index');
        Route::get('/create', [RoleManagementController::class, 'create'])->middleware('permission:create roles')->name('create');
        Route::post('/', [RoleManagementController::class, 'store'])->middleware('permission:create roles')->name('store');
        Route::get('/{role}/edit', [RoleManagementController::class, 'edit'])->middleware('permission:edit roles')->name('edit');
        Route::put('/{role}', [RoleManagementController::class, 'update'])->middleware('permission:edit roles')->name('update');
        Route::patch('/{role}', [RoleManagementController::class, 'update'])->middleware('permission:edit roles');
        Route::delete('/{role}', [RoleManagementController::class, 'destroy'])->middleware('permission:delete roles')->name('destroy');
    });

    Route::prefix('permissions')->name('permissions.')->group(function () {
        Route::get('/', [PermissionManagementController::class, 'index'])->middleware('permission:view permissions')->name('index');
        Route::get('/create', [PermissionManagementController::class, 'create'])->middleware('permission:create permissions')->name('create');
        Route::post('/', [PermissionManagementController::class, 'store'])->middleware('permission:create permissions')->name('store');
        Route::get('/{permission}/edit', [PermissionManagementController::class, 'edit'])->middleware('permission:edit permissions')->name('edit');
        Route::put('/{permission}', [PermissionManagementController::class, 'update'])->middleware('permission:edit permissions')->name('update');
        Route::patch('/{permission}', [PermissionManagementController::class, 'update'])->middleware('permission:edit permissions');
        Route::delete('/{permission}', [PermissionManagementController::class, 'destroy'])->middleware('permission:delete permissions')->name('destroy');
    });

    Route::post('/active-location', [LocationController::class, 'switch'])->name('locations.switch');
    Route::prefix('locations')->name('locations.')->group(function () {
        Route::get('/', [LocationController::class, 'index'])->middleware('permission:view locations')->name('index');
        Route::get('/create', [LocationController::class, 'create'])->middleware('permission:create locations')->name('create');
        Route::post('/', [LocationController::class, 'store'])->middleware('permission:create locations')->name('store');
        Route::get('/{location}/edit', [LocationController::class, 'edit'])->middleware('permission:edit locations')->name('edit');
        Route::put('/{location}', [LocationController::class, 'update'])->middleware('permission:edit locations')->name('update');
        Route::patch('/{location}', [LocationController::class, 'update'])->middleware('permission:edit locations');
        Route::delete('/{location}', [LocationController::class, 'destroy'])->middleware('permission:delete locations')->name('destroy');
    });

    Route::prefix('brands')->name('brands.')->group(function () {
        Route::get('/', [BrandController::class, 'index'])->middleware('permission:view brands')->name('index');
        Route::get('/create', [BrandController::class, 'create'])->middleware('permission:create brands')->name('create');
        Route::post('/', [BrandController::class, 'store'])->middleware('permission:create brands')->name('store');
        Route::get('/{brand}/edit', [BrandController::class, 'edit'])->middleware('permission:edit brands')->name('edit');
        Route::put('/{brand}', [BrandController::class, 'update'])->middleware('permission:edit brands')->name('update');
        Route::patch('/{brand}', [BrandController::class, 'update'])->middleware('permission:edit brands');
        Route::delete('/{brand}', [BrandController::class, 'destroy'])->middleware('permission:delete brands')->name('destroy');
    });

    Route::post('/vehicles/quick-store', [VehicleController::class, 'quickStore'])
        ->middleware('permission:create vehicles')
        ->name('vehicles.quick-store');
    Route::prefix('vehicles')->name('vehicles.')->group(function () {
        Route::get('/', [VehicleController::class, 'index'])->middleware('permission:view vehicles')->name('index');
        Route::get('/create', [VehicleController::class, 'create'])->middleware('permission:create vehicles')->name('create');
        Route::post('/', [VehicleController::class, 'store'])->middleware('permission:create vehicles')->name('store');
        Route::get('/{vehicle}', [VehicleController::class, 'show'])->middleware('permission:view vehicles')->name('show');
        Route::get('/{vehicle}/edit', [VehicleController::class, 'edit'])->middleware('permission:edit vehicles')->name('edit');
        Route::put('/{vehicle}', [VehicleController::class, 'update'])->middleware('permission:edit vehicles')->name('update');
        Route::patch('/{vehicle}', [VehicleController::class, 'update'])->middleware('permission:edit vehicles');
        Route::delete('/{vehicle}', [VehicleController::class, 'destroy'])->middleware('permission:delete vehicles')->name('destroy');
    });

    Route::prefix('purchases')->name('purchases.')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->middleware('permission:view purchases')->name('index');
        Route::get('/create', [PurchaseController::class, 'create'])->middleware('permission:create purchases')->name('create');
        Route::post('/', [PurchaseController::class, 'store'])->middleware('permission:create purchases')->name('store');
        Route::get('/{purchase}', [PurchaseController::class, 'show'])->middleware('permission:view purchases')->name('show');
        Route::get('/{purchase}/edit', [PurchaseController::class, 'edit'])->middleware('permission:edit purchases')->name('edit');
        Route::put('/{purchase}', [PurchaseController::class, 'update'])->middleware('permission:edit purchases')->name('update');
        Route::patch('/{purchase}', [PurchaseController::class, 'update'])->middleware('permission:edit purchases');
        Route::delete('/{purchase}', [PurchaseController::class, 'destroy'])->middleware('permission:delete purchases')->name('destroy');
    });

    Route::prefix('sells')->name('sells.')->group(function () {
        Route::get('/', [SellController::class, 'index'])->middleware('permission:view sales')->name('index');
        Route::get('/create', [SellController::class, 'create'])->middleware('permission:create sales')->name('create');
        Route::post('/', [SellController::class, 'store'])->middleware('permission:create sales')->name('store');
        Route::get('/{sell}/invoice', [SellController::class, 'invoice'])->middleware('permission:print sales invoice')->name('invoice');
        Route::get('/{sell}', [SellController::class, 'show'])->middleware('permission:view sales')->name('show');
        Route::get('/{sell}/edit', [SellController::class, 'edit'])->middleware('permission:edit sales')->name('edit');
        Route::put('/{sell}', [SellController::class, 'update'])->middleware('permission:edit sales')->name('update');
        Route::patch('/{sell}', [SellController::class, 'update'])->middleware('permission:edit sales');
        Route::delete('/{sell}', [SellController::class, 'destroy'])->middleware('permission:delete sales')->name('destroy');
    });

    Route::prefix('expenses')->name('expenses.')->group(function () {
        Route::get('/', [ExpenseController::class, 'index'])->middleware('permission:view expenses')->name('index');
        Route::get('/create', [ExpenseController::class, 'create'])->middleware('permission:create expenses')->name('create');
        Route::post('/', [ExpenseController::class, 'store'])->middleware('permission:create expenses')->name('store');
        Route::get('/{expense}', [ExpenseController::class, 'show'])->middleware('permission:view expenses')->name('show');
        Route::get('/{expense}/edit', [ExpenseController::class, 'edit'])->middleware('permission:edit expenses')->name('edit');
        Route::put('/{expense}', [ExpenseController::class, 'update'])->middleware('permission:edit expenses')->name('update');
        Route::patch('/{expense}', [ExpenseController::class, 'update'])->middleware('permission:edit expenses');
        Route::delete('/{expense}', [ExpenseController::class, 'destroy'])->middleware('permission:delete expenses')->name('destroy');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/purchase-sale', [ReportController::class, 'purchaseSale'])->middleware('permission:view purchase sale report')->name('purchase-sale');
        Route::get('/supplier-customer', [ReportController::class, 'supplierCustomer'])->middleware('permission:view supplier customer report')->name('supplier-customer');
        Route::get('/trending-products', [ReportController::class, 'trendingProducts'])->middleware('permission:view trending products report')->name('trending-products');
        Route::get('/items', [ReportController::class, 'items'])->middleware('permission:view items report')->name('items');
        Route::get('/product-purchase', [ReportController::class, 'productPurchase'])->middleware('permission:view product purchase report')->name('product-purchase');
        Route::get('/product-sell', [ReportController::class, 'productSell'])->middleware('permission:view product sell report')->name('product-sell');
        Route::get('/purchase-payment', [ReportController::class, 'purchasePayment'])->middleware('permission:view purchase payment report')->name('purchase-payment');
        Route::get('/sell-payment', [ReportController::class, 'sellPayment'])->middleware('permission:view sell payment report')->name('sell-payment');
        Route::get('/expense', [ReportController::class, 'expense'])->middleware('permission:view expense report')->name('expense');
        Route::get('/activity-log', [ReportController::class, 'activityLog'])->middleware('permission:view activity log report')->name('activity-log');
    });

    Route::get('/business-settings', [BusinessSettingController::class, 'edit'])
        ->middleware('permission:view business settings')
        ->name('business-settings.edit');
    Route::put('/business-settings', [BusinessSettingController::class, 'update'])
        ->middleware('permission:edit business settings')
        ->name('business-settings.update');

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->middleware('permission:view profile')
        ->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])
        ->middleware('permission:edit profile')
        ->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->middleware('permission:delete profile')
        ->name('profile.destroy');
});

require __DIR__.'/auth.php';
