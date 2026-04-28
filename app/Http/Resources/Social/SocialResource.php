<?php

declare(strict_types=1);

namespace App\Http\Resources\Social;

use App\Models\Social;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Override;

/**
 * @mixin Social
 */
class SocialResource extends JsonResource
{
    /** @return array<string, mixed> */
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->whenHas('id'),
            'business_id' => $this->whenHas('business_id'),
            'platform' => $this->whenHas('platform', fn () => $this->platform->value),
            'platform_label' => $this->whenHas('platform', fn () => $this->platform->label()),
            'type' => $this->whenHas('type', fn () => $this->type->value),
            'name' => $this->whenHas('name'),
            'username' => $this->whenHas('username'),
            'profile_picture' => $this->whenHas('profile_picture'),
            'category' => $this->whenHas('category'),
            'platform_id' => $this->whenHas('platform_id'),
            'token_valid' => $this->whenHas('token_valid'),
            'token_expires_at' => $this->whenHas('token_expires_at', fn () => $this->token_expires_at?->toISOString()),
            'selected' => $this->whenHas('selected'),
            'status' => $this->whenHas('status', fn () => $this->status->value),
            'supports_messaging' => $this->whenHas('platform', fn () => $this->platform->supportsMessaging()),
            'has_pages' => $this->whenHas('platform', fn () => $this->platform->hasPages()),
            'pages' => SocialResource::collection($this->whenLoaded('pages')),
            'created_at' => $this->whenHas('created_at', fn () => $this->created_at?->toISOString()),
        ];
    }
}
