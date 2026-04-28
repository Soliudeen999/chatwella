<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Enums\Otp\OtpChannel;
use App\Enums\Otp\OtpType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyEmailOtpRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'otp' => ['required', 'exists:otps,code'],
            'otp_type' => ['sometimes', 'string', Rule::enum(OtpType::class)],
            'otp_channel' => ['sometimes', 'string', Rule::enum(OtpChannel::class)],
        ];
    }

    public function prepareForValidation()
    {
        $this->mergeIfMissing([
            'otp_type' => OtpType::EMAIL_VERIFICATION->value,
            'otp_channel' => OtpChannel::MAIL->value,
        ]);
    }
}
