<?php

// @formatter:off
// phpcs:ignoreFile
/**
 * A helper file for your Eloquent Models
 * Copy the phpDocs from this file to the correct Model,
 * And remove them from this file, to prevent double declarations.
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */


namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string $special_id
 * @property int|null $owner_id
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $address
 * @property \App\Enums\Business\BusinessStatus $status
 * @property \Illuminate\Support\Carbon|null $access_expires_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \App\Models\User|null $owner
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Social> $socials
 * @property-read int|null $socials_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Ticket> $tickets
 * @property-read int|null $tickets_count
 * @property-read \App\Models\BusinessUser|null $pivot
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\User> $users
 * @property-read int|null $users_count
 * @method static \Database\Factories\BusinessFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business filter(?array $filters = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business search(?string $keyword = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business sort(array|string $sorting = [], string $direction = 'desc')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business whereAccessExpiresAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business whereOwnerId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business wherePhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business whereSpecialId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Business withoutTrashed()
 */
	class Business extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int $business_id
 * @property int $user_id
 * @property bool $is_owner
 * @property \App\Enums\User\UserRole|null $role
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BusinessUser newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BusinessUser newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BusinessUser query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BusinessUser whereBusinessId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BusinessUser whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BusinessUser whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BusinessUser whereIsOwner($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BusinessUser whereRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BusinessUser whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BusinessUser whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BusinessUser whereUserId($value)
 */
	class BusinessUser extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $business_id
 * @property string $email
 * @property string $token
 * @property \App\Enums\User\UserRole $role
 * @property \App\Enums\Invite\InviteStatus $status
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property int|null $invited_by
 * @property string|null $decline_reason
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Activitylog\Models\Activity> $activitiesAsSubject
 * @property-read int|null $activities_as_subject_count
 * @property-read \App\Models\Business|null $business
 * @property-read \App\Models\User|null $invitedBy
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite expired()
 * @method static \Database\Factories\InviteFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite filter(?array $filters = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite forCurrentBusiness()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite pending()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite search(?string $keyword = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite sort(array|string $sorting = [], string $direction = 'desc')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite whereBusinessId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite whereDeclineReason($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite whereExpiresAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite whereInvitedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite whereRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite whereToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Invite whereUpdatedAt($value)
 */
	class Invite extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $business_id
 * @property int $ticket_id
 * @property string|null $platform_mid
 * @property string|null $parent_id
 * @property string|null $message
 * @property string $sender_id
 * @property bool $starred
 * @property array<array-key, mixed>|null $attachments
 * @property bool $is_read
 * @property bool $is_unsupported
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Activitylog\Models\Activity> $activitiesAsSubject
 * @property-read int|null $activities_as_subject_count
 * @property-read \App\Models\Business|null $business
 * @property-read \App\Models\Ticket $ticket
 * @method static \Database\Factories\MessageFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message filter(?array $filters = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message forCurrentBusiness()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message search(?string $keyword = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message sort(array|string $sorting = [], string $direction = 'desc')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message whereAttachments($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message whereBusinessId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message whereIsRead($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message whereIsUnsupported($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message whereMessage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message whereParentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message wherePlatformMid($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message whereSenderId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message whereStarred($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message whereTicketId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Message whereUpdatedAt($value)
 */
	class Message extends \Eloquent {}
}

namespace App\Models{
/**
 * @property \App\Enums\Otp\OtpChannel $channel
 * @property \App\Enums\Otp\OtpType $type
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Otp filter(?array $filters = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Otp newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Otp newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Otp query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Otp search(?string $keyword = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Otp sort(array|string $sorting = [], string $direction = 'desc')
 */
	class Otp extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $business_id
 * @property int|null $connected_by
 * @property int|null $parent_id
 * @property \App\Enums\Social\SocialPlatform $platform
 * @property \App\Enums\Social\SocialType $type
 * @property string|null $platform_id
 * @property string|null $foreign_platform_id
 * @property string|null $name
 * @property string|null $username
 * @property string|null $profile_picture
 * @property string|null $category
 * @property string|null $access_token
 * @property string|null $refresh_token
 * @property string|null $oauth_token_secret
 * @property \Illuminate\Support\Carbon|null $token_expires_at
 * @property \Illuminate\Support\Carbon|null $refresh_token_expires_at
 * @property bool $token_valid
 * @property bool $selected
 * @property array<array-key, mixed>|null $metadata
 * @property \App\Enums\Social\SocialStatus $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Activitylog\Models\Activity> $activitiesAsSubject
 * @property-read int|null $activities_as_subject_count
 * @property-read \App\Models\Business|null $business
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Social> $pages
 * @property-read int|null $pages_count
 * @property-read Social|null $parent
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social expiringWithin(int $days)
 * @method static \Database\Factories\SocialFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social filter(?array $filters = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social forCurrentBusiness()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social healthy()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social search(?string $keyword = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social sort(array|string $sorting = [], string $direction = 'desc')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereAccessToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereBusinessId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereCategory($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereConnectedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereForeignPlatformId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereMetadata($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereOauthTokenSecret($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereParentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social wherePlatform($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social wherePlatformId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereProfilePicture($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereRefreshToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereRefreshTokenExpiresAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereSelected($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereTokenExpiresAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereTokenValid($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social whereUsername($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Social withoutTrashed()
 */
	class Social extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property int|null $business_id
 * @property int|null $user_id
 * @property int $social_id
 * @property string|null $platform
 * @property string $page_id
 * @property string $sender_social_id
 * @property string|null $sender_name
 * @property string|null $sender_profile_photo
 * @property \App\Enums\Ticket\TicketStatus $status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Activitylog\Models\Activity> $activitiesAsSubject
 * @property-read int|null $activities_as_subject_count
 * @property-read \App\Models\User|null $assignee
 * @property-read \App\Models\Business|null $business
 * @property-read \App\Models\Message|null $latestMessage
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Message> $messages
 * @property-read int|null $messages_count
 * @property-read \App\Models\Social|null $social
 * @method static \Database\Factories\TicketFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket filter(?array $filters = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket forCurrentBusiness()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket search(?string $keyword = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket sort(array|string $sorting = [], string $direction = 'desc')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket visibleTo(\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket whereBusinessId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket wherePageId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket wherePlatform($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket whereSenderName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket whereSenderProfilePhoto($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket whereSenderSocialId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket whereSocialId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Ticket whereUserId($value)
 */
	class Ticket extends \Eloquent {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property \App\Enums\User\UserRole $role
 * @property string|null $gender
 * @property \Illuminate\Support\Carbon|null $dob
 * @property string|null $phone
 * @property string|null $address
 * @property string $password
 * @property \App\Enums\User\UserStatus $status
 * @property \Illuminate\Support\Carbon|null $last_active_at
 * @property string|null $remember_token
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property int|null $current_business_id
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Activitylog\Models\Activity> $activities
 * @property-read int|null $activities_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Activitylog\Models\Activity> $activitiesAsCauser
 * @property-read int|null $activities_as_causer_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Spatie\Activitylog\Models\Activity> $activitiesAsSubject
 * @property-read int|null $activities_as_subject_count
 * @property-read \App\Models\BusinessUser|null $pivot
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Business> $businesses
 * @property-read int|null $businesses_count
 * @property-read \App\Models\Business|null $currentBusiness
 * @property-read string|null $profile_picture_url
 * @property-read \Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection<int, \Spatie\MediaLibrary\MediaCollections\Models\Media> $media
 * @property-read int|null $media_count
 * @property-read \Illuminate\Notifications\DatabaseNotificationCollection<int, \Illuminate\Notifications\DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Business> $ownedBusinesses
 * @property-read int|null $owned_businesses_count
 * @property-read mixed $profile_picture
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Social> $socials
 * @property-read int|null $socials_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Laravel\Sanctum\PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User filter(?array $filters = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User search(?string $keyword = null)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User sort(array|string $sorting = [], string $direction = 'desc')
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereAddress($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereCurrentBusinessId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereDob($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmailVerifiedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereGender($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereLastActiveAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User wherePassword($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User wherePhone($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereRememberToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User withoutTrashed()
 */
	class User extends \Eloquent implements \Spatie\MediaLibrary\HasMedia {}
}

