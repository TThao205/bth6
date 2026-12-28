<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class ProductServiceClient
{
    // Lấy danh sách tất cả sản phẩm từ Product Service
    public function all(): array
    {
        $url = rtrim(
            config('services.product_service.url'),
            '/'
        );

        $response = Http::acceptJson()
            ->timeout(5)
            ->get($url . '/api/products');

        $response->throw();

        $products = $response->json('data');

        if (!is_array($products)) {
            throw new UnexpectedValueException(
                'Dữ liệu Product Service không hợp lệ'
            );
        }

        return $products;
    }

    // Lấy thông tin chi tiết một sản phẩm
    public function findById(int $id): ?array
    {
        $url = rtrim(
            config('services.product_service.url'),
            '/'
        );

        $response = Http::acceptJson()
            ->timeout(5)
            ->get($url . '/api/products/' . $id);

        if ($response->status() === 404) {
            return null;
        }

        $response->throw();

        $product = $response->json('data');

        if (!is_array($product)) {
            throw new UnexpectedValueException(
                'Dữ liệu sản phẩm không hợp lệ'
            );
        }

        return $product;
    }
}