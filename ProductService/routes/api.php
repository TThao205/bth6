<?php

use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// Lấy danh sách sản phẩm (Public)
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{id}', [ProductController::class, 'show']);

// Các thao tác Yêu cầu Xác thực qua Auth Service (Bài 2)
Route::middleware('auth.service')->group(function () {
    Route::post('/products', [ProductController::class, 'store']);
    Route::put('/products/{id}', [ProductController::class, 'update']);
    Route::delete('/products/{id}', [ProductController::class, 'destroy']);
});