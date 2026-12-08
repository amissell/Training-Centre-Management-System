<?php

namespace App\Services;

use App\Exceptions\BusinessRuleViolation;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Trainer;
use App\Models\TrainingGroup;
use Illuminate\Support\Facades\DB;

class TrainingGroupService
{
    public function create(array $attributes): TrainingGroup
    {
        return DB::transaction(function () use ($attributes): TrainingGroup {
            $course = Course::query()->lockForUpdate()->findOrFail((int) $attributes['course_id']);
            $trainer = Trainer::query()->lockForUpdate()->findOrFail((int) $attributes['trainer_id']);
            if ($course->status !== 'active' || $trainer->status !== 'active') {
                throw new BusinessRuleViolation('Training groups require an active course and trainer.');
            }

            return TrainingGroup::query()->create($attributes);
        }, 5);
    }

    public function update(int $groupId, array $attributes): TrainingGroup
    {
        return DB::transaction(function () use ($groupId, $attributes): TrainingGroup {
            $group = TrainingGroup::query()->lockForUpdate()->findOrFail($groupId);
            $course = Course::query()->lockForUpdate()->findOrFail((int) $attributes['course_id']);
            $trainer = Trainer::query()->lockForUpdate()->findOrFail((int) $attributes['trainer_id']);
            if ($course->status !== 'active' || $trainer->status !== 'active') {
                throw new BusinessRuleViolation('Training groups require an active course and trainer.');
            }
            $reservations = Enrollment::query()->where('training_group_id', $groupId)
                ->whereIn('status', ['pending', 'active'])->lockForUpdate()->count();
            if ((int) $attributes['capacity'] < $reservations) {
                throw new BusinessRuleViolation('Capacity cannot be less than the current pending and active enrollment count.');
            }
            $outsideSessions = $group->sessions()->where('status', '<>', 'cancelled')
                ->where(fn ($query) => $query->whereDate('starts_at', '<', $attributes['start_date'])
                    ->orWhereDate('ends_at', '>', $attributes['end_date']))->exists();
            if ($outsideSessions) {
                throw new BusinessRuleViolation('Group dates must contain all scheduled sessions.');
            }
            $group->fill($attributes)->save();

            return $group->refresh();
        }, 5);
    }

    public function updateCapacity(int $groupId, int $capacity): TrainingGroup
    {
        return DB::transaction(function () use ($groupId, $capacity): TrainingGroup {
            $group = TrainingGroup::query()->lockForUpdate()->findOrFail($groupId);
            $reservations = Enrollment::query()->where('training_group_id', $groupId)
                ->whereIn('status', ['pending', 'active'])->lockForUpdate()->count();

            if ($capacity < 1 || $capacity < $reservations) {
                throw new BusinessRuleViolation('Capacity cannot be less than the current pending and active enrollment count.');
            }

            $group->capacity = $capacity;
            $group->save();

            return $group->refresh();
        }, 5);
    }
}
