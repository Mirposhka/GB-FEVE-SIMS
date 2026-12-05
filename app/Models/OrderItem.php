<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'selling_price',
        'quantity',
        'stock_id',
        'order_id',
    ];

    public function stock()
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
