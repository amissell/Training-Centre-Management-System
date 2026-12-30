<?php

namespace App\Services;

use App\Exceptions\BusinessRuleViolation;
use App\Models\AttendanceRecord;
use App\Models\Enrollment;
use App\Models\TrainingGroup;
use App\Models\TrainingSession;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /** @param array<int, array{status:string,notes?:?string}> $records */
    public function saveForSession(int $sessionId, array $records, ?int $markedBy = null): void
    {
        DB::transaction(function () use ($sessionId, $records, $markedBy): void {
            $session = TrainingSession::query()->lockForUpdate()->findOrFail($sessionId);
            $group = TrainingGroup::query()->lockForUpdate()->findOrFail($session->training_group_id);
            if ($session->status === 'cancelled') {
                throw new BusinessRuleViolation('La présence ne peut pas être enregistrée pour une séance annulée.');
            }
            $ids = array_map('intval', array_keys($records));
            $enrollments = Enrollment::query()->where('training_group_id', $group->id)->whereIn('id', $ids)
                ->lockForUpdate()->get()->keyBy('id');
            if ($enrollments->count() !== count(array_unique($ids))) {
                throw new BusinessRuleViolation('Chaque relevé de présence doit correspondre à une inscription de ce groupe.');
            }
            foreach ($records as $id => $record) {
                if (! in_array($record['status'] ?? '', ['present', 'absent', 'late'], true)) {
                    throw new BusinessRuleViolation('Le statut de présence doit être présent, absent ou en retard.');
                }
                AttendanceRecord::query()->updateOrCreate(
                    ['training_session_id' => $session->id, 'enrollment_id' => (int) $id],
                    ['training_group_id' => $group->id, 'status' => $record['status'], 'notes' => $record['notes'] ?? null, 'marked_by' => $markedBy],
                );
            }
        }, 5);
    }

    public function mark(int $sessionId, int $enrollmentId, string $status, ?string $notes = null, ?int $markedBy = null): AttendanceRecord
    {
        return DB::transaction(function () use ($sessionId, $enrollmentId, $status, $notes, $markedBy): AttendanceRecord {
            $sessionSnapshot = TrainingSession::query()->findOrFail($sessionId);
            $group = TrainingGroup::query()->lockForUpdate()->findOrFail($sessionSnapshot->training_group_id);
            $session = TrainingSession::query()->lockForUpdate()->findOrFail($sessionId);
            $enrollment = Enrollment::query()->lockForUpdate()->findOrFail($enrollmentId);

            if ($session->status === 'cancelled' || $enrollment->training_group_id !== $group->id) {
                throw new BusinessRuleViolation('La présence doit correspondre à une inscription du groupe d’une séance non annulée.');
            }
            if (! in_array($status, ['present', 'absent', 'late'], true)) {
                throw new BusinessRuleViolation('Le statut de présence doit être présent, absent ou en retard.');
            }

            return AttendanceRecord::query()->create([
                'training_group_id' => $group->id,
                'training_session_id' => $session->id,
                'enrollment_id' => $enrollment->id,
                'status' => $status,
                'notes' => $notes,
                'marked_by' => $markedBy,
            ]);
        }, 5);
    }
}
