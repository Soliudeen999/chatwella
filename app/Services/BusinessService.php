<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Business;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessService
{
    public function listForUser(User $user): LengthAwarePaginator
    {
        return $user->businesses()
            ->when($user->isSuperAdmin())
            ->with('owner:id,name,email')
            ->latest('businesses.id')
            ->paginate();
    }

    /** @param array<string, mixed> $data */
    public function createForUser(array $data, User $user): Business
    {
        return DB::transaction(function () use ($data, $user): Business {
            $business = Business::query()->create([
                'name' => $data['name'],
                'special_id' => (string) Str::ulid(),
                'owner_id' => $user->id,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
            ]);

            $business->users()->syncWithoutDetaching([
                $user->id => [
                    'is_owner' => true,
                    'role' => 'owner',
                    'status' => 'active',
                ],
            ]);

            $user->forceFill([
                'current_business_id' => $business->id,
            ])->saveQuietly();

            set_current_business_id($business->id);

            return $business->fresh('owner:id,name,email');
        });
    }

    public function setCurrentForUser(Business $business, User $user): Business
    {
        $user->forceFill([
            'current_business_id' => $business->id,
        ])->saveQuietly();

        set_current_business_id($business->id);

        return $business->fresh('owner:id,name,email');
    }
}
