<?php

namespace App\Http\Controllers;

use App\Models\OrderReport;
use App\Models\ProductReport;
use App\Services\OrderServiceClient;
use App\Services\ProductServiceClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use UnexpectedValueException;

class ProductReportController extends Controller
{
    protected ProductServiceClient $productService;
    protected OrderServiceClient $orderService;

    public function __construct(
        ProductServiceClient $productService,
        OrderServiceClient $orderService
    ) {
        $this->productService = $productService;
        $this->orderService = $orderService;
    }

    // =========================================
    // 1. GET /api/reports/products
    // Lấy danh sách báo cáo sản phẩm
    // =========================================
    public function index()
    {
        $reports = ProductReport::with('orderReport')
            ->orderByDesc('id')
            ->get();

        $data = [];

        try {

            foreach ($reports as $report) {

                // Lấy thông tin sản phẩm từ Product Service
                $product = $this->productService->findById(
                    (int) $report->product_id
                );

                $item = $report->toArray();

                $item['product'] = $product;

                // Tồn kho hiện tại
                $item['current_stock'] =
                    $product['quantity'] ?? null;

                $data[] = $item;
            }

        } catch (ConnectionException $e) {

            return response()->json([
                'status' => 'error',
                'message' => 'Không thể kết nối Product Service'
            ], 503);

        } catch (RequestException | UnexpectedValueException $e) {

            return response()->json([
                'status' => 'error',
                'message' => 'Product Service trả dữ liệu lỗi'
            ], 502);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data
        ], 200);
    }

    // =========================================
    // 2. GET /api/reports/products/{id}
    // Xem chi tiết báo cáo sản phẩm
    // =========================================
    public function show($id)
    {
        $report = ProductReport::with('orderReport')
            ->find($id);

        if (!$report) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy báo cáo sản phẩm'
            ], 404);
        }

        try {

            $product = $this->productService->findById(
                (int) $report->product_id
            );

        } catch (ConnectionException $e) {

            return response()->json([
                'status' => 'error',
                'message' => 'Không thể kết nối Product Service'
            ], 503);

        } catch (RequestException | UnexpectedValueException $e) {

            return response()->json([
                'status' => 'error',
                'message' => 'Product Service trả dữ liệu lỗi'
            ], 502);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'report' => $report,
                'product' => $product,
                'current_stock' => $product['quantity'] ?? null
            ]
        ], 200);
    }

    // =========================================
    // 3. POST /api/reports/products
    // Tạo báo cáo sản phẩm
    // =========================================
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_report_id' =>
                'required|integer|exists:orders_reports,id',

            'product_id' => 'required|integer|min:1',

            'unit_cost' => 'required|numeric|min:0',
        ]);

        $orderReport = OrderReport::find(
            $validated['order_report_id']
        );

        $token = $request->bearerToken();

        try {

            // Lấy đơn hàng gốc từ Order Service
            $order = $this->orderService->findById(
                (int) $orderReport->order_id,
                $token
            );

            // Lấy thông tin sản phẩm từ Product Service
            $product = $this->productService->findById(
                (int) $validated['product_id']
            );

        } catch (ConnectionException $e) {

            return response()->json([
                'status' => 'error',
                'message' => 'Không thể kết nối service liên quan'
            ], 503);

        } catch (RequestException | UnexpectedValueException $e) {

            return response()->json([
                'status' => 'error',
                'message' => 'Dữ liệu từ service liên quan không hợp lệ'
            ], 502);
        }

        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy đơn hàng'
            ], 404);
        }

        if (!$product) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy sản phẩm'
            ], 404);
        }

        if (($order['status'] ?? '') !== 'completed') {
            return response()->json([
                'status' => 'error',
                'message' => 'Đơn hàng chưa hoàn thành'
            ], 422);
        }

        // Lấy các sản phẩm thuộc đơn hàng
        $items = $order['items'] ?? [];

        // Tìm đúng sản phẩm cần báo cáo
        $matchingItems = array_filter(
            $items,
            function ($item) use ($validated) {
                return (int) $item['product_id'] ===
                    (int) $validated['product_id'];
            }
        );

        if (count($matchingItems) === 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sản phẩm không có trong đơn hàng'
            ], 422);
        }

        $totalSold = 0;
        $revenue = 0;

        foreach ($matchingItems as $item) {

            $quantity = (int) $item['quantity'];

            $totalSold += $quantity;

            $revenue += isset($item['total_price'])
                ? (float) $item['total_price']
                : (float) $item['unit_price'] * $quantity;
        }

        // Tính tổng chi phí nhập hàng
        $cost = $totalSold * (float) $validated['unit_cost'];

        // Tính lợi nhuận
        $profit = $revenue - $cost;

        // Lưu báo cáo sản phẩm
        $report = DB::transaction(function () use (
            $validated,
            $totalSold,
            $revenue,
            $cost,
            $profit
        ) {
            return ProductReport::create([
                'order_report_id' => $validated['order_report_id'],
                'product_id' => $validated['product_id'],
                'total_sold' => $totalSold,
                'revenue' => round($revenue, 2),
                'cost' => round($cost, 2),
                'profit' => round($profit, 2),
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Tạo báo cáo sản phẩm thành công',
            'data' => [
                'report' => $report,
                'product' => $product,
                'current_stock' => $product['quantity'] ?? null
            ]
        ], 201);
    }

    // =========================================
    // 4. DELETE /api/reports/products/{id}
    // Xóa báo cáo sản phẩm
    // =========================================
    public function destroy($id)
    {
        $report = ProductReport::find($id);

        if (!$report) {
            return response()->json([
                'status' => 'error',
                'message' => 'Không tìm thấy báo cáo sản phẩm'
            ], 404);
        }

        $report->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Xóa báo cáo sản phẩm thành công'
        ], 200);
    }
}