<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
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

    public function view(User $user, Message $message): bool
    {
        if ($this->isCurrentBusinessAdmin()) {
            return true;
        }

        return $message->ticket->user_id === null || $message->ticket->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Message $message): bool
    {
        if ($this->isCurrentBusinessAdmin()) {
            return true;
        }

        return $message->ticket->user_id === $user->id;
    }

    public function delete(User $user, Message $message): bool
    {
        return false;
    }

    public function restore(User $user, Message $message): bool
    {
        return false;
    }

    public function forceDelete(User $user, Message $message): bool
    {
        return false;
    }

    private function isCurrentBusinessAdmin(): bool
    {
        if (current_business_user('status') !== 'active') {
            return false;
        }

        return (bool) current_business_user('is_owner')
            || in_array(current_business_user('role'), ['owner', 'admin'], true);
    }
}
