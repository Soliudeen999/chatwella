<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Enums\User\UserStatus;
use App\Models\User;

class UpdateUserStatusAction
{
    /**
     * @param array{status:string} $data
     */
    public function execute(User $user, array $data): User
    {
        $user->update([
            'status' => UserStatus::from($data['status']),
        ]);

        return $user->fresh();
    }
}
