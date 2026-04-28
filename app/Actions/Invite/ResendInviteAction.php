<?php

declare(strict_types=1);

namespace App\Actions\Invite;

use App\Enums\Invite\InviteStatus;
use App\Exceptions\DisplayableException;
use App\Mail\InviteStaffMail;
use App\Models\Invite;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ResendInviteAction
{
    public function execute(Invite $invite): Invite
    {
        if ($invite->status === InviteStatus::ACCEPTED) {
            throw new DisplayableException('Cannot resend an already accepted invitation.');
        }

        $invite->update([
            'token' => Str::random(64),
            'status' => InviteStatus::PENDING,
            'expires_at' => now()->addDays(7),
            'decline_reason' => null,
        ]);

        Mail::to($invite->email)->queue(new InviteStaffMail($invite->email, $invite->token));

        return $invite->fresh();
    }
}
