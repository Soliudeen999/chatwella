<?php

declare(strict_types=1);

namespace App\Models;

use App\Utils\Traits\BelongsToBusiness;
use App\Utils\Traits\CustomPagingSize;
use App\Utils\Traits\HasFilter;
use App\Utils\Traits\HasSearch;
use App\Utils\Traits\HasSort;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Message extends Model
{
    /** @use HasFactory<\Database\Factories\MessageFactory> */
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

    protected $filterables = ['starred', 'is_read', 'is_unsupported', 'sender_id', 'created_at'];

    protected $searchables = ['message', 'sender_id', 'platform_mid'];

    protected $sortables = ['created_at', 'starred', 'is_read'];

    #[Override]
    protected function casts(): array
    {
        return [
            'starred' => 'boolean',
            'attachments' => 'array',
            'is_read' => 'boolean',
            'is_unsupported' => 'boolean',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('messages')
            ->logAll()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->dontLogIfAttributesChangedOnly(['updated_at'])
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Ticket message was created',
                'updated' => 'Ticket message was updated',
                'deleted' => 'Ticket message was deleted',
                default => "Ticket message event recorded: {$eventName}",
            });
    }
}
