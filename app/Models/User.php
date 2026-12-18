<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasUserStamps;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, HasUserStamps, Notifiable, SoftDeletes;

    protected $fillable = [
        'role_id',
        'esa_user_id',
        'name',
        'username',
        'email',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'password'          => 'hashed',
            'is_active'             => 'boolean',
            'login_failed_attempts' => 'integer',
            'login_locked_at'       => 'datetime',
            'login_unlocked_at'     => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->role?->is_super_admin;
    }

    /** User aktif (tidak terhapus) yang rolenya Super Admin. */
    public function scopeActiveSuperAdmin(Builder $query): void
    {
        $query->where('is_active', true)
            ->whereHas('role', fn (Builder $role) => $role->where('is_super_admin', true));
    }
}