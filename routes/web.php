<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BomController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MaterialOrderController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\WorkOrderController;
use App\Http\Middleware\DemoReadOnly;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — BrightLine Manufacturing Mini ERP
|--------------------------------------------------------------------------
|
| Every route except login/logout requires an authenticated session.
| The demo account (demo@brightline.example) is read-only: the
| DemoReadOnly middleware blocks its POST/PUT/PATCH/DELETE requests
| (except login/logout) while still allowing GET requests.
|
*/

Route::get('/', function () {
    return redirect()->route('dashboard');
});

// Authentication (Breeze is NOT installed — plain session auth).
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware(['auth', DemoReadOnly::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Inventory
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory/{item}/receive', [InventoryController::class, 'receive'])->name('inventory.receive');
    Route::post('/inventory/order', [InventoryController::class, 'order'])->name('inventory.order');

    // Work orders
    Route::get('/work-orders', [WorkOrderController::class, 'index'])->name('work-orders.index');
    Route::get('/work-orders/create', [WorkOrderController::class, 'create'])->name('work-orders.create');
    Route::post('/work-orders', [WorkOrderController::class, 'store'])->name('work-orders.store');
    Route::post('/work-orders/{workOrder}/start', [WorkOrderController::class, 'start'])->name('work-orders.start');
    Route::post('/work-orders/{workOrder}/complete', [WorkOrderController::class, 'complete'])->name('work-orders.complete');

    // Sales orders
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::post('/orders/{order}/ship', [OrderController::class, 'ship'])->name('orders.ship');

    // Bills of materials
    Route::get('/bom', [BomController::class, 'index'])->name('bom.index');
    Route::get('/bom/{bom}', [BomController::class, 'show'])->name('bom.show');

    // Material (purchase) orders
    Route::get('/material-orders', [MaterialOrderController::class, 'index'])->name('material-orders.index');
    Route::post('/material-orders/{materialOrder}/receive', [MaterialOrderController::class, 'receive'])->name('material-orders.receive');
    Route::post('/material-orders/{materialOrder}/cancel', [MaterialOrderController::class, 'cancel'])->name('material-orders.cancel');
});
