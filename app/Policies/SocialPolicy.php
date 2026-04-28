<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Social;
use App\Models\User;

class SocialPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return null;
    }

    /** Any authenticated business member can list socials. */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /** Members of the business can view social connections. */
    public function view(User $user, Social $social): bool
    {
        return true;
    }

    /** Only admin/owner can connect a new social account. */
    public function create(User $user): bool
    {
        return $this->isCurrentBusinessAdminOrOwner();
    }

    /** Only admin/owner can update social connections. */
    public function update(User $user, Social $social): bool
    {
        return $this->isCurrentBusinessAdminOrOwner();
    }

    /** Only admin/owner can disconnect social connections. */
    public function delete(User $user, Social $social): bool
    {
        return $this->isCurrentBusinessAdminOrOwner();
    }

    public function restore(User $user, Social $social): bool
    {
        return false;
    }

    public function forceDelete(User $user, Social $social): bool
    {
        return false;
    }

    private function isCurrentBusinessAdminOrOwner(): bool
    {
        if (current_business_user('status') !== 'active') {
            return false;
        }

        return (bool) current_business_user('is_owner')
            || in_array(current_business_user('role'), ['owner', 'admin'], true);
    }
}
