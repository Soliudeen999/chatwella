<?php

declare(strict_types=1);

use App\Events\PrivateTestEvent;
use App\Events\PublicTestEvent;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('dispatches public test event endpoint', function (): void {
    Event::fake();

    $response = $this->postJson('/api/v1/broadcast-tests/public', [
        'message' => 'Hello public channel',
        'meta' => ['source' => 'feature-test'],
    ]);

    $response
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.message', 'Hello public channel');

    Event::assertDispatched(PublicTestEvent::class, function (PublicTestEvent $event): bool {
        return $event->broadcastWith()['event_type'] === 'test_public_event'
            && $event->broadcastWith()['data']['message'] === 'Hello public channel';
    });
});

it('requires authentication for private test event endpoint', function (): void {
    $this->postJson('/api/v1/broadcast-tests/private', [
        'message' => 'Should not pass as guest',
    ])->assertUnauthorized();
});

it('dispatches private test event endpoint for authenticated user', function (): void {
    Event::fake();

    $user = User::factory()->create();

    $owner = User::factory()->create();
    $business = Business::factory()->create(['owner_id' => $owner->id]);

    $business->users()->syncWithoutDetaching([
        $owner->id => [
            'is_owner' => true,
            'role' => 'owner',
            'status' => 'active',
        ],
        $user->id => [
            'is_owner' => false,
            'role' => 'staff',
            'status' => 'active',
        ],
    ]);

    $user->forceFill(['current_business_id' => $business->id])->save();

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/v1/broadcast-tests/private', [
        'message' => 'Hello private channel',
        'meta' => ['source' => 'feature-test'],
    ]);

    $response
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.message', 'Hello private channel');

    Event::assertDispatched(PrivateTestEvent::class, function (PrivateTestEvent $event) use ($user): bool {
        return $event->userId === $user->id
            && $event->broadcastWith()['event_type'] === 'test_private_event'
            && $event->broadcastWith()['data']['message'] === 'Hello private channel';
    });
});
