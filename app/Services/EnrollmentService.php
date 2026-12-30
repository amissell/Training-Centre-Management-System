<?php

namespace App\Services;

use App\Exceptions\BusinessRuleViolation;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TrainingGroup;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    private const CAPACITY_STATUSES = ['pending', 'active'];

    public function enroll(int $studentId, int $groupId, ?string $status = 'active'): Enrollment
    {
        return DB::transaction(function () use ($studentId, $groupId, $status): Enrollment {
            $group = TrainingGroup::query()->lockForUpdate()->with('course')->findOrFail($groupId);
            $student = Student::query()->lockForUpdate()->findOrFail($studentId);
            if ($student->status !== 'active') {
                throw new BusinessRuleViolation('Seuls les étudiants actifs peuvent être inscrits.');
            }
            if (! in_array($group->status, ['planned', 'active'], true) || $group->course->status !== 'active') {
                throw new BusinessRuleViolation('L’inscription exige un groupe ouvert et une formation active.');
            }
            $this->assertCanReserveSeat($group, $status);

            return Enrollment::query()->create([
                'student_id' => $studentId,
                'training_group_id' => $group->id,
                'agreed_price' => $group->course->default_price,
                'currency_code' => $group->course->currency_code,
                'status' => $status,
                'enrolled_at' => now()->toDateString(),
            ]);
        }, 5);
    }

    public function changeStatus(int $enrollmentId, string $status): Enrollment
    {
        return DB::transaction(function () use ($enrollmentId, $status): Enrollment {
            $snapshot = Enrollment::query()->findOrFail($enrollmentId);
            $group = TrainingGroup::query()->lockForUpdate()->findOrFail($snapshot->training_group_id);
            $enrollment = Enrollment::query()->lockForUpdate()->findOrFail($enrollmentId);

            if (in_array($status, self::CAPACITY_STATUSES, true)) {
                $student = Student::query()->lockForUpdate()->findOrFail($enrollment->student_id);
                if ($student->status !== 'active' || ! in_array($group->status, ['planned', 'active'], true)) {
                    throw new BusinessRuleViolation('Seuls les étudiants actifs peuvent réserver une place dans un groupe ouvert.');
                }
            }

            if (in_array($status, self::CAPACITY_STATUSES, true) && ! in_array($enrollment->status, self::CAPACITY_STATUSES, true)) {
                $this->assertCanReserveSeat($group, $status);
            }

            $enrollment->status = $status;
            $enrollment->save();

            return $enrollment->refresh();
        }, 5);
    }

    private function assertCanReserveSeat(TrainingGroup $group, ?string $status): void
    {
        if (! in_array($status, self::CAPACITY_STATUSES, true)) {
            return;
        }

        $count = Enrollment::query()->where('training_group_id', $group->id)
            ->whereIn('status', self::CAPACITY_STATUSES)->lockForUpdate()->count();

        if ($count >= $group->capacity) {
            throw new BusinessRuleViolation('La capacité du groupe de formation est atteinte.');
        }

        $invalidRoom = DB::table('training_sessions as sessions')
            ->join('classrooms', 'classrooms.id', '=', 'sessions.classroom_id')
            ->where('sessions.training_group_id', $group->id)
            ->where('sessions.status', '<>', 'cancelled')
            ->where('classrooms.capacity', '<', $count + 1)
            ->exists();

        if ($invalidRoom) {
            throw new BusinessRuleViolation('Cette inscription dépasserait la capacité de la salle prévue.');
        }
    }
}
