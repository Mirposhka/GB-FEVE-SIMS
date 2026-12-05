<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_name',
        'address',
        'contact',
        'status',
    ];

    public function stocks()
    {
        return $this->hasMany(Stock::class, 'supplier_id');
    }
}
