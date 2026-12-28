<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Exception;

class JwtMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        try {
            // Yêu cầu thư viện JWT kiểm tra Token mà Client gửi lên
            $user = JWTAuth::parseToken()->authenticate();
        } catch (Exception $e) {
            // Nếu có lỗi thì "Bảo vệ" chặn lại và báo lỗi dạng JSON
            if ($e instanceof \Tymon\JWTAuth\Exceptions\TokenInvalidException){
                return response()->json(['message' => 'Token không hợp lệ (Giả mạo)!'], 401);
            }else if ($e instanceof \Tymon\JWTAuth\Exceptions\TokenExpiredException){
                return response()->json(['message' => 'Token đã hết hạn!'], 401);
            }else{
                return response()->json(['message' => 'Vui lòng cung cấp Token để truy cập!'], 401);
            }
        }
        
        // Nếu Token chuẩn xịn, cho phép đi tiếp vào API
        return $next($request);
    }
}