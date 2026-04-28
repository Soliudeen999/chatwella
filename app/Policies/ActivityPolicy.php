<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use Spatie\Activitylog\Models\Activity;

class ActivityPolicy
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

    public function view(User $user, Activity $activity): bool
    {
        return $this->isCurrentBusinessAdmin();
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
