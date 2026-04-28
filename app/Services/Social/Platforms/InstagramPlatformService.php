<?php

declare(strict_types=1);

namespace App\Services\Social\Platforms;

use App\Contracts\SocialPlatformServiceInterface;
use App\Enums\Social\SocialPlatform;
use App\Enums\Social\SocialType;
use App\Exceptions\DisplayableException;
use App\Models\Social;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Override;

use function Sentry\logger;

class InstagramPlatformService implements SocialPlatformServiceInterface
{
    private const string API_BASE = 'https://api.instagram.com';

    private const string GRAPH_BASE = 'https://graph.instagram.com';

    private const string GRAPH_VERSION = 'v25.0';

    /** @param array<string, mixed> $params */
    #[Override]
    public function getConnectionUrl(array $params = []): string
    {
        $callbackUrl = self::callbackUrl();

        $state = [
            'user' => $params['connected_by'] ?? Auth::id(),
            'hash' => Hash::make((string) ($params['connected_by'] ?? Auth::id())),
            'mobile' => $params['mobile'] ?? false,
            'redirect_uri' => $params['redirect_uri'] ?? null,
        ];

        $permissions = [
            'instagram_business_basic',
            'instagram_business_content_publish',
            'instagram_business_manage_messages',
            'instagram_manage_messages',
            'instagram_business_manage_comments',
            // 'instagram_content_publish',
            // 'pages_read_engagement',
            // 'pages_read_user_content',
            // 'pages_messaging',
            // 'pages_manage_metadata',
        ];

        return self::API_BASE.'/oauth/authorize?'.http_build_query([
            'client_id' => self::appId(),
            'redirect_uri' => $callbackUrl,
            'scope' => implode(',', $permissions),
            'response_type' => 'code',
            'state' => json_encode($state),
        ]);
    }

    /** @param array<string, mixed> $payload */
    #[Override]
    public function handleCallback(array $payload): array
    {
        $state = json_decode($payload['state'] ?? '{}');

        $data = [
            'status' => false,
            'message' => 'Connection failed. Please try again.',
            'web_url' => $state->redirect_uri ?? config('app.frontend_url'),
            'mobile' => $state->mobile ?? false,
        ];
        logger()->info('Handling Instagram callback', ['state' => $state, 'payload' => $payload]);

        if (! isset($state->user) || ! Hash::check((string) $state->user, $state->hash)) {
            $data['message'] = 'Invalid OAuth state';

            return $data;
        }

        $callbackUrl = self::callbackUrl();
        $code = $payload['code'] ?? throw new Exception('No code in Instagram callback', 400);

        // Step 1: exchange code for short-lived token
        $shortTokenResponse = Http::asForm()->post(self::API_BASE.'/oauth/access_token', [
            'client_id' => self::appId(),
            'client_secret' => self::appSecret(),
            'grant_type' => 'authorization_code',
            'redirect_uri' => $callbackUrl,
            'code' => $code,
        ]);

        if ($shortTokenResponse->failed()) {
            $data['message'] = 'Instagram short-lived token exchange failed';

            return $data;
        }
        logger()->info('Instagram short-lived token response', ['response' => $data]);
        $shortToken = $shortTokenResponse->json('access_token');
        $igUserId = $shortTokenResponse->json('user_id');

        // Step 2: exchange for long-lived token (~60 days)
        $longTokenResponse = Http::get(self::GRAPH_BASE.'/access_token', [
            'client_secret' => self::appSecret(),
            'grant_type' => 'ig_exchange_token',
            'access_token' => $shortToken,
        ]);

        $longToken = $longTokenResponse->successful()
            ? $longTokenResponse->json('access_token')
            : $shortToken;
        $expiresIn = $longTokenResponse->json('expires_in', 5184000); // default 60 days

        // Step 3: fetch profile info
        $me = Http::get(self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/me', [
            'fields' => 'id,user_id,username,name,profile_picture_url,account_type',
            'access_token' => $longToken,
        ])->json();

        $user = User::find($state->user);

        $social = Social::updateOrCreate(
            [
                'connected_by' => $state->user,
                'platform' => SocialPlatform::Instagram->value,
                'platform_id' => $me['user_id'] ?? $igUserId,
                'type' => SocialType::Account->value,
            ],
            [
                'access_token' => $longToken,
                'name' => $me['name'] ?? $me['username'] ?? null,
                'username' => $me['username'] ?? null,
                'profile_picture' => $me['profile_picture_url'] ?? null,
                'token_valid' => true,
                'token_expires_at' => now()->addSeconds((int) $expiresIn),
                'status' => 'active',
                'parent_id' => null,
                'metadata' => ['account_type' => $me['account_type'] ?? null],
                'business_id' => $user->current_business_id,
            ]
        );
        logger()->info('Instagram account connected', ['social_id' => $social->id, 'biz_id' => $social->business_id, 'user_biz' => $user->current_business_id]);
        $data['status'] = true;
        $data['message'] = 'Connection successful';
        $data['social_id'] = $social->id;

        return $data;
    }

    /**
     * Instagram has no selectable sub-pages — return empty.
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
        // Instagram long-lived tokens can be refreshed while still valid
        $response = Http::get(self::GRAPH_BASE.'/refresh_access_token', [
            'grant_type' => 'ig_refresh_token',
            'access_token' => $social->access_token,
        ]);

        if ($response->failed()) {
            $social->update(['token_valid' => false]);

            return false;
        }

        $expiresIn = $response->json('expires_in', 5184000);

        $social->update([
            'access_token' => $response->json('access_token'),
            'token_expires_at' => now()->addSeconds((int) $expiresIn),
            'token_valid' => true,
        ]);

        return true;
    }

    /** @param array<string, mixed> $options */
    #[Override]
    public function sendMessage(Social $social, string $recipientId, string $message, array $options = []): array
    {
        $igUserId = $social->platform_id;

        $payload = [
            'recipient' => ['id' => $recipientId],
            'message' => ['text' => $message],
        ];

        $response = Http::withToken($social->access_token)
            // ->post(self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/me/messages', $payload);
            ->post('https://graph.instagram.com/v25.0/me/messages', $payload);
            // ->post(self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/me/messages', $payload);

        if ($response->failed()) {
            throw new Exception('Instagram sendMessage failed: '.$response->body(), 400);
        }

        return $response->json();
    }

    #[Override]
    public function disconnect(Social $social): void
    {
        // Revoke token from Instagram
        Http::delete(self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/me/permissions', [
            'access_token' => $social->access_token,
        ]);

        $social->forceDelete();
    }

    /**
     * Instagram subscribed_apps endpoint is managed via Facebook Graph API for IG-connected-via-FB accounts.
     * For direct IG OAuth accounts this is not applicable — return empty.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function getSubscribedEvents(Social $social): array
    {
        $response = Http::get(
            self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/'.$social->platform_id.'/subscribed_apps',
            ['access_token' => $social->access_token]
        );

        if ($response->failed()) {
            throw new DisplayableException('Failed to fetch subscribed events: '.$response->body(), 400);
        }

        return $response->json('data', []);
    }

    private static function appId(): string
    {
        return config('services.instagram.app_id');
    }

    private static function appSecret(): string
    {
        return config('services.instagram.app_secret');
    }

    private static function callbackUrl(): string
    {
        return config('services.instagram.redirect');
    }
}
