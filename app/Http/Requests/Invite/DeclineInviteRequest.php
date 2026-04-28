<?php

declare(strict_types=1);

namespace App\Http\Requests\Invite;

use Illuminate\Foundation\Http\FormRequest;

class DeclineInviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
