<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\Ticket\AssignTicketAction;
use App\Actions\Ticket\CreateTicketMessageAction;
use App\Actions\Ticket\UpdateTicketStatusAction;
use App\Enums\Ticket\TicketStatus;
use App\Models\Message;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class TicketService
{
    public function __construct(
        protected AssignTicketAction $assignTicketAction,
        protected UpdateTicketStatusAction $updateTicketStatusAction,
        protected CreateTicketMessageAction $createTicketMessageAction,
    ) {}

    /** @param array<string, mixed> $filters */
    public function listTickets(array $filters, User $user): LengthAwarePaginator
    {
        return Ticket::query()
            ->with(['assignee:id,name,email', 'social:id,platform,name', 'latestMessage'])
            ->visibleTo($user)
            ->filter($filters)
            ->search($filters['search'] ?? null)
            ->sort($filters['sort'] ?? [])
            ->paginate();
    }

    public function findTicket(Ticket $ticket): Ticket
    {
        return $ticket->load(['assignee:id,name,email', 'social:id,platform,name', 'latestMessage']);
    }

    public function listMessages(Ticket $ticket): LengthAwarePaginator
    {
        return Message::query()
            ->where('ticket_id', $ticket->id)
            ->sort(['created_at' => 'asc'])
            ->paginate();
    }

    /** @param array<string, mixed> $data */
    public function createMessage(Ticket $ticket, User $actor, array $data): Message
    {
        return DB::transaction(fn (): Message => $this->createTicketMessageAction->execute($ticket, $actor, $data));
    }

    public function assignTicket(Ticket $ticket, User $assignee): Ticket
    {
        return DB::transaction(fn (): Ticket => $this->assignTicketAction->execute($ticket, $assignee));
    }

    public function updateTicketStatus(Ticket $ticket, TicketStatus $status): Ticket
    {
        return DB::transaction(fn (): Ticket => $this->updateTicketStatusAction->execute($ticket, $status));
    }
}
