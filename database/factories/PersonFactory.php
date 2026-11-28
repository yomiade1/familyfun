<?php

namespace Database\Factories;

use App\Models\Person;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Person>
 */
class PersonFactory extends Factory
{
    protected $model = Person::class;

    public function definition(): array
    {
        return [
            'name' => fake()->firstName(),
            'avatar' => fake()->randomElement(array_keys(config('familyfun.avatars'))),
            'role' => Person::ADULT,
            'pin_hash' => Hash::make('1234'),
            'active' => true,
        ];
    }

    public function steward(): static
    {
        return $this->state(['role' => Person::STEWARD]);
    }

    /** A child, with an adult guardian made for them unless one is given. */
    public function child(?Person $guardian = null): static
    {
        return $this->state(fn () => [
            'role' => Person::CHILD,
            'pin_hash' => null,
            'guardian_id' => $guardian?->id ?? Person::factory(),
        ]);
    }
}
