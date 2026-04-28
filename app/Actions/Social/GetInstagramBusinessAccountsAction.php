<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Exceptions\DisplayableException;
use App\Models\Social;
use App\Services\Social\Platforms\FacebookPlatformService;

class GetInstagramBusinessAccountsAction
{
    public function __construct(
        protected FacebookPlatformService $facebookService,
    ) {}

    /**
     * Fetch all Instagram Business accounts linked to a Facebook account's pages.
     *
     * Uses the Facebook account token to discover IG business accounts linked to each page.
     *
     *
     * @throws DisplayableException
     *
     * @return array<int, array<string, mixed>>
     */
    public function execute(Social $facebookSocial): array
    {
        return $this->facebookService->getInstagramBusinessAccounts($facebookSocial);
    }
}
