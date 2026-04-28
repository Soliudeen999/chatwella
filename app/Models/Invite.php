<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Invite\InviteStatus;
use App\Enums\User\UserRole;
use App\Utils\Traits\BelongsToBusiness;
use App\Utils\Traits\CustomPagingSize;
use App\Utils\Traits\HasFilter;
use App\Utils\Traits\HasSearch;
use App\Utils\Traits\HasSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Invite extends Model
{
    use BelongsToBusiness,
        CustomPagingSize,
        HasFactory,
        HasFilter,
        HasSearch,
        HasSort,
        LogsActivity;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $filterables = ['status', 'role', 'created_at'];

    protected $searchables = ['email'];

    protected $sortables = ['created_at', 'expires_at', 'email'];

    #[Override]
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'status' => InviteStatus::class,
            'role' => UserRole::class,
        ];
    }

    #[Override]
    public function getRouteKeyName(): string
    {
        return 'token';
    }

    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isPending(): bool
    {
        return $this->status === InviteStatus::PENDING;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isValid(): bool
    {
        return $this->isPending() && ! $this->isExpired();
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', InviteStatus::PENDING->value);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('expires_at', '<', now());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('invites')
            ->logAll()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->dontLogIfAttributesChangedOnly(['updated_at'])
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Invitation was created',
                'updated' => 'Invitation was updated',
                'deleted' => 'Invitation was deleted',
                default => "Invitation event recorded: {$eventName}",
            });
    }
}
