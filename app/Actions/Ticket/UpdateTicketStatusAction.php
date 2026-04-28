<?php

declare(strict_types=1);

namespace App\Actions\Ticket;

use App\Enums\Ticket\TicketStatus;
use App\Models\Ticket;

class UpdateTicketStatusAction
{
    public function execute(Ticket $ticket, TicketStatus $status): Ticket
    {
        $ticket->update([
            'status' => $status->value,
        ]);

        return $ticket->fresh();
    }
}
