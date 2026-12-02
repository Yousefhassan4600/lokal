<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderStatus extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'order_status_type_id',
        'deleted_by',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function orderStatusType()
    {
        return $this->belongsTo(OrderStatusType::class);
    }
}
