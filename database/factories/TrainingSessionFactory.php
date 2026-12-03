<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\TrainingSession;
use App\Models\TrainingGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainingSession> */
class TrainingSessionFactory extends Factory
{
    protected $model = TrainingSession::class;

    public function configure(): static
    {
        return $this->afterMaking(function (TrainingSession $session): void {
            $group = TrainingGroup::query()->findOrFail($session->training_group_id);
            $session->trainer_id ??= $group->trainer_id;
            $start = $group->start_date->copy()->setTime(9, 0);
            $session->starts_at ??= $start;
            $session->ends_at ??= $start->copy()->addHours(2);
        });
    }

    public function definition(): array
    {
        return [
            'training_group_id' => TrainingGroup::factory(),
            'trainer_id' => null,
            'classroom_id' => Classroom::factory(),
            'starts_at' => null,
            'ends_at' => null,
            'status' => 'scheduled',
        ];
    }
}
