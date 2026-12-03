<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Student> */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->optional()->safeEmail(),
            'phone' => '+2126'.fake()->numerify('########'),
            'date_of_birth' => fake()->optional()->date(),
            'address' => fake()->optional()->address(),
            'status' => 'active',
        ];
    }
}
