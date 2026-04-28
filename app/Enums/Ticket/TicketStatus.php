<?php

declare(strict_types=1);

namespace App\Enums\Ticket;

use App\Utils\Traits\HasEnumHelpers;

enum TicketStatus: string
{
    use HasEnumHelpers;

    case New = 'new';
    case Assigned = 'assigned';
    case Resolved = 'resolved';
    case Archived = 'archived';
}
