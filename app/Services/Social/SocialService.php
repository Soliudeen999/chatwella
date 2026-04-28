<?php

declare(strict_types=1);

namespace App\Services\Social;

use App\Contracts\SocialPlatformServiceInterface;
use App\Enums\Social\SocialPlatform;
use App\Services\Social\Platforms\FacebookPlatformService;
use App\Services\Social\Platforms\InstagramPlatformService;
use App\Services\Social\Platforms\TikTokPlatformService;
use App\Services\Social\Platforms\WhatsAppPlatformService;
use InvalidArgumentException;

/**
 * Builder-style resolver for platform-specific social services.
 *
 * Usage:
 *   $service = SocialService::resolve('facebook');
 *   $url     = $service->getConnectionUrl(['connected_by' => 1]);
 *
 *   $service = SocialService::resolve(SocialPlatform::TikTok);
 *   $service->refreshToken($social);
 */
class SocialService
{
    /** @var array<string, class-string<SocialPlatformServiceInterface>> */
    private static array $registry = [
        'facebook' => FacebookPlatformService::class,
        'instagram' => InstagramPlatformService::class,
        'tiktok' => TikTokPlatformService::class,
        'whatsapp' => WhatsAppPlatformService::class,
    ];

    /**
     * Resolve the platform service for the given platform name or enum.
     *
     * @param SocialPlatform|string $platform
     */
    public static function resolve(SocialPlatform|string $platform): SocialPlatformServiceInterface
    {
        $key = $platform instanceof SocialPlatform
            ? $platform->value
            : strtolower(trim($platform));

        if (! isset(self::$registry[$key])) {
            throw new InvalidArgumentException("Unsupported social platform: [{$key}]");
        }

        return app(self::$registry[$key]);
    }

    /**
     * Register a custom platform service (useful for testing or extending).
     *
     * @param class-string<SocialPlatformServiceInterface> $serviceClass
     */
    public static function extend(string $platform, string $serviceClass): void
    {
        self::$registry[strtolower($platform)] = $serviceClass;
    }

    /**
     * Return all registered platform keys.
     *
     * @return string[]
     */
    public static function platforms(): array
    {
        return array_keys(self::$registry);
    }
}
