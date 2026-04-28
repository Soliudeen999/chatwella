<?php

declare(strict_types=1);

namespace App\Events\Social;

use App\Models\Social;
use Illuminate\Broadcasting\InteractsWithBroadcasting;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SocialCreated
{
    use Dispatchable, InteractsWithBroadcasting, SerializesModels;

    public function __construct(
        public Social $social,
    ) {}
}
