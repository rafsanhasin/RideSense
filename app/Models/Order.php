<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'status', 'total_amount', 'shipping_address',
        'contact_phone', 'payment_method', 'payment_status', 'placed_at',
    ];

    protected $casts = ['placed_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
    public function items() { return $this->hasMany(OrderItem::class); }
}
