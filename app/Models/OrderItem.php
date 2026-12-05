<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable =[
        'selling_price',
        'quantity',
        'stock_id',
        'product_id',
        'order_id'
    ];

    public function stocks()
    {
        return $this->belongsTo(Stock::class);
    }
    public function products()
    {
        return $this->belongsTo(Product::class);
    }
}
