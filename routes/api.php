<?php

use App\Http\Controllers\Api\V1\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Api\V1\Catalog\CategoryController;
use App\Http\Controllers\Api\V1\Catalog\CurrencyController;
use App\Http\Controllers\Api\V1\Catalog\ProductController;
use App\Http\Controllers\Api\V1\Catalog\UnitController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\Sales\CustomerController;
use App\Http\Controllers\Api\V1\Sales\OrderController;
use App\Http\Controllers\Api\V1\Stock\ProductStockBalanceController;
use App\Http\Controllers\Api\V1\Stock\StockController;
use App\Http\Controllers\Api\V1\Stock\StockMovementController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\Warehouse\WarehouseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->group(function (): void {
        Route::get('/health', function () {
            return response()->json([
                'status' => 'ok',
            ]);
        });

        Route::post('/login', [AuthenticatedSessionController::class, 'store'])
            ->middleware('throttle:5,1');

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('/user', function (Request $request) {
                return $request->user();
            });

            Route::name('profile.')
                ->prefix('profile')
                ->group(function (): void {
                    Route::get('', [ProfileController::class, 'show'])
                        ->name('show');
                    Route::patch('', [ProfileController::class, 'update'])
                        ->name('update');
                    Route::patch('password', [ProfileController::class, 'updatePassword'])
                        ->name('password.update');
                });

            Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);


            Route::get('/dashboard', DashboardController::class)
                ->name('dashboard');

            Route::apiResource('categories', CategoryController::class);

            Route::apiResource('products', ProductController::class);

            Route::apiResource('warehouses', WarehouseController::class);

            Route::apiResource('customers', CustomerController::class)
                ->only(['index', 'store', 'show', 'update']);

            Route::get('/units', [UnitController::class, 'index'])
                ->name('units.index');

            Route::get('/currencies', [CurrencyController::class, 'index'])
                ->name('currencies.index');

            Route::get('/stocks', [StockController::class, 'index']);

            Route::name('stock-movements.')
                ->prefix('stock-movements')
                ->controller(StockMovementController::class)
                ->group(function () {
                    Route::get('', 'index')
                        ->name('index');

                    Route::post('/receipts', 'receipt')
                        ->name('receipts');

                    Route::post('/write-offs', 'writeOff')
                        ->name('write-offs');

                    Route::post('/transfers', 'transfer')
                        ->name('transfers');

                    Route::post('/inventory-adjustments', 'inventoryAdjustment')
                        ->name('inventory-adjustments');
                });

            Route::get('/products/{product}/stock-balance', ProductStockBalanceController::class)
                ->name('products.stock-balance');

            Route::name('orders.')
                ->prefix('orders')
                ->controller(OrderController::class)
                ->group(function (): void {
                    Route::get('', 'index')
                        ->name('index');
                    Route::post('', 'store')
                        ->name('store');
                    Route::get('/{order}', 'show')
                        ->name('show');
                    Route::post('/{order}/confirm', 'confirm')
                        ->name('confirm');
                    Route::post('/{order}/ship', 'ship')
                        ->name('ship');
                    Route::post('/{order}/cancel', 'cancel')
                        ->name('cancel');
                });

            Route::middleware('can:manage-users')->group(function (): void {
                Route::get('/users', [UserController::class, 'index']);
                Route::post('/users', [UserController::class, 'store']);
                Route::patch('/users/{user}/role', [UserController::class, 'updateRole']);
            });
        });
    });
