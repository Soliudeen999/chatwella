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

class InstagramWebhookMessageHandler
{
    public function __construct(
        protected CreateTicketAction $createTicketAction,
        protected CreateIncomingMessageAction $createIncomingMessageAction,
    ) {}

    /**
     * Process an incoming Instagram message webhook.
     *
     * @param array<string, mixed> $messaging
     */
    public function handle(array $messaging, string $pageId): void
    {
        try {
            $this->handleMessagesPayload($messaging, $pageId);

        } catch (Throwable $e) {
            Log::error('Error processing Instagram webhook message', [
                'exception' => $e->getMessage(),
                'messaging' => $messaging,
            ]);
        }
    }

    /**
     * Process Instagram change webhook payloads.
     *
     * @param array<string, mixed> $change
     */
    public function handleChange(array $change, string $pageId): void
    {
        $field = (string) ($change['field'] ?? '');
        $value = $change['value'] ?? [];

        if (! is_array($value)) {
            return;
        }

        try {
            match ($field) {
                'messages' => $this->handleMessagesPayload($value, $pageId),
                'messages_edit' => $this->handleMessagesPayload($value, $pageId),
                // 'message_edit' => $this->handleMessageEdit($value, $pageId),
                'message_reactions' => $this->handleMessageReaction($value, $pageId),
                'read', 'reads' => $this->handleReadEvent($value, $pageId),
                default => Log::debug('Instagram webhook: unhandled field', [
                    'field' => $field,
                    'page_id' => $pageId,
                ]),
            };

        } catch (Throwable $e) {
            Log::error('Error processing Instagram webhook change', [
                'exception' => $e->getMessage(),
                'change' => $change,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function handleMessagesPayload(array $payload, string $pageId): void
    {
        $senderId = (string) ($payload['sender']['id'] ?? '');
        $recipientId = (string) ($payload['recipient']['id'] ?? $pageId);
        $message = $payload['message'] ?? null;

        if ($senderId === '') {
            Log::warning('Instagram webhook: missing sender ID', ['payload' => $payload]);

            return;
        }

        if (isset($payload['read']) && is_array($payload['read'])) {
            $readPayload = [
                'sender' => ['id' => $senderId],
                'recipient' => ['id' => $recipientId],
                'timestamp' => $payload['timestamp'] ?? null,
                'read' => $payload['read'],
            ];

            $this->handleReadEvent($readPayload, $pageId);

            return;
        }

        if (! is_array($message)) {
            return;
        }

        $social = $this->resolveSocial($pageId, $recipientId);

        if (! $social) {
            Log::warning('Instagram webhook: page not found', [
                'page_id' => $pageId,
                'recipient_id' => $recipientId,
            ]);

            return;
        }

        set_current_business_id($social->business_id);

        $ticket = $this->resolveTicket($social, $recipientId, $senderId);

        if (! $ticket) {
            $userInfo = $this->fetchUserInfo($social, $senderId);

            $ticket = $this->createTicketAction->execute($social, [
                'platform' => 'instagram',
                'page_id' => $recipientId,
                'sender_social_id' => $senderId,
                'sender_name' => $userInfo['username'] ?? null,
                'sender_profile_photo' => $userInfo['profile_pic_url'] ?? null,
            ]);
        }

        $messageText = $message['text'] ?? null;
        $attachments = $message['attachments'] ?? null;

        if ($messageText === null && $attachments === null) {
            return;
        }

        $this->createIncomingMessageAction->execute($ticket, [
            'platform_mid' => $message['mid'] ?? null,
            'parent_id' => Arr::get($message, 'reply_to.mid'),
            'message' => $messageText,
            'sender_id' => $senderId,
            'attachments' => $this->processAttachments(is_array($attachments) ? $attachments : null),
            'is_unsupported' => (bool) ($message['is_unsupported'] ?? false),
        ]);
    }

    /**
     * @param array<string, mixed> $value
     */
    private function handleMessageEdit(array $value, string $pageId): void
    {
        $messageEdit = $value['message_edit'] ?? null;

        if (! is_array($messageEdit)) {
            return;
        }

        $platformMid = $messageEdit['mid'] ?? null;
        $messageText = $messageEdit['text'] ?? null;

        if (! $platformMid || $messageText === null) {
            return;
        }

        $recipientId = (string) ($value['recipient']['id'] ?? $pageId);
        $social = $this->resolveSocial($pageId, $recipientId);

        if (! $social) {
            return;
        }

        $message = Message::query()
            ->where('business_id', $social->business_id)
            ->where('platform_mid', (string) $platformMid)
            ->whereHas('ticket', function ($query) use ($social): void {
                $query->where('social_id', $social->id);
            })
            ->latest('id')
            ->first();

        if (! $message) {
            return;
        }

        $message->update([
            'message' => $messageText,
        ]);
    }

    /**
     * @param array<string, mixed> $value
     */
    private function handleMessageReaction(array $value, string $pageId): void
    {
        $reaction = $value['reaction'] ?? null;

        if (! is_array($reaction)) {
            return;
        }

        $platformMid = $reaction['mid'] ?? null;

        if (! $platformMid) {
            return;
        }

        $recipientId = (string) ($value['recipient']['id'] ?? $pageId);
        $social = $this->resolveSocial($pageId, $recipientId);

        if (! $social) {
            return;
        }

        $message = Message::query()
            ->where('business_id', $social->business_id)
            ->where('platform_mid', (string) $platformMid)
            ->whereHas('ticket', function ($query) use ($social): void {
                $query->where('social_id', $social->id);
            })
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
            'sender_id' => (string) ($value['sender']['id'] ?? ''),
            'timestamp' => $value['timestamp'] ?? null,
            'action' => $reaction['action'] ?? null,
            'reaction' => $reaction['reaction'] ?? null,
            'emoji' => $reaction['emoji'] ?? null,
        ];

        $message->update([
            'attachments' => $attachments,
        ]);
    }

    /**
     * @param array<string, mixed> $value
     */
    private function handleReadEvent(array $value, string $pageId): void
    {
        $senderId = (string) ($value['sender']['id'] ?? '');
        $recipientId = (string) ($value['recipient']['id'] ?? $pageId);

        if ($senderId === '' || $recipientId === '') {
            return;
        }

        $social = $this->resolveSocial($pageId, $recipientId);

        if (! $social) {
            return;
        }

        $readMid = Arr::get($value, 'read.mid');
        $timestamp = $value['timestamp'] ?? Arr::get($value, 'read.watermark');

        $ticketIds = Ticket::query()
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

        if ($ticketIds->isEmpty()) {
            return;
        }

        $messages = Message::query()
            ->whereIn('ticket_id', $ticketIds)
            ->where('is_read', false);

        if ($readMid) {
            $messages->where('platform_mid', (string) $readMid);
        } elseif (is_numeric((string) $timestamp)) {
            $messages->where('created_at', '<=', Carbon::createFromTimestamp((int) $timestamp));
        }

        $messages->update(['is_read' => true]);
    }

    private function resolveSocial(string $pageId, string $recipientId): ?Social
    {
        return Social::query()
            ->where(function ($query) use ($pageId, $recipientId): void {
                $query->whereJsonContains('metadata->instagram->page_id', $pageId)
                    ->orWhereJsonContains('metadata->instagram->page_id', $recipientId)
                    ->orWhere('platform_id', $pageId)
                    ->orWhere('platform_id', $recipientId);
            })
            ->first();
    }

    private function resolveTicket(Social $social, string $recipientId, string $senderId): ?Ticket
    {
        return Ticket::query()
            ->where('business_id', $social->business_id)
            ->where('social_id', $social->id)
            ->where('sender_social_id', $senderId)
            ->where('page_id', $recipientId)
            ->first();
    }

    /**
     * Fetch user profile info from Instagram Graph API.
     *
     * @return array<string, mixed>
     */
    private function fetchUserInfo(Social $social, string $userId): array
    {
        try {
            $graphVersion = 'v25.0';
            $graphBase = 'https://graph.instagram.com';
            $accessToken = $social->metadata['instagram']['access_token'] ?? null;

            if (! $accessToken) {
                return [
                    'username' => "User {$userId}",
                    'profile_pic_url' => null,
                ];
            }

            $response = Http::get(
                "{$graphBase}/{$graphVersion}/{$userId}",
                [
                    'fields' => 'username,profile_pic_url',
                    'access_token' => $accessToken,
                ]
            );

            if ($response->failed()) {
                return [
                    'username' => "User {$userId}",
                    'profile_pic_url' => null,
                ];
            }

            return $response->json();
        } catch (Throwable $e) {
            Log::error('Failed to fetch Instagram user info', [
                'user_id' => $userId,
                'exception' => $e->getMessage(),
            ]);

            return [
                'username' => "User {$userId}",
                'profile_pic_url' => null,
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

        return array_map(static fn (array $attachment) => [
            'type' => $attachment['type'] ?? null,
            'payload' => $attachment['payload'] ?? null,
        ], $attachments);
    }
}
