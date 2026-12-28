<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

// Đường dẫn sẽ là: http://127.0.0.1:8000/api/login
Route::post('/login', [AuthController::class, 'login']);

use App\Http\Middleware\JwtMiddleware;


// Dịch vụ Hello World (Bị bảo vệ canh, phải có Token mới vào được)
Route::get('/hello', function () {
    return response()->json([
        'message' => 'Hello World! Bạn đã xác thực Token thành công.'
    ], 200);
})->middleware(JwtMiddleware::class); 