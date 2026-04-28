<?php

declare(strict_types=1);

namespace App\Http\Resources\Ticket;

use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Override;

/**
 * @mixin Message
 */
class MessageResource extends JsonResource
{
    /** @return array<string, mixed> */
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'business_id' => $this->business_id,
            'ticket_id' => $this->ticket_id,
            'platform_mid' => $this->platform_mid,
            'parent_id' => $this->parent_id,
            'message' => $this->message,
            'sender_id' => $this->sender_id,
            'starred' => $this->starred,
            'attachments' => $this->attachments,
            'is_read' => $this->is_read,
            'is_unsupported' => $this->is_unsupported,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
