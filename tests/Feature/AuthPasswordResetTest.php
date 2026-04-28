<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

it('sends a reset password link for existing users', function (): void {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'resettable@example.com',
    ]);

    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => $user->email,
    ])
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('message', 'If your email exists in our system, a password reset link has been sent.');

    Notification::assertSentTo($user, ResetPassword::class);
    $this->assertDatabaseHas('password_reset_tokens', [
        'email' => $user->email,
    ]);
});

it('returns validation errors for invalid forgot-password payload', function (): void {
    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => 'not-an-email',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('status', false)
        ->assertJsonStructure([
            'errors' => [
                'email',
            ],
        ]);
});

it('resets password with a valid token and revokes existing tokens', function (): void {
    $user = User::factory()->create([
        'password' => Hash::make('OldPassword123!'),
    ]);

    $user->createToken('existing-token');

    $token = Password::broker()->createToken($user);

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ])
        ->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('message', 'Password has been reset successfully.');

    expect(Hash::check('NewPassword123!', $user->fresh()->password))->toBeTrue();
    expect($user->fresh()->tokens()->count())->toBe(0);
});

it('returns validation error when reset token is invalid', function (): void {
    $user = User::factory()->create([
        'password' => Hash::make('OldPassword123!'),
    ]);

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('status', false)
        ->assertJsonStructure([
            'errors' => [
                'email',
            ],
        ]);
});
