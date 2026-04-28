<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\Message;
use App\Models\Social;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('WhatsApp webhook handling', function (): void {
    beforeEach(function (): void {
        $this->business = Business::factory()->create();

        $this->social = Social::factory()
            ->whatsapp()
            ->create([
                'business_id' => $this->business->id,
                'platform_id' => '1234567890',
                'metadata' => [
                    'phone_number_id' => '1234567890',
                    'display_phone_number' => '15551234567',
                ],
            ]);
    });

    test('it creates a new ticket and first message for an inbound whatsapp message', function (): void {
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => 'waba-1',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => [
                            'display_phone_number' => '15551234567',
                            'phone_number_id' => '1234567890',
                        ],
                        'contacts' => [[
                            'profile' => ['name' => 'Jane Customer'],
                            'wa_id' => '2348012345678',
                        ]],
                        'messages' => [[
                            'from' => '2348012345678',
                            'id' => 'wamid.1',
                            'timestamp' => '1710000000',
                            'type' => 'text',
                            'text' => ['body' => 'Hello from WhatsApp'],
                        ]],
                    ],
                ]],
            ]],
        ];

        $response = $this->postJson('/api/webhooks/meta', $payload);

        $response->assertOk()->assertJson(['status' => 'ok']);

        $ticket = Ticket::query()
            ->where('social_id', $this->social->id)
            ->where('sender_social_id', '2348012345678')
            ->first();

        expect($ticket)->not->toBeNull();
        expect($ticket?->platform?->value ?? $ticket?->platform)->toBe('whatsapp');
        expect($ticket?->sender_name)->toBe('Jane Customer');
        expect($ticket?->page_id)->toBe('1234567890');

        $message = Message::query()->where('ticket_id', $ticket->id)->first();

        expect($message)->not->toBeNull();
        expect($message?->message)->toBe('Hello from WhatsApp');
        expect($message?->sender_id)->toBe('2348012345678');
        expect($message?->platform_mid)->toBe('wamid.1');
    });

    test('it appends later whatsapp messages to the existing ticket', function (): void {
        $ticket = Ticket::factory()->create([
            'business_id' => $this->business->id,
            'social_id' => $this->social->id,
            'platform' => 'whatsapp',
            'page_id' => '1234567890',
            'sender_social_id' => '2348012345678',
            'sender_name' => 'Jane Customer',
        ]);

        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => 'waba-1',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => [
                            'display_phone_number' => '15551234567',
                            'phone_number_id' => '1234567890',
                        ],
                        'contacts' => [[
                            'profile' => ['name' => 'Jane Customer'],
                            'wa_id' => '2348012345678',
                        ]],
                        'messages' => [[
                            'from' => '2348012345678',
                            'id' => 'wamid.2',
                            'timestamp' => '1710000001',
                            'type' => 'image',
                            'image' => [
                                'id' => 'media-1',
                                'mime_type' => 'image/jpeg',
                                'caption' => 'Order receipt',
                            ],
                        ]],
                    ],
                ]],
            ]],
        ];

        $response = $this->postJson('/api/webhooks/meta', $payload);

        $response->assertOk()->assertJson(['status' => 'ok']);

        expect(Ticket::query()
            ->where('social_id', $this->social->id)
            ->where('sender_social_id', '2348012345678')
            ->count())->toBe(1);

        $message = Message::query()
            ->where('ticket_id', $ticket->id)
            ->where('platform_mid', 'wamid.2')
            ->first();

        expect($message)->not->toBeNull();
        expect($message?->message)->toBe('Order receipt');
        expect($message?->attachments)->toMatchArray([
            [
                'type' => 'image',
                'payload' => [
                    'id' => 'media-1',
                    'mime_type' => 'image/jpeg',
                    'caption' => 'Order receipt',
                ],
            ],
        ]);
    });

    test('it ignores whatsapp status webhooks', function (): void {
        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => 'waba-1',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'metadata' => [
                            'display_phone_number' => '15551234567',
                            'phone_number_id' => '1234567890',
                        ],
                        'statuses' => [[
                            'id' => 'wamid.status',
                            'status' => 'delivered',
                        ]],
                    ],
                ]],
            ]],
        ];

        $response = $this->postJson('/api/webhooks/meta', $payload);

        $response->assertOk()->assertJson(['status' => 'ok']);
        expect(Ticket::count())->toBe(0);
        expect(Message::count())->toBe(0);
    });
});
