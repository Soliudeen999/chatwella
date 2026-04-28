<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Social;

interface SocialPlatformServiceInterface
{
    /**
     * Return the OAuth redirect URL that the user must visit to authorise the app.
     *
     * @param array<string, mixed> $params Extra options (redirect_uri, mobile flag, etc.)
     */
    public function getConnectionUrl(array $params = []): string;

    /**
     * Exchange the OAuth callback payload (code / state / token) for a persisted Social record.
     *
     * Returns the top-level (account-type) Social row.
     *
     * @param array<string, mixed> $payload The raw callback query-string / body parameters
     */
    public function handleCallback(array $payload): array;

    /**
     * Return any sub-pages or business accounts linked to the connected parent Social.
     *
     * Platforms without sub-pages (Instagram, TikTok, WhatsApp) should return an empty array.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPages(Social $social): array;

    /**
     * Refresh the short-lived access token using the stored refresh token.
     *
     * Returns true on success, false when the refresh token is also expired.
     */
    public function refreshToken(Social $social): bool;

    /**
     * Send a text message via the platform's Messaging API.
     *
     * @param string               $recipientId Platform's unique ID of the message recipient
     * @param string               $message     Plain-text body of the message
     * @param array<string, mixed> $options     Attachments, quick-replies, etc.
     *
     * @return array<string, mixed> Raw API response payload
     */
    public function sendMessage(Social $social, string $recipientId, string $message, array $options = []): array;

    /**
     * Verify and disconnect the social connection (revoke tokens on the platform side if possible).
     */
    public function disconnect(Social $social): void;

    /**
     * Retrieve webhook subscribed events for this social connection.
     *
     * @return array<string, mixed>
     */
    public function getSubscribedEvents(Social $social): array;
}
