<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Trainer;
use App\Models\TrainingGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainingGroup> */
class TrainingGroupFactory extends Factory
{
    protected $model = TrainingGroup::class;

    public function definition(): array
    {
        $start = now()->addDays(7)->startOfDay();

        return [
            'code' => 'GRP-'.fake()->unique()->bothify('??###'),
            'course_id' => Course::factory(),
            'trainer_id' => Trainer::factory(),
            'capacity' => 20,
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addMonths(3)->toDateString(),
            'status' => 'planned',
        ];
    }
}
