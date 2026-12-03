<?php

namespace App\Services;

use App\Exceptions\BusinessRuleViolation;
use App\Models\Enrollment;
use App\Models\TrainingGroup;
use Illuminate\Support\Facades\DB;

class TrainingGroupService
{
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
