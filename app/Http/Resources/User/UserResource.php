<?php

declare(strict_types=1);

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Override;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->whenHas('id'),
            'current_business_id' => $this->whenHas('current_business_id'),
            'name' => $this->whenHas('name'),
            'email' => $this->whenHas('email'),
            'email_verified_at' => $this->whenHas('email_verified_at', fn () => $this->email_verified_at?->toISOString()),
            'gender' => $this->whenHas('gender'),
            'phone' => $this->whenHas('phone'),
            'address' => $this->whenHas('address'),
            'dob' => $this->whenHas('dob', fn () => $this->dob?->toDateString()),
            'last_active_at' => $this->whenHas('last_active_at', fn () => $this->last_active_at?->toISOString()),
            'profile_picture_url' => $this->whenAppended('profile_picture_url'),
            'profile_picture' => $this->whenAppended('profile_picture'),
            'status' => $this->whenHas('status', fn () => $this->status?->value),
            'created_at' => $this->whenHas('created_at', fn () => $this->created_at?->toISOString()),
            'updated_at' => $this->whenHas('updated_at', fn () => $this->updated_at?->toISOString()),

            'pivot' => $this->whenPivotLoaded('business_user', fn () => [
                'role' => $this->pivot->role,
                'status' => $this->pivot->status,
                'created_at' => $this->pivot->created_at?->toISOString(),
            ]),

            'token' => $this->whenHas('token'),
        ];
    }
}
