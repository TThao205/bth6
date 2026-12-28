<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class ProductServiceClient
{
    /**
     * Lấy thông tin sản phẩm từ Product Service.
     */
    public function findById(int $id): ?array
    {
        $baseUrl = rtrim(
            config('services.product.url'),
            '/'
        );

        $response = Http::acceptJson()
            ->timeout(5)
            ->get($baseUrl . '/api/products/' . $id);

        // Product Service không tìm thấy sản phẩm
        if ($response->status() === 404) {
            return null;
        }

        // Các lỗi HTTP khác
        $response->throw();

        // Product Service trả dữ liệu trong trường data
        $product = $response->json('data');

        if (!is_array($product)) {
            throw new UnexpectedValueException(
                'Dữ liệu Product Service không hợp lệ'
            );
        }

        return $product;
    }
}