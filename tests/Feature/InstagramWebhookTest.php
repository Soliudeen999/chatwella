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
function makeInstagramSocialContext(): array
{
    $business = Business::factory()->create();
    $social = Social::factory()
        ->instagram()
        ->create([
            'business_id' => $business->id,
            'platform_id' => '23245',
            'metadata' => [
                'instagram' => [
                    'page_id' => '23245',
                ],
            ],
        ]);

    return [$business, $social];
}

describe('Instagram webhook handling', function (): void {
    test('it creates a ticket and appends message entries for instagram changes messages payload', function (): void {
        [$business, $social] = makeInstagramSocialContext();

        $firstPayload = [
            'object' => 'instagram',
            'entry' => [[
                'id' => '0',
                'time' => 1775671720,
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'sender' => ['id' => '12334'],
                        'recipient' => ['id' => '23245'],
                        'timestamp' => '1527459824',
                        'message' => [
                            'mid' => 'ig-mid-1',
                            'text' => 'first message',
                        ],
                    ],
                ]],
            ]],
        ];

        $secondPayload = [
            'object' => 'instagram',
            'entry' => [[
                'id' => '0',
                'time' => 1775671721,
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'sender' => ['id' => '12334'],
                        'recipient' => ['id' => '23245'],
                        'timestamp' => '1527459825',
                        'message' => [
                            'mid' => 'ig-mid-2',
                            'text' => 'second message',
                            'reply_to' => [
                                'mid' => 'ig-mid-1',
                            ],
                        ],
                    ],
                ]],
            ]],
        ];

        $this->postJson('/api/webhooks/meta', $firstPayload)->assertOk();
        $this->postJson('/api/webhooks/meta', $secondPayload)->assertOk();

        $ticket = Ticket::query()
            ->where('social_id', $social->id)
            ->where('sender_social_id', '12334')
            ->where('page_id', '23245')
            ->first();

        expect($ticket)->not->toBeNull();
        expect(Ticket::query()
            ->where('social_id', $social->id)
            ->where('sender_social_id', '12334')
            ->where('page_id', '23245')
            ->count())->toBe(1);

        expect(Message::query()->where('ticket_id', $ticket->id)->count())->toBe(2);

        $replyMessage = Message::query()->where('platform_mid', 'ig-mid-2')->first();

        expect($replyMessage)->not->toBeNull();
        expect($replyMessage?->sender_id)->toBe('12334');
        expect($replyMessage?->parent_id)->toBe('ig-mid-1');
    });

    test('it updates existing message text when message_edit webhook is received', function (): void {
        [$business, $social] = makeInstagramSocialContext();

        $ticket = Ticket::factory()->create([
            'business_id' => $business->id,
            'social_id' => $social->id,
            'platform' => 'instagram',
            'page_id' => '23245',
            'sender_social_id' => '12334',
            'sender_name' => 'Test User',
        ]);

        $message = Message::factory()->create([
            'business_id' => $business->id,
            'ticket_id' => $ticket->id,
            'platform_mid' => 'random_mid',
            'sender_id' => '12334',
            'message' => 'old text',
        ]);

        $payload = [
            'object' => 'instagram',
            'entry' => [[
                'id' => '0',
                'changes' => [[
                    'field' => 'message_edit',
                    'value' => [
                        'sender' => ['id' => '12334'],
                        'recipient' => ['id' => '23245'],
                        'timestamp' => 233445667,
                        'message_edit' => [
                            'mid' => 'random_mid',
                            'text' => 'new text',
                            'num_edit' => 1,
                        ],
                    ],
                ]],
            ]],
        ];

        $this->postJson('/api/webhooks/meta', $payload)->assertOk();

        expect($message->fresh()?->message)->toBe('new text');
    });

    test('it records reaction payload for message_reactions webhook', function (): void {
        [$business, $social] = makeInstagramSocialContext();

        $ticket = Ticket::factory()->create([
            'business_id' => $business->id,
            'social_id' => $social->id,
            'platform' => 'instagram',
            'page_id' => '23245',
            'sender_social_id' => '12334',
            'sender_name' => 'Test User',
        ]);

        $message = Message::factory()->create([
            'business_id' => $business->id,
            'ticket_id' => $ticket->id,
            'platform_mid' => 'random_mid',
            'sender_id' => '12334',
            'attachments' => null,
        ]);

        $payload = [
            'object' => 'instagram',
            'entry' => [[
                'id' => '0',
                'changes' => [[
                    'field' => 'message_reactions',
                    'value' => [
                        'sender' => ['id' => '12334'],
                        'recipient' => ['id' => '23245'],
                        'timestamp' => 233445667,
                        'reaction' => [
                            'mid' => 'random_mid',
                            'action' => 'react',
                            'reaction' => 'love',
                            'emoji' => '<3',
                        ],
                    ],
                ]],
            ]],
        ];

        $this->postJson('/api/webhooks/meta', $payload)->assertOk();

        $updatedMessage = $message->fresh();

        expect($updatedMessage?->attachments)->not->toBeNull();
        expect($updatedMessage?->attachments['reactions'][0]['reaction'] ?? null)->toBe('love');
        expect($updatedMessage?->attachments['reactions'][0]['action'] ?? null)->toBe('react');
    });

    test('it marks messages as read when instagram read webhook is received', function (): void {
        [$business, $social] = makeInstagramSocialContext();

        $ticket = Ticket::factory()->create([
            'business_id' => $business->id,
            'social_id' => $social->id,
            'platform' => 'instagram',
            'page_id' => '23245',
            'sender_social_id' => '12334',
            'sender_name' => 'Test User',
        ]);

        $olderMessage = Message::factory()->create([
            'business_id' => $business->id,
            'ticket_id' => $ticket->id,
            'platform_mid' => 'ig-read-1',
            'sender_id' => '12334',
            'is_read' => false,
            'created_at' => now()->subMinutes(10),
            'updated_at' => now()->subMinutes(10),
        ]);

        $newerMessage = Message::factory()->create([
            'business_id' => $business->id,
            'ticket_id' => $ticket->id,
            'platform_mid' => 'ig-read-2',
            'sender_id' => '12334',
            'is_read' => false,
            'created_at' => now()->addMinutes(10),
            'updated_at' => now()->addMinutes(10),
        ]);

        $watermark = now()->timestamp;

        $payload = [
            'object' => 'instagram',
            'entry' => [[
                'id' => '0',
                'changes' => [[
                    'field' => 'read',
                    'value' => [
                        'sender' => ['id' => '12334'],
                        'recipient' => ['id' => '23245'],
                        'timestamp' => $watermark,
                    ],
                ]],
            ]],
        ];

        $this->postJson('/api/webhooks/meta', $payload)->assertOk();

        expect($olderMessage->fresh()?->is_read)->toBeTrue();
        expect($newerMessage->fresh()?->is_read)->toBeFalse();
    });
});
