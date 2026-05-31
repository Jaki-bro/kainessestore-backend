<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'address',
        'total_price',
        'status',
        'xendit_invoice_id',
        'payment_url',
    ];

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
}