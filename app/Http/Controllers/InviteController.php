<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Invite\AcceptInviteRequest;
use App\Http\Requests\Invite\DeclineInviteRequest;
use App\Http\Requests\Invite\SendInviteRequest;
use App\Http\Resources\Invite\InviteResource;
use App\Models\Invite;
use App\Services\InviteService;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class InviteController extends Controller
{
    public function __construct(protected InviteService $inviteService) {}

    /**
     * List Invites.
     *
     * Returns all invitations available to the authenticated user.
     *
     * @response array{status: bool, message: string, data: InviteResource[]}
     */
    #[ScrambleResponse(200, 'List invites for authenticated user.')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Invite::class);

        $invites = $this->inviteService->listInvites(Auth::user());

        return Response::success(InviteResource::collection($invites));
    }

    /**
     * Send Invite.
     *
     * Creates and sends a new invitation on behalf of the authenticated user.
     *
     * @response array{status: bool, message: string, data: InviteResource}
     */
    #[ScrambleResponse(201, 'Invitation sent successfully.')]
    public function store(SendInviteRequest $request): JsonResponse
    {
        Gate::authorize('create', Invite::class);

        $invite = $this->inviteService->sendInvite($request->validated(), Auth::user());

        return Response::success(
            InviteResource::make($invite),
            'Invitation sent successfully',
            Response::HTTP_CREATED
        );
    }

    /**
     * Show Invite.
     *
     * Returns the details of a single invitation.
     *
     * @response array{status: bool, message: string, data: InviteResource}
     */
    #[ScrambleResponse(200, 'Invite details response.')]
    public function show(Invite $invite): JsonResponse
    {
        return Response::success(InviteResource::make($invite));
    }

    /**
     * Resend Invite.
     *
     * Resends an existing invitation and returns the updated invite resource.
     *
     * @response array{status: bool, message: string, data: InviteResource}
     */
    #[ScrambleResponse(200, 'Invitation resent successfully.')]
    public function resend(Invite $invite): JsonResponse
    {
        Gate::authorize('update', $invite);

        $invite = $this->inviteService->resendInvite($invite);

        return Response::success(InviteResource::make($invite), 'Invitation resent successfully');
    }

    /**
     * Accept Invite.
     *
     * Accepts the invitation and returns the user details associated with the accepted invite.
     *
     * @response array{status: bool, message: string, data: array{user: array{id: int, name: string, email: string, role: string|null}}}
     */
    #[ScrambleResponse(200, 'Invitation accepted successfully.')]
    public function accept(AcceptInviteRequest $request, Invite $invite): JsonResponse
    {
        $user = $this->inviteService->acceptInvite($invite, $request->validated());

        return Response::success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $invite->role?->value,
            ],
        ], 'Invitation accepted successfully');
    }

    /**
     * Decline Invite.
     *
     * Declines an invitation and returns the updated invite resource.
     *
     * @response array{status: bool, message: string, data: InviteResource}
     */
    #[ScrambleResponse(200, 'Invitation declined successfully.')]
    public function decline(DeclineInviteRequest $request, Invite $invite): JsonResponse
    {
        $invite = $this->inviteService->declineInvite($invite, $request->validated('reason'));

        return Response::success(InviteResource::make($invite), 'Invitation declined successfully');
    }
}
