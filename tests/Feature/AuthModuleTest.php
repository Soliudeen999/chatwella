<?php

declare(strict_types=1);

use App\Enums\Otp\OtpChannel;
use App\Enums\Otp\OtpType;
use App\Enums\User\UserStatus;
use App\Models\Business;
use App\Models\User;
use App\Notifications\EmailVerificationOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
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

it('allows an active user to login', function (): void {
    $password = 'Password123!';

    $user = User::factory()->create([
        'password' => Hash::make($password),
        'status' => UserStatus::ACTIVE,
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => $password,
    ]);

    $response
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonPath('data.token.token_type', 'Bearer');

    expect($user->fresh()->tokens()->count())->toBe(1);
    expect($user->fresh()->last_active_at)->not->toBeNull();
});

it('prevents a suspended user from logging in', function (): void {
    $password = 'Password123!';

    User::factory()->create([
        'email' => 'suspended@example.com',
        'password' => Hash::make($password),
        'status' => UserStatus::SUSPENDED,
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'suspended@example.com',
        'password' => $password,
    ]);

    $response
        ->assertUnprocessable()
        ->assertJsonPath('status', false)
        ->assertJsonPath('errors.email.0', 'Your account has been suspended. Please contact an administrator.');

    expect(User::query()->where('email', 'suspended@example.com')->firstOrFail()->tokens()->count())->toBe(0);
});

it('allows an authenticated user to update their profile via updateMe', function (): void {
    $user = User::factory()->create([
        'status' => UserStatus::ACTIVE,
        'name' => 'Before Update',
        'phone' => '1231231234',
    ]);

    Sanctum::actingAs($user);

    $response = $this->putJson('/api/v1/me', [
        'name' => 'After Update',
        'phone' => '9999999999',
        'address' => 'Updated Address',
        'gender' => 'other',
        'dob' => '1995-10-20',
    ]);

    $response
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.name', 'After Update')
        ->assertJsonPath('data.phone', '9999999999')
        ->assertJsonPath('data.address', 'Updated Address')
        ->assertJsonPath('data.gender', 'other')
        ->assertJsonPath('data.dob', '1995-10-20');

    expect($user->fresh()->name)->toBe('After Update');
    expect($user->fresh()->phone)->toBe('9999999999');
    expect($user->fresh()->address)->toBe('Updated Address');
    expect($user->fresh()->gender)->toBe('other');
});

it('allows an admin to update a user status', function (): void {
    $admin = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);
    ($this->attachToBusiness)($admin, 'admin');

    $user = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);

    Sanctum::actingAs($admin);

    $response = $this->patchJson('/api/v1/users/'.$user->id.'/status', [
        'status' => UserStatus::SUSPENDED->value,
    ]);

    $response
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.status', UserStatus::SUSPENDED->value);

    expect($user->fresh()->status)->toBe(UserStatus::SUSPENDED);
});

it('prevents a staff user from updating a user status', function (): void {
    $staff = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);
    ($this->attachToBusiness)($staff, 'staff');

    $user = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);

    Sanctum::actingAs($staff);

    $response = $this->patchJson('/api/v1/users/'.$user->id.'/status', [
        'status' => UserStatus::SUSPENDED->value,
    ]);

    $response->assertForbidden();

    expect($user->fresh()->status)->toBe(UserStatus::ACTIVE);
});

it('destroys the current access token for a suspended user on the next authenticated request', function (): void {
    $user = User::factory()->create([
        'status' => UserStatus::ACTIVE,
    ]);

    $token = $user->createToken('suspension-check')->plainTextToken;

    $user->update([
        'status' => UserStatus::SUSPENDED,
    ]);

    $response = $this
        ->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/v1/auth/logout');

    $response
        ->assertForbidden()
        ->assertJsonPath('status', false)
        ->assertJsonPath('message', 'Your account has been suspended. You have been logged out.');

    expect($user->fresh()->tokens()->count())->toBe(0);
});

it('updates last_active_at only when the previous activity is older than five minutes', function (): void {
    $admin = User::factory()->create([
        'status' => UserStatus::ACTIVE,
        'last_active_at' => Carbon::now()->subMinutes(6)->startOfSecond(),
    ]);
    ($this->attachToBusiness)($admin, 'admin');

    $initialLastActiveAt = $admin->last_active_at;

    $token = $admin->createToken('activity-check')->plainTextToken;

    $this
        ->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/invites')
        ->assertSuccessful();

    expect($admin->fresh()->last_active_at?->gt($initialLastActiveAt))->toBeTrue();

    $recentActivity = Carbon::now()->subMinutes(2)->startOfSecond();

    $admin->forceFill([
        'last_active_at' => $recentActivity,
    ])->saveQuietly();

    $this
        ->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/v1/invites')
        ->assertSuccessful();

    expect($admin->fresh()->last_active_at?->equalTo($recentActivity))->toBeTrue();
});

it('verifies email using the throttled otp route', function (): void {
    $user = User::factory()->unverified()->create();

    $user->otps()->create([
        'email' => $user->email,
        'type' => OtpType::EMAIL_VERIFICATION->value,
        'channel' => OtpChannel::MAIL->value,
        'code' => '123456',
        'expires_at' => now()->addMinutes(10),
    ]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/verify-email', [
        'otp' => '123456',
    ])
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('message', 'Email verified successfully');

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

it('resends verification otp using the throttled route', function (): void {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/resend-verification-otp')
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.expires_at', OtpType::EMAIL_VERIFICATION->getExpiryTime());

    expect($user->fresh()->otps()->count())->toBe(1);
    expect($user->fresh()->otps()->latest('id')->first()?->type)->toBe(OtpType::EMAIL_VERIFICATION);
    expect($user->fresh()->otps()->latest('id')->first()?->channel)->toBe(OtpChannel::MAIL);

    Notification::assertSentTo($user, EmailVerificationOtpNotification::class);
});

it('throttles verification resend requests after five attempts', function (): void {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    Sanctum::actingAs($user);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/resend-verification-otp')->assertSuccessful();
    }

    $this->postJson('/api/v1/resend-verification-otp')->assertStatus(429);
});
