<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Message;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => null,
            'ticket_id' => Ticket::factory(),
            'platform_mid' => fake()->uuid(),
            'parent_id' => null,
            'message' => fake()->sentence(),
            'sender_id' => (string) fake()->randomNumber(6, true),
            'starred' => false,
            'attachments' => null,
            'is_read' => false,
            'is_unsupported' => false,
        ];
    }

    public function unread(): static
    {
        return $this->state(fn () => ['is_read' => false]);
    }

    public function read(): static
    {
        return $this->state(fn () => ['is_read' => true]);
    }
}
