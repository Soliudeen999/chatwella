<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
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
        return $this->isCurrentBusinessAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $this->isCurrentBusinessAdmin() || $user->is($model);
    }

    public function create(User $user): bool
    {
        return $this->isCurrentBusinessAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $this->isCurrentBusinessAdmin() || $user->is($model);
    }

    public function delete(User $user, User $model): bool
    {
        return $this->isCurrentBusinessAdmin() || $user->is($model);
    }

    public function restore(User $user, User $model): bool
    {
        return false;
    }

    public function forceDelete(User $user, User $model): bool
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
