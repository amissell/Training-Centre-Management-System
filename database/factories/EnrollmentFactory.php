<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TrainingGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Enrollment> */
class EnrollmentFactory extends Factory
{
    protected $model = Enrollment::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'training_group_id' => TrainingGroup::factory(),
            'agreed_price' => '1800.00',
            'currency_code' => 'MAD',
            'status' => 'active',
            'enrolled_at' => now()->toDateString(),
        ];
    }
}
