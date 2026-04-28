<?php

declare(strict_types=1);

namespace App\Services\Social\Platforms;

use App\Contracts\SocialPlatformServiceInterface;
use App\Enums\Social\SocialPlatform;
use App\Enums\Social\SocialType;
use App\Models\Social;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Override;

class TikTokPlatformService implements SocialPlatformServiceInterface
{
    private const string AUTH_BASE = 'https://www.tiktok.com/v2/auth/authorize/';

    private const string TOKEN_URL = 'https://open.tiktokapis.com/v2/oauth/token/';

    private const string REFRESH_URL = 'https://open.tiktokapis.com/v2/oauth/token/';

    private const string API_BASE = 'https://open.tiktokapis.com/v2';

    /** @param array<string, mixed> $params */
    #[Override]
    public function getConnectionUrl(array $params = []): string
    {
        $callbackUrl = $params['redirect_uri'] ?? config('services.tiktok.redirect');

        $state = [
            'user' => $params['connected_by'] ?? Auth::id(),
            'hash' => Hash::make((string) ($params['connected_by'] ?? Auth::id())),
            'mobile' => $params['mobile'] ?? false,
        ];

        $scope = implode(',', [
            'user.info.basic',
            'user.info.stats',
            'video.list',
            'video.publish',
            'video.upload',
        ]);

        return self::AUTH_BASE.'?'.http_build_query([
            'client_key' => self::clientKey(),
            'redirect_uri' => $callbackUrl,
            'response_type' => 'code',
            'scope' => $scope,
            'state' => json_encode($state),
        ]);
    }

    /** @param array<string, mixed> $payload */
    #[Override]
    public function handleCallback(array $payload): array
    {
        $state = json_decode($payload['state'] ?? '{}');

        if (! isset($state->user) || ! Hash::check((string) $state->user, $state->hash)) {
            throw new Exception('Invalid OAuth state', 400);
        }

        $callbackUrl = $payload['redirect_uri'] ?? config('services.tiktok.redirect');
        $code = $payload['code'] ?? throw new Exception('No code in TikTok callback', 400);

        $tokenResponse = Http::asForm()->post(self::TOKEN_URL, [
            'client_key' => self::clientKey(),
            'client_secret' => self::clientSecret(),
            'code' => urldecode((string) $code),
            'grant_type' => 'authorization_code',
            'redirect_uri' => $callbackUrl,
        ]);

        if ($tokenResponse->failed()) {
            throw new Exception('TikTok token exchange failed: '.$tokenResponse->body(), 400);
        }

        $auth = $tokenResponse->object();

        // Fetch user profile
        $userResponse = Http::withToken($auth->access_token)
            ->get(self::API_BASE.'/user/info/?fields=open_id,display_name,avatar_url');

        $userData = $userResponse->object();

        $social = Social::updateOrCreate(
            [
                'connected_by' => $state->user,
                'platform' => SocialPlatform::TikTok->value,
                'platform_id' => $auth->open_id,
                'type' => SocialType::Account->value,
            ],
            [
                'access_token' => $auth->access_token,
                'refresh_token' => $auth->refresh_token,
                'name' => $userData->data->user->display_name ?? null,
                'username' => $userData->data->user->display_name ?? null,
                'profile_picture' => $userData->data->user->avatar_url ?? null,
                'token_expires_at' => now()->addSeconds((int) $auth->expires_in),
                'refresh_token_expires_at' => now()->addSeconds((int) $auth->refresh_expires_in),
                'token_valid' => true,
                'status' => 'active',
                'parent_id' => null,
            ]
        );

        return (array) $social;
    }

    /**
     * TikTok has no sub-pages — return empty.
     *
     * @return array<int, array<string, mixed>>
     */
    #[Override]
    public function getPages(Social $social): array
    {
        return [];
    }

    #[Override]
    public function refreshToken(Social $social): bool
    {
        if ($social->isRefreshTokenExpired()) {
            $social->update(['token_valid' => false]);

            return false;
        }

        $response = Http::asForm()->post(self::REFRESH_URL, [
            'client_key' => self::clientKey(),
            'client_secret' => self::clientSecret(),
            'grant_type' => 'refresh_token',
            'refresh_token' => $social->refresh_token,
        ]);

        if ($response->failed()) {
            $social->update(['token_valid' => false]);

            return false;
        }

        $auth = $response->object();

        $social->update([
            'access_token' => $auth->access_token,
            'refresh_token' => $auth->refresh_token,
            'token_expires_at' => now()->addSeconds((int) $auth->expires_in),
            'refresh_token_expires_at' => now()->addSeconds((int) $auth->refresh_expires_in),
            'token_valid' => true,
        ]);

        return true;
    }

    /**
     * TikTok does not expose a DM API — not supported.
     *
     * @param array<string, mixed> $options
     */
    #[Override]
    public function sendMessage(Social $social, string $recipientId, string $message, array $options = []): array
    {
        throw new Exception('TikTok does not support direct messages via API.', 422);
    }

    #[Override]
    public function disconnect(Social $social): void
    {
        // TikTok token revocation endpoint
        Http::asForm()->post('https://open.tiktokapis.com/v2/oauth/revoke/', [
            'client_key' => self::clientKey(),
            'client_secret' => self::clientSecret(),
            'token' => $social->access_token,
        ]);

        $social->forceDelete();
    }

    /**
     * TikTok does not expose a subscribed_apps endpoint — return empty.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function getSubscribedEvents(Social $social): array
    {
        return [];
    }

    private static function clientKey(): string
    {
        return config('services.tiktok.client_key');
    }

    private static function clientSecret(): string
    {
        return config('services.tiktok.client_secret');
    }
}
