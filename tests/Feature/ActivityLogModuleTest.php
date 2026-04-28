<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\Invite;
use App\Models\Social;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->createUserInBusiness = function (bool $isAdmin = false): User {
        $user = User::factory()->create();
        $owner = User::factory()->admin()->create();
        $business = Business::factory()->create(['owner_id' => $owner->id]);

        $business->users()->syncWithoutDetaching([
            $owner->id => [
                'is_owner' => true,
                'role' => 'owner',
                'status' => 'active',
            ],
            $user->id => [
                'is_owner' => false,
                'role' => $isAdmin ? 'admin' : 'staff',
                'status' => 'active',
            ],
        ]);

        $user->forceFill(['current_business_id' => $business->id])->save();

        return $user;
    };
});

it('allows admins to list activity logs', function (): void {
    $admin = ($this->createUserInBusiness)(true);

    User::factory()->create();

    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/activity-logs')
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'data',
                'pagination' => [
                    'total',
                    'per_page',
                    'current_page',
                    'last_page',
                    'from',
                    'to',
                ],
            ],
        ]);
});

it('prevents staff users from listing activity logs', function (): void {
    $staff = ($this->createUserInBusiness)(false);

    Sanctum::actingAs($staff);

    $this->getJson('/api/v1/activity-logs')->assertForbidden();
});

it('allows admins to view a single activity log', function (): void {
    $admin = ($this->createUserInBusiness)(true);
    $subject = User::factory()->create();

    $activity = Activity::query()
        ->forSubject($subject)
        ->forEvent('created')
        ->latest('id')
        ->firstOrFail();

    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/activity-logs/'.$activity->id)
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.id', $activity->id)
        ->assertJsonPath('data.event', 'created');
});

it('redacts password values from activity changes when password is updated', function (): void {
    $user = User::factory()->create([
        'password' => Hash::make('OldPassword123!'),
    ]);

    $user->update([
        'password' => Hash::make('NewPassword123!'),
    ]);

    $activity = Activity::query()
        ->forSubject($user)
        ->forEvent('updated')
        ->latest('id')
        ->firstOrFail();

    $changes = $activity->attribute_changes?->toArray() ?? [];

    expect(data_get($changes, 'attributes.password'))->toBeNull();
    expect(data_get($changes, 'old.password'))->toBeNull();
});

it('logs readable created descriptions for all domain models', function (): void {
    $user = ($this->createUserInBusiness)(false);

    $invite = Invite::factory()->create();

    $social = Social::factory()->create([
        'connected_by' => $user->id,
        'business_id' => $user->current_business_id,
    ]);

    $userActivity = Activity::query()->forSubject($user)->forEvent('created')->latest('id')->firstOrFail();
    $inviteActivity = Activity::query()->forSubject($invite)->forEvent('created')->latest('id')->firstOrFail();
    $socialActivity = Activity::query()->forSubject($social)->forEvent('created')->latest('id')->firstOrFail();

    expect($userActivity->description)->toBe('User account was created');
    expect($inviteActivity->description)->toBe('Invitation was created');
    expect($socialActivity->description)->toBe('Social account connection was created');
});
