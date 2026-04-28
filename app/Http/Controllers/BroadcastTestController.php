<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Broadcast\TestBroadcastEventRequest;
use App\Services\BroadcastTestService;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class BroadcastTestController extends Controller
{
    public function __construct(protected BroadcastTestService $broadcastTestService) {}

    /**
     * Dispatch Public Broadcast Test.
     *
     * Dispatches a public broadcast test event with the supplied payload.
     *
     * @response array{status: bool, message: string, data: array{message: string, meta: array<string, mixed>, timestamp: string}}
     */
    #[ScrambleResponse(200, 'Public test event dispatched.')]
    public function public(TestBroadcastEventRequest $request): JsonResponse
    {
        $payload = [
            'message' => $request->validated('message', 'Public test event dispatched'),
            'meta' => $request->validated('meta', []),
            'timestamp' => now()->toISOString(),
        ];

        $this->broadcastTestService->dispatchPublicEvent($payload);

        return Response::success($payload, 'Public test event dispatched');
    }

    /**
     * Dispatch Private Broadcast Test.
     *
     * Dispatches a private broadcast test event for the authenticated user with the supplied payload.
     *
     * @response array{status: bool, message: string, data: array{message: string, meta: array<string, mixed>, timestamp: string}}
     */
    #[ScrambleResponse(200, 'Private test event dispatched.')]
    public function private(TestBroadcastEventRequest $request): JsonResponse
    {
        $payload = [
            'message' => $request->validated('message', 'Private test event dispatched'),
            'meta' => $request->validated('meta', []),
            'timestamp' => now()->toISOString(),
        ];

        $this->broadcastTestService->dispatchPrivateEvent(Auth::user(), $payload);

        return Response::success($payload, 'Private test event dispatched');
    }
}
