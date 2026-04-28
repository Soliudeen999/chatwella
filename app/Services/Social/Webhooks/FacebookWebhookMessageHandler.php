<?php

declare(strict_types=1);

namespace App\Services\Social\Webhooks;

use App\Actions\Ticket\CreateIncomingMessageAction;
use App\Actions\Ticket\CreateTicketAction;
use App\Models\Message;
use App\Models\Social;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FacebookWebhookMessageHandler
{
    public function __construct(
        protected CreateTicketAction $createTicketAction,
        protected CreateIncomingMessageAction $createIncomingMessageAction,
    ) {}

    /**
     * Process an incoming Facebook message webhook.
     *
     * @param array<string, mixed> $messaging
     */
    public function handle(array $messaging, string $pageId, string $platform = 'facebook'): void
    {
        try {
            $senderId = (string) ($messaging['sender']['id'] ?? '');
            $recipientId = (string) ($messaging['recipient']['id'] ?? $pageId);

            if ($senderId === '' || $recipientId === '') {
                Log::warning('Facebook webhook: missing sender or recipient ID', ['messaging' => $messaging]);

                return;
            }

            $social = $this->resolveSocial($pageId, $senderId, $recipientId);

            if (! $social) {
                Log::warning('Facebook webhook: page not found', [
                    'page_id' => $pageId,
                    'sender_id' => $senderId,
                    'recipient_id' => $recipientId,
                ]);

                return;
            }

            set_current_business_id($social->business_id);

            if (isset($messaging['delivery']) && is_array($messaging['delivery'])) {
                $this->handleMessageDelivery($messaging);

                return;
            }

            if (isset($messaging['read']) && is_array($messaging['read'])) {
                $this->handleMessageRead($social, $messaging, $pageId);

                return;
            }

            if (isset($messaging['message_edit']) && is_array($messaging['message_edit'])) {
                $this->handleMessageEdit($social, $messaging, $pageId);

                return;
            }

            if (isset($messaging['reaction']) && is_array($messaging['reaction'])) {
                $this->handleMessageReaction($social, $messaging, $pageId);

                return;
            }

            if (isset($messaging['message']) && is_array($messaging['message'])) {
                $this->handleMessagePayload($social, $messaging, $pageId, $platform);

                return;
            }

            Log::debug('Facebook webhook: unhandled messaging payload', ['messaging' => $messaging]);

        } catch (Throwable $e) {
            Log::error('Error processing Facebook webhook message', [
                'exception' => $e->getMessage(),
                'messaging' => $messaging,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $messaging
     */
    private function handleMessagePayload(Social $social, array $messaging, string $pageId, string $platform): void
    {
        $message = $messaging['message'] ?? [];

        if (! is_array($message)) {
            return;
        }

        $senderId = (string) ($messaging['sender']['id'] ?? '');
        $recipientId = (string) ($messaging['recipient']['id'] ?? $pageId);
        $isEcho = (bool) ($message['is_echo'] ?? false);
        $isDeleted = (bool) ($message['is_deleted'] ?? false);
        $platformMid = (string) ($message['mid'] ?? '');

        if ($isDeleted && $platformMid !== '') {
            Message::query()
                ->where('business_id', $social->business_id)
                ->where('platform_mid', $platformMid)
                ->whereHas('ticket', function ($query) use ($social): void {
                    $query->where('social_id', $social->id);
                })
                ->delete();

            return;
        }

        if ($senderId === '' || $recipientId === '') {
            return;
        }

        $customerId = $isEcho ? $recipientId : $senderId;
        $pageAccountId = $isEcho ? $senderId : $recipientId;

        $ticket = $this->resolveTicket($social, $pageAccountId, $customerId);

        if (! $ticket) {
            $userInfo = $this->fetchUserInfo($social, $customerId);

            $ticket = $this->createTicketAction->execute($social, [
                'platform' => $platform,
                'page_id' => $pageAccountId,
                'sender_social_id' => $customerId,
                'sender_name' => $userInfo['name'] ?? null,
                'sender_profile_photo' => $userInfo['picture']['data']['url'] ?? null,
            ]);
        }

        $messageText = $message['text'] ?? null;
        $attachments = $message['attachments'] ?? null;

        if ($messageText === null && $attachments === null) {
            return;
        }

        $this->createIncomingMessageAction->execute($ticket, [
            'platform_mid' => $platformMid !== '' ? $platformMid : null,
            'parent_id' => Arr::get($message, 'reply_to.mid'),
            'message' => $messageText,
            'sender_id' => $senderId,
            'attachments' => $this->processAttachments(is_array($attachments) ? $attachments : null),
            'is_unsupported' => (bool) ($message['is_unsupported'] ?? false),
        ]);
    }

    /**
     * @param array<string, mixed> $messaging
     */
    private function handleMessageEdit(Social $social, array $messaging, string $pageId): void
    {
        $messageEdit = $messaging['message_edit'] ?? [];

        if (! is_array($messageEdit)) {
            return;
        }

        $platformMid = (string) ($messageEdit['mid'] ?? '');
        $text = $messageEdit['text'] ?? null;

        if ($platformMid === '' || $text === null) {
            return;
        }

        $ticketIds = $this->resolveTicketIdsForPair($social, $messaging, $pageId);

        if ($ticketIds->isEmpty()) {
            return;
        }

        Message::query()
            ->whereIn('ticket_id', $ticketIds)
            ->where('platform_mid', $platformMid)
            ->latest('id')
            ->limit(1)
            ->update(['message' => $text]);
    }

    /**
     * @param array<string, mixed> $messaging
     */
    private function handleMessageReaction(Social $social, array $messaging, string $pageId): void
    {
        $reaction = $messaging['reaction'] ?? [];

        if (! is_array($reaction)) {
            return;
        }

        $platformMid = (string) ($reaction['mid'] ?? '');

        if ($platformMid === '') {
            return;
        }

        $ticketIds = $this->resolveTicketIdsForPair($social, $messaging, $pageId);

        if ($ticketIds->isEmpty()) {
            return;
        }

        $message = Message::query()
            ->whereIn('ticket_id', $ticketIds)
            ->where('platform_mid', $platformMid)
            ->latest('id')
            ->first();

        if (! $message) {
            return;
        }

        $attachments = $message->attachments ?? [];

        if (! is_array($attachments)) {
            $attachments = [];
        }

        $attachments['reactions'] ??= [];
        $attachments['reactions'][] = [
            'sender_id' => (string) ($messaging['sender']['id'] ?? ''),
            'timestamp' => $messaging['timestamp'] ?? null,
            'action' => $reaction['action'] ?? null,
            'reaction' => $reaction['reaction'] ?? null,
            'emoji' => $reaction['emoji'] ?? null,
        ];

        $message->update(['attachments' => $attachments]);
    }

    /**
     * @param array<string, mixed> $messaging
     */
    private function handleMessageRead(Social $social, array $messaging, string $pageId): void
    {
        $ticketIds = $this->resolveTicketIdsForPair($social, $messaging, $pageId);

        if ($ticketIds->isEmpty()) {
            return;
        }

        $watermark = Arr::get($messaging, 'read.watermark');
        $readMid = Arr::get($messaging, 'read.mid');
        $timestamp = $messaging['timestamp'] ?? $watermark;

        $messages = Message::query()
            ->whereIn('ticket_id', $ticketIds)
            ->where('is_read', false);

        if (is_string($readMid) && $readMid !== '') {
            $messages->where('platform_mid', $readMid);
        } elseif (is_numeric((string) $timestamp)) {
            $messages->where('created_at', '<=', Carbon::createFromTimestamp((int) $timestamp));
        }

        $messages->update(['is_read' => true]);
    }

    /**
     * @param array<string, mixed> $messaging
     */
    private function handleMessageDelivery(array $messaging): void
    {
        Log::debug('Facebook webhook: delivery event received', [
            'sender_id' => $messaging['sender']['id'] ?? null,
            'recipient_id' => $messaging['recipient']['id'] ?? null,
            'delivery' => $messaging['delivery'] ?? null,
        ]);
    }

    private function resolveSocial(string $pageId, string $senderId, string $recipientId): ?Social
    {
        return Social::query()
            ->where(function ($query) use ($pageId, $senderId, $recipientId): void {
                $query->whereJsonContains('metadata->facebook->page_id', $pageId)
                    ->orWhereJsonContains('metadata->facebook->page_id', $senderId)
                    ->orWhereJsonContains('metadata->facebook->page_id', $recipientId)
                    ->orWhere('platform_id', $pageId)
                    ->orWhere('platform_id', $senderId)
                    ->orWhere('platform_id', $recipientId);
            })
            ->first();
    }

    private function resolveTicket(Social $social, string $pageAccountId, string $customerId): ?Ticket
    {
        return Ticket::query()
            ->where('business_id', $social->business_id)
            ->where('social_id', $social->id)
            ->where('sender_social_id', $customerId)
            ->where('page_id', $pageAccountId)
            ->first();
    }

    /**
     * @param array<string, mixed> $messaging
     */
    private function resolveTicketIdsForPair(Social $social, array $messaging, string $pageId)
    {
        $senderId = (string) ($messaging['sender']['id'] ?? '');
        $recipientId = (string) ($messaging['recipient']['id'] ?? $pageId);

        return Ticket::query()
            ->where('business_id', $social->business_id)
            ->where('social_id', $social->id)
            ->where(function ($query) use ($senderId, $recipientId): void {
                $query->where(function ($subQuery) use ($senderId, $recipientId): void {
                    $subQuery->where('sender_social_id', $senderId)
                        ->where('page_id', $recipientId);
                })->orWhere(function ($subQuery) use ($senderId, $recipientId): void {
                    $subQuery->where('sender_social_id', $recipientId)
                        ->where('page_id', $senderId);
                });
            })
            ->pluck('id');
    }

    /**
     * Fetch user profile info from Facebook Graph API.
     *
     * @return array<string, mixed>
     */
    private function fetchUserInfo(Social $social, string $userId): array
    {
        try {
            $graphVersion = 'v25.0';
            $graphBase = 'https://graph.facebook.com';
            $accessToken = $social->metadata['facebook']['access_token'] ?? $social->access_token;

            if (! $accessToken) {
                return [
                    'name' => "User {$userId}",
                    'picture' => ['data' => ['url' => null]],
                ];
            }

            $response = Http::get(
                "{$graphBase}/{$graphVersion}/{$userId}",
                [
                    'fields' => 'name,picture',
                    'access_token' => $accessToken,
                ]
            );

            if ($response->failed()) {
                return [
                    'name' => "User {$userId}",
                    'picture' => ['data' => ['url' => null]],
                ];
            }

            return $response->json();
        } catch (Throwable $e) {
            Log::error('Failed to fetch Facebook user info', [
                'user_id' => $userId,
                'exception' => $e->getMessage(),
            ]);

            return [
                'name' => "User {$userId}",
                'picture' => ['data' => ['url' => null]],
            ];
        }
    }

    /**
     * Process and normalize attachment data.
     *
     * @param array<array<string, mixed>>|null $attachments
     *
     * @return array<array<string, mixed>>|null
     */
    private function processAttachments(?array $attachments): ?array
    {
        if (! $attachments) {
            return null;
        }

        $processed = [];

        foreach ($attachments as $attachment) {
            $type = $attachment['type'] ?? null;

            // Skip share and story_mention types
            if (in_array($type, ['share', 'story_mention'])) {
                continue;
            }

            $processed[] = [
                'type' => $type,
                'payload' => $attachment['payload'] ?? null,
            ];
        }

        return ! empty($processed) ? $processed : null;
    }
}
