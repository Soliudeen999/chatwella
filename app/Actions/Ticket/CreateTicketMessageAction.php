<?php

declare(strict_types=1);

namespace App\Actions\Ticket;

use App\Enums\Ticket\TicketStatus;
use App\Models\Message;
use App\Models\Social;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Social\SocialService;

class CreateTicketMessageAction
{
    /**
     * @param array<string, mixed> $data
     */
    public function execute(Ticket $ticket, User $actor, array $data): Message
    {
        if ($ticket->user_id === null) {
            $ticket->user_id = $actor->id;

            if ($ticket->status === TicketStatus::New) {
                $ticket->status = TicketStatus::Assigned;
            }

            $ticket->save();
        }

        // Send Message to the Platform if platform_mid is not null
        // Get the platform service from the ticket's social and send the message to the platform
        $service = SocialService::resolve($ticket->social->platform);

        $options = [];

        if (! empty($data['attachments']) && is_array($data['attachments'])) {
            $options['attachments'] = $data['attachments'];
        }

        if (! empty($data['parent_id']) && is_string($data['parent_id'])) {
            $options['parent_id'] = $data['parent_id'];
        }

        $service->sendMessage($ticket->social, $ticket->sender_social_id, $data['message'] ?? '', $options);

        return Message::make([
            'ticket_id' => $ticket->id,
            'platform_mid' => $data['platform_mid'] ?? null,
            'parent_id' => $data['parent_id'] ?? null,
            'message' => $data['message'] ?? null,
            'sender_id' => (string) $actor->id,
            'attachments' => $data['attachments'] ?? null,
            'is_unsupported' => (bool) ($data['is_unsupported'] ?? false),
            'is_read' => false,
            'starred' => false,
        ]);
    }
}
