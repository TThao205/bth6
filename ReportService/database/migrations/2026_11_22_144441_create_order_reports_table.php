<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders_reports', function (Blueprint $table) {

            $table->increments('id');

            // ID đơn hàng từ Order Service
            $table->unsignedInteger('order_id');

            // Tổng doanh thu
            $table->decimal('total_revenue', 10, 2);

            // Tổng chi phí nhập sản phẩm
            $table->decimal('total_cost', 10, 2);

            // Tổng lợi nhuận
            $table->decimal('total_profit', 10, 2);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders_reports');
    }
};