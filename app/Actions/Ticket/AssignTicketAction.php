<?php

declare(strict_types=1);

namespace App\Actions\Ticket;

use App\Enums\Ticket\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class AssignTicketAction
{
    public function execute(Ticket $ticket, User $assignee): Ticket
    {
        $ticket->update([
            'user_id' => $assignee->id,
            'status' => $ticket->status === TicketStatus::Archived
                ? TicketStatus::Archived->value
                : TicketStatus::Assigned->value,
        ]);

        return $ticket->fresh();
    }
}
