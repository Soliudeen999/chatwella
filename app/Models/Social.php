<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Social\SocialPlatform;
use App\Enums\Social\SocialStatus;
use App\Enums\Social\SocialType;
use App\Utils\Traits\BelongsToBusiness;
use App\Utils\Traits\CustomPagingSize;
use App\Utils\Traits\HasFilter;
use App\Utils\Traits\HasSearch;
use App\Utils\Traits\HasSort;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Social Account Connection Model.
 *
 * Represents a connected social media platform (Facebook, Instagram, WhatsApp, TikTok).
 *
 * WEBHOOK SUBSCRIPTION FLOW:
 * ===========================
 * 1. Social account is created via OAuth callback (HandleSocialCallbackAction)
 * 2. SocialObserver::created() fires → dispatches SocialCreated event
 * 3. SubscribeSocialWebhooksListener listens for SocialCreated event
 * 4. Listener queues SubscribeSocialWebhooksJob
 * 5. Job executes SubscribeSocialWebhooksAction::execute()
 * 6. Action makes POST requests to platform's Graph API to subscribe to webhooks:
 *    - Facebook: /v25.0/{page_id}/subscribed_apps (feed, messages, message_reads, message_echoes)
 *    - Instagram: /v21.0/{account_id}/subscribed_apps (comments, messages, message_reactions, messaging_postbacks, messaging_seen)
 *    - WhatsApp: /v18.0/{waba_id}/subscribed_apps (for webhook events)
 *
 * TOKEN REFRESH & HEALTH:
 * =======================
 * - Tokens are auto-refreshed via RefreshSocialTokenJob when expiring (see AutoRefreshSocialTokensJob)
 * - token_valid boolean tracks auth health (invalidated when refresh fails)
 * - Healthy scope filters for active, valid-token socials
 *
 * RELATIONSHIPS:
 * ===============
 * - belongsTo User (connected_by = who authorized the connection)
 * - belongsTo Social (parent_id = for pages under an account)
 * - hasMany Social (pages = child pages under this account)
 */
class Social extends Model
{
    use BelongsToBusiness,
        CustomPagingSize,
        HasFactory,
        HasFilter,
        HasSearch,
        HasSort,
        LogsActivity,
        SoftDeletes;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $hidden = ['access_token', 'refresh_token', 'oauth_token_secret'];

    protected $filterables = ['platform', 'type', 'status', 'token_valid', 'selected'];

    protected $searchables = ['name', 'username'];

    protected $sortables = ['created_at', 'name', 'platform'];

    #[Override]
    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'type' => SocialType::class,
            'status' => SocialStatus::class,
            'token_valid' => 'boolean',
            'selected' => 'boolean',
            'token_expires_at' => 'datetime',
            'refresh_token_expires_at' => 'datetime',
            'metadata' => 'array',
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'oauth_token_secret' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_by');
    }

    /** Parent account social (for page-type records) */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Social::class, 'parent_id');
    }

    /** Child pages connected under this account (for account-type records) */
    public function pages(): HasMany
    {
        return $this->hasMany(Social::class, 'parent_id');
    }

    public function isTokenExpired(): bool
    {
        if (is_null($this->token_expires_at)) {
            return false;
        }

        return now()->greaterThanOrEqualTo($this->token_expires_at);
    }

    public function isRefreshTokenExpired(): bool
    {
        if (is_null($this->refresh_token_expires_at)) {
            return false;
        }

        return now()->greaterThanOrEqualTo($this->refresh_token_expires_at);
    }

    public function isActive(): bool
    {
        return $this->status === SocialStatus::Active;
    }

    /** Scope: only active, token-valid connections */
    public function scopeHealthy($query)
    {
        return $query->where('token_valid', true)->where('status', SocialStatus::Active->value);
    }

    /** Scope: tokens expiring within the given number of days */
    public function scopeExpiringWithin($query, int $days)
    {
        return $query->whereBetween('token_expires_at', [now(), now()->addDays($days)]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('socials')
            ->logAll()
            ->logExcept(['access_token', 'refresh_token', 'oauth_token_secret'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->dontLogIfAttributesChangedOnly(['updated_at'])
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'Social account connection was created',
                'updated' => 'Social account connection was updated',
                'deleted' => 'Social account connection was deleted',
                'restored' => 'Social account connection was restored',
                default => "Social account event recorded: {$eventName}",
            });
    }
}
