<?php

declare(strict_types=1);

namespace App\Actions\Ticket;

use App\Models\Message;
use App\Models\Ticket;

class CreateIncomingMessageAction
{
    /**
     * Add an incoming message to a ticket.
     *
     * @param array<string, mixed> $data
     */
    public function execute(Ticket $ticket, array $data): Message
    {
        return Message::create([
            'business_id' => $ticket->business_id,
            'ticket_id' => $ticket->id,
            'platform_mid' => $data['platform_mid'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
            'message' => $data['message'] ?? null,
            'sender_id' => $data['sender_id'], // External user ID from platform
            'attachments' => $data['attachments'] ?? null,
            'is_unsupported' => (bool) ($data['is_unsupported'] ?? false),
            'is_read' => false,
            'starred' => false,
        ]);
    }
}
