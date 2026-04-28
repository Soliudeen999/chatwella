<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\Message;
use App\Models\Social;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @return array{0: Business, 1: Social}
 */
function makeFacebookSocialContext(): array
{
    $business = Business::factory()->create();
    $social = Social::factory()
        ->facebook()
        ->create([
            'business_id' => $business->id,
            'platform_id' => '23245',
            'metadata' => [
                'facebook' => [
                    'page_id' => '23245',
                ],
            ],
            'access_token' => null,
        ]);

    return [$business, $social];
}

describe('Facebook webhook handling', function (): void {
    test('it creates and reuses ticket for facebook messages by sender recipient pair', function (): void {
        [$business, $social] = makeFacebookSocialContext();

        $firstPayload = [
            'object' => 'page',
            'entry' => [[
                'id' => '0',
                'messaging' => [[
                    'sender' => ['id' => '12334'],
                    'recipient' => ['id' => '23245'],
                    'timestamp' => '1527459824',
                    'message' => [
                        'mid' => 'fb-mid-1',
                        'text' => 'hello',
                    ],
                ]],
            ]],
        ];

        $secondPayload = [
            'object' => 'page',
            'entry' => [[
                'id' => '0',
                'messaging' => [[
                    'sender' => ['id' => '12334'],
                    'recipient' => ['id' => '23245'],
                    'timestamp' => '1527459825',
                    'message' => [
                        'mid' => 'fb-mid-2',
                        'text' => 'reply',
                        'reply_to' => [
                            'mid' => 'fb-mid-1',
                        ],
                    ],
                ]],
            ]],
        ];

        $this->postJson('/api/webhooks/meta', $firstPayload)->assertOk();
        $this->postJson('/api/webhooks/meta', $secondPayload)->assertOk();

        $ticket = Ticket::query()
            ->where('business_id', $business->id)
            ->where('social_id', $social->id)
            ->where('sender_social_id', '12334')
            ->where('page_id', '23245')
            ->first();

        expect($ticket)->not->toBeNull();
        expect($ticket?->sender_name)->toBe('User 12334');
        expect(Ticket::query()
            ->where('business_id', $business->id)
            ->where('social_id', $social->id)
            ->where('sender_social_id', '12334')
            ->where('page_id', '23245')
            ->count())->toBe(1);

        $replyMessage = Message::query()->where('platform_mid', 'fb-mid-2')->first();

        expect($replyMessage)->not->toBeNull();
        expect($replyMessage?->sender_id)->toBe('12334');
        expect($replyMessage?->parent_id)->toBe('fb-mid-1');
    });

    test('it handles facebook message echo and stores sender id from payload sender', function (): void {
        [$business, $social] = makeFacebookSocialContext();

        $ticket = Ticket::factory()->create([
            'business_id' => $business->id,
            'social_id' => $social->id,
            'platform' => 'facebook',
            'page_id' => '23245',
            'sender_social_id' => '12334',
            'sender_name' => 'Customer',
        ]);

        $payload = [
            'object' => 'page',
            'entry' => [[
                'id' => '0',
                'messaging' => [[
                    'sender' => ['id' => '23245'],
                    'recipient' => ['id' => '12334'],
                    'timestamp' => '1527459824',
                    'message' => [
                        'is_echo' => true,
                        'mid' => 'fb-echo-1',
                        'text' => 'from business',
                    ],
                ]],
            ]],
        ];

        $this->postJson('/api/webhooks/meta', $payload)->assertOk();

        $message = Message::query()->where('ticket_id', $ticket->id)->where('platform_mid', 'fb-echo-1')->first();

        expect($message)->not->toBeNull();
        expect($message?->sender_id)->toBe('23245');
    });

    test('it updates facebook message text for message_edit payload', function (): void {
        [$business, $social] = makeFacebookSocialContext();

        $ticket = Ticket::factory()->create([
            'business_id' => $business->id,
            'social_id' => $social->id,
            'platform' => 'facebook',
            'page_id' => '23245',
            'sender_social_id' => '12334',
            'sender_name' => 'Customer',
        ]);

        $message = Message::factory()->create([
            'business_id' => $business->id,
            'ticket_id' => $ticket->id,
            'platform_mid' => 'test_message_id',
            'sender_id' => '12334',
            'message' => 'old text',
        ]);

        $payload = [
            'object' => 'page',
            'entry' => [[
                'id' => '0',
                'messaging' => [[
                    'sender' => ['id' => '12334'],
                    'recipient' => ['id' => '23245'],
                    'timestamp' => '1527459824',
                    'message_edit' => [
                        'mid' => 'test_message_id',
                        'text' => 'edited text',
                    ],
                ]],
            ]],
        ];

        $this->postJson('/api/webhooks/meta', $payload)->assertOk();

        expect($message->fresh()?->message)->toBe('edited text');
    });

    test('it stores facebook reactions for target message', function (): void {
        [$business, $social] = makeFacebookSocialContext();

        $ticket = Ticket::factory()->create([
            'business_id' => $business->id,
            'social_id' => $social->id,
            'platform' => 'facebook',
            'page_id' => '23245',
            'sender_social_id' => '12334',
            'sender_name' => 'Customer',
        ]);

        $message = Message::factory()->create([
            'business_id' => $business->id,
            'ticket_id' => $ticket->id,
            'platform_mid' => 'm_loPB-VGAnPg',
            'sender_id' => '23245',
            'attachments' => null,
        ]);

        $payload = [
            'object' => 'page',
            'entry' => [[
                'id' => '0',
                'messaging' => [[
                    'sender' => ['id' => '12334'],
                    'recipient' => ['id' => '23245'],
                    'timestamp' => '1527459824',
                    'reaction' => [
                        'mid' => 'm_loPB-VGAnPg',
                        'action' => 'react',
                        'emoji' => 'ud83dudc4d',
                        'reaction' => 'like',
                    ],
                ]],
            ]],
        ];

        $this->postJson('/api/webhooks/meta', $payload)->assertOk();

        $updated = $message->fresh();

        expect($updated?->attachments)->not->toBeNull();
        expect($updated?->attachments['reactions'][0]['reaction'] ?? null)->toBe('like');
    });

    test('it marks facebook messages as read using read watermark timestamp', function (): void {
        [$business, $social] = makeFacebookSocialContext();

        $ticket = Ticket::factory()->create([
            'business_id' => $business->id,
            'social_id' => $social->id,
            'platform' => 'facebook',
            'page_id' => '23245',
            'sender_social_id' => '12334',
            'sender_name' => 'Customer',
        ]);

        $older = Message::factory()->create([
            'business_id' => $business->id,
            'ticket_id' => $ticket->id,
            'platform_mid' => 'fb-read-1',
            'sender_id' => '23245',
            'is_read' => false,
            'created_at' => now()->subMinutes(10),
            'updated_at' => now()->subMinutes(10),
        ]);

        $newer = Message::factory()->create([
            'business_id' => $business->id,
            'ticket_id' => $ticket->id,
            'platform_mid' => 'fb-read-2',
            'sender_id' => '23245',
            'is_read' => false,
            'created_at' => now()->addMinutes(10),
            'updated_at' => now()->addMinutes(10),
        ]);

        $payload = [
            'object' => 'page',
            'entry' => [[
                'id' => '0',
                'messaging' => [[
                    'sender' => ['id' => '12334'],
                    'recipient' => ['id' => '23245'],
                    'timestamp' => (string) now()->timestamp,
                    'read' => [
                        'watermark' => (string) now()->timestamp,
                    ],
                ]],
            ]],
        ];

        $this->postJson('/api/webhooks/meta', $payload)->assertOk();

        expect($older->fresh()?->is_read)->toBeTrue();
        expect($newer->fresh()?->is_read)->toBeFalse();
    });
});
