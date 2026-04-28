<?php

declare(strict_types=1);

namespace App\Http\Requests\Social;

use Illuminate\Foundation\Http\FormRequest;

class SelectPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            '*.page_id' => ['required', 'string', 'distinct'],
            '*.access_token' => ['required', 'string'],
            '*.name' => ['required', 'string', 'max:255'],
            '*.picture_url' => ['sometimes', 'string'],
            '*.category' => ['nullable', 'string'],
        ];
    }
}
