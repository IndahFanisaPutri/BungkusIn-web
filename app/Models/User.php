<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'password',
        'avatar_url',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    // Satu user ber-role merchant memiliki satu toko
    public function store(): HasOne
    {
        return $this->hasOne(Store::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function getAvatarDisplayUrlAttribute(): ?string
    {
        $raw = $this->avatar_url
            ?? ($this->foto_profil
            ?? ($this->photo_url
            ?? ($this->avatar ?? null)));

        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $clean = trim($raw);
        if (preg_match('/^(https?:\/\/|data:image\/|\/)/i', $clean)) {
            return $clean;
        }

        $stripped = ltrim($clean, '/');
        if (Str::startsWith($stripped, 'storage/')) {
            return asset($stripped);
        }

        if (Storage::disk('public')->exists($stripped)) {
            return asset('storage/'.$stripped);
        }

        return asset($stripped);
    }
}