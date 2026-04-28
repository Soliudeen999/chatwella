<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\Activitylog\Models\Activity;

class ActivityLogService
{
    public function listLogs(): LengthAwarePaginator
    {
        return Activity::query()
            ->with(['subject', 'causer'])
            ->latest('id')
            ->paginate();
    }

    public function findLog(Activity $activity): Activity
    {
        return $activity->load(['subject', 'causer']);
    }
}
