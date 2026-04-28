<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Ticket\TicketStatus;
use App\Utils\Traits\BelongsToBusiness;
use App\Utils\Traits\CustomPagingSize;
use App\Utils\Traits\HasFilter;
use App\Utils\Traits\HasSearch;
use App\Utils\Traits\HasSort;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Override;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Ticket extends Model
{
    /** @use HasFactory<\Database\Factories\TicketFactory> */
    use BelongsToBusiness,
        CustomPagingSize,
        HasFactory,
        HasFilter,
        HasSearch,
        HasSort,
        LogsActivity;

    protected $guarded = [
        'id', 'created_at', 'updated_at',
    ];

    protected $filterables = ['social_id', 'platform', 'status', 'user_id', 'created_at'];

    protected $searchables = ['sender_name', 'sender_social_id', 'page_id'];

    protected $sortables = ['created_at', 'status', 'sender_name'];

    #[Override]
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
        ];
    }

    protected function attributes(): array
    {
        return [
            'status' => TicketStatus::New->value,
        ];
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function social(): BelongsTo
    {
        return $this->belongsTo(Social::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'ticket_id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class, 'ticket_id')->latestOfMany();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (current_business_user('status') === 'active'
            && ((bool) current_business_user('is_owner')
                || in_array(current_business_user('role'), ['owner', 'admin'], true))) {
            return $query;
        }

        return $query->where(function (Builder $builder) use ($user): void {
            $builder
                ->where('user_id', $user->id)
                ->orWhereNull('user_id');
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('tickets')
            ->logAll()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->dontLogIfAttributesChangedOnly(['updated_at'])
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Ticket was created',
                'updated' => 'Ticket was updated',
                'deleted' => 'Ticket was deleted',
                default => "Ticket event recorded: {$eventName}",
            });
    }
}
