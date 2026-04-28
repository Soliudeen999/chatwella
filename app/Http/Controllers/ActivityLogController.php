<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\ActivityLog\ActivityLogCollection;
use App\Http\Resources\ActivityLog\ActivityLogResource;
use App\Services\ActivityLogService;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function __construct(protected ActivityLogService $activityLogService) {}

    /**
     * List Activity Logs.
     *
     * Returns the activity logs available to the authenticated user.
     *
     * @response array{status: bool, message: string, data: ActivityLogCollection}
     */
    #[ScrambleResponse(200, 'List activity logs response.')]
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Activity::class);

        $logs = $this->activityLogService->listLogs();

        return Response::success(ActivityLogCollection::make($logs));
    }

    /**
     * Show Activity Log.
     *
     * Returns the details of a single activity log entry.
     *
     * @response array{status: bool, message: string, data: ActivityLogResource}
     */
    #[ScrambleResponse(200, 'Activity log details response.')]
    public function show(Activity $activity): JsonResponse
    {
        Gate::authorize('view', $activity);

        $activity = $this->activityLogService->findLog($activity);

        return Response::success(ActivityLogResource::make($activity));
    }
}
