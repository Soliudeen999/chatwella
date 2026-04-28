<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Otp\OtpType;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendVerificationOtpRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyEmailOtpRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\User\UserResource;
use App\Services\AuthService;
use App\Services\UserService;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(protected AuthService $authService) {}

    /**
     * Login.
     *
     * User provides email and password, and receives an authentication token if credentials are valid.
     *
     * @response array{status: bool, message: string, data: UserResource}
     */
    #[ScrambleResponse(200, 'Authenticated user response.')]
    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->authService->login($request->validated());

        return Response::success(UserResource::make($user));
    }

    /**
     * Register.
     *
     * User provides registration details, and a new account is created and returned.
     *
     * @response array{status: bool, message: string, data: UserResource}
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authService->register($request->validated());

        return Response::success(
            UserResource::make($user),
            'Registration successful',
            Response::HTTP_CREATED
        );
    }

    /**
     * Get Authenticated User.
     *
     * Returns the currently authenticated user's profile information.
     *
     * @response array{status: bool, message: string, data: UserResource}
     */
    #[ScrambleResponse(200, 'Current authenticated user.')]
    public function me(): JsonResponse
    {
        return Response::success(UserResource::make(Auth::user()->append('profile_picture')));
    }

    /**
     * Update Authenticated User.
     *
     * Updates the currently authenticated user's profile details and returns the refreshed resource.
     *
     * @response array{status: bool, message: string, data: UserResource}
     */
    #[ScrambleResponse(200, 'Authenticated user updated successfully.')]
    public function updateMe(UpdateUserRequest $request, UserService $userService): JsonResponse
    {
        $user = $userService->updateUser(Auth::user(), $request->validated());

        return Response::success(UserResource::make($user->append('profile_picture')));
    }

    /**
     * Forgot Password.
     *
     * User submits an email address to request a password reset link.
     *
     * @response array{status: bool, message: string}
     */
    #[ScrambleResponse(200, 'Password reset link request accepted.')]
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->authService->sendResetPasswordLink($request->validated());

        return Response::success(message: 'If your email exists in our system, a password reset link has been sent.');
    }

    /**
     * Reset Password.
     *
     * User provides a valid reset token and a new password to complete the reset process.
     *
     * @response array{status: bool, message: string}
     */
    #[ScrambleResponse(200, 'Password reset completed successfully.')]
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->authService->resetPassword($request->validated());

        return Response::success(message: 'Password has been reset successfully.');
    }

    /**
     * Verify Email.
     *
     * Authenticated user submits an email verification code to verify their email address.
     *
     * @response array{status: bool, message: string, data: UserResource}
     */
    public function verifyEmail(VerifyEmailOtpRequest $request): JsonResponse
    {
        $user = $request->user();
        $this->authService->verifyEmail($user, $request->validated());

        return Response::success(UserResource::make($user), 'Email verified successfully');
    }

    /**
     * Resend Verification Code.
     *
     * Sends a new email verification code to the authenticated user and returns its expiration time.
     *
     * @response array{status: bool, message: string, data: array{expires_at: string}}
     */
    public function resendVerificationCode(ResendVerificationOtpRequest $request): JsonResponse
    {
        $request->user()->sendEmailVerificationNotification();

        return Response::success(
            ['expires_at' => OtpType::EMAIL_VERIFICATION->getExpiryTime()],
            'Verification code sent successfully'
        );
    }

    /**
     * Logout.
     *
     * Logs out the authenticated user and invalidates their current authentication session or token.
     *
     * @response array{status: bool, message: string}
     */
    #[ScrambleResponse(200, 'User logged out successfully.')]
    public function logout(): JsonResponse
    {
        $this->authService->logout();

        return Response::success(message: 'Logged out successfully');
    }
}
