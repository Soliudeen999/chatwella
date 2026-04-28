<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

class BusinessPolicy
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

    public function view(User $user, Business $business): bool
    {
        return $business->owner_id === $user->id
            || $business->users()->where('users.id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function setCurrent(User $user, Business $business): bool
    {
        return $business->owner_id === $user->id
            || $business->users()->where('users.id', $user->id)->exists();
    }

    public function update(User $user, Business $business): bool
    {
        return (bool) current_business_user('is_owner')
            && current_business('id') === $business->id;
    }

    public function delete(User $user, Business $business): bool
    {
        return false;
    }

    public function restore(User $user, Business $business): bool
    {
        return false;
    }

    public function forceDelete(User $user, Business $business): bool
    {
        return false;
    }
}
