<?php

declare(strict_types=1);

namespace App\Http\Requests\Broadcast;

use Illuminate\Foundation\Http\FormRequest;

class TestBroadcastEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['sometimes', 'string', 'max:255'],
            'meta' => ['sometimes', 'array'],
        ];
    }
}
