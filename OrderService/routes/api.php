<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderItemController;

// Tất cả API trong nhóm đều yêu cầu xác thực
// thông qua Auth Service của bài 2
Route::middleware('auth.service')->group(function () {

    // =========================================
    // ORDER API
    // =========================================

    // Lấy danh sách đơn hàng
    Route::get('/orders', [OrderController::class, 'index']);

    // Xem chi tiết đơn hàng
    Route::get('/orders/{id}', [OrderController::class, 'show']);

    // Tạo đơn hàng
    Route::post('/orders', [OrderController::class, 'store']);

    // Cập nhật trạng thái đơn hàng
    Route::put('/orders/{id}', [OrderController::class, 'update']);

    // Xóa đơn hàng
    Route::delete('/orders/{id}', [OrderController::class, 'destroy']);


    // =========================================
    // ORDER ITEM API
    // =========================================

    // Lấy danh sách chi tiết đơn hàng
    Route::get('/order_items', [OrderItemController::class, 'index']);

    // Xem một chi tiết đơn hàng
    Route::get('/order_items/{id}', [OrderItemController::class, 'show']);

    // Thêm sản phẩm vào đơn hàng
    Route::post('/order_items', [OrderItemController::class, 'store']);

    // Cập nhật chi tiết đơn hàng
    Route::put('/order_items/{id}', [OrderItemController::class, 'update']);

    // Xóa chi tiết đơn hàng
    Route::delete('/order_items/{id}', [OrderItemController::class, 'destroy']);

});