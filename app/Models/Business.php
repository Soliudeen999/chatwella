<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Business\BusinessStatus;
use App\Utils\Traits\CustomPagingSize;
use App\Utils\Traits\HasFilter;
use App\Utils\Traits\HasSearch;
use App\Utils\Traits\HasSort;
use App\Utils\Traits\HasSpecialID;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Business extends Model
{
    use CustomPagingSize,
        HasFactory,
        HasFilter,
        HasSearch,
        HasSort,
        HasSpecialID,
        SoftDeletes;

    protected $guarded = [
        'id', 'created_at', 'updated_at',
    ];

    protected $filterables = [
        'created_at',
    ];

    protected $searchables = [
        'created_at',
    ];

    protected $sortables = [
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'access_expires_at' => 'datetime',
            'status' => BusinessStatus::class,
        ];
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function socials(): HasMany
    {
        return $this->hasMany(Social::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'business_user')
            ->using(BusinessUser::class)
            ->withPivot(['is_owner', 'role', 'status'])
            ->withTimestamps();
    }
}
