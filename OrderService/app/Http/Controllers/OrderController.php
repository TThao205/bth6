<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\ProductServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use UnexpectedValueException;

class OrderController extends Controller
{
    protected ProductServiceClient $productService;

    public function __construct(ProductServiceClient $productService)
    {
        $this->productService = $productService;
    }

    // =========================================
    // 1. GET /api/orders
    // Lấy danh sách tất cả đơn hàng
    // =========================================
    public function index()
    {
        $orders = Order::with('items')
            ->latest()
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $orders
        ], 200);
    }

    // =========================================
    // 2. GET /api/orders/{id}
    // Lấy thông tin chi tiết một đơn hàng
    // =========================================
    public function show($id)
    {
        $order = Order::with('items')->find($id);

        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy đơn hàng'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $order
        ], 200);
    }

    // =========================================
    // 3. POST /api/orders
// Tạo đơn hàng mới, sản phẩm sẽ được thêm riêng qua API order_items
    // =========================================
    public function store(Request $request)
{
    $validated = $request->validate([
        'customer_name' => 'required|string|max:255',
        'customer_email' => 'required|email|max:255',
    ]);

    $order = Order::create([
        'customer_name' => $validated['customer_name'],
        'customer_email' => $validated['customer_email'],
        'total_amount' => 0,
        'status' => 'pending',
    ]);

    return response()->json([
        'status' => 'success',
        'message' => 'Tạo đơn hàng thành công',
        'data' => $order->load('items'),
    ], 201);
}

    // =========================================
    // 4. PUT /api/orders/{id}
    // Cập nhật trạng thái đơn hàng
    // =========================================
    public function update(Request $request, $id)
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy đơn hàng'
            ], 404);
        }

        $validated = $request->validate([
            'status' => 'required|in:pending,completed,cancelled',
        ]);

        $order->update([
            'status' => $validated['status']
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật trạng thái đơn hàng thành công',
            'data' => $order
        ], 200);
    }

    // =========================================
    // 5. DELETE /api/orders/{id}
    // Xóa đơn hàng
    // =========================================
    public function destroy($id)
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy đơn hàng'
            ], 404);
        }

        // Các chi tiết đơn hàng được xóa theo khóa ngoại
        $order->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Xóa đơn hàng thành công'
        ], 200);
    }
}