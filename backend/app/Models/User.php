<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'user_image',
        'is_active',
        'role_id',
        'phone_number',
        'address',
    ];

    protected $hidden = [
        'password',
        'remeber_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function permissions()
    {
        return [
            'admin' => $this->role?->name === 'ADMINISTRATOR',
            'staff' => $this->role?->name === 'STAFF',
            'creator' => $this->role?->name === 'CREATOR',
            'brand' => $this->role?->name === 'BRAND',
        ];
    }

    public function brands(): HasOne
    {
        return $this->hasOne(Brand::class);
    }

    public function brand(): HasOne
    {
        return $this->hasOne(Brand::class);
    }

    public function creators(): HasOne
    {
        return $this->hasOne(Creator::class);
    }

    public function creator(): HasOne
    {
        return $this->hasOne(Creator::class);
    }
}
