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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Override;

class FacebookPlatformService implements SocialPlatformServiceInterface
{
    private const string GRAPH_VERSION = 'v25.0';

    private const string GRAPH_BASE = 'https://graph.facebook.com';

    private const string OAUTH_BASE = 'https://www.facebook.com/dialog/oauth';

    private const string TOKEN_URL = 'https://graph.facebook.com/oauth/access_token';

    private const string LONG_LIVED_TOKEN_URL = 'https://graph.facebook.com/oauth/access_token';

    /** @param array<string, mixed> $params */
    #[Override]
    public function getConnectionUrl(array $params = []): string
    {
        $state = [
            'user' => $params['connected_by'] ?? Auth::id(),
            'hash' => Hash::make((string) ($params['connected_by'] ?? Auth::id())),
            'redirect_uri' => $params['redirect_uri'] ?? null,
            'mobile' => $params['mobile'] ?? false,
        ];

        $permissions = [
            'public_profile',
            'email',
            'pages_show_list',
            'pages_read_engagement',
            // 'pages_read_user_content',
            'pages_messaging',
            'pages_manage_metadata',
            'pages_utility_messaging',
            'business_management',
        ];

        return self::OAUTH_BASE.'?'.http_build_query([
            'client_id' => self::appId(),
            'redirect_uri' => self::callbackUrl(),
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

        $callbackUrl = self::callbackUrl();
        $code = $payload['code'] ?? throw new Exception('No code in Facebook callback', 400);

        // Exchange code for short-lived token
        $tokenResponse = Http::get(self::TOKEN_URL, [
            'client_id' => self::appId(),
            'redirect_uri' => self::callbackUrl(),
            'client_secret' => self::appSecret(),
            'code' => $code,
        ]);

        if ($tokenResponse->failed()) {
            $data['message'] = 'Facebook token exchange failed';

            return $data;
        }

        $shortToken = $tokenResponse->json('access_token');

        // Upgrade to long-lived token
        $longTokenResponse = Http::get(self::LONG_LIVED_TOKEN_URL, [
            'grant_type' => 'fb_exchange_token',
            'client_id' => self::appId(),
            'client_secret' => self::appSecret(),
            'fb_exchange_token' => $shortToken,
        ]);

        $accessToken = $longTokenResponse->successful()
            ? $longTokenResponse->json('access_token')
            : $shortToken;

        // Fetch FB user info
        $me = Http::get(self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/me', [
            'fields' => 'id,name,picture',
            'access_token' => $accessToken,
        ])->json();

        /** @var User $user */
        $user = User::findOrFail($state->user);

        $social = Social::updateOrCreate(
            [
                'connected_by' => $user->id,
                'platform' => SocialPlatform::Facebook->value,
                'platform_id' => $me['id'],
                'type' => SocialType::Account->value,
            ],
            [
                'access_token' => $accessToken,
                'name' => $me['name'] ?? null,
                'profile_picture' => $me['picture']['data']['url'] ?? null,
                'token_valid' => true,
                'status' => 'active',
                'parent_id' => null,
                'business_id' => $user->current_business_id,
            ]
        );
        logger()->info('Facebook connection successful', ['social_id' => $social->id, 'user_id' => $user->id]);
        $data['status'] = true;
        $data['message'] = 'Connection successful';
        $data['social_id'] = $social->id;

        return $data;
    }

    /**
     * Fetch Facebook pages connected to this account social.
     *
     * @return array<int, array<string, mixed>>
     */
    #[Override]
    public function getPages(Social $social): array
    {
        $response = Http::get(
            self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/me/accounts',
            ['access_token' => $social->access_token, 'fields' => 'id,name,access_token,picture,category,category_list,tasks']
        );

        if ($response->failed()) {
            throw new DisplayableException('Unable to fetch Facebook pages: '.$response->body(), 400);
        }

        return $response->json('data', []);
    }

    /**
     * Store a selected Facebook page as a child Social record.
     *
     * @param array<string, mixed> $pageData Single element from getPages()
     */
    public function storePage(Social $parentSocial, array $pageData): Social
    {
        return Social::updateOrCreate(
            [
                'connected_by' => $parentSocial->connected_by,
                'parent_id' => $parentSocial->id,
                'platform' => SocialPlatform::Facebook->value,
                'platform_id' => $pageData['id'],
                'type' => SocialType::Page->value,
            ],
            [
                'access_token' => $pageData['access_token'],
                'name' => $pageData['name'] ?? null,
                'category' => $pageData['category'] ?? null,
                'token_valid' => true,
                'status' => 'active',
                'selected' => false,
            ]
        );
    }

    #[Override]
    public function refreshToken(Social $social): bool
    {
        // Facebook long-lived tokens last ~60 days. Refreshed by issuing a new long-lived token.
        $tokenToRefresh = $social->access_token;

        $response = Http::get(self::LONG_LIVED_TOKEN_URL, [
            'grant_type' => 'fb_exchange_token',
            'client_id' => self::appId(),
            'client_secret' => self::appSecret(),
            'fb_exchange_token' => $tokenToRefresh,
        ]);

        if ($response->failed()) {
            $social->update(['token_valid' => false]);

            return false;
        }

        $expiresIn = $response->json('expires_in');

        $social->update([
            'access_token' => $response->json('access_token'),
            'token_expires_at' => $expiresIn ? now()->addSeconds($expiresIn) : now()->addDays(60),
            'token_valid' => true,
        ]);

        // Also refresh every child page token (page tokens do not expire separately but keep them fresh)
        $social->pages()->each(function (Social $page) use ($social): void {
            $page->update([
                'access_token' => $social->access_token,
                'token_valid' => true,
            ]);
        });

        return true;
    }

    /** @param array<string, mixed> $options */
    #[Override]
    public function sendMessage(Social $social, string $recipientId, string $message, array $options = []): array
    {
        $page = $social->type === SocialType::Page
            ? $social
            : $social->pages()->where('selected', true)->first();

        if (! $page instanceof Social) {
            throw new DisplayableException('No Facebook page is selected for outbound messaging.', 422);
        }

        $attachments = $this->normalizeAttachments($options);

        if ($message === '' && $attachments === []) {
            throw new DisplayableException('A Facebook message requires text or at least one attachment.', 422);
        }

        $replyToMid = Arr::get($options, 'reply_to.mid') ?? Arr::get($options, 'parent_id');

        if ($this->shouldUploadAndSendInSingleRequest($attachments)) {
            return $this->sendMultipartAttachmentMessage($page, $recipientId, $attachments[0], $replyToMid);
        }

        $attachments = $this->prepareAttachmentsForMessage($page, $attachments);

        $payload = [
            'recipient' => ['id' => $recipientId],
            'messaging_type' => 'RESPONSE',
            'message' => [],
        ];

        if ($attachments !== []) {
            if (count($attachments) === 1) {
                $payload['message']['attachment'] = $attachments[0];
            } else {
                $payload['message']['attachments'] = $attachments;
            }
        } else {
            $payload['message']['text'] = $message;
        }

        if (is_string($replyToMid) && $replyToMid !== '') {
            $payload['reply_to'] = ['mid' => $replyToMid];
        }

        $response = Http::withToken($page->access_token)
            ->post(self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/'.$page->platform_id.'/messages', $payload);

        if ($response->failed()) {
            throw new Exception('Facebook sendMessage failed: '.$response->body(), 400);
        }

        return $response->json();
    }

    /**
     * Fetch all Instagram Business accounts linked to Facebook pages under this account social.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getInstagramBusinessAccounts(Social $facebookSocial): array
    {
        $pages = $this->getPages($facebookSocial);
        $results = [];

        foreach ($pages as $page) {
            // Step 1: Fetch the IG business account reference ID
            $pageResponse = Http::get(self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/'.$page['id'], [
                'fields' => 'instagram_business_account',
                'access_token' => $page['access_token'],
            ]);

            if (! $pageResponse->successful()) {
                continue;
            }

            $igAccountRef = $pageResponse->json('instagram_business_account');

            if (empty($igAccountRef['id'])) {
                continue;
            }

            // Step 2: Fetch full IG profile details using the account ID
            $igProfileResponse = Http::get(self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/'.$igAccountRef['id'], [
                'fields' => 'id,name,username,profile_picture_url',
                'access_token' => $page['access_token'],
            ]);

            if ($igProfileResponse->successful()) {
                $igProfile = $igProfileResponse->json();
                $results[] = array_merge($igProfile, [
                    'facebook_page_id' => $page['id'],
                    'facebook_page_name' => $page['name'],
                    'page_access_token' => $page['access_token'],
                ]);
            }
        }

        return $results;
    }

    /**
     * Fetch the Instagram Business account linked to a single Facebook page Social record.
     *
     * @return array<string, mixed>
     */
    public function getInstagramAccountForPage(Social $facebookPageSocial): array
    {
        // Step 1: Fetch the IG business account reference ID
        $pageResponse = Http::get(self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/'.$facebookPageSocial->platform_id, [
            'fields' => 'instagram_business_account',
            'access_token' => $facebookPageSocial->access_token,
        ]);

        if ($pageResponse->failed()) {
            throw new DisplayableException('Failed to fetch Instagram account reference from Facebook page: '.$pageResponse->body(), 400);
        }

        $igAccountRef = $pageResponse->json('instagram_business_account', []);

        if (empty($igAccountRef['id'])) {
            return [];
        }

        // Step 2: Fetch full IG profile details using the account ID
        $igProfileResponse = Http::get(self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/'.$igAccountRef['id'], [
            'fields' => 'id,name,username,profile_picture_url',
            'access_token' => $facebookPageSocial->access_token,
        ]);

        if ($igProfileResponse->failed()) {
            throw new DisplayableException('Failed to fetch Instagram profile details: '.$igProfileResponse->body(), 400);
        }

        return $igProfileResponse->json();
    }

