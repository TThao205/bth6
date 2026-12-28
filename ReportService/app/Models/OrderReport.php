<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderReport extends Model
{
    protected $table = 'orders_reports';

    protected $fillable = [
        'order_id',
        'total_revenue',
        'total_cost',
        'total_profit',
    ];

    public $timestamps = false;

    public function productReports(): HasMany
    {
        return $this->hasMany(
            ProductReport::class,
            'order_report_id'
        );
    }
}