<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class OrderServiceClient
{
    // Lấy chi tiết đơn hàng từ Order Service
    public function findById(int $id, string $token): ?array
    {
        $url = rtrim(
            config('services.order_service.url'),
            '/'
        );

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(5)
            ->get($url . '/api/orders/' . $id);

        // Không tìm thấy đơn hàng
        if ($response->status() === 404) {
            return null;
        }

        $response->throw();

        $order = $response->json('data');

        if (!is_array($order)) {
            throw new UnexpectedValueException(
                'Dữ liệu Order Service không hợp lệ'
            );
        }

        return $order;
    }
}