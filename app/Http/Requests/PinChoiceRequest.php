<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A picture and a new PIN, chosen when an invitation link is opened. */
class PinChoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'avatar' => ['required', 'string', Rule::in(array_keys(config('familyfun.avatars')))],
            'pin' => ['required', 'string', 'regex:/^\d{4,6}$/', 'confirmed'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return SetupRequest::validationMessages();
    }
}
