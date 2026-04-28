<?php

declare(strict_types=1);

namespace App\Http\Resources\Ticket;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Override;

/**
 * @mixin Ticket
 */
class TicketResource extends JsonResource
{
    /** @return array<string, mixed> */
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'business_id' => $this->business_id,
            'social_id' => $this->social_id,
            'platform' => $this->platform,
            'page_id' => $this->page_id,
            'sender_social_id' => $this->sender_social_id,
            'sender_name' => $this->sender_name,
            'sender_profile_photo' => $this->sender_profile_photo,
            'status' => $this->status?->value,
            'assigned_to' => $this->user_id,
            'assignee' => $this->whenLoaded('assignee', fn () => [
                'id' => $this->assignee?->id,
                'name' => $this->assignee?->name,
                'email' => $this->assignee?->email,
            ]),
            'social' => $this->whenLoaded('social', fn () => [
                'id' => $this->social?->id,
                'platform' => $this->social?->platform?->value,
                'name' => $this->social?->name,
            ]),
            'last_message' => MessageResource::make($this->whenLoaded('latestMessage')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
