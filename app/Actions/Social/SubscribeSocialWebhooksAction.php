<?php

declare(strict_types=1);

namespace App\Actions\Social;

use App\Enums\Social\SocialPlatform;
use App\Enums\Social\SocialType;
use App\Models\Social;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SubscribeSocialWebhooksAction
{
    public function execute(Social $social): void
    {
        match ($social->platform) {
            SocialPlatform::Facebook => $this->subscribeFacebook($social),
            SocialPlatform::Instagram => $this->subscribeInstagram($social),
            SocialPlatform::WhatsApp => $this->subscribeWhatsApp($social),
            default => null,
        };
    }

    private function subscribeFacebook(Social $social): void
    {
        if ($social->type !== SocialType::Page) {
            Log::warning('Skipping webhook subscription for non-page Facebook social', [
                'social_id' => $social->id,
                'platform_id' => $social->platform_id,
                'type' => $social->type->value,
            ]);

            return;
        }

        $targets = $social->type === SocialType::Page
            ? collect([$social])
            : $social->pages()->get();

        if ($targets->isEmpty() && ! empty($social->platform_id)) {
            $targets = collect([$social]);
        }

        $targets->each(function (Social $target): void {
            if (empty($target->platform_id) || empty($target->access_token)) {
                return;
            }

            $response = Http::withToken($target->access_token)
                ->post(sprintf('https://graph.facebook.com/v25.0/%s/subscribed_apps', $target->platform_id), [
                    'subscribed_fields' => [
                        'feed',
                        'messages',
                        'message_reads',
                        'message_echoes',
                    ],
                ]);

            if ($response->failed()) {
                Log::warning('Failed to subscribe Facebook webhooks', [
                    'social_id' => $target->id,
                    'platform_id' => $target->platform_id,
                    'response' => $response->json(),
                ]);
            }

            Log::info('Subscribed to Facebook webhooks', [
                'social_id' => $target->id,
                'platform_id' => $target->platform_id,
            ]);
        });
    }

    private function subscribeInstagram(Social $social): void
    {
        if (empty($social->platform_id) || empty($social->access_token)) {
            return;
        }

        $response = Http::post(sprintf('https://graph.instagram.com/v21.0/%s/subscribed_apps', $social->platform_id), [
            'subscribed_fields' => [
                'comments',
                'messages',
                'message_reactions',
                'messaging_postbacks',
                'messaging_seen',
            ],
            'access_token' => $social->access_token,
        ]);

        if ($response->failed()) {
            Log::warning('Failed to subscribe Instagram webhooks', [
                'social_id' => $social->id,
                'platform_id' => $social->platform_id,
                'response' => $response->json(),
            ]);
        }

        Log::info('Subscribed to Instagram webhooks', [
            'social_id' => $social->id,
            'platform_id' => $social->platform_id,
        ]);
    }

    private function subscribeWhatsApp(Social $social): void
    {
        if (empty($social->platform_id) || empty($social->access_token)) {
            return;
        }

        $response = Http::withToken($social->access_token)
            ->post(sprintf('https://graph.facebook.com/v18.0/%s/subscribed_apps', $social->platform_id));

        if ($response->failed()) {
            Log::warning('Failed to subscribe WhatsApp webhooks', [
                'social_id' => $social->id,
                'platform_id' => $social->platform_id,
                'response' => $response->json(),
            ]);
        }

        Log::info('Subscribed to WhatsApp webhooks', [
            'social_id' => $social->id,
            'platform_id' => $social->platform_id,
        ]);
    }
}
