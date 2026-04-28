<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PublicTestEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public array $data) {}

    public function broadcastOn(): Channel
    {
        return new Channel('test.public');
    }

    public function broadcastAs(): string
    {
        return 'test.public';
    }

    /**
     * @return array{event_type:string,data:array<string,mixed>}
     */
    public function broadcastWith(): array
    {
        return [
            'event_type' => 'test_public_event',
            'data' => $this->data,
        ];
    }
}
