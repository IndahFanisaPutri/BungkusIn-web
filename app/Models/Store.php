<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    public const STATUSES = ['pending', 'approved', 'rejected', 'suspended'];

    protected $fillable = [
        'user_id',
        'name',
        'address',
        'latitude',
        'longitude',
        'photo',
        'phone',
        'is_open',
        'verification_status',
    ];

    protected $casts = [
        'is_open'    => 'boolean',
        'latitude'   => 'float',
        'longitude'  => 'float',
    ];

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo) {
            return null;
        }

        $foto = trim((string) $this->photo);

        if (preg_match('#^data:image/[^;]+;base64,#i', $foto)) {
            return preg_replace('/\s+/', '', $foto);
        }

        if (preg_match('#^https?://#i', $foto)) {
            return $foto;
        }

        $clean = ltrim(str_replace('\\', '/', $foto), '/');

        if (str_starts_with($clean, 'storage/')) {
            return asset($clean);
        }

        return asset('storage/' . $clean);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null
            && $this->longitude !== null
            && is_numeric($this->latitude)
            && is_numeric($this->longitude);
    }

    public function distanceTo(?float $lat, ?float $lng): ?float
    {
        if ($lat === null || $lng === null || ! $this->hasCoordinates()) {
            return null;
        }

        $earthRadiusKm = 6371.0;
        $dLat = deg2rad((float) $this->latitude - $lat);
        $dLng = deg2rad((float) $this->longitude - $lng);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat)) * cos(deg2rad((float) $this->latitude))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return round($earthRadiusKm * $c, 1);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    public function isApproved(): bool
    {
        return $this->verification_status === 'approved';
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('verification_status', 'approved');
    }
}