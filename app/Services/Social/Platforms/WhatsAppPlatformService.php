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

class WhatsAppPlatformService implements SocialPlatformServiceInterface
{
    /**
     * WhatsApp uses the Meta Business OAuth flow (same as Facebook).
     * After OAuth, a permanent System User token or verified WABA token is stored.
     */
    private const string GRAPH_VERSION = 'v18.0';

    private const string GRAPH_BASE = 'https://graph.facebook.com';

    private const string OAUTH_BASE = 'https://www.facebook.com/dialog/oauth';

    private const string TOKEN_URL = 'https://graph.facebook.com/oauth/access_token';

    /** @param array<string, mixed> $params */
    #[Override]
    public function getConnectionUrl(array $params = []): string
    {
        $callbackUrl = $params['redirect_uri'] ?? config('services.whatsapp.redirect');

        $state = [
            'user' => $params['connected_by'] ?? Auth::id(),
            'hash' => Hash::make((string) ($params['connected_by'] ?? Auth::id())),
            'mobile' => $params['mobile'] ?? false,
        ];

        $permissions = [
            'whatsapp_business_management',
            'whatsapp_business_messaging',
        ];

        return self::OAUTH_BASE.'?'.http_build_query([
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

        if (! isset($state->user) || ! Hash::check((string) $state->user, $state->hash)) {
            $data['message'] = 'Invalid OAuth state';

            return $data;
        }

        $callbackUrl = $payload['redirect_uri'] ?? config('services.whatsapp.redirect');
        $code = $payload['code'] ?? throw new Exception('No code in WhatsApp callback', 400);

        $tokenResponse = Http::get(self::TOKEN_URL, [
            'client_id' => self::appId(),
            'redirect_uri' => $callbackUrl,
            'client_secret' => self::appSecret(),
            'code' => $code,
        ]);

        if ($tokenResponse->failed()) {
            $data['message'] = 'WhatsApp token exchange failed';

            return $data;
        }

        $accessToken = $tokenResponse->json('access_token');

        // Fetch linked WABA and phone number business info
        $wabaResponse = Http::withToken($accessToken)
            ->get(self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/me', [
                'fields' => 'id,name',
            ]);

        $me = $wabaResponse->json();

        /** @var User $user */
        $user = User::findOrFail($state->user);

        $social = Social::updateOrCreate(
            [
                'connected_by' => $user->id,
                'platform' => SocialPlatform::WhatsApp->value,
                'type' => SocialType::Account->value,
            ],
            [
                'access_token' => $accessToken,
                'platform_id' => $me['id'] ?? null,
                'name' => $me['name'] ?? null,
                'token_valid' => true,
                'status' => 'active',
                'parent_id' => null,
                'business_id' => $user->current_business_id,
            ]
        );

        $data['status'] = true;
        $data['message'] = 'Connection successful';
        $data['social_id'] = $social->id;

        return $data;
    }

    /**
     * WhatsApp Business accounts don't select sub-pages — return empty.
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
        // WhatsApp uses permanent system-user tokens — no standard refresh flow.
        // Token validity should be monitored via webhooks and re-auth prompts.
        return ! $social->isTokenExpired();
    }

    /** @param array<string, mixed> $options */
    #[Override]
    public function sendMessage(Social $social, string $recipientId, string $message, array $options = []): array
    {
        $phoneNumberId = $social->platform_id
            ?? $social->metadata['phone_number_id']
            ?? throw new Exception('WhatsApp phone number ID is not configured.', 422);

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $recipientId,
            'type' => 'text',
            'text' => ['body' => $message],
        ];

        // Support template messages
        if (! empty($options['template'])) {
            $payload['type'] = 'template';
            $payload['template'] = $options['template'];
            unset($payload['text']);
        }

        $response = Http::withToken($social->access_token)
            ->post(
                self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/'.$phoneNumberId.'/messages',
                $payload
            );

        if ($response->failed()) {
            throw new DisplayableException('WhatsApp sendMessage failed: '.$response->body(), 400);
        }

        return $response->json();
    }

    #[Override]
    public function disconnect(Social $social): void
    {
        $social->forceDelete();
    }

    /**
     * WhatsApp subscribed events are managed at the Meta app level — not per-account.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function getSubscribedEvents(Social $social): array
    {
        return [];
    }

    private static function appId(): string
    {
        return config('services.whatsapp.app_id', config('services.facebook.app_id'));
    }

    private static function appSecret(): string
    {
        return config('services.whatsapp.app_secret', config('services.facebook.app_secret'));
    }
}
