<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Message;

class MessageObserver
{
    public function created(Message $message): void {}

    public function updated(Message $message): void {}

    public function deleted(Message $message): void {}

    public function restored(Message $message): void {}

    public function forceDeleted(Message $message): void {}
}