    /**
     * Retrieve the webhook subscribed events for a Facebook page or account.
     *
     * @return array<string, mixed>
     */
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

    #[Override]
    public function disconnect(Social $social): void
    {
        // Revoke app permissions
        Http::delete(
            self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/me/permissions',
            ['access_token' => $social->access_token]
        );

        $social->pages()->forceDelete();
        $social->forceDelete();
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<int, array{type: string, payload: array<string, mixed>, file?: UploadedFile}>
     */
    private function normalizeAttachments(array $options): array
    {
        $rawAttachments = $options['attachments'] ?? $options;

        if (! is_array($rawAttachments) || Arr::isAssoc($rawAttachments)) {
            $rawAttachments = [$rawAttachments];
        }

        $attachments = [];

        foreach ($rawAttachments as $attachment) {
            if (! is_array($attachment)) {
                continue;
            }

            $type = $attachment['type'] ?? null;
            $payload = $attachment['payload'] ?? [];
            $file = $attachment['file'] ?? null;

            if (! is_string($type) || $type === '') {
                continue;
            }

            if (! is_array($payload)) {
                $payload = [];
            }

            if ($payload === [] && ! $file instanceof UploadedFile) {
                continue;
            }

            $normalizedAttachment = [
                'type' => $type,
                'payload' => $payload,
            ];

            if ($file instanceof UploadedFile) {
                $normalizedAttachment['file'] = $file;
            }

            $attachments[] = $normalizedAttachment;
        }

        return $attachments;
    }

    /**
     * @param array<int, array{type: string, payload: array<string, mixed>, file?: UploadedFile}> $attachments
     *
     * @return array<int, array{type: string, payload: array<string, mixed>}>
     */
    private function prepareAttachmentsForMessage(Social $page, array $attachments): array
    {
        if ($attachments === []) {
            return [];
        }

        if (count($attachments) > 30) {
            throw new DisplayableException('Facebook only allows up to 30 attachments in a single message.', 422);
        }

        if (count($attachments) > 1) {
            foreach ($attachments as $attachment) {
                if ($attachment['type'] !== 'image') {
                    throw new DisplayableException('Facebook only supports multiple image attachments in one message.', 422);
                }
            }
        }

        return array_map(
            fn (array $attachment): array => $this->resolveAttachmentForMessage($page, $attachment),
            $attachments,
        );
    }

    /**
     * @param array{type: string, payload: array<string, mixed>, file?: UploadedFile} $attachment
     *
     * @return array{type: string, payload: array<string, mixed>}
     */
    private function resolveAttachmentForMessage(Social $page, array $attachment): array
    {
        if (($attachment['file'] ?? null) instanceof UploadedFile) {
            return [
                'type' => $attachment['type'],
                'payload' => [
                    'attachment_id' => $this->uploadAttachment($page, $attachment),
                ],
            ];
        }

        return [
            'type' => $attachment['type'],
            'payload' => $attachment['payload'],
        ];
    }

    /**
     * @param array<int, array{type: string, payload: array<string, mixed>, file?: UploadedFile}> $attachments
     */
    private function shouldUploadAndSendInSingleRequest(array $attachments): bool
    {
        return count($attachments) === 1
            && ($attachments[0]['file'] ?? null) instanceof UploadedFile;
    }

    /**
     * @param array{type: string, payload: array<string, mixed>, file?: UploadedFile} $attachment
     *
     * @return array<string, mixed>
     */
    private function sendMultipartAttachmentMessage(Social $page, string $recipientId, array $attachment, mixed $replyToMid): array
    {
        $file = $attachment['file'] ?? null;

        if (! $file instanceof UploadedFile) {
            throw new DisplayableException('A Facebook upload requires a valid file attachment.', 422);
        }

        $messagePayload = [
            'attachment' => [
                'type' => $attachment['type'],
                'payload' => Arr::except($attachment['payload'], ['attachment_id', 'is_reusable', 'url']),
            ],
        ];

        if ($messagePayload['attachment']['payload'] === []) {
            unset($messagePayload['attachment']['payload']);
        }

        $request = Http::withToken($page->access_token)->attach(
            'filedata',
            file_get_contents($file->getRealPath()) ?: '',
            $file->getClientOriginalName(),
            ['Content-Type' => $file->getMimeType() ?: 'application/octet-stream'],
        );

        $form = [
            'recipient' => json_encode(['id' => $recipientId]),
            'messaging_type' => 'RESPONSE',
            'message' => json_encode($messagePayload),
        ];

        if (is_string($replyToMid) && $replyToMid !== '') {
            $form['reply_to'] = json_encode(['mid' => $replyToMid]);
        }

        $response = $request->post(self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/'.$page->platform_id.'/messages', $form);

        if ($response->failed()) {
            throw new Exception('Facebook sendMessage failed: '.$response->body(), 400);
        }

        return $response->json();
    }

    /**
     * @param array{type: string, payload: array<string, mixed>, file?: UploadedFile} $attachment
     */
    private function uploadAttachment(Social $page, array $attachment): string
    {
        $file = $attachment['file'] ?? null;

        if (! $file instanceof UploadedFile) {
            throw new DisplayableException('A Facebook upload requires a valid file attachment.', 422);
        }

        $uploadPayload = Arr::except($attachment['payload'], ['attachment_id', 'url']);
        $uploadPayload['is_reusable'] = true;

        $request = Http::withToken($page->access_token)->attach(
            'filedata',
            file_get_contents($file->getRealPath()) ?: '',
            $file->getClientOriginalName(),
            ['Content-Type' => $file->getMimeType() ?: 'application/octet-stream'],
        );

        $response = $request->post(self::GRAPH_BASE.'/'.self::GRAPH_VERSION.'/'.$page->platform_id.'/message_attachments', [
            'message' => json_encode([
                'attachment' => [
                    'type' => $attachment['type'],
                    'payload' => $uploadPayload,
                ],
            ]),
        ]);

        if ($response->failed()) {
            throw new Exception('Facebook attachment upload failed: '.$response->body(), 400);
        }

        $attachmentId = $response->json('attachment_id');

        if (! is_string($attachmentId) || $attachmentId === '') {
            throw new Exception('Facebook attachment upload did not return an attachment ID.', 400);
        }

        return $attachmentId;
    }

    private static function appId(): string
    {
        return config('services.facebook.app_id');
    }

    private static function appSecret(): string
    {
        return config('services.facebook.app_secret');
    }

    private static function callbackUrl(): string
    {
        return config('services.facebook.redirect');
    }
}
