<?php

declare(strict_types=1);

namespace App\Actions\Invite;

use App\Enums\Invite\InviteStatus;
use App\Exceptions\DisplayableException;
use App\Models\Invite;

class DeclineInviteAction
{
    public function execute(Invite $invite, ?string $reason = null): Invite
    {
        if (! $invite->isValid()) {
            throw new DisplayableException('This invitation is no longer valid or has already been actioned.');
        }

        $invite->update([
            'status' => InviteStatus::DECLINED,
            'decline_reason' => $reason,
        ]);

        return $invite->fresh();
    }
}
