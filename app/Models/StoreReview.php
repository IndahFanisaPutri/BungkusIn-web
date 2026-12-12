<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id',
        'user_id',
        'ticket_code',
        'order_id',
        'order_code',
        'purchased_items',
        'reviewer_name',
        'customer_name',
        'product_name',
        'rating',
        'comment',
        'reply',
        'replied_at',
    ];

    protected function casts(): array
    {
        return [
            'purchased_items' => 'array',
            'rating'          => 'integer',
            'replied_at'      => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}