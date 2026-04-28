<?php

declare(strict_types=1);

namespace App\Http\Resources\Invite;

use App\Http\Resources\User\UserResource;
use App\Models\Invite;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Override;

/**
 * @mixin Invite
 */
class InviteResource extends JsonResource
{
    /** @return array<string, mixed> */
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->whenHas('id'),
            'business_id' => $this->whenHas('business_id'),
            'email' => $this->whenHas('email'),
            'token' => $this->whenHas('token'),
            'status' => $this->whenHas('status', fn () => $this->status?->value),
            'role' => $this->whenHas('role', fn () => $this->role?->value),
            'expires_at' => $this->whenHas('expires_at', fn () => $this->expires_at?->toISOString()),
            'decline_reason' => $this->whenHas('decline_reason'),
            'invited_by' => $this->whenHas('invited_by'),
            'invited_by_user' => UserResource::make($this->whenLoaded('invitedByUser')),
            'created_at' => $this->whenHas('created_at', fn () => $this->created_at?->toISOString()),
        ];
    }
}
