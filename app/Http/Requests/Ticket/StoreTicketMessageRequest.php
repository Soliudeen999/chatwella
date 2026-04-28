<?php

declare(strict_types=1);

namespace App\Http\Requests\Ticket;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['nullable', 'string'],
            'parent_id' => ['nullable', 'string'],
            'platform_mid' => ['nullable', 'string'],
            'attachments' => ['nullable', 'array'],
            'attachments.*' => ['array'],
            'is_unsupported' => ['sometimes', 'boolean'],
        ];
    }
}
