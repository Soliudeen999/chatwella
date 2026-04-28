<?php

declare(strict_types=1);

namespace App\Http\Requests\Social;

use App\Enums\Social\SocialPlatform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConnectSocialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'platform' => ['required', 'string', Rule::in(SocialPlatform::values())],
            'redirect_uri' => ['nullable', 'url'],
            'mobile' => ['sometimes', 'boolean'],
        ];
    }

    public function prepareForValidation()
    {
        $this->mergeIfMissing([
            'mobile' => false,
        ]);
    }
}
