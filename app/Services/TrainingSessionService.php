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
                throw new BusinessRuleViolation('Une séance doit utiliser le formateur affecté à son groupe.');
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
                throw new BusinessRuleViolation('Une séance ne peut pas être déplacée vers un autre groupe.');
            }
            if ($trainerId !== (int) $group->trainer_id) {
                throw new BusinessRuleViolation('Une séance doit utiliser le formateur affecté à son groupe.');
            }

            Trainer::query()->lockForUpdate()->findOrFail($trainerId);
            $roomIds = collect([$initial->classroom_id, $classroomId])->unique()->sort()->values();
            $rooms = Classroom::query()->whereIn('id', $roomIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $session = TrainingSession::query()->lockForUpdate()->findOrFail($sessionId);

            if ((int) $session->classroom_id !== (int) $initial->classroom_id) {
                throw new BusinessRuleViolation('La séance a été modifiée entre-temps. Rechargez la page et réessayez.');
            }

            $classroom = $rooms->get($classroomId);
            if (! $classroom) {
                throw new BusinessRuleViolation('La salle sélectionnée n’existe pas.');
            }

            $start = $this->localDateTime($attributes['starts_at'] ?? $session->starts_at);
            $end = $this->localDateTime($attributes['ends_at'] ?? $session->ends_at);
            $status = $attributes['status'] ?? $session->status;
            $this->assertValidSessionWindow($group, $start, $end);
            $this->assertCapacities($group, $classroom);
            $this->assertNoConflicts($trainerId, $classroom->id, $start, $end, $sessionId, $status);

            if ($session->status === 'completed') {
                throw new BusinessRuleViolation('Une séance terminée ne peut pas être modifiée.');
            }
            if ($status === 'completed') {
                throw new BusinessRuleViolation('Utilisez l’action de fin de séance pour enregistrer la durée réelle.');
            }
            if (! in_array($status, ['scheduled', 'cancelled'], true)) {
                throw new BusinessRuleViolation('Le statut de la séance est invalide.');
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
                throw new BusinessRuleViolation('Seules les séances planifiées peuvent être terminées.');
            }
            if ($actualMinutes < 1 || $actualMinutes > 65535) {
                throw new BusinessRuleViolation('La durée réelle doit être comprise entre 1 et 65 535 minutes.');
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
            throw new BusinessRuleViolation('L’heure de fin doit être postérieure à l’heure de début.');
        }

        if ($start->toDateString() < $group->start_date->toDateString()
            || $end->toDateString() > $group->end_date->toDateString()) {
            throw new BusinessRuleViolation('La séance doit se dérouler pendant les dates du groupe de formation.');
        }
    }

    private function assertCapacities(TrainingGroup $group, Classroom $classroom): void
    {
        $students = Enrollment::query()->where('training_group_id', $group->id)
            ->whereIn('status', ['pending', 'active'])->lockForUpdate()->count();

        if ($students > $group->capacity) {
            throw new BusinessRuleViolation('Le nombre d’inscriptions dépasse la capacité du groupe de formation.');
        }
        if ($students > $classroom->capacity) {
            throw new BusinessRuleViolation('Le nombre d’inscriptions dépasse la capacité de la salle.');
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
            throw new BusinessRuleViolation('Le formateur ou la salle a déjà une séance à cet horaire.');
        }
    }

    private function localDateTime(mixed $value): CarbonImmutable
    {
        return CarbonImmutable::parse($value, config('app.timezone'));
    }
}
