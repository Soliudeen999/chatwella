<?php

declare(strict_types=1);

use App\Enums\User\UserStatus;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

it('allows admin users to list users', function (): void {
    $admin = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);
    ($this->attachToBusiness)($admin, 'admin');

    User::factory()->count(3)->create();

    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/users')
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

it('prevents staff users from listing users', function (): void {
    $staff = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);
    ($this->attachToBusiness)($staff, 'staff');

    Sanctum::actingAs($staff);

    $this->getJson('/api/v1/users')->assertForbidden();
});

it('allows a user to view their own profile', function (): void {
    $user = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);
    ($this->attachToBusiness)($user, 'staff');

    Sanctum::actingAs($user);

    $this->getJson('/api/v1/users/'.$user->id)
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.email', $user->email);
});

it('prevents staff users from viewing other users', function (): void {
    $staff = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);
    ($this->attachToBusiness)($staff, 'staff');

    $otherUser = User::factory()->create();

    Sanctum::actingAs($staff);

    $this->getJson('/api/v1/users/'.$otherUser->id)->assertForbidden();
});

it('allows admins to update a user profile', function (): void {
    $admin = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);
    ($this->attachToBusiness)($admin, 'admin');

    $user = User::factory()->create([
        'name' => 'Old Name',
        'phone' => '1234567890',
    ]);

    Sanctum::actingAs($admin);

    $payload = [
        'name' => 'Updated Name',
        'phone' => '0987654321',
        'address' => 'Updated Address',
        'gender' => 'other',
        'dob' => '1990-01-01',
    ];

    $this->patchJson('/api/v1/users/'.$user->id, $payload)
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.name', 'Updated Name')
        ->assertJsonPath('data.phone', '0987654321');

    expect($user->fresh()->name)->toBe('Updated Name');
    expect($user->fresh()->phone)->toBe('0987654321');
    expect($user->fresh()->address)->toBe('Updated Address');
});

it('prevents staff users from updating users', function (): void {
    $staff = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);
    ($this->attachToBusiness)($staff, 'staff');

    $targetUser = User::factory()->create([
        'name' => 'Original Name',
    ]);

    Sanctum::actingAs($staff);

    $this->patchJson('/api/v1/users/'.$targetUser->id, [
        'name' => 'Changed Name',
    ])->assertForbidden();

    expect($targetUser->fresh()->name)->toBe('Original Name');
});

it('allows admins to update user status', function (): void {
    $admin = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);
    ($this->attachToBusiness)($admin, 'admin');

    $targetUser = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);

    Sanctum::actingAs($admin);

    $this->patchJson('/api/v1/users/'.$targetUser->id.'/status', [
        'status' => UserStatus::SUSPENDED->value,
    ])
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.status', UserStatus::SUSPENDED->value)
        ->assertJsonPath('message', 'User status updated successfully');

    expect($targetUser->fresh()->status)->toBe(UserStatus::SUSPENDED);
});

it('prevents staff users from updating user status', function (): void {
    $staff = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);
    ($this->attachToBusiness)($staff, 'staff');

    $targetUser = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);

    Sanctum::actingAs($staff);

    $this->patchJson('/api/v1/users/'.$targetUser->id.'/status', [
        'status' => UserStatus::SUSPENDED->value,
    ])->assertForbidden();

    expect($targetUser->fresh()->status)->toBe(UserStatus::ACTIVE);
});
