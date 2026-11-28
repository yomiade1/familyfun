<?php

namespace App\Http\Requests;

use App\Models\Home;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A child's profile, as an adult fills it in. */
class ChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'birth_year' => $this->filled('birth_year') ? trim((string) $this->input('birth_year')) : null,
            'home_id' => $this->filled('home_id') ? $this->input('home_id') : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $year = (int) now()->year;

        return [
            'name' => ['required', 'string', 'max:'.config('familyfun.person_name_max')],
            'avatar' => ['required', 'string', Rule::in(array_keys(config('familyfun.avatars')))],
            'birth_year' => ['nullable', 'integer', 'between:'.($year - self::OLDEST).','.$year],
            'home_id' => ['nullable', 'integer', Rule::exists(Home::class, 'id')->where('active', true)],
        ];
    }

    /** The oldest a child profile can be, in years. */
    public const OLDEST = 21;

    /** @return array<string, string> */
    public function messages(): array
    {
        $year = (int) now()->year;

        return [
            'name.*' => __('validation_custom.person_name', ['max' => config('familyfun.person_name_max')]),
            'avatar.*' => __('validation_custom.avatar'),
            'birth_year.*' => __('validation_custom.birth_year', ['from' => $year - self::OLDEST, 'to' => $year]),
            'home_id.*' => __('validation_custom.home'),
        ];
    }
}
