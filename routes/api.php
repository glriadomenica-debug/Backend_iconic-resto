<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\CategoriesController;
use App\Http\Controllers\Api\ProductsController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\TransactionDetailsController;
use App\Http\Controllers\Api\PaymentVerificationController;
use App\Http\Controllers\Api\StaffController;

//Public
Route::post('auth/login', [AuthController::class, 'login']);
Route::post('transactions', [TransactionController::class, 'store']);
Route::get('/my-orders/{token}', [TransactionController::class, 'myOrders']);
Route::get('products', [ProductsController::class, 'index']);
Route::get('products/{product}', [ProductsController::class, 'show']);
Route::get('categories', [CategoriesController::class, 'index']);
Route::get('categories/{category}', [CategoriesController::class, 'show']);
// Route::apiResource('categories', CategoriesController::class);


//Private (access by role)
Route::middleware(['auth:sanctum'])->group(function () {
  Route::middleware(['role:admin'])->group(function () {
    Route::apiResource('users', UserController::class);
    Route::apiResource('roles', RoleController::class);
    // Route::apiResource('categories', CategoriesController::class);
    Route::post('categories', [CategoriesController::class, 'store']);
    Route::put('categories/{id}', [CategoriesController::class, 'update']);
    Route::delete('categories/{id}', [CategoriesController::class, 'destroy']);
    Route::apiResource('staff', StaffController::class);
    Route::apiResource('transaction-details', TransactionDetailsController::class);
    Route::post('products', [ProductsController::class, 'store']);
    Route::put('products/{id}', [ProductsController::class, 'update']);
    Route::delete('products/{id}', [ProductsController::class, 'destroy']);
    Route::get('/transactions/report', [TransactionController::class, 'report']);
    Route::get('/transactions/analytics', [TransactionController::class, 'analytics']);
  });

  Route::middleware(['role:admin,kasir'])->group(function () {
    Route::get(
      '/cashier/dashboard-summary',
      [TransactionController::class, 'cashierDashboard']
    );

    // Payment verification
    Route::get(
      '/transactions/{transactionId}/details',
      [TransactionDetailsController::class, 'showByTransaction']
    );
    Route::post(
      '/payment-verifications/{transactionId}',
      [PaymentVerificationController::class, 'store']
    );

    Route::get(
      '/payment-verifications/{transactionId}',
      [PaymentVerificationController::class, 'show']
    );
  });

  Route::middleware(['role:admin,kasir,dapur'])->group(function () {

    Route::get(
      '/kitchen/orders',
      [TransactionController::class, 'kitchenOrders']
    );
    Route::apiResource('transactions', TransactionController::class)
      ->except(['store']);
    // Route::apiResource('transactions', TransactionController::class);
  });
});
