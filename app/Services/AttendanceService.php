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
    public function mark(int $sessionId, int $enrollmentId, string $status, ?string $notes = null, ?int $markedBy = null): AttendanceRecord
    {
        return DB::transaction(function () use ($sessionId, $enrollmentId, $status, $notes, $markedBy): AttendanceRecord {
            $sessionSnapshot = TrainingSession::query()->findOrFail($sessionId);
            $group = TrainingGroup::query()->lockForUpdate()->findOrFail($sessionSnapshot->training_group_id);
            $session = TrainingSession::query()->lockForUpdate()->findOrFail($sessionId);
            $enrollment = Enrollment::query()->lockForUpdate()->findOrFail($enrollmentId);

            if ($session->status === 'cancelled' || $enrollment->training_group_id !== $group->id) {
                throw new BusinessRuleViolation('Attendance must belong to an enrollment in a non-cancelled session’s group.');
            }
            if (! in_array($status, ['present', 'absent', 'late'], true)) {
                throw new BusinessRuleViolation('Attendance status must be present, absent, or late.');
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
