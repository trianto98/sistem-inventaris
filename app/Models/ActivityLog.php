<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'actor_id',
        'module',
        'action',
        'description',
        'subject_type',
        'subject_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'actor_id'
        );
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeForModule(
        Builder $query,
        string $module
    ): Builder {
        return $query->where('module', $module);
    }

    public function scopeForAction(
        Builder $query,
        string $action
    ): Builder {
        return $query->where('action', $action);
    }

    public function scopeByActor(
        Builder $query,
        int $actorId
    ): Builder {
        return $query->where('actor_id', $actorId);
    }

    public function scopeRecent(
        Builder $query,
        int $days = 7
    ): Builder {
        return $query->where(
            'occurred_at',
            '>=',
            now()->subDays($days)
        );
    }
}
