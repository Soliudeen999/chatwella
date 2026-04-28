<?php

declare(strict_types=1);

namespace App\Actions\Invite;

use App\Enums\Invite\InviteStatus;
use App\Exceptions\DisplayableException;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AcceptInviteAction
{
    public function execute(Invite $invite, array $data): User
    {
        if (! $invite->isValid()) {
            throw new DisplayableException(
                $invite->isExpired() ? 'This invitation has expired.' : 'This invitation is no longer valid.'
            );
        }

        return DB::transaction(function () use ($invite, $data): User {
            $user = User::create(array_merge($data, [
                'email' => $invite->email,
                'password' => Hash::make($data['password']),
                'email_verified_at' => now(),
            ]));

            if ($invite->business_id !== null) {
                $user->businesses()->syncWithoutDetaching([
                    $invite->business_id => [
                        'is_owner' => false,
                        'role' => $invite->role?->value,
                        'status' => 'active',
                    ],
                ]);

                $user->forceFill([
                    'current_business_id' => $invite->business_id,
                ])->saveQuietly();
            }

            $invite->update(['status' => InviteStatus::ACCEPTED]);

            return $user;
        });
    }
}
