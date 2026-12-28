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

        // Lấy Bearer Token từ Request
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'message' => 'Token không được cung cấp'
            ], 401);
        }

        try {

            $authUrl = rtrim(
                config('services.auth.url'),
                '/'
            );

            // Gửi Token đến Auth Service để xác thực
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(5)
                ->get($authUrl . '/api/hello');

            // Token không hợp lệ hoặc hết hạn
            if ($response->status() === 401 ||
                $response->status() === 403) {

                return response()->json([
                    'message' => 'Token không hợp lệ hoặc đã hết hạn'
                ], 401);
            }

            // Auth Service gặp lỗi
            if ($response->failed()) {
                return response()->json([
                    'message' => 'Auth Service đang gặp lỗi'
                ], 503);
            }

        } catch (ConnectionException $e) {

            return response()->json([
                'message' => 'Không thể kết nối tới Auth Service'
            ], 503);
        }

        // Token hợp lệ, cho phép thực hiện API tiếp theo
        return $next($request);
    }
}