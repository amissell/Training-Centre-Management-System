<?php

namespace App\Services;

use App\Exceptions\BusinessRuleViolation;
use App\Models\Classroom;
use App\Models\Enrollment;
use App\Models\Trainer;
use App\Models\TrainingGroup;
use App\Models\TrainingSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class TrainingSessionService
{
    public function create(array $attributes): TrainingSession
    {
        return DB::transaction(function () use ($attributes): TrainingSession {
            $group = TrainingGroup::query()->lockForUpdate()->findOrFail((int) $attributes['training_group_id']);
            $trainerId = (int) ($attributes['trainer_id'] ?? $group->trainer_id);

            if ($trainerId !== (int) $group->trainer_id) {
                throw new BusinessRuleViolation('A session must use its training group’s assigned trainer.');
            }

            Trainer::query()->lockForUpdate()->findOrFail($trainerId);
            $classroom = Classroom::query()->lockForUpdate()->findOrFail((int) $attributes['classroom_id']);
            $start = $this->localDateTime($attributes['starts_at']);
            $end = $this->localDateTime($attributes['ends_at']);
            $status = $attributes['status'] ?? 'scheduled';

            $this->assertValidSessionWindow($group, $start, $end);
            $this->assertCapacities($group, $classroom);
            $this->assertNoConflicts($trainerId, $classroom->id, $start, $end);

            return TrainingSession::query()->create([
                'training_group_id' => $group->id,
                'trainer_id' => $trainerId,
                'classroom_id' => $classroom->id,
                'starts_at' => $start,
                'ends_at' => $end,
                'status' => $status,
            ]);
        }, 5);
    }

    public function update(int $sessionId, array $attributes): TrainingSession
    {
        return DB::transaction(function () use ($sessionId, $attributes): TrainingSession {
            $initial = TrainingSession::query()->findOrFail($sessionId);
            $group = TrainingGroup::query()->lockForUpdate()->findOrFail($initial->training_group_id);
            $trainerId = (int) ($attributes['trainer_id'] ?? $initial->trainer_id);
            $classroomId = (int) ($attributes['classroom_id'] ?? $initial->classroom_id);

            if (isset($attributes['training_group_id']) && (int) $attributes['training_group_id'] !== (int) $initial->training_group_id) {
                throw new BusinessRuleViolation('A session cannot be moved to a different training group.');
            }
            if ($trainerId !== (int) $group->trainer_id) {
                throw new BusinessRuleViolation('A session must use its training group’s assigned trainer.');
            }

            Trainer::query()->lockForUpdate()->findOrFail($trainerId);
            $roomIds = collect([$initial->classroom_id, $classroomId])->unique()->sort()->values();
            $rooms = Classroom::query()->whereIn('id', $roomIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $session = TrainingSession::query()->lockForUpdate()->findOrFail($sessionId);

            if ((int) $session->classroom_id !== (int) $initial->classroom_id) {
                throw new BusinessRuleViolation('Session changed concurrently; reload it and retry.');
            }

            $classroom = $rooms->get($classroomId);
            if (! $classroom) {
                throw new BusinessRuleViolation('Classroom does not exist.');
            }

            $start = $this->localDateTime($attributes['starts_at'] ?? $session->starts_at);
            $end = $this->localDateTime($attributes['ends_at'] ?? $session->ends_at);
            $status = $attributes['status'] ?? $session->status;
            $this->assertValidSessionWindow($group, $start, $end);
            $this->assertCapacities($group, $classroom);
            $this->assertNoConflicts($trainerId, $classroom->id, $start, $end, $sessionId, $status);

            if ($session->status === 'completed') {
                throw new BusinessRuleViolation('Completed sessions cannot be edited.');
            }
            if ($status === 'completed') {
                throw new BusinessRuleViolation('Use the completion operation to record actual session minutes.');
            }
            if (! in_array($status, ['scheduled', 'cancelled'], true)) {
                throw new BusinessRuleViolation('Session status is invalid.');
            }

            $session->fill([
                'trainer_id' => $trainerId,
                'classroom_id' => $classroom->id,
                'starts_at' => $start,
                'ends_at' => $end,
                'status' => $status,
            ]);
            $session->save();

            return $session->refresh();
        }, 5);
    }

    public function complete(int $sessionId, int $actualMinutes): TrainingSession
    {
        return DB::transaction(function () use ($sessionId, $actualMinutes): TrainingSession {
            $initial = TrainingSession::query()->findOrFail($sessionId);
            $group = TrainingGroup::query()->lockForUpdate()->findOrFail($initial->training_group_id);
            Trainer::query()->lockForUpdate()->findOrFail($initial->trainer_id);
            Classroom::query()->lockForUpdate()->findOrFail($initial->classroom_id);
            $session = TrainingSession::query()->lockForUpdate()->findOrFail($sessionId);

            if ($session->status === 'cancelled' || $session->status === 'completed') {
                throw new BusinessRuleViolation('Only scheduled sessions can be completed.');
            }
            if ($actualMinutes < 1 || $actualMinutes > 65535) {
                throw new BusinessRuleViolation('Actual session minutes must be between 1 and 65535.');
            }

            $session->actual_minutes = $actualMinutes;
            $session->status = 'completed';
            $session->save();

            return $session->refresh();
        }, 5);
    }

    public function cancel(int $sessionId): TrainingSession
    {
        return $this->update($sessionId, ['status' => 'cancelled']);
    }

    private function assertValidSessionWindow(TrainingGroup $group, CarbonImmutable $start, CarbonImmutable $end): void
    {
        if ($end->lessThanOrEqualTo($start)) {
            throw new BusinessRuleViolation('Session end must be after its start.');
        }

        if ($start->toDateString() < $group->start_date->toDateString()
            || $end->toDateString() > $group->end_date->toDateString()) {
            throw new BusinessRuleViolation('Session must fall within its training group dates.');
        }
    }

    private function assertCapacities(TrainingGroup $group, Classroom $classroom): void
    {
        $students = Enrollment::query()->where('training_group_id', $group->id)
            ->whereIn('status', ['pending', 'active'])->lockForUpdate()->count();

        if ($students > $group->capacity) {
            throw new BusinessRuleViolation('Group enrollment exceeds the training group capacity.');
        }
        if ($students > $classroom->capacity) {
            throw new BusinessRuleViolation('Group enrollment exceeds the classroom capacity.');
        }
    }

    private function assertNoConflicts(int $trainerId, int $classroomId, CarbonImmutable $start, CarbonImmutable $end, ?int $exceptId = null, string $status = 'scheduled'): void
    {
        if ($status === 'cancelled') {
            return;
        }

        $conflict = TrainingSession::query()->where('status', '<>', 'cancelled')
            ->where(function ($query) use ($trainerId, $classroomId): void {
                $query->where('trainer_id', $trainerId)->orWhere('classroom_id', $classroomId);
            })
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->lockForUpdate()->exists();

        if ($conflict) {
            throw new BusinessRuleViolation('Trainer or classroom already has an overlapping session.');
        }
    }

    private function localDateTime(mixed $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, config('app.timezone'));
    }
}
