<?php

declare(strict_types=1);

use App\Enums\Social\SocialPlatform;
use App\Enums\Social\SocialType;
use App\Jobs\Social\SubscribeSocialWebhooksJob;
use App\Models\Business;
use App\Models\Social;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('app.frontend_url', 'https://frontend.example');

    config()->set('services.facebook.app_id', 'fb-app-id');
    config()->set('services.facebook.app_secret', 'fb-app-secret');
    config()->set('services.facebook.redirect', 'https://backend.test/api/v1/socials/callback/facebook');

    config()->set('services.instagram.app_id', 'ig-app-id');
    config()->set('services.instagram.app_secret', 'ig-app-secret');
    config()->set('services.instagram.redirect', 'https://backend.test/api/v1/socials/callback/instagram');

    config()->set('services.whatsapp.app_id', 'wa-app-id');
    config()->set('services.whatsapp.app_secret', 'wa-app-secret');
    config()->set('services.whatsapp.redirect', 'https://backend.test/api/v1/socials/callback/whatsapp');

    $this->createUserWithBusinessContext = function (): User {
        $user = User::factory()->create();
        $business = Business::factory()->create(['owner_id' => $user->id]);

        $user->businesses()->attach($business->id, [
            'is_owner' => true,
            'role' => 'owner',
            'status' => 'active',
        ]);
        $user->forceFill(['current_business_id' => $business->id])->save();

        return $user;
    };

    Http::preventStrayRequests();
});

