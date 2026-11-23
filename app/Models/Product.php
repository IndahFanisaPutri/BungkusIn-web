<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    public const MIN_DISCOUNT = 0;
    public const MAX_DISCOUNT = 100;

    // Kolom "category" menyimpan slug (kunci) di bawah ini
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

    // surplus_price & slug sengaja TIDAK ada di $fillable: keduanya dibuat otomatis oleh model.
    protected $fillable = [
        'store_id', 'category', 'name', 'description', 'original_price',
        'discount_percentage', 'stock', 'pickup_deadline', 'photo', 'is_active',
    ];

    protected $casts = [
        'original_price'      => 'integer',
        'discount_percentage' => 'integer',
        'surplus_price'       => 'integer',
        'stock'               => 'integer',
        'pickup_deadline'     => 'datetime',
        'is_active'           => 'boolean',
    ];

    protected static function booted(): void
    {
        // Setiap simpan: kunci diskon di 0-100% dan hitung ulang harga surplus
        static::saving(function (Product $product) {
            $product->discount_percentage = max(self::MIN_DISCOUNT, min(self::MAX_DISCOUNT, (int) $product->discount_percentage));
            $product->surplus_price = self::calculateDiscountPrice((int) $product->original_price, (int) $product->discount_percentage);
        });

        static::creating(function (Product $product) {
            if (blank($product->slug)) {
                $product->slug = self::uniqueSlug($product->name);
            }
        });
    }

    /**
     * Harga surplus = harga asli x (100 - diskon)%, dibulatkan ke Rp100 terdekat.
     * Persentase di luar 0-100 otomatis dikunci ke batas terdekat.
     */
    public static function calculateDiscountPrice(int $originalPrice, int $discountPercentage): int
    {
        $persen = max(self::MIN_DISCOUNT, min(self::MAX_DISCOUNT, $discountPercentage));
        $harga  = $originalPrice * (100 - $persen) / 100;

        return max(0, (int) (round($harga / 100) * 100));
    }

    public static function uniqueSlug(string $name): string
    {
        $dasar = Str::slug($name) ?: 'paket';
        $slug  = $dasar;

        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = "{$dasar}-{$i}";
        }

        return $slug;
    }

    /* ----------------------------- Relasi ----------------------------- */

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /* ------------------------------ Scope ----------------------------- */

    // Produk yang boleh tampil di halaman publik:
    // aktif, stok > 0, belum lewat batas ambil, dan toko disetujui + sedang buka.
    public function scopeListed(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('stock', '>', 0)
            ->where('pickup_deadline', '>', now())
            ->whereHas('store', fn (Builder $store) => $store
                ->where('verification_status', 'approved')
                ->where('is_open', true));
    }

    /* ---------------------------- Accessor ---------------------------- */

    protected function photoUrl(): Attribute
    {
        return Attribute::make(get: fn () => $this->photo ? Storage::disk('public')->url($this->photo) : null);
    }

    protected function categoryName(): Attribute
    {
        return Attribute::make(get: fn () => self::CATEGORIES[$this->category] ?? Str::headline((string) $this->category));
    }

    protected function categoryIcon(): Attribute
    {
        return Attribute::make(get: fn () => self::CATEGORY_ICONS[$this->category] ?? '🍽️');
    }
}