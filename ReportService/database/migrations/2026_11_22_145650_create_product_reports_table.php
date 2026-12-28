<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_reports', function (Blueprint $table) {

            $table->increments('id');

            // ID báo cáo đơn hàng
            $table->unsignedInteger('order_report_id');

            // Liên kết với orders_reports
            $table->foreign('order_report_id')
                ->references('id')
                ->on('orders_reports')
                ->onDelete('cascade');

            // ID sản phẩm từ Product Service
            $table->unsignedInteger('product_id');

            // Tổng số lượng sản phẩm đã bán
            $table->integer('total_sold');

            // Doanh thu sản phẩm
            $table->decimal('revenue', 10, 2);

            // Chi phí nhập sản phẩm
            $table->decimal('cost', 10, 2);

            // Lợi nhuận sản phẩm
            $table->decimal('profit', 10, 2);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reports');
    }
};