describe('facebook social flow', function (): void {
    it('returns a facebook oauth url', function (): void {
        $user = ($this->createUserWithBusinessContext)();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/socials/connect', [
            'platform' => SocialPlatform::Facebook->value,
            'redirect_uri' => 'https://frontend.example/social/callback',
            'mobile' => false,
        ])
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Connection URL generated')
            ->assertJson(
                fn ($json) => $json
                    ->where(
                        'data.url',
                        fn (string $url): bool => str_contains($url, 'https://www.facebook.com/dialog/oauth')
                        && str_contains($url, 'client_id=fb-app-id')
                        && str_contains($url, 'response_type=code')
                    )
                    ->etc()
            );
    });

    it('handles facebook callback and creates social connection', function (): void {
        $user = ($this->createUserWithBusinessContext)();
        Queue::fake();

        $state = [
            'user' => $user->id,
            'hash' => Hash::make((string) $user->id),
            'redirect_uri' => 'https://frontend.example/social/complete',
            'mobile' => false,
        ];

        Http::fake([
            'https://graph.facebook.com/oauth/access_token*' => Http::sequence()
                ->push([
                    'access_token' => 'fb-short-token',
                ])
                ->push([
                    'access_token' => 'fb-long-token',
                    'expires_in' => 5184000,
                ]),
            'https://graph.facebook.com/v25.0/me*' => Http::response([
                'id' => 'fb-user-111',
                'name' => 'Facebook Account',
                'picture' => [
                    'data' => ['url' => 'https://cdn.example/fb-user.jpg'],
                ],
            ]),
        ]);

        $response = $this->get('/api/v1/socials/callback/facebook?'.http_build_query([
            'code' => 'fb-oauth-code',
            'state' => json_encode($state),
        ]));

        $response->assertRedirectContains('https://frontend.example/social/complete');

        $social = Social::query()
            ->where('connected_by', $user->id)
            ->where('platform', SocialPlatform::Facebook->value)
            ->first();

        expect($social)->not->toBeNull();
        expect($social?->type)->toBe(SocialType::Account);
        expect($social?->platform_id)->toBe('fb-user-111');
        expect($social?->name)->toBe('Facebook Account');
        expect($social?->token_valid)->toBeTrue();

        Queue::assertPushed(SubscribeSocialWebhooksJob::class, function (SubscribeSocialWebhooksJob $job) use ($social): bool {
            return $social !== null && $job->socialId === $social->id;
        });
    });

    it('fetches pages and allows selecting a page for facebook', function (): void {
        $user = ($this->createUserWithBusinessContext)();
        $social = Social::factory()->facebook()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'type' => SocialType::Account->value,
            'access_token' => 'fb-parent-token',
        ]);

        $oldPage = Social::factory()->facebook()->page()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'parent_id' => $social->id,
            'selected' => true,
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://graph.facebook.com/v25.0/me/accounts*' => Http::response([
                'data' => [
                    [
                        'id' => 'fb-page-123',
                        'name' => 'Page One',
                        'category' => 'Business',
                        'access_token' => 'fb-page-token',
                    ],
                ],
            ]),
        ]);

        $this->getJson('/api/v1/socials/'.$social->id.'/pages')
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.pages.0.id', 'fb-page-123');

        $this->postJson('/api/v1/socials/'.$social->id.'/pages/select', [
            [
                'page_id' => 'fb-page-123',
                'access_token' => 'fb-page-token',
                'name' => 'Page One',
                'category' => 'Business',
            ],
        ])
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Page selected successfully')
            ->assertJsonPath('data.platform_id', 'fb-page-123')
            ->assertJsonPath('data.selected', true);

        expect($oldPage->fresh()->selected)->toBeFalse();
    });

    it('refreshes facebook token and sends message via selected page', function (): void {
        $user = ($this->createUserWithBusinessContext)();

        Http::fake([
            'https://graph.facebook.com/v25.0/*/subscribed_apps' => Http::response(['success' => true]),
        ]);

        $social = Social::factory()->facebook()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'type' => SocialType::Account->value,
            'access_token' => 'fb-parent-token',
            'token_valid' => true,
        ]);

        $page = Social::factory()->facebook()->page()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'parent_id' => $social->id,
            'platform_id' => 'fb-page-777',
            'access_token' => 'fb-page-token',
            'selected' => true,
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://graph.facebook.com/oauth/access_token*' => Http::response([
                'access_token' => 'fb-refreshed-token',
                'expires_in' => 5184000,
            ]),
            'https://graph.facebook.com/v25.0/fb-page-777/messages' => Http::response([
                'message_id' => 'mid.fb.123',
            ]),
        ]);

        $this->postJson('/api/v1/socials/'.$social->id.'/refresh')
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Token refreshed successfully');

        $this->postJson('/api/v1/socials/'.$social->id.'/send-message', [
            'recipient_id' => 'fb-recipient-1',
            'message' => 'Hello from Facebook',
        ])
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.message_id', 'mid.fb.123');

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://graph.facebook.com/v25.0/fb-page-777/messages'
                && $request->hasHeader('Authorization', 'Bearer fb-refreshed-token')
                && $request['recipient']['id'] === 'fb-recipient-1'
                && $request['messaging_type'] === 'RESPONSE'
                && $request['message']['text'] === 'Hello from Facebook';
        });

        expect($social->fresh()->token_valid)->toBeTrue();
        expect($page->fresh()->access_token)->toBe('fb-refreshed-token');
    });

    it('supports facebook media-only, multi-image, and reply payloads', function (): void {
        $user = ($this->createUserWithBusinessContext)();

        Http::fake([
            'https://graph.facebook.com/v25.0/*/subscribed_apps' => Http::response(['success' => true]),
        ]);

        $social = Social::factory()->facebook()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'type' => SocialType::Account->value,
            'access_token' => 'fb-parent-token',
        ]);

        Social::factory()->facebook()->page()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'parent_id' => $social->id,
            'platform_id' => 'fb-page-999',
            'access_token' => 'fb-page-token',
            'selected' => true,
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://graph.facebook.com/v25.0/fb-page-999/messages' => Http::sequence()
                ->push(['message_id' => 'mid.fb.media.1'])
                ->push(['message_id' => 'mid.fb.media.2'])
                ->push(['message_id' => 'mid.fb.reply.1']),
        ]);

        $this->postJson('/api/v1/socials/'.$social->id.'/send-message', [
            'recipient_id' => 'fb-recipient-2',
            'options' => [
                'attachments' => [[
                    'type' => 'image',
                    'payload' => [
                        'url' => 'https://cdn.example/image-1.jpg',
                        'is_reusable' => true,
                    ],
                ]],
            ],
        ])
            ->assertSuccessful()
            ->assertJsonPath('data.message_id', 'mid.fb.media.1');

        $this->postJson('/api/v1/socials/'.$social->id.'/send-message', [
            'recipient_id' => 'fb-recipient-2',
            'options' => [
                'attachments' => [
                    [
                        'type' => 'image',
                        'payload' => [
                            'url' => 'https://cdn.example/image-1.jpg',
                        ],
                    ],
                    [
                        'type' => 'image',
                        'payload' => [
                            'url' => 'https://cdn.example/image-2.jpg',
                        ],
                    ],
                ],
            ],
        ])
            ->assertSuccessful()
            ->assertJsonPath('data.message_id', 'mid.fb.media.2');

        $this->postJson('/api/v1/socials/'.$social->id.'/send-message', [
            'recipient_id' => 'fb-recipient-2',
            'message' => 'Replying in thread',
            'options' => [
                'reply_to' => [
                    'mid' => 'fb-parent-mid',
                ],
            ],
        ])
            ->assertSuccessful()
            ->assertJsonPath('data.message_id', 'mid.fb.reply.1');

        Http::assertSentCount(3);

        Http::assertSent(function (Request $request): bool {
            $attachment = data_get($request->data(), 'message.attachment');

            return $request->url() === 'https://graph.facebook.com/v25.0/fb-page-999/messages'
                && is_array($attachment)
                && ($attachment['type'] ?? null) === 'image'
                && data_get($attachment, 'payload.url') === 'https://cdn.example/image-1.jpg'
                && ! isset($request['message']['text']);
        });

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://graph.facebook.com/v25.0/fb-page-999/messages'
                && count($request['message']['attachments'] ?? []) === 2
                && $request['message']['attachments'][0]['payload']['url'] === 'https://cdn.example/image-1.jpg'
                && $request['message']['attachments'][1]['payload']['url'] === 'https://cdn.example/image-2.jpg';
        });

        Http::assertSent(function (Request $request): bool {
            $message = $request->data()['message'] ?? null;
            $replyTo = $request->data()['reply_to'] ?? null;

            return $request->url() === 'https://graph.facebook.com/v25.0/fb-page-999/messages'
                && is_array($message)
                && ($message['text'] ?? null) === 'Replying in thread'
                && is_array($replyTo)
                && ($replyTo['mid'] ?? null) === 'fb-parent-mid';
        });
    });

    it('uploads a single facebook file attachment and sends it in one request', function (): void {
        $user = ($this->createUserWithBusinessContext)();

        Http::fake([
            'https://graph.facebook.com/v25.0/*/subscribed_apps' => Http::response(['success' => true]),
        ]);

        $social = Social::factory()->facebook()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'type' => SocialType::Account->value,
            'access_token' => 'fb-parent-token',
        ]);

        Social::factory()->facebook()->page()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'parent_id' => $social->id,
            'platform_id' => 'fb-page-upload-1',
            'access_token' => 'fb-page-token',
            'selected' => true,
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://graph.facebook.com/v25.0/fb-page-upload-1/messages' => Http::response([
                'message_id' => 'mid.fb.file.1',
            ]),
        ]);

        $this->withHeader('Accept', 'application/json')
            ->post('/api/v1/socials/'.$social->id.'/send-message', [
                'recipient_id' => 'fb-recipient-file',
                'options' => [
                    'attachments' => [[
                        'type' => 'image',
                        'file' => UploadedFile::fake()->image('photo.jpg'),
                    ]],
                ],
            ])
            ->assertSuccessful()
            ->assertJsonPath('data.message_id', 'mid.fb.file.1');

        Http::assertSentCount(1);

        Http::assertSent(function (Request $request): bool {
            $contentType = $request->header('Content-Type')[0] ?? '';
            $body = $request->body();

            return $request->url() === 'https://graph.facebook.com/v25.0/fb-page-upload-1/messages'
                && str_contains($contentType, 'multipart/form-data')
                && str_contains($body, 'name="filedata"; filename="photo.jpg"')
                && str_contains($body, '{"id":"fb-recipient-file"}')
                && str_contains($body, '"type":"image"');
        });
    });

    it('uploads multiple facebook file attachments before sending them as attachment ids', function (): void {
        $user = ($this->createUserWithBusinessContext)();

        Http::fake([
            'https://graph.facebook.com/v25.0/*/subscribed_apps' => Http::response(['success' => true]),
        ]);

        $social = Social::factory()->facebook()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'type' => SocialType::Account->value,
            'access_token' => 'fb-parent-token',
        ]);

        Social::factory()->facebook()->page()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'parent_id' => $social->id,
            'platform_id' => 'fb-page-upload-2',
            'access_token' => 'fb-page-token',
            'selected' => true,
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://graph.facebook.com/v25.0/fb-page-upload-2/message_attachments' => Http::sequence()
                ->push(['attachment_id' => 'fb-attachment-1'])
                ->push(['attachment_id' => 'fb-attachment-2']),
            'https://graph.facebook.com/v25.0/fb-page-upload-2/messages' => Http::response([
                'message_id' => 'mid.fb.file.multi',
            ]),
        ]);

        $this->withHeader('Accept', 'application/json')
            ->post('/api/v1/socials/'.$social->id.'/send-message', [
                'recipient_id' => 'fb-recipient-file',
                'options' => [
                    'attachments' => [
                        [
                            'type' => 'image',
                            'file' => UploadedFile::fake()->image('first.jpg'),
                        ],
                        [
                            'type' => 'image',
                            'file' => UploadedFile::fake()->image('second.jpg'),
                        ],
                    ],
                ],
            ])
            ->assertSuccessful()
            ->assertJsonPath('data.message_id', 'mid.fb.file.multi');

        Http::assertSentCount(3);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://graph.facebook.com/v25.0/fb-page-upload-2/message_attachments'
                && str_contains($request->body(), 'filename="first.jpg"');
        });

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://graph.facebook.com/v25.0/fb-page-upload-2/message_attachments'
                && str_contains($request->body(), 'filename="second.jpg"');
        });

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://graph.facebook.com/v25.0/fb-page-upload-2/messages'
                && count($request['message']['attachments'] ?? []) === 2
                && $request['message']['attachments'][0]['payload']['attachment_id'] === 'fb-attachment-1'
                && $request['message']['attachments'][1]['payload']['attachment_id'] === 'fb-attachment-2';
        });
    });

    it('disconnects facebook social and removes its pages', function (): void {
        $user = ($this->createUserWithBusinessContext)();

        $social = Social::factory()->facebook()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'type' => SocialType::Account->value,
            'access_token' => 'fb-parent-token',
        ]);

        $page = Social::factory()->facebook()->page()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'parent_id' => $social->id,
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://graph.facebook.com/v25.0/me/permissions*' => Http::response([], 200),
        ]);

        $this->deleteJson('/api/v1/socials/'.$social->id)
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Social account disconnected successfully');

        expect(Social::withTrashed()->find($social->id))->toBeNull();
        expect(Social::withTrashed()->find($page->id))->toBeNull();
    });
});

describe('instagram social flow', function (): void {
    it('returns an instagram oauth url', function (): void {
        $user = ($this->createUserWithBusinessContext)();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/socials/connect', [
            'platform' => SocialPlatform::Instagram->value,
            'redirect_uri' => 'https://frontend.example/instagram/complete',
            'mobile' => false,
        ])
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Connection URL generated')
            ->assertJson(
                fn ($json) => $json
                    ->where(
                        'data.url',
                        fn (string $url): bool => str_contains($url, 'https://api.instagram.com/oauth/authorize')
                        && str_contains($url, 'client_id=ig-app-id')
                        && str_contains($url, 'response_type=code')
                    )
                    ->etc()
            );
    });

    it('handles instagram callback and creates social connection', function (): void {
        $user = ($this->createUserWithBusinessContext)();
        Queue::fake();

        $state = [
            'user' => $user->id,
            'hash' => Hash::make((string) $user->id),
            'redirect_uri' => 'https://frontend.example/instagram/complete',
            'mobile' => false,
        ];

        Http::fake([
            'https://api.instagram.com/oauth/access_token' => Http::response([
                'access_token' => 'ig-short-token',
                'user_id' => 'ig-user-123',
            ]),
            'https://graph.instagram.com/access_token*' => Http::response([
                'access_token' => 'ig-long-token',
                'expires_in' => 5184000,
            ]),
            'https://graph.instagram.com/v21.0/me*' => Http::response([
                'id' => '1789001',
                'user_id' => 'ig-user-123',
                'username' => 'ig.handle',
                'name' => 'Instagram Account',
                'profile_picture_url' => 'https://cdn.example/ig.jpg',
                'account_type' => 'BUSINESS',
            ]),
        ]);

        $response = $this->get('/api/v1/socials/callback/instagram?'.http_build_query([
            'code' => 'ig-oauth-code',
            'state' => json_encode($state),
        ]));

        $response->assertRedirectContains('https://frontend.example/instagram/complete');

        $social = Social::query()
            ->where('connected_by', $user->id)
            ->where('platform', SocialPlatform::Instagram->value)
            ->first();

        expect($social)->not->toBeNull();
        expect($social?->type)->toBe(SocialType::Account);
        expect($social?->platform_id)->toBe('ig-user-123');
        expect($social?->username)->toBe('ig.handle');
        expect($social?->token_valid)->toBeTrue();

        Queue::assertPushed(SubscribeSocialWebhooksJob::class, function (SubscribeSocialWebhooksJob $job) use ($social): bool {
            return $social !== null && $job->socialId === $social->id;
        });
    });

    it('returns empty pages list for instagram', function (): void {
        $user = ($this->createUserWithBusinessContext)();
        $social = Social::factory()->instagram()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'type' => SocialType::Account->value,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/socials/'.$social->id.'/pages')
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.pages', []);
    });

    it('refreshes instagram token and sends instagram message', function (): void {
        $user = ($this->createUserWithBusinessContext)();

        $social = Social::factory()->instagram()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'platform_id' => 'ig-user-321',
            'access_token' => 'ig-old-token',
            'token_valid' => true,
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://graph.instagram.com/refresh_access_token*' => Http::response([
                'access_token' => 'ig-new-token',
                'expires_in' => 5184000,
            ]),
            'https://graph.instagram.com/v21.0/ig-user-321/messages' => Http::response([
                'message_id' => 'mid.ig.888',
            ]),
        ]);

        $this->postJson('/api/v1/socials/'.$social->id.'/refresh')
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Token refreshed successfully');

        $this->postJson('/api/v1/socials/'.$social->id.'/send-message', [
            'recipient_id' => 'ig-recipient-1',
            'message' => 'Hello from Instagram',
        ])
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.message_id', 'mid.ig.888');

        expect($social->fresh()->access_token)->toBe('ig-new-token');
    });

    it('disconnects instagram social connection', function (): void {
        $user = ($this->createUserWithBusinessContext)();

        $social = Social::factory()->instagram()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'access_token' => 'ig-token',
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://graph.instagram.com/v21.0/me/permissions*' => Http::response([], 200),
        ]);

        $this->deleteJson('/api/v1/socials/'.$social->id)
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Social account disconnected successfully');

        expect(Social::withTrashed()->find($social->id))->toBeNull();
    });
});

describe('whatsapp social flow', function (): void {
    it('handles whatsapp callback and creates social connection', function (): void {
        $user = ($this->createUserWithBusinessContext)();
        Queue::fake();

        $state = [
            'user' => $user->id,
            'hash' => Hash::make((string) $user->id),
            'redirect_uri' => 'https://frontend.example/whatsapp/complete',
            'mobile' => false,
        ];

        Http::fake([
            'https://graph.facebook.com/oauth/access_token*' => Http::response([
                'access_token' => 'wa-access-token',
            ]),
            'https://graph.facebook.com/v18.0/me*' => Http::response([
                'id' => 'wa-business-1',
                'name' => 'WhatsApp Business Account',
            ]),
        ]);

        $response = $this->get('/api/v1/socials/callback/whatsapp?'.http_build_query([
            'code' => 'wa-oauth-code',
            'state' => json_encode($state),
        ]));

        $response->assertRedirectContains('https://frontend.example');

        $social = Social::query()
            ->where('connected_by', $user->id)
            ->where('platform', SocialPlatform::WhatsApp->value)
            ->first();

        expect($social)->not->toBeNull();
        expect($social?->type)->toBe(SocialType::Account);
        expect($social?->platform_id)->toBe('wa-business-1');
        expect($social?->name)->toBe('WhatsApp Business Account');
        expect($social?->token_valid)->toBeTrue();

        Queue::assertPushed(SubscribeSocialWebhooksJob::class, function (SubscribeSocialWebhooksJob $job) use ($social): bool {
            return $social !== null && $job->socialId === $social->id;
        });
    });
});

