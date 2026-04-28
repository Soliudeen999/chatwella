<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if ($this->isCurrentBusinessAdmin($user, $ticket)) {
            return true;
        }

        return $ticket->user_id === null || $ticket->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Ticket $ticket): bool
    {
        if ($this->isCurrentBusinessAdmin($user, $ticket)) {
            return true;
        }

        return $ticket->user_id === null || $ticket->user_id === $user->id;
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $this->isCurrentBusinessAdmin($user, $ticket);
    }

    public function updateStatus(User $user, Ticket $ticket): bool
    {
        return $ticket->user_id === $user->id;
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return false;
    }

    public function restore(User $user, Ticket $ticket): bool
    {
        return false;
    }

    public function forceDelete(User $user, Ticket $ticket): bool
    {
        return false;
    }

    private function isCurrentBusinessAdmin(User $user, ?Ticket $ticket = null): bool
    {
        $businessId = $ticket?->business_id ?? current_business('id') ?? $user->current_business_id;

        if ($businessId === null) {
            return false;
        }

        return in_array($user->currentBusinessRole($businessId), ['owner', 'admin'], true);
    }
}
