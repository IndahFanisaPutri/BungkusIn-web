<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class Order extends Model
{
    protected $fillable = [
        'order_id',
        'order_code',
        'user_id',
        'customer_id',
        'store_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'payment_method',
        'payment_status',
        'midtrans_transaction_id',
        'midtrans_status',
        'snap_token',
        'subtotal',
        'discount_amount',
        'total_amount',
        'status',
        'tickets_payload',
        'paid_at',
    ];

    protected $casts = [
        'tickets_payload' => 'array',
        'paid_at'         => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        $foreignKey = Schema::hasColumn($this->getTable(), 'customer_id')
            ? 'customer_id'
            : 'user_id';

        return $this->belongsTo(User::class, $foreignKey);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}