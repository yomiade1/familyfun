<?php

namespace Database\Factories;

use App\Models\Home;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Home>
 */
class HomeFactory extends Factory
{
    protected $model = Home::class;

    public function definition(): array
    {
        return [
            'name' => fake()->lastName().' home',
            'city' => 'Lagos',
            'latitude' => 6.45,
            'longitude' => 3.4,
            'timezone' => 'Africa/Lagos',
            'roof_colour' => Home::ROOFS['red'],
            'sort_order' => 0,
            'active' => true,
        ];
    }
}
