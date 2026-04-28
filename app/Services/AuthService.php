<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Otp\OtpChannel;
use App\Enums\Otp\OtpType;
use App\Enums\User\UserStatus;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(array $data): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey($data['email']), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey($data['email']));

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    protected function throttleKey(string $key): string
    {
        return Str::transliterate(Str::lower($key).'|'.request()->ip());
    }

    public function login(array $data): User
    {
        $this->ensureIsNotRateLimited($data);

        $user = User::query()
            ->where('email', $data['email'])
            ->with('currentBusiness')
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($this->throttleKey($data['email']));

            throw ValidationException::withMessages([
                'email' => 'Invalid credentials.',
            ]);
        }

        if ($user->status === UserStatus::SUSPENDED) {
            throw ValidationException::withMessages([
                'email' => 'Your account has been suspended. Please contact an administrator.',
            ]);
        }

        $token = $user->createToken($data['device_name'] ?? 'auth-token')->plainTextToken;

        $user->forceFill([
            'last_active_at' => now(),
        ])->saveQuietly();

        RateLimiter::clear($this->throttleKey($data['email']));

        event(new Login('api', $user, false));

        $user->token = [
            'access_token' => $token,
            'token_type' => 'Bearer',
        ];

        return $user;
    }

    public function register(array $data): User
    {
        $user = DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'dob' => $data['dob'] ?? null,
                'gender' => $data['gender'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
            ]);

            $business = $user->ownedBusinesses()->create([
                'name' => $data['business']['name'],
                'email' => $data['business']['email'] ?? null,
            ]);

            $business->users()->syncWithoutDetaching([
                $user->id => [
                    'is_owner' => true,
                    'role' => 'owner',
                    'status' => 'active',
                ],
            ]);

            $user->forceFill([
                'current_business_id' => $business->id,
                'last_active_at' => now(),
            ])->saveQuietly();

            event(new Registered($user));

            return $user->load('currentBusiness');
        });

        event(new Login('api', $user, false));

        $token = $user->createToken($data['device_name'] ?? 'auth-token')->plainTextToken;

        $user->token = [
            'access_token' => $token,
            'token_type' => 'Bearer',
        ];

        return $user;
    }

    public function logout(): void
    {
        $user = request()->user();

        $accessToken = $user?->currentAccessToken();

        if ($accessToken instanceof PersonalAccessToken) {
            $accessToken->delete();
        }

        if (request()->hasSession()) {
            Auth::guard('web')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }
    }

    /**
     * @param array{email:string} $data
     */
    public function sendResetPasswordLink(array $data): void
    {
        Password::sendResetLink([
            'email' => $data['email'],
        ]);
    }

    /**
     * @param array{token:string,email:string,password:string,password_confirmation:string} $data
     */
    public function resetPassword(array $data): void
    {
        $status = Password::reset(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'password_confirmation' => $data['password_confirmation'],
                'token' => $data['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => __($status),
            ]);
        }
    }

    public function verifyEmail(User $user, array $otpData): void
    {
        $otpType = OtpType::tryFrom($otpData['otp_type'] ?? '');
        $otpChannel = OtpChannel::tryFrom($otpData['otp_channel'] ?? '');
        $otp = $user->verifyOtp($otpData['otp'], $otpType, $otpChannel);

        if (is_string($otp)) {
            $message = match ($otp) {
                'INVALID' => 'Invalid Otp',
                'EXPIRED' => 'Otp has expired',
                default => 'Invalid Otp'
            };

            throw ValidationException::withMessages(['otp' => $message]);
        }

        $user->markEmailAsVerified();
    }
}
