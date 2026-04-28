<?php

declare(strict_types=1);

namespace App\Http\Requests\Ticket;

use App\Enums\Ticket\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListTicketsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(TicketStatus::values())],
            'social_id' => ['sometimes', 'integer', 'exists:socials,id'],
            'platform' => ['sometimes', 'string'],
            'search' => ['sometimes', 'string'],
            'sort' => ['sometimes', 'array'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
