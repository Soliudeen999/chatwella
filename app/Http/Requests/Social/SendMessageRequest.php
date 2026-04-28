<?php

declare(strict_types=1);

namespace App\Http\Requests\Social;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'recipient_id' => ['required', 'string'],
            'message' => [
                'nullable',
                'string',
                'max:2000',
                Rule::requiredIf(fn (): bool => ! $this->hasAttachments()),
            ],
            'options' => ['nullable', 'array'],
            'options.attachments' => ['nullable', 'array'],
            'options.attachments.*' => ['array'],
            'options.attachments.*.type' => ['nullable', 'string', Rule::in(['image', 'video', 'audio', 'file'])],
            'options.attachments.*.payload' => ['nullable', 'array'],
            'options.attachments.*.payload.url' => ['nullable', 'url'],
            'options.attachments.*.payload.attachment_id' => ['nullable', 'string'],
            'options.attachments.*.payload.is_reusable' => ['nullable', 'boolean'],
            'options.attachments.*.file' => ['nullable', 'file'],
            'options.reply_to' => ['nullable', 'array'],
            'options.reply_to.mid' => ['nullable', 'string'],
            'options.parent_id' => ['nullable', 'string'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach ($this->attachments() as $index => $attachment) {
                if (! is_array($attachment)) {
                    continue;
                }

                $hasFile = ($attachment['file'] ?? null) instanceof UploadedFile;
                $payload = $attachment['payload'] ?? null;
                $hasPayload = is_array($payload) && ($payload !== []);

                if ($hasFile || $hasPayload) {
                    continue;
                }

                $validator->errors()->add(
                    'options.attachments.'.$index,
                    'Each attachment must include either a file upload or a payload.'
                );
            }
        }];
    }

    private function hasAttachments(): bool
    {
        return $this->attachments() !== [];
    }

    /** @return array<int|string, mixed> */
    private function attachments(): array
    {
        $attachments = $this->input('options.attachments', []);

        if (! is_array($attachments)) {
            $attachments = [];
        }

        $fileAttachments = data_get($this->allFiles(), 'options.attachments', []);

        if (! is_array($fileAttachments)) {
            return $attachments;
        }

        foreach ($fileAttachments as $index => $fileAttachment) {
            if (! is_array($fileAttachment) || ! (($fileAttachment['file'] ?? null) instanceof UploadedFile)) {
                continue;
            }

            $existingAttachment = $attachments[$index] ?? [];

            if (! is_array($existingAttachment)) {
                $existingAttachment = [];
            }

            $existingAttachment['file'] = $fileAttachment['file'];
            $attachments[$index] = $existingAttachment;
        }

        return $attachments;
    }
}
