<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    protected $model = Course::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'duration_hours' => fake()->numberBetween(20, 120),
            'default_price' => fake()->randomElement(['1200.00', '1800.00', '2400.00']),
            'currency_code' => 'MAD',
            'status' => 'active',
        ];
    }
}
