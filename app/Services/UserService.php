<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\User\UpdateUserStatusAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function __construct(protected UpdateUserStatusAction $updateUserStatusAction) {}

    /**
     * @param array{status:string} $data
     */
    public function updateStatus(User $user, array $data): User
    {
        return $this->updateUserStatusAction->execute($user, $data);
    }

    public function updateUser(User $user, array $data): User
    {
        // remove status from data if exists to prevent accidental status update
        unset($data['status']);
        DB::transaction(function () use ($user, $data) {
            $user->update($data);

            if (isset($data['profile_picture'])) {
                $user->addMedia($data['profile_picture'])->toMediaCollection('profile_pictures');
            }
        });

        return $user->fresh();
    }
}
