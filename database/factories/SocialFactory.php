<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Social\SocialPlatform;
use App\Enums\Social\SocialStatus;
use App\Enums\Social\SocialType;
use App\Models\Social;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Social>
 */
class SocialFactory extends Factory
{
    protected $model = Social::class;

    public function definition(): array
    {
        return [
            'connected_by' => User::factory(),
            'business_id' => null,
            'parent_id' => null,
            'platform' => $this->faker->randomElement(SocialPlatform::values()),
            'type' => SocialType::Account->value,
            'platform_id' => (string) $this->faker->randomNumber(8, true),
            'foreign_platform_id' => null,
            'name' => $this->faker->name(),
            'username' => $this->faker->userName(),
            'profile_picture' => $this->faker->imageUrl(),
            'category' => $this->faker->optional()->word(),
            'access_token' => $this->faker->sha256(),
            'refresh_token' => $this->faker->optional()->sha256(),
            'oauth_token_secret' => $this->faker->optional()->sha256(),
            'token_expires_at' => now()->addDays(30),
            'refresh_token_expires_at' => now()->addDays(60),
            'token_valid' => true,
            'selected' => false,
            'metadata' => ['source' => 'factory'],
            'status' => SocialStatus::Active->value,
        ];
    }

    public function page(): static
    {
        return $this->state(fn () => [
            'type' => SocialType::Page->value,
            'selected' => true,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'token_expires_at' => now()->subDay(),
            'token_valid' => false,
        ]);
    }

    public function locked(): static
    {
        return $this->state(fn () => [
            'status' => SocialStatus::Locked->value,
        ]);
    }

    public function facebook(): static
    {
        return $this->state(fn () => ['platform' => SocialPlatform::Facebook->value]);
    }

    public function instagram(): static
    {
        return $this->state(fn () => ['platform' => SocialPlatform::Instagram->value]);
    }

    public function tiktok(): static
    {
        return $this->state(fn () => ['platform' => SocialPlatform::TikTok->value]);
    }

    public function whatsapp(): static
    {
        return $this->state(fn () => ['platform' => SocialPlatform::WhatsApp->value]);
    }
}
