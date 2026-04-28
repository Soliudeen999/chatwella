<?php

declare(strict_types=1);

namespace App\Http\Resources\Business;

use App\Http\Resources\User\UserResource;
use Dedoc\Scramble\Attributes\SchemaName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Override;

class BusinessResource extends JsonResource
{
    #[SchemaName('Business')]
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'business_id' => $this->special_id,
            'owner_id' => $this->owner_id,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'status' => $this->status?->value,
            'is_current' => $request->user()?->current_business_id === $this->id,
            'owner' => UserResource::make($this->whenLoaded('owner')),
            'pivot' => $this->whenPivotLoaded('business_user', function () {
                return [
                    'role' => $this->pivot->role,
                    'status' => $this->pivot->status,
                    'created_at' => $this->pivot->created_at?->toISOString(),
                ];
            }),
            'users' => UserResource::collection($this->whenLoaded('users')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
