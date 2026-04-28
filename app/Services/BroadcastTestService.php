<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\PrivateTestEvent;
use App\Events\PublicTestEvent;
use App\Models\User;

class BroadcastTestService
{
    /**
     * @param array<string, mixed> $data
     */
    public function dispatchPublicEvent(array $data): void
    {
        event(new PublicTestEvent($data));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function dispatchPrivateEvent(User $user, array $data): void
    {
        event(new PrivateTestEvent($user->id, $data));
    }
}
