<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = ['full_name', 'phone', 'city', 'address', 'orders_count', 'total_spent', 'notes'];

    protected $casts = [
        'total_spent' => 'decimal:2',
    ];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest();
    }
}
