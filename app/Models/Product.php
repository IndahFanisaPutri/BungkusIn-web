<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    public const MIN_DISCOUNT = 0;
    public const MAX_DISCOUNT = 100;
    public const DEFAULT_TIMEZONE = 'Asia/Jakarta';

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

    /* ---------------------- Waktu & Ketersediaan ---------------------- */

    public static function timezoneName(): string
    {
        $tz = config('app.timezone');

        return is_string($tz) && trim($tz) !== '' ? trim($tz) : self::DEFAULT_TIMEZONE;
    }

    public static function currentTime(?Carbon $referensi = null): Carbon
    {
        $tz = self::timezoneName();
        $base = ($referensi ?? Carbon::now($tz))->copy();

        return $base->setTimezone($tz);
    }

    /**
     * Mengambil jam tutup toko hari ini sebagai Carbon di zona waktu aplikasi,
     * atau null jika tidak disetel.
     */
    public function storeClosingTimeToday(?Carbon $sekarang = null): ?Carbon
    {
        $now = self::currentTime($sekarang);
        $store = $this->relationLoaded('store') ? $this->store : $this->store()->first();

        if (! ($store instanceof Store)) {
            return null;
        }

        $rawClose = '';
        foreach (['jam_tutup', 'close_time', 'tutup_jam', 'closing_time', 'jam_selesai', 'end_time'] as $col) {
            $val = $store->{$col} ?? null;
            if ($val instanceof Carbon) {
                $rawClose = $val->copy()->setTimezone($now->getTimezone())->format('H:i');
                break;
            }
            if (is_string($val) && trim($val) !== '') {
                $rawClose = trim($val);
                break;
            }
        }

        if ($rawClose === '') {
            $op = (string) ($store->jam_operasional ?? ($store->operating_hours ?? ($store->jam_buka_tutup ?? '')));
            if ($op !== '' && preg_match('/(\d{1,2}[:.]\d{2})\s*(?:-|–|—|s\/d|sampai|to)\s*(\d{1,2}[:.]\d{2})/i', $op, $m)) {
                $rawClose = $m[2];
            }
        }

        $rawClose = str_replace('.', ':', $rawClose);
        if (! preg_match('/^(\d{1,2}):(\d{2})/', $rawClose, $m)) {
            return null;
        }

        $jamTutup = max(0, min(23, (int) $m[1]));
        $menitTutup = max(0, min(59, (int) $m[2]));

        return $now->copy()->setTime($jamTutup, $menitTutup, 0);
    }

    /**
     * Mengambil batas ambil produk yang sudah dinormalisasi ke zona waktu aplikasi.
     */
    public function normalizedPickupDeadline(?Carbon $sekarang = null): ?Carbon
    {
        $now = self::currentTime($sekarang);
        $raw = $this->getRawOriginal('pickup_deadline');

        if ($raw !== null && $raw !== '') {
            return Carbon::parse((string) $raw, $now->getTimezone())->setTimezone($now->getTimezone());
        }

        if ($this->pickup_deadline instanceof Carbon) {
            return $this->pickup_deadline->copy()->setTimezone($now->getTimezone());
        }

        return null;
    }

    /**
     * Menghitung batas waktu ambil efektif berdasarkan pickup_deadline produk
     * dan jam tutup toko hari ini (mengambil batas yang paling awal).
     */
    public function effectivePickupDeadline(?Carbon $sekarang = null): ?Carbon
    {
        $now = self::currentTime($sekarang);
        $candidates = collect();

        $deadline = $this->normalizedPickupDeadline($now);
        if ($deadline instanceof Carbon) {
            $candidates->push($deadline);
        }

        $jamTutupToko = $this->storeClosingTimeToday($now);
        if ($jamTutupToko instanceof Carbon) {
            $candidates->push($jamTutupToko);
        }

        if ($candidates->isEmpty()) {
            return null;
        }

        /** @var Carbon $earliest */
        $earliest = $candidates->sortBy(fn (Carbon $d) => $d->timestamp)->first();

        return $earliest;
    }

    /**
     * Produk hanya tersedia jika:
     * 1) is_active === true & stock > 0
     * 2) store approved & is_open === true
     * 3) jika pickup_deadline ada, belum lewat dari $now
     * 4) jika jam tutup toko ada, belum lewat dari $now
     */
    public function isAvailableForOrder(?Carbon $sekarang = null): bool
    {
        $now = self::currentTime($sekarang);
        $store = $this->relationLoaded('store') ? $this->store : $this->store()->first();

        if (! (bool) $this->is_active || (int) $this->stock <= 0) {
            return false;
        }

        if (! ($store instanceof Store) || $store->verification_status !== 'approved' || ! (bool) $store->is_open) {
            return false;
        }

        $deadline = $this->normalizedPickupDeadline($now);
        if ($deadline instanceof Carbon && $deadline->lte($now)) {
            return false;
        }

        $jamTutupToko = $this->storeClosingTimeToday($now);
        if ($jamTutupToko instanceof Carbon && $jamTutupToko->lte($now)) {
            return false;
        }

        return true;
    }

    /* ------------------------------ Scope ----------------------------- */

    public function scopeListed(Builder $query): Builder
    {
        $now = self::currentTime();
        $jamSekarang = $now->format('H:i:s');

        return $query
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->where(function (Builder $p) use ($now) {
                $p->whereNull('pickup_deadline')
                    ->orWhere('pickup_deadline', '>', $now->toDateTimeString());
            })
            ->whereHas('store', function (Builder $s) use ($jamSekarang) {
                $s->where('verification_status', 'approved')
                    ->where('is_open', true)
                    ->where(function (Builder $w) use ($jamSekarang) {
                        $hasCol = false;
                        foreach (['jam_tutup', 'close_time', 'tutup_jam', 'closing_time', 'jam_selesai', 'end_time'] as $col) {
                            if (Schema::hasColumn('stores', $col)) {
                                $hasCol = true;
                                $w->where(function (Builder $qCol) use ($col, $jamSekarang) {
                                    $qCol->whereNull($col)
                                        ->orWhere($col, '=', '')
                                        ->orWhereRaw("TIME($col) > ?", [$jamSekarang]);
                                });
                            }
                        }

                        if (! $hasCol) {
                            $w->whereRaw('1 = 1');
                        }
                    });
            });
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