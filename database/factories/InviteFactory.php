<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Invite\InviteStatus;
use App\Enums\User\UserRole;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invite>
 */
class InviteFactory extends Factory
{
    protected $model = Invite::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => null,
            'email' => fake()->unique()->safeEmail(),
            'token' => Str::random(64),
            'status' => InviteStatus::PENDING->value,
            'role' => UserRole::STAFF->value,
            'expires_at' => now()->addDays(7),
            'invited_by' => User::factory(),
            'decline_reason' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'expires_at' => now()->subMinute(),
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn () => [
            'status' => InviteStatus::ACCEPTED->value,
        ]);
    }

    public function declined(?string $reason = null): static
    {
        return $this->state(fn () => [
            'status' => InviteStatus::DECLINED->value,
            'decline_reason' => $reason ?? fake()->sentence(),
        ]);
    }
}
