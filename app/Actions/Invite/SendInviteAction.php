<?php

declare(strict_types=1);

namespace App\Actions\Invite;

use App\Enums\Invite\InviteStatus;
use App\Enums\User\UserRole;
use App\Exceptions\DisplayableException;
use App\Mail\InviteStaffMail;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SendInviteAction
{
    public function execute(array $data, User $inviter): Invite
    {
        $email = $data['email'];
        $role = UserRole::tryFrom($data['role'] ?? UserRole::STAFF->value) ?? UserRole::STAFF;

        // If a previous invite exists (expired or declined) reuse the row; avoids unique-email violation
        $existing = Invite::where('email', $email)->first();

        if ($existing) {
            if ($existing->isValid()) {
                throw new DisplayableException('A pending invite for this email already exists.');
            }

            $existing->update([
                'token' => Str::random(64),
                'status' => InviteStatus::PENDING,
                'role' => $role,
                'expires_at' => now()->addDays(7),
                'invited_by' => $inviter->id,
                'decline_reason' => null,
            ]);

            Mail::to($email)->queue(new InviteStaffMail($email, $existing->token));

            return $existing->fresh();
        }

        $invite = Invite::create([
            'email' => $email,
            'token' => Str::random(64),
            'status' => InviteStatus::PENDING,
            'role' => $role,
            'expires_at' => now()->addDays(7),
            'invited_by' => $inviter->id,
        ]);

        Mail::to($email)->queue(new InviteStaffMail($email, $invite->token));

        return $invite;
    }
}
