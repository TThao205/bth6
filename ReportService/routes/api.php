<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderReportController;
use App\Http\Controllers\ProductReportController;

// =========================================
// REPORT SERVICE
// =========================================

// Kiểm tra Report Service
Route::get('/health', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'Report Service is running'
    ]);
});

// Các API báo cáo yêu cầu xác thực qua Auth Service
Route::middleware('auth.service')->group(function () {

    // =====================================
    // PRODUCT REPORTS
    // =====================================

    Route::get(
        '/reports/products',
        [ProductReportController::class, 'index']
    );

    Route::get(
        '/reports/products/{id}',
        [ProductReportController::class, 'show']
    );

    Route::post(
        '/reports/products',
        [ProductReportController::class, 'store']
    );

    Route::delete(
        '/reports/products/{id}',
        [ProductReportController::class, 'destroy']
    );


    // =====================================
    // ORDER REPORTS
    // =====================================

    Route::get(
        '/reports/orders',
        [OrderReportController::class, 'index']
    );

    Route::get(
        '/reports/orders/{id}',
        [OrderReportController::class, 'show']
    );

    Route::post(
        '/reports/orders',
        [OrderReportController::class, 'store']
    );

    Route::delete(
        '/reports/orders/{id}',
        [OrderReportController::class, 'destroy']
    );

});