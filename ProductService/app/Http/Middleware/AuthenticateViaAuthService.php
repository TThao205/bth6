<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateViaAuthService
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json(['message' => 'Token không được cung cấp'], 401);
        }

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->get('http://127.0.0.1:8000/api/hello'); 

            if ($response->failed()) {
                return response()->json(['message' => 'Token không hợp lệ hoặc đã hết hạn'], 401);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => 'Không thể kết nối tới Auth Service (Bài 2)'], 500);
        }

        return $next($request);
    }
}