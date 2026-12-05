<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $fillable = [
        'categ_id',
        'name',
        'description',
        'image',
        'barcode',
        'status',
    ];

    protected $appends = ['image_url'];

    public function getImageUrlAttribute()
    {
        if (!$this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'Products/')) {
            return asset('Products/' . rawurlencode(substr($this->image, strlen('Products/'))));
        }

        return Storage::disk('public')->url($this->image);
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'categ_id');
    }

    public function stocks()
    {
        return $this->hasMany(Stock::class, 'product_id');
    }
}
