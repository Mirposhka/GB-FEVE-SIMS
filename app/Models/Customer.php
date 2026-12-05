<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Customer extends Model
{
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'address',
        'avatar',
        'user_id',
    ];

    public function getAvatarUrl()
    {
        return $this->avatar ? Storage::disk('public')->url($this->avatar) : null;
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
