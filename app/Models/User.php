<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'username',
        'password',
        'full_name',
        'email',
        'role',     // 'admin', 'manager', 'staff'
        'status',   // true: active, false: locked
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isManager(): bool
    {
        return in_array($this->role, ['admin', 'manager']);
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    public function isActive(): bool
    {
        return (bool) $this->status;
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    public function hasRole(string $roleName): bool
    {
        if ($this->roles()->where('name', $roleName)->exists()) {
            return true;
        }

        return $this->role === $roleName;
    }

    public function hasPermission(string $permissionCode): bool
    {
        if ($this->roles()->whereHas('permissions', fn ($q) => $q->where('code', $permissionCode))->exists()) {
            return true;
        }

        if ($this->roles()->doesntExist() && $this->role) {
            $roleRecord = Role::where('name', $this->role)->first();
            if ($roleRecord) {
                return $roleRecord->permissions()->where('code', $permissionCode)->exists();
            }

            // Fallback khi bảng roles chưa được seed (vd: môi trường test chưa chạy RbacSeeder)
            $defaultPermissions = [
                'admin' => [
                    'users.manage', 'products.manage', 'suppliers.manage', 'customers.manage',
                    'inbounds.create', 'inbounds.cancel', 'outbounds.create', 'outbounds.cancel',
                    'stock_check.adjust', 'reports.view',
                ],
                'manager' => [
                    'products.manage', 'suppliers.manage', 'customers.manage',
                    'inbounds.create', 'inbounds.cancel', 'outbounds.create', 'outbounds.cancel',
                    'stock_check.adjust', 'reports.view',
                ],
                'staff' => ['inbounds.create', 'outbounds.create', 'reports.view'],
            ];

            return in_array($permissionCode, $defaultPermissions[$this->role] ?? [], true);
        }

        return false;
    }

    public function inboundNotes(): HasMany
    {
        return $this->hasMany(InboundNote::class);
    }

    public function outboundNotes(): HasMany
    {
        return $this->hasMany(OutboundNote::class);
    }
}
