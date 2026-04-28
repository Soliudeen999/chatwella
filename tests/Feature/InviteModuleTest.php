<?php

declare(strict_types=1);

use App\Enums\Invite\InviteStatus;
use App\Enums\User\UserRole;
use App\Events\InviteAccepted;
use App\Events\InviteDeclined;
use App\Models\Business;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->attachToBusiness = function (User $user, string $role = 'staff'): void {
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
                'role' => $role,
                'status' => 'active',
            ],
        ]);

        $user->forceFill(['current_business_id' => $business->id])->save();
    };
});

it('allows an admin to send an invite', function (): void {
    Mail::fake();

    $admin = User::factory()->create([
    ]);
    ($this->attachToBusiness)($admin, 'admin');

    Sanctum::actingAs($admin);

    $response = $this->postJson('/api/v1/invites', [
        'email' => 'new.staff@example.com',
        'role' => UserRole::STAFF->value,
    ]);

    $response->assertCreated()->assertJsonPath('status', true);

    $this->assertDatabaseHas('invites', [
        'email' => 'new.staff@example.com',
        'status' => InviteStatus::PENDING->value,
        'invited_by' => $admin->id,
    ]);
});

it('prevents a staff user from sending invites', function (): void {
    Mail::fake();

    $staff = User::factory()->create([
    ]);
    ($this->attachToBusiness)($staff, 'staff');

    Sanctum::actingAs($staff);

    $response = $this->postJson('/api/v1/invites', [
        'email' => 'blocked.staff@example.com',
        'role' => UserRole::STAFF->value,
    ]);

    $response->assertForbidden();
});

it('accepts a valid invite and creates user account', function (): void {
    Event::fake();

    $invite = Invite::factory()->create([
        'email' => 'accepted.staff@example.com',
        'status' => InviteStatus::PENDING,
        'expires_at' => now()->addDay(),
    ]);

    $response = $this->postJson('/api/v1/invites/'.$invite->token.'/accept', [
        'name' => 'Accepted Staff',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertSuccessful()->assertJsonPath('status', true);

    expect($invite->fresh()->status)->toBe(InviteStatus::ACCEPTED);

    $user = User::query()->where('email', 'accepted.staff@example.com')->first();

    expect($user)->not->toBeNull();
    expect(Hash::check('Password123!', $user->password))->toBeTrue();

    Event::assertDispatched(InviteAccepted::class, function (InviteAccepted $event) use ($invite): bool {
        return $event->invite->id === $invite->id
            && $event->broadcastWith()['event_type'] === 'invite_accepted'
            && $event->broadcastWith()['data']['status'] === InviteStatus::ACCEPTED->value;
    });
});

it('declines a valid invite', function (): void {
    Event::fake();

    $invite = Invite::factory()->create([
        'status' => InviteStatus::PENDING,
        'expires_at' => now()->addDay(),
    ]);

    $response = $this->postJson('/api/v1/invites/'.$invite->token.'/decline', [
        'reason' => 'Not interested right now',
    ]);

    $response->assertSuccessful()->assertJsonPath('status', true);

    expect($invite->fresh()->status)->toBe(InviteStatus::DECLINED);
    expect($invite->fresh()->decline_reason)->toBe('Not interested right now');

    Event::assertDispatched(InviteDeclined::class, function (InviteDeclined $event) use ($invite): bool {
        return $event->invite->id === $invite->id
            && $event->broadcastWith()['event_type'] === 'invite_declined'
            && $event->broadcastWith()['data']['status'] === InviteStatus::DECLINED->value;
    });
});
