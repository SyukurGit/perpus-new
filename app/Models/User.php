<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'keycloak_id',
        'username',
        'avatar',
        'kc_payload',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'kc_payload' => 'array',
    ];


    public function adminLogs(): HasMany
    {
        return $this->hasMany(AdminLog::class, 'admin_id');
    }

    public function adminAccess(): HasOne
    {
        return $this->hasOne(AdminAccess::class, 'username', 'username');
    }

    public function hasAdminAccess(): bool
    {
        return $this->adminAccess()
            ->where('is_active', true)
            ->exists();
    }

    public function hasAdminRole(array|string $roles): bool
    {
        $roles = (array) $roles;

        return $this->adminAccess()
            ->where('is_active', true)
            ->whereIn('role', $roles)
            ->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasAdminRole(AdminAccess::ROLE_SUPERADMIN);
    }
}
