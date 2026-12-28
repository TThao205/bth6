<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateViaAuthService
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        // Lấy JWT Token từ Client
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token không được cung cấp'
            ], 401);
        }

        try {

            $authUrl = rtrim(
                config('services.auth_service.url'),
                '/'
            );

            // Gửi Token đến Auth Service bài 2
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(5)
                ->get($authUrl . '/api/hello');

            // Token không hợp lệ hoặc hết hạn
            if (
                $response->status() === 401 ||
                $response->status() === 403
            ) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Token không hợp lệ hoặc đã hết hạn'
                ], 401);
            }

            // Auth Service gặp lỗi
            if ($response->failed()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Auth Service đang gặp lỗi'
                ], 503);
            }

        } catch (ConnectionException $e) {

            return response()->json([
                'status' => 'error',
                'message' => 'Không thể kết nối Auth Service'
            ], 503);
        }

        // Token hợp lệ, tiếp tục xử lý API
        return $next($request);
    }
}