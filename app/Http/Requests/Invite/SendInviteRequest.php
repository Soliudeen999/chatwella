<?php

declare(strict_types=1);

namespace App\Http\Requests\Invite;

use App\Enums\User\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendInviteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'unique:users,email', Rule::unique('invites', 'email')->where(fn ($q) => $q->where('status', 'pending'))],
            'role' => ['sometimes', Rule::in([UserRole::STAFF->value, UserRole::ADMIN->value])],
        ];
    }
}
