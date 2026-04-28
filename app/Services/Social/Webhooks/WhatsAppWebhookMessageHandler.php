<?php

declare(strict_types=1);

namespace App\Services\Social\Webhooks;

use App\Actions\Ticket\CreateIncomingMessageAction;
use App\Actions\Ticket\CreateTicketAction;
use App\Enums\Social\SocialPlatform;
use App\Models\Social;
use App\Models\Ticket;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppWebhookMessageHandler
{
    public function __construct(
        protected CreateTicketAction $createTicketAction,
        protected CreateIncomingMessageAction $createIncomingMessageAction,
    ) {}

    /**
     * @param array<string, mixed> $value
     * @param array<string, mixed> $message
     */
    public function handle(array $value, array $message): void
    {
        try {
            $phoneNumberId = Arr::get($value, 'metadata.phone_number_id');
            $displayPhoneNumber = Arr::get($value, 'metadata.display_phone_number');
            $senderId = $message['from'] ?? null;

            if (! $phoneNumberId || ! $senderId) {
                Log::warning('WhatsApp webhook: missing required identifiers', [
                    'phone_number_id' => $phoneNumberId,
                    'sender_id' => $senderId,
                ]);

                return;
            }

            $social = Social::query()
                ->where('platform', SocialPlatform::WhatsApp->value)
                ->where(function ($query) use ($phoneNumberId, $displayPhoneNumber): void {
                    $query->where('platform_id', $phoneNumberId)
                        ->orWhere('metadata->phone_number_id', $phoneNumberId)
                        ->orWhere('metadata->whatsapp->phone_number_id', $phoneNumberId);

                    if ($displayPhoneNumber) {
                        $query->orWhere('metadata->display_phone_number', $displayPhoneNumber)
                            ->orWhere('metadata->whatsapp->display_phone_number', $displayPhoneNumber);
                    }
                })
                ->first();

            if (! $social) {
                Log::warning('WhatsApp webhook: phone number not found', [
                    'phone_number_id' => $phoneNumberId,
                    'display_phone_number' => $displayPhoneNumber,
                ]);

                return;
            }

            set_current_business_id($social->business_id);

            $senderName = $this->resolveSenderName($value, $senderId);
            $messagePayload = $this->normalizeMessagePayload($message);

            $ticket = Ticket::query()
                ->where('business_id', $social->business_id)
                ->where('social_id', $social->id)
                ->where('sender_social_id', $senderId)
                ->first();

            if (! $ticket) {
                $ticket = $this->createTicketAction->execute($social, [
                    'platform' => SocialPlatform::WhatsApp->value,
                    'page_id' => (string) $phoneNumberId,
                    'sender_social_id' => (string) $senderId,
                    'sender_name' => $senderName,
                    'sender_profile_photo' => null,
                ]);
            }

            if ($messagePayload['message'] === null && $messagePayload['attachments'] === null) {
                return;
            }

            $this->createIncomingMessageAction->execute($ticket, [
                'platform_mid' => $message['id'] ?? null,
                'parent_id' => Arr::get($message, 'context.id'),
                'message' => $messagePayload['message'],
                'sender_id' => (string) $senderId,
                'attachments' => $messagePayload['attachments'],
                'is_unsupported' => $messagePayload['is_unsupported'],
            ]);
        } catch (Throwable $exception) {
            Log::error('Error processing WhatsApp webhook message', [
                'exception' => $exception->getMessage(),
                'message' => $message,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $value
     */
    private function resolveSenderName(array $value, string $senderId): ?string
    {
        $contacts = $value['contacts'] ?? [];

        foreach ($contacts as $contact) {
            if (($contact['wa_id'] ?? null) !== $senderId) {
                continue;
            }

            return Arr::get($contact, 'profile.name');
        }

        return Arr::get($contacts, '0.profile.name');
    }

    /**
     * @param array<string, mixed> $message
     *
     * @return array{message: ?string, attachments: array<int, array<string, mixed>>|null, is_unsupported: bool}
     */
    private function normalizeMessagePayload(array $message): array
    {
        $type = $message['type'] ?? 'unsupported';
        $text = null;
        $attachments = null;
        $isUnsupported = false;

        switch ($type) {
            case 'text':
                $text = Arr::get($message, 'text.body');

                break;

            case 'button':
                $text = Arr::get($message, 'button.text');

                break;

            case 'interactive':
                $text = Arr::get($message, 'interactive.button_reply.title')
                    ?? Arr::get($message, 'interactive.list_reply.title');
                $attachments = [[
                    'type' => 'interactive',
                    'payload' => $message['interactive'] ?? null,
                ]];

                break;

            case 'image':
            case 'audio':
            case 'video':
            case 'document':
            case 'sticker':
            case 'location':
            case 'contacts':
                $attachments = [[
                    'type' => $type,
                    'payload' => $message[$type] ?? null,
                ]];
                $text = Arr::get($message, $type.'.caption');

                break;

            default:
                $isUnsupported = true;
                $attachments = [[
                    'type' => (string) $type,
                    'payload' => $message,
                ]];

                break;
        }

        return [
            'message' => $text,
            'attachments' => $attachments,
            'is_unsupported' => $isUnsupported,
        ];
    }
}
