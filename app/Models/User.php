<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'department',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'approved_by'
        );
    }

    public function hasRole(string $role): bool
    {
        return $this->role?->name === $role;
    }

    public function isSuperadmin(): bool
    {
        return $this->hasRole('superadmin');
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isUser(): bool
    {
        return $this->hasRole('user');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function approvedLoans(): HasMany
    {
        return $this->hasMany(
            Loan::class,
            'approved_by'
        );
    }

    public function rejectedLoans(): HasMany
    {
        return $this->hasMany(
            Loan::class,
            'rejected_by'
        );
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ItemReturn::class);
    }

    public function approvedReturns(): HasMany
    {
        return $this->hasMany(
            ItemReturn::class,
            'approved_by'
        );
    }

    public function rejectedReturns(): HasMany
    {
        return $this->hasMany(
            ItemReturn::class,
            'rejected_by'
        );
    }

    public function accountApprovals(): HasMany
    {
        return $this->hasMany(
            Approval::class,
            'account_user_id'
        );
    }

    public function performedApprovals(): HasMany
    {
        return $this->hasMany(
            Approval::class,
            'actor_id'
        );
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(
            StockMovement::class,
            'actor_id'
        );
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(
            ActivityLog::class,
            'actor_id'
        );
    }
}