describe('instagram business via facebook', function (): void {
    it('lists instagram business accounts linked to a facebook account', function (): void {
        Queue::fake();
        $user = ($this->createUserWithBusinessContext)();

        $social = Social::factory()->facebook()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'access_token' => 'fb-account-token',
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://graph.facebook.com/v25.0/me/accounts*' => Http::response([
                'data' => [
                    ['id' => 'page-1', 'name' => 'My Page', 'access_token' => 'page-1-token'],
                ],
            ]),
            'https://graph.facebook.com/v25.0/page-1*' => Http::response([
                'instagram_business_account' => [
                    'id' => 'ig-biz-1',
                ],
                'id' => 'page-1',
            ]),
            'https://graph.facebook.com/v25.0/ig-biz-1*' => Http::response([
                'id' => 'ig-biz-1',
                'name' => 'My IG',
                'username' => 'myig',
                'profile_picture_url' => 'https://example.com/pic.jpg',
            ]),
        ]);

        $this->getJson('/api/v1/socials/'.$social->id.'/instagram/accounts')
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.accounts.0.id', 'ig-biz-1')
            ->assertJsonPath('data.accounts.0.username', 'myig')
            ->assertJsonPath('data.accounts.0.facebook_page_id', 'page-1');
    });

    it('returns empty accounts when no instagram business account is linked to any page', function (): void {
        Queue::fake();
        $user = ($this->createUserWithBusinessContext)();

        $social = Social::factory()->facebook()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'access_token' => 'fb-account-token',
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://graph.facebook.com/v25.0/me/accounts*' => Http::response([
                'data' => [
                    ['id' => 'page-2', 'name' => 'Page Without IG', 'access_token' => 'page-2-token'],
                ],
            ]),
            'https://graph.facebook.com/v25.0/page-2*' => Http::response([
                'id' => 'page-2',
            ]),
        ]);

        $this->getJson('/api/v1/socials/'.$social->id.'/instagram/accounts')
            ->assertSuccessful()
            ->assertJsonPath('data.accounts', []);
    });

    it('connects instagram business account from a facebook page social', function (): void {
        Queue::fake();
        $user = ($this->createUserWithBusinessContext)();

        $facebookAccount = Social::factory()->facebook()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'access_token' => 'fb-account-token',
        ]);

        $facebookPage = Social::factory()->facebook()->page()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'parent_id' => $facebookAccount->id,
            'platform_id' => 'page-1',
            'access_token' => 'page-1-token',
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://graph.facebook.com/v25.0/page-1*' => Http::response([
                'instagram_business_account' => [
                    'id' => 'ig-biz-1',
                ],
                'id' => 'page-1',
            ]),
            'https://graph.facebook.com/v25.0/ig-biz-1*' => Http::response([
                'id' => 'ig-biz-1',
                'name' => 'My Biz IG',
                'username' => 'mybizIG',
                'profile_picture_url' => 'https://example.com/pic.jpg',
            ]),
            'https://graph.instagram.com/*' => Http::response([], 200),
        ]);

        $this->postJson('/api/v1/socials/'.$facebookPage->id.'/instagram/connect')
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Instagram Business account connected successfully')
            ->assertJsonPath('data.platform', 'instagram')
            ->assertJsonPath('data.username', 'mybizIG');

        expect(
            Social::where('platform', 'instagram')
                ->where('platform_id', 'ig-biz-1')
                ->where('parent_id', $facebookPage->id)
                ->exists()
        )->toBeTrue();
    });

    it('returns 422 when facebook page has no linked instagram business account', function (): void {
        Queue::fake();
        $user = ($this->createUserWithBusinessContext)();

        $facebookAccount = Social::factory()->facebook()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'access_token' => 'fb-account-token',
        ]);

        $facebookPage = Social::factory()->facebook()->page()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'parent_id' => $facebookAccount->id,
            'platform_id' => 'page-noig',
            'access_token' => 'page-noig-token',
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://graph.facebook.com/v25.0/page-noig*' => Http::response([
                'id' => 'page-noig',
            ]),
        ]);

        $this->postJson('/api/v1/socials/'.$facebookPage->id.'/instagram/connect')
            ->assertStatus(422);
    });
});

describe('subscribed events', function (): void {
    it('returns subscribed events for a facebook page social', function (): void {
        Queue::fake();
        $user = ($this->createUserWithBusinessContext)();

        $social = Social::factory()->facebook()->page()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
            'platform_id' => 'page-1',
            'access_token' => 'page-1-token',
        ]);

        Sanctum::actingAs($user);

        Http::fake([
            'https://graph.facebook.com/v25.0/page-1/subscribed_apps*' => Http::response([
                'data' => [
                    [
                        'id' => 'app-id',
                        'subscribed_fields' => ['messages', 'messaging_postbacks', 'feed'],
                    ],
                ],
            ]),
        ]);

        $this->getJson('/api/v1/socials/'.$social->id.'/subscribed-events')
            ->assertSuccessful()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.subscriptions.0.subscribed_fields.0', 'messages');
    });

    it('returns empty subscriptions for instagram direct oauth accounts', function (): void {
        Queue::fake();
        $user = ($this->createUserWithBusinessContext)();

        $social = Social::factory()->instagram()->create([
            'connected_by' => $user->id,
            'business_id' => $user->current_business_id,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/socials/'.$social->id.'/subscribed-events')
            ->assertSuccessful()
            ->assertJsonPath('data.subscriptions', []);
    });
});
