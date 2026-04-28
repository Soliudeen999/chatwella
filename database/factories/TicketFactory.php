<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Ticket\TicketStatus;
use App\Models\Social;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'business_id' => null,
            'social_id' => Social::factory(),
            'platform' => fake()->randomElement(['facebook', 'instagram', 'whatsapp', 'tiktok']),
            'page_id' => fake()->uuid(),
            'sender_social_id' => (string) fake()->randomNumber(8, true),
            'sender_name' => fake()->name(),
            'sender_profile_photo' => fake()->imageUrl(),
            'status' => TicketStatus::New->value,
        ];
    }

    public function assigned(?User $assignee = null): static
    {
        return $this->state(fn () => [
            'user_id' => $assignee?->id ?? User::factory(),
            'status' => TicketStatus::Assigned->value,
        ]);
    }

    public function resolved(): static
    {
        return $this->state(fn () => [
            'status' => TicketStatus::Resolved->value,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn () => [
            'status' => TicketStatus::Archived->value,
        ]);
    }
}
