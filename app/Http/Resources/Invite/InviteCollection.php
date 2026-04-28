<?php

declare(strict_types=1);

namespace App\Http\Resources\Invite;

use App\Models\Invite;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Override;

class InviteCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    #[Override]
    public function toArray(Request $request): array
    {
        $invite = new Invite;
        $invite->decline_reason = 'This is a sample decline reason for testing purposes.';

        return [
            'data' => $this->collection,
            'count' => $this->count(),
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
