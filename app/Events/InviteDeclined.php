<?php

declare(strict_types=1);

namespace App\Events;

use App\Http\Resources\Invite\InviteResource;
use App\Models\Invite;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InviteDeclined implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Invite $invite) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        if ($this->invite->invited_by) {
            return [new PrivateChannel('App.Models.User.'.$this->invite->invited_by)];
        }

        return [new Channel('invites')];
    }

    public function broadcastAs(): string
    {
        return 'invite.declined';
    }

    /**
     * @return array{event_type:string,data:array<string,mixed>}
     */
    public function broadcastWith(): array
    {
        return [
            'event_type' => 'invite_declined',
            'data' => InviteResource::make($this->invite)->resolve(),
        ];
    }
}
