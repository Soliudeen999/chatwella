<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Otp\OtpChannel;
use App\Enums\Otp\OtpType;
use App\Utils\Traits\CustomPagingSize;
use App\Utils\Traits\HasFilter;
use App\Utils\Traits\HasSearch;
use App\Utils\Traits\HasSort;
use Illuminate\Database\Eloquent\Model;

class Otp extends Model
{
    use CustomPagingSize,
        HasFilter,
        HasSearch,
        HasSort;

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
            'expires_at' => 'datetime',
            'channel' => OtpChannel::class,
            'type' => OtpType::class,
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
