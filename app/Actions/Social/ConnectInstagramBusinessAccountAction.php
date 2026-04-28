<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Enums\Social\SocialPlatform;
use App\Enums\Social\SocialType;
use App\Exceptions\DisplayableException;
use App\Models\Social;
use App\Services\Social\Platforms\FacebookPlatformService;

class ConnectInstagramBusinessAccountAction
{
    public function __construct(
        protected FacebookPlatformService $facebookService,
    ) {}

    /**
     * Connect an Instagram Business account from a Facebook page.
     *
     * Looks up which IG business account is linked to the given Facebook page
     * and upserts a Social record for the Instagram account.
     *
     * @throws DisplayableException
     */
    public function execute(Social $facebookPageSocial): Social
    {
        $igData = $this->facebookService->getInstagramAccountForPage($facebookPageSocial);

        if (empty($igData['id'])) {
            throw new DisplayableException('No Instagram Business account is linked to this Facebook page.', 422);
        }

        return Social::updateOrCreate(
            [
                'connected_by' => $facebookPageSocial->connected_by,
                'platform' => SocialPlatform::Instagram->value,
                'platform_id' => $igData['id'],
                'type' => SocialType::Account->value,
            ],
            [
                'access_token' => $facebookPageSocial->access_token,
                'name' => $igData['name'] ?? $igData['username'] ?? null,
                'username' => $igData['username'] ?? null,
                'profile_picture' => $igData['profile_picture_url'] ?? null,
                'token_valid' => true,
                'status' => 'active',
                'parent_id' => $facebookPageSocial->id,
                'business_id' => $facebookPageSocial->business_id,
                'metadata' => ['connected_via_facebook_page_id' => $facebookPageSocial->platform_id],
            ]
        );
    }
}
