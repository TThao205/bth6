<?php

namespace App\Http\Controllers;

use App\Models\OrderReport;
use App\Services\OrderServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use UnexpectedValueException;

class OrderReportController extends Controller
{
    protected OrderServiceClient $orderService;

    public function __construct(OrderServiceClient $orderService)
    {
        $this->orderService = $orderService;
    }

    // =========================================
    // 1. GET /api/reports/orders
    // Lấy danh sách báo cáo đơn hàng
    // =========================================
    public function index()
    {
        $reports = OrderReport::with('productReports')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $reports
        ], 200);
    }

    // =========================================
    // 2. GET /api/reports/orders/{id}
    // Xem chi tiết báo cáo đơn hàng
    // =========================================
    public function show($id)
    {
        $report = OrderReport::with('productReports')
            ->find($id);

        if (!$report) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy báo cáo đơn hàng'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $report
        ], 200);
    }

    // =========================================
    // 3. POST /api/reports/orders
    // Tạo báo cáo đơn hàng từ Order Service
    // =========================================
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|integer|min:1',

            'unit_costs' => 'required|array|min:1',

            'unit_costs.*.product_id' =>
                'required|integer|min:1|distinct',

            'unit_costs.*.unit_cost' =>
                'required|numeric|min:0',
        ]);

        $token = $request->bearerToken();

        // Gọi Order Service lấy đơn hàng
        try {

            $order = $this->orderService->findById(
                (int) $validated['order_id'],
                $token
            );

        } catch (ConnectionException $e) {

            return response()->json([
                'status' => 'error',
                'message' => 'Không thể kết nối Order Service'
            ], 503);

        } catch (RequestException | UnexpectedValueException $e) {

            return response()->json([
                'status' => 'error',
                'message' => 'Order Service trả dữ liệu lỗi'
            ], 502);
        }

        // Kiểm tra đơn hàng có tồn tại không
        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy đơn hàng'
            ], 404);
        }

        // Chỉ tạo báo cáo cho đơn đã hoàn thành
        if (($order['status'] ?? '') !== 'completed') {
            return response()->json([
                'status' => 'error',
                'message' => 'Đơn hàng chưa hoàn thành'
            ], 422);
        }

        $items = $order['items'] ?? [];

        if (!is_array($items) || count($items) === 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Đơn hàng chưa có sản phẩm'
            ], 422);
        }

        // Tạo danh sách giá vốn
        $costMap = [];

        foreach ($validated['unit_costs'] as $row) {
            $costMap[(int) $row['product_id']] =
                (float) $row['unit_cost'];
        }

        $totalRevenue = 0;
        $totalCost = 0;

        // Tính doanh thu và chi phí
        foreach ($items as $item) {

            $productId = (int) $item['product_id'];
            $quantity = (int) $item['quantity'];

            // Kiểm tra đã cung cấp giá vốn chưa
            if (!array_key_exists($productId, $costMap)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Chưa cung cấp giá vốn cho sản phẩm ID ' .
                        $productId
                ], 422);
            }

            // Doanh thu từ chi tiết đơn hàng
            $revenue = isset($item['total_price'])
                ? (float) $item['total_price']
                : (float) $item['unit_price'] * $quantity;

            // Chi phí nhập hàng
            $cost = $quantity * $costMap[$productId];

            $totalRevenue += $revenue;
            $totalCost += $cost;
        }

        // Tính lợi nhuận
        $totalProfit = $totalRevenue - $totalCost;

        // Lưu vào database Report Service
        $report = DB::transaction(function () use (
            $validated,
            $totalRevenue,
            $totalCost,
            $totalProfit
        ) {
            return OrderReport::create([
                'order_id' => $validated['order_id'],
                'total_revenue' => round($totalRevenue, 2),
                'total_cost' => round($totalCost, 2),
                'total_profit' => round($totalProfit, 2),
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Tạo báo cáo đơn hàng thành công',
            'data' => $report
        ], 201);
    }

    // =========================================
    // 4. DELETE /api/reports/orders/{id}
    // Xóa báo cáo đơn hàng
    // =========================================
    public function destroy($id)
    {
        $report = OrderReport::find($id);

        if (!$report) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy báo cáo đơn hàng'
            ], 404);
        }

        // Các ProductReport liên quan tự động bị xóa
        $report->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Xóa báo cáo đơn hàng thành công'
        ], 200);
    }
}