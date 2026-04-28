<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Models\Social;
use App\Services\Social\Platforms\FacebookPlatformService;
use Exception;

class SelectSocialPageAction
{
    /**
     * Select a Facebook page for the connected account and store it.
     *
     * @param array<string, mixed> $pageData A single page element from FacebookPlatformService::getPages()
     */
    public function execute(Social $parentSocial, array $pageData): Social
    {
        if (! $parentSocial->platform->hasPages()) {
            throw new Exception('This platform does not support page selection.', 422);
        }

        /** @var FacebookPlatformService $service */
        $service = app(FacebookPlatformService::class);

        // Deselect any previously selected page
        $parentSocial->pages()->where('selected', true)->update(['selected' => false]);

        foreach ($pageData as $page) {
            $page = $service->storePage($parentSocial, $page); // TODO: Do UPSERT later
        }

        $page->update(['selected' => true]);

        return $page;
    }
}
