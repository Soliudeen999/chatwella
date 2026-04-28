<?php

declare(strict_types=1);

namespace App\Services;

use App\Actions\Invite\AcceptInviteAction;
use App\Actions\Invite\DeclineInviteAction;
use App\Actions\Invite\ResendInviteAction;
use App\Actions\Invite\SendInviteAction;
use App\Events\InviteAccepted;
use App\Events\InviteDeclined;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class InviteService
{
    public function __construct(
        protected SendInviteAction $sendInviteAction,
        protected AcceptInviteAction $acceptInviteAction,
        protected DeclineInviteAction $declineInviteAction,
        protected ResendInviteAction $resendInviteAction,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public function sendInvite(array $data, User $inviter): Invite
    {
        return $this->sendInviteAction->execute($data, $inviter);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function acceptInvite(Invite $invite, array $data): User
    {
        $user = $this->acceptInviteAction->execute($invite, $data);

        $inviteForEvent = $invite->fresh()->load('invitedBy:id,name,email');

        event(new InviteAccepted($inviteForEvent));

        return $user;
    }

    public function declineInvite(Invite $invite, ?string $reason = null): Invite
    {
        $declinedInvite = $this->declineInviteAction->execute($invite, $reason)->load('invitedBy:id,name,email');

        event(new InviteDeclined($declinedInvite));

        return $declinedInvite;
    }

    public function resendInvite(Invite $invite): Invite
    {
        return $this->resendInviteAction->execute($invite);
    }

    /** @return Collection<int, Invite> */
    public function listInvites(User $user): Collection
    {
        return Invite::query()
            ->with('invitedBy:id,name,email')
            ->latest()
            ->get();
    }
}
