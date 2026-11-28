<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'family_name' => trim((string) $this->input('family_name')),
            'name' => trim((string) $this->input('name')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return self::familyRules() + self::personRules(pinRequired: true);
    }

    /** @return array<string, mixed> */
    public static function familyRules(): array
    {
        return [
            'family_name' => ['required', 'string', 'max:'.config('familyfun.family_name_max')],
            'accent' => ['required', 'string', Rule::in(array_keys(config('familyfun.accents')))],
            'timezone' => ['required', 'string', Rule::in(timezone_identifiers_list())],
        ];
    }

    /** @return array<string, mixed> */
    public static function personRules(bool $pinRequired): array
    {
        return [
            'name' => ['required', 'string', 'max:'.config('familyfun.person_name_max')],
            'avatar' => ['required', 'string', Rule::in(array_keys(config('familyfun.avatars')))],
            'pin' => [$pinRequired ? 'required' : 'nullable', 'string', 'regex:/^\d{4,6}$/', 'confirmed'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return self::validationMessages();
    }

    /** @return array<string, string> */
    public static function validationMessages(): array
    {
        $family = __('validation_custom.family_name', ['max' => config('familyfun.family_name_max')]);
        $person = __('validation_custom.person_name', ['max' => config('familyfun.person_name_max')]);

        return [
            'family_name.required' => $family,
            'family_name.max' => $family,
            'name.required' => $person,
            'name.max' => $person,
            'accent.*' => __('validation_custom.accent'),
            'timezone.*' => __('validation_custom.timezone'),
            'avatar.*' => __('validation_custom.avatar'),
            'pin.required' => __('validation_custom.pin'),
            'pin.regex' => __('validation_custom.pin'),
            'pin.confirmed' => __('validation_custom.pin_confirmed'),
        ];
    }
}
