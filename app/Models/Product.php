<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    public const MIN_DISCOUNT = 1;
    public const MAX_DISCOUNT = 99;

    public const CATEGORIES = [
        'roti-pastry'   => 'Roti & Pastry',
        'kafe-minuman'  => 'Kafe & Minuman',
        'kue-cake'      => 'Kue & Cake',
        'makanan-berat' => 'Makanan Berat',
        'paket-misteri' => 'Paket Misteri',
    ];

    public const CATEGORY_ICONS = [
        'roti-pastry'   => '🥐',
        'kafe-minuman'  => '☕',
        'kue-cake'      => '🍰',
        'makanan-berat' => '🍱',
        'paket-misteri' => '🎁',
    ];

    protected $fillable = [
        'store_id',
        'category',
        'name',
        'slug',
        'description',
        'original_price',
        'discount_percentage',
        'surplus_price',
        'stock',
        'pickup_deadline',
        'photo',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'original_price'      => 'integer',
            'discount_percentage' => 'integer',
            'surplus_price'       => 'integer',
            'stock'               => 'integer',
            'pickup_deadline'     => 'datetime',
            'is_active'           => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if (blank($product->slug) && filled($product->name)) {
                $baseSlug = Str::slug($product->name) ?: 'produk';
                $slug = $baseSlug;
                $counter = 1;

                while (static::where('slug', $slug)
                    ->when($product->exists, fn ($q) => $q->whereKeyNot($product->getKey()))
                    ->exists()) {
                    $slug = $baseSlug.'-'.$counter++;
                }

                $product->slug = $slug;
            }

            $original = max(0, (int) ($product->original_price ?? 0));
            $discount = max(0, min(100, (int) ($product->discount_percentage ?? 0)));

            if ($original > 0 && ($product->isDirty('original_price') || $product->isDirty('discount_percentage') || is_null($product->surplus_price))) {
                $product->surplus_price = (int) round($original * (100 - $discount) / 100);
            }
        });
    }

    public static function currentTime(?Carbon $reference = null): Carbon
    {
        $tz = config('app.timezone') ?: 'Asia/Jakarta';

        return ($reference ? $reference->copy() : Carbon::now($tz))->setTimezone($tz);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeListed(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getCategoryNameAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? Str::headline((string) $this->category);
    }

    public function getCategoryIconAttribute(): string
    {
        return self::CATEGORY_ICONS[$this->category] ?? '🍽️';
    }

    public function getPhotoUrlAttribute(): string
    {
        $photo = trim((string) ($this->photo ?? ''));
        $fallback = asset('images/hero-food.jpg');

        if ($photo === '') {
            return $fallback;
        }

        if (str_starts_with($photo, 'data:image/')) {
            return $photo;
        }

        if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
            return $photo;
        }

        $normalizedPath = ltrim(preg_replace('#^(storage/|public/)#', '', $photo) ?? $photo, '/');

        if (Storage::disk('public')->exists($normalizedPath)) {
            return asset('storage/'.$normalizedPath);
        }

        return $fallback;
    }

    public function normalizedPickupDeadline(?Carbon $reference = null): ?Carbon
    {
        if (! $this->pickup_deadline) {
            return null;
        }

        $tz = self::currentTime($reference)->getTimezone();

        return Carbon::parse($this->pickup_deadline)->setTimezone($tz);
    }

    public function effectivePickupDeadline(?Carbon $reference = null): ?Carbon
    {
        return $this->normalizedPickupDeadline($reference);
    }

    public function isAvailableForOrder(?Carbon $reference = null): bool
    {
        if (! (bool) $this->is_active || (int) $this->stock <= 0) {
            return false;
        }

        $deadline = $this->effectivePickupDeadline($reference);
        if (! $deadline) {
            return true;
        }

        return self::currentTime($reference)->lessThanOrEqualTo($deadline);
    }
}