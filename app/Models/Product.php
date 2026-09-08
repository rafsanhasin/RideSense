<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name', 'category', 'description', 'price', 'stock_quantity',
        'image_url', 'external_link', 'is_active', 'added_by',
    ];
}
