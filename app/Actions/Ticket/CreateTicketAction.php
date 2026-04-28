<?php

declare(strict_types=1);

namespace App\Actions\Ticket;

use App\Enums\Ticket\TicketStatus;
use App\Models\Social;
use App\Models\Ticket;

class CreateTicketAction
{
    /**
     * Create a new ticket from an incoming message.
     *
     * @param array<string, mixed> $data
     */
    public function execute(Social $social, array $data): Ticket
    {
        return Ticket::create([
            'business_id' => current_business('id'),
            'social_id' => $social->id,
            'platform' => $data['platform'],
            'page_id' => $data['page_id'],
            'sender_social_id' => $data['sender_social_id'],
            'sender_name' => $data['sender_name'],
            'sender_profile_photo' => $data['sender_profile_photo'] ?? null,
            'status' => TicketStatus::New,
        ]);
    }
}
