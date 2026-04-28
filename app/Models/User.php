<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Otp\OtpChannel;
use App\Enums\Otp\OtpType;
use App\Enums\User\UserStatus;
use App\Utils\Traits\CustomPagingSize;
use App\Utils\Traits\HasFilter;
use App\Utils\Traits\HasOtp;
use App\Utils\Traits\HasSearch;
use App\Utils\Traits\HasSort;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Override;
use Spatie\Activitylog\Models\Concerns\HasActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class User extends Authenticatable implements HasMedia, MustVerifyEmail
{
    use CustomPagingSize,
        HasActivity,
        HasApiTokens,
        HasFactory,
        HasFilter,
        HasOtp,
        HasSearch,
        HasSort,
        InteractsWithMedia,
        Notifiable,
        SoftDeletes;

    protected $guarded = [
        'id', 'created_at', 'updated_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'is_super_admin',
    ];

    protected $filterables = [
        'created_at', 'gender', 'badge', 'is_super_admin',
    ];

    protected $searchables = [
        'name', 'email', 'dob', 'phone', 'address', 'country', 'about',
    ];

    protected $sortables = [
        'created_at', 'name', 'email', 'gender', 'is_super_admin', 'status',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_active_at' => 'datetime',
            'dob' => 'date',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'status' => UserStatus::class,
        ];
    }

    // Set default status to ACTIVE when creating a new user
    protected function attributes(): array
    {
        return [
            'status' => UserStatus::ACTIVE->value,
        ];
    }

    public function getProfilePictureUrlAttribute(): ?string
    {
        $media = $this->getFirstMedia('profile_pictures');

        return $media ? $media->getUrl('preview') : null;
    }

    public function profilePicture(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getFirstMedia('profile_pictures')
                    ? [
                        'thumbnail' => $this->getFirstMedia('profile_pictures')->getUrl('preview'),
                        'original' => $this->getFirstMedia('profile_pictures')->getUrl(),
                    ]
                    : null,
        );
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this
            ->addMediaConversion('preview')
            ->fit(Fit::Contain, 300, 300)
            ->nonQueued();
    }

    public function isSuperAdmin(): bool
    {
        return $this->is_super_admin;
    }

    public function currentBusinessRole(?int $businessId = null): ?string
    {
        $businessId ??= current_business('id') ?? $this->current_business_id;

        if ($businessId === null) {
            return null;
        }

        if ($this->ownedBusinesses()->whereKey($businessId)->exists()) {
            return 'owner';
        }

        $membership = DB::table('business_user')
            ->select(['role', 'is_owner'])
            ->where('user_id', $this->id)
            ->where('business_id', $businessId)
            ->first();

        if ($membership === null) {
            return null;
        }

        $role = strtolower((string) ($membership->role ?? ''));

        if ($role !== '') {
            return $role;
        }

        return (bool) ($membership->is_owner ?? false)
            ? 'owner'
            : null;
    }

    public function isCurrentBusinessAdmin(): bool
    {
        return in_array($this->currentBusinessRole(), ['owner', 'admin'], true);
    }

    public function isSuspended(): bool
    {
        return $this->status?->is(UserStatus::SUSPENDED) ?? false;
    }

    public function socials(): HasMany
    {
        return $this->hasMany(Social::class, 'connected_by');
    }

    public function currentBusiness(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'current_business_id')->withDefault();
    }

    public function ownedBusinesses(): HasMany
    {
        return $this->hasMany(Business::class, 'owner_id');
    }

    public function businesses(): BelongsToMany
    {
        return $this->belongsToMany(Business::class, 'business_user')
            ->using(BusinessUser::class)
            ->withPivot(['is_owner', 'role', 'status'])
            ->withTimestamps();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('users')
            ->logAll()
            ->logExcept(['remember_token'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->dontLogIfAttributesChangedOnly(['updated_at', 'last_active_at'])
            ->setDescriptionForEvent(fn (string $eventName): string => match ($eventName) {
                'created' => 'User account was created',
                'updated' => 'User account was updated',
                'deleted' => 'User account was deleted',
                'restored' => 'User account was restored',
                default => "User event recorded: {$eventName}",
            });
    }

    public function sendEmailVerificationNotification()
    {
        if (! $this->hasVerifiedEmail()) {
            $this->sendNewOtp(OtpType::EMAIL_VERIFICATION, OtpChannel::MAIL);
        }
    }
}
