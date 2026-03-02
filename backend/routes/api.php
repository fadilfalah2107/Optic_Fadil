<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\PrescriptionController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\ReportController;

Route::post('/login', [AuthController::class, 'login']);

// Change password — auth only, no force.password.change check
Route::middleware('auth:sanctum')->post('/change-password', [AuthController::class, 'changePassword']);

Route::middleware(['auth:sanctum', 'force.password.change'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    // All authenticated users can read products
    Route::get('products', [ProductController::class, 'index']);
    Route::get('products/{product}', [ProductController::class, 'show']);

    // Admin and gudang can manage products
    Route::middleware('role:admin,gudang')->group(function () {
        Route::post('products', [ProductController::class, 'store']);
        Route::put('products/{product}', [ProductController::class, 'update']);
        Route::delete('products/{product}', [ProductController::class, 'destroy']);
        Route::post('products/{product}/stock', [ProductController::class, 'adjustStock']);
    });

    // Transactions — all authenticated roles
    Route::get('transactions', [TransactionController::class, 'index']);
    Route::post('transactions', [TransactionController::class, 'store']);
    Route::get('transactions/{transaction}', [TransactionController::class, 'show']);
    Route::patch('transactions/{transaction}/cancel', [TransactionController::class, 'cancel']);

    // Customers — all authenticated roles
    Route::apiResource('customers', CustomerController::class);
    Route::apiResource('customers.prescriptions', PrescriptionController::class)->shallow();

    // Employees — admin only
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('employees', EmployeeController::class);
        Route::post('employees/{employee}/reset-password', [EmployeeController::class, 'resetPassword']);
    });

    // Reports — admin only
    Route::middleware('role:admin')->prefix('reports')->group(function () {
        Route::get('sales', [ReportController::class, 'sales']);
        Route::get('products', [ReportController::class, 'products']);
        Route::get('employees', [ReportController::class, 'employees']);
        Route::get('stock', [ReportController::class, 'stock']);
        Route::get('export', [ReportController::class, 'export']);
    });
});
