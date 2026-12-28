<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductReport extends Model
{
    protected $fillable = [
        'order_report_id',
        'product_id',
        'total_sold',
        'revenue',
        'cost',
        'profit',
    ];

    public $timestamps = false;

    // Một báo cáo sản phẩm thuộc về một báo cáo đơn hàng
    public function orderReport(): BelongsTo
    {
        return $this->belongsTo(
            OrderReport::class,
            'order_report_id'
        );
    }
}