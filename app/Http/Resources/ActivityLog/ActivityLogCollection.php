<?php

declare(strict_types=1);

namespace App\Http\Resources\ActivityLog;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class ActivityLogCollection extends ResourceCollection
{
    /** @return array<int|string, mixed> */
    #[Override]
    public function toArray(Request $request): array
    {
        return [
            'data' => ActivityLogResource::collection($this->collection),
            'pagination' => [
                'total' => $this->total(),
                'per_page' => $this->perPage(),
                'current_page' => $this->currentPage(),
                'last_page' => $this->lastPage(),
                'from' => $this->firstItem(),
                'to' => $this->lastItem(),
            ],
        ];
    }
}
