<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\ProductServiceClient;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use UnexpectedValueException;

class OrderItemController extends Controller
{
    protected ProductServiceClient $productService;

    public function __construct(ProductServiceClient $productService)
    {
        $this->productService = $productService;
    }

    // Lấy danh sách chi tiết đơn hàng
    public function index()
    {
        $items = OrderItem::with('order')
            ->latest()
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $items
        ], 200);
    }

    // Xem một chi tiết đơn hàng
    public function show($id)
    {
        $item = OrderItem::with('order')->find($id);

        if (!$item) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy chi tiết đơn hàng'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $item
        ], 200);
    }

    // Thêm một sản phẩm vào đơn hàng
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'product_id' => 'required|integer|min:1',
            'quantity' => 'required|integer|min:1',
        ]);

        $order = Order::find($validated['order_id']);

        if ($order->status !== 'pending') {
            return response()->json([
                'status' => 'error',
                'message' => 'Chỉ được thêm sản phẩm vào đơn hàng đang chờ xử lý'
            ], 409);
        }

        // Gọi Product Service để lấy thông tin sản phẩm
        $product = $this->getProduct($validated['product_id']);

        if ($product instanceof JsonResponse) {
            return $product;
        }

        $requestedQuantity = (int) $validated['quantity'];
        $availableQuantity = (int) $product['quantity'];

        // Tổng số lượng sản phẩm này đã có trong đơn hàng
        $existingQuantity = OrderItem::where('order_id', $order->id)
            ->where('product_id', $product['id'])
            ->sum('quantity');

        // Kiểm tra tồn kho
        if ($existingQuantity + $requestedQuantity > $availableQuantity) {
            return response()->json([
                'status' => 'error',
                'message' => 'Số lượng sản phẩm trong đơn vượt quá tồn kho',
                'available_quantity' => $availableQuantity,
                'existing_quantity' => $existingQuantity,
                'requested_quantity' => $requestedQuantity
            ], 422);
        }

        // Lấy giá từ Product Service
        $unitPrice = (float) $product['price'];

        $totalPrice = round(
            $unitPrice * $requestedQuantity,
            2
        );

        // Lưu chi tiết và cập nhật tổng tiền đơn hàng
        $item = DB::transaction(function () use (
            $order,
            $product,
            $requestedQuantity,
            $unitPrice,
            $totalPrice
        ) {
            $item = $order->items()->create([
                'product_id' => $product['id'],
                'product_name' => $product['name'],
                'quantity' => $requestedQuantity,
                'unit_price' => $unitPrice,
                'total_price' => $totalPrice,
            ]);

            $this->recalculateOrderTotal($order);

            return $item->load('order');
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Thêm chi tiết đơn hàng thành công',
            'data' => $item
        ], 201);
    }

    // Cập nhật số lượng sản phẩm trong chi tiết đơn hàng
    public function update(Request $request, $id)
    {
        $item = OrderItem::with('order')->find($id);

        if (!$item) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy chi tiết đơn hàng'
            ], 404);
        }

        $order = $item->order;

        if ($order->status !== 'pending') {
            return response()->json([
                'status' => 'error',
                'message' => 'Chỉ được sửa đơn hàng đang chờ xử lý'
            ], 409);
        }

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        // Kiểm tra sản phẩm còn tồn tại trong Product Service
        $product = $this->getProduct((int) $item->product_id);

        if ($product instanceof JsonResponse) {
            return $product;
        }

        $newQuantity = (int) $validated['quantity'];

        // Tổng số lượng các dòng khác cùng sản phẩm trong đơn
        $otherQuantity = OrderItem::where('order_id', $order->id)
            ->where('product_id', $item->product_id)
            ->where('id', '!=', $item->id)
            ->sum('quantity');

        $availableQuantity = (int) $product['quantity'];

        if ($otherQuantity + $newQuantity > $availableQuantity) {
            return response()->json([
                'status' => 'error',
                'message' => 'Số lượng cập nhật vượt quá tồn kho',
                'available_quantity' => $availableQuantity
            ], 422);
        }

        // Giữ nguyên giá tại thời điểm đặt hàng
        $totalPrice = round(
            $newQuantity * (float) $item->unit_price,
            2
        );

        DB::transaction(function () use (
            $item,
            $newQuantity,
            $totalPrice,
            $order
        ) {
            $item->update([
                'quantity' => $newQuantity,
                'total_price' => $totalPrice
            ]);

            $this->recalculateOrderTotal($order);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật chi tiết đơn hàng thành công',
            'data' => $item->fresh()
        ], 200);
    }

    // Xóa một chi tiết đơn hàng
    public function destroy($id)
    {
        $item = OrderItem::with('order')->find($id);

        if (!$item) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy chi tiết đơn hàng'
            ], 404);
        }

        $order = $item->order;

        if ($order->status !== 'pending') {
            return response()->json([
                'status' => 'error',
                'message' => 'Chỉ được xóa chi tiết của đơn hàng đang chờ xử lý'
            ], 409);
        }

        DB::transaction(function () use ($item, $order) {
            $item->delete();

            $this->recalculateOrderTotal($order);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Xóa chi tiết đơn hàng thành công'
        ], 200);
    }

    // Hàm dùng chung: lấy sản phẩm từ Product Service
    private function getProduct(int $productId): array|JsonResponse
    {
        try {
            $product = $this->productService->findById($productId);

        } catch (ConnectionException $e) {

            return response()->json([
                'status' => 'error',
                'message' => 'Không thể kết nối Product Service'
            ], 503);

        } catch (RequestException | UnexpectedValueException $e) {

            return response()->json([
                'status' => 'error',
                'message' => 'Product Service trả về dữ liệu lỗi'
            ], 502);
        }

        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sản phẩm không tồn tại'
            ], 422);
        }

        return $product;
    }

    // Tính lại tổng tiền cho đơn hàng sau khi thêm, sửa hoặc xóa chi tiết
    private function recalculateOrderTotal(Order $order): void
    {
        $total = $order->items()->sum('total_price');

        $order->update([
            'total_amount' => round((float) $total, 2)
        ]);
    }
}