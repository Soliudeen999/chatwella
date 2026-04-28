<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Social\Webhooks\FacebookWebhookMessageHandler;
use App\Services\Social\Webhooks\InstagramWebhookMessageHandler;
use App\Services\Social\Webhooks\WhatsAppWebhookMessageHandler;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function __construct(
        protected FacebookWebhookMessageHandler $facebookHandler,
        protected InstagramWebhookMessageHandler $instagramHandler,
        protected WhatsAppWebhookMessageHandler $whatsAppHandler,
    ) {}

    /**
     * Verify Webhook.
     *
     * Validates the incoming webhook verification request and returns the challenge token when the request is trusted.
     *
     * @response string
     */
    #[ScrambleResponse(200, 'Webhook verified successfully. Returns challenge token.')]
    #[ScrambleResponse(403, 'Unauthorized webhook verification request.')]
    public function verify(Request $request): Response|string
    {
        $token = $request->query('hub_verify_token');
        $mode = $request->query('hub_mode');
        $challenge = $request->query('hub_challenge');
        $validTokens = array_filter([
            config('services.facebook.webhook_verify_token'),
            config('services.whatsapp.webhook_verify_token'),
        ]);

        if ($mode !== 'subscribe' || ! in_array($token, $validTokens, true)) {
            Log::warning('Webhook verification failed', [
                'mode' => $mode,
                'token_match' => in_array($token, $validTokens, true),
            ]);

            return response('Unauthorized', 403);
        }

        return $challenge;
    }

    /**
     * Handle Webhook Event.
     *
     * Receives incoming webhook events, routes them to the correct platform handler, and acknowledges receipt.
     *
     * @response array{status: string}
     */
    #[ScrambleResponse(200, 'Webhook event accepted successfully.')]
    public function handle(Request $request): JsonResponse
    {
        $data = $request->json()->all();
        Log::info('Webhook received', ['data' => $data]);

        // return response()->json(['status' => 'ok'], 200);
        // Validate webhook structure
        if (! isset($data['object'], $data['entry'])) {
            Log::warning('Invalid webhook structure', ['data' => $data]);

            return response()->json(['status' => 'ok'], 200);
        }

        if ($data['object'] === 'whatsapp_business_account') {
            $this->handleWhatsAppEntries($data['entry']);

            return response()->json(['status' => 'ok'], 200);
        }

        $platform = $data['object'] === 'instagram' ? 'instagram' : 'facebook';

        // Process each entry in the webhook
        foreach ($data['entry'] as $entry) {
            if (! isset($entry['id'])) {
                continue;
            }

            $pageId = $entry['id'];

            // Handle messaging events (direct messages)
            foreach (($entry['messaging'] ?? []) as $messaging) {
                if (! is_array($messaging)) {
                    continue;
                }

                $this->handleMessaging($messaging, $pageId, $platform);
            }

            // Handle changes events (messages edits/reactions/comments)
            foreach (($entry['changes'] ?? []) as $change) {
                if (! is_array($change)) {
                    continue;
                }

                $this->handleChanges($change, $pageId, $platform);
            }
        }

        // Always return 200 OK to acknowledge receipt
        return response()->json(['status' => 'ok'], 200);
    }

    /**
     * @param array<int, array<string, mixed>> $entries
     */
    private function handleWhatsAppEntries(array $entries): void
    {
        foreach ($entries as $entry) {
            foreach (($entry['changes'] ?? []) as $change) {
                if (($change['field'] ?? null) !== 'messages') {
                    continue;
                }

                $value = $change['value'] ?? [];

                if (! empty($value['statuses']) || empty($value['messages'])) {
                    continue;
                }

                foreach ($value['messages'] as $message) {
                    $this->whatsAppHandler->handle($value, $message);
                }
            }
        }
    }

    /**
     * Process messaging events (direct messages, replies).
     *
     * @param array<string, mixed> $messaging
     */
    private function handleMessaging(array $messaging, string $pageId, string $platform): void
    {
        // Route to appropriate handler
        if ($platform === 'instagram') {
            $this->instagramHandler->handle($messaging, $pageId);
        } else {
            $this->facebookHandler->handle($messaging, $pageId, $platform);
        }
    }

    /**
     * Process changes events (comments, post updates).
     *
     * @param array<string, mixed> $change
     */
    private function handleChanges(array $change, string $pageId, string $platform): void
    {
        if ($platform === 'instagram') {
            $this->instagramHandler->handleChange($change, $pageId);

            return;
        }

        Log::debug('Comment webhook received', [
            'platform' => $platform,
            'page_id' => $pageId,
            'field' => $change['field'] ?? null,
        ]);
    }
}
