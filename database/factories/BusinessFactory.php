<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'special_id' => (string) Str::ulid(),
            'owner_id' => User::factory(),
            'email' => fake()->optional()->companyEmail(),
            'phone' => fake()->optional()->numerify('##########'),
            'address' => fake()->optional()->streetAddress(),
            'status' => 'active',
        ];
    }
}
