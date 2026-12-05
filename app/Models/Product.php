<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'categ_id',
        'name',
        'description',
        'image',
        'barcode',
        'price',
        'status',
    ];

    public function category()
{
    return $this->belongsTo(Category::class, 'categ_id');  // This should match 'categ_id' in products
}

    public function stocks()
    {
        return $this->hasMany(Stock::class, 'product_id');
    }
}
