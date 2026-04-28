<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Requests\User\UpdateUserStatusRequest;
use App\Http\Resources\User\UserCollection;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use App\Services\UserService;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function __construct(protected UserService $userService) {}

    /**
     * List Users.
     *
     * Returns a paginated list of users visible to the authenticated user.
     *
     * @response array{status: bool, message: string, data: UserCollection}
     */
    #[ScrambleResponse(200, 'List users response.')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        return Response::success(UserCollection::make(
            User::query()->search()->filter()->sort()->paginate()
        ));
    }

    /**
     * Show User.
     *
     * Returns the profile details for the selected user.
     *
     * @response array{status: bool, message: string, data: UserResource}
     */
    #[ScrambleResponse(200, 'User details response.')]
    public function show(User $user): JsonResponse
    {
        Gate::authorize('view', $user);

        return Response::success(UserResource::make($user));
    }

    /**
     * Update User.
     *
     * Updates the selected user's profile details and returns the updated resource.
     *
     * @response array{status: bool, message: string, data: UserResource}
     */
    #[ScrambleResponse(200, 'User updated successfully.')]
    public function update(User $user, UpdateUserRequest $request): JsonResponse
    {
        Gate::authorize('update', $user);

        $user = $this->userService->updateUser($user, $request->validated());

        return Response::success(UserResource::make($user));
    }

    /**
     * Update User Status.
     *
     * Changes the selected user's status and returns the updated user resource.
     *
     * @response array{status: bool, message: string, data: UserResource}
     */
    #[ScrambleResponse(200, 'User status updated successfully.')]
    public function updateStatus(UpdateUserStatusRequest $request, User $user): JsonResponse
    {
        Gate::authorize('update', $user);

        $user = $this->userService->updateStatus($user, $request->validated());

        return Response::success(
            UserResource::make($user),
            'User status updated successfully'
        );
    }
}
