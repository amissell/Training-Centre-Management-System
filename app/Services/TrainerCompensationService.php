<?php

namespace App\Services;

use App\Exceptions\BusinessRuleViolation;
use App\Models\Enrollment;
use App\Models\Trainer;
use App\Models\TrainerCompensation;
use App\Models\TrainerCompensationAdjustment;
use App\Models\TrainerCompensationAgreement;
use App\Models\TrainingGroup;
use App\Models\TrainingSession;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class TrainerCompensationService
{
    public function calculateForSession(int $sessionId): TrainerCompensation
    {
        return DB::transaction(function () use ($sessionId): TrainerCompensation {
            $initial = TrainingSession::query()->findOrFail($sessionId);
            TrainingGroup::query()->lockForUpdate()->findOrFail($initial->training_group_id);
            Trainer::query()->lockForUpdate()->findOrFail($initial->trainer_id);
            $session = TrainingSession::query()->lockForUpdate()->findOrFail($sessionId);

            if ($session->status !== 'completed') {
                throw new BusinessRuleViolation('Only completed sessions can generate compensation.');
            }
            if ($existing = TrainerCompensation::query()->where('training_session_id', $session->id)->first()) {
                return $existing;
            }

            $sessionDate = $session->starts_at->toDateString();
            $agreement = TrainerCompensationAgreement::query()->where('trainer_id', $session->trainer_id)
                ->whereDate('effective_from', '<=', $sessionDate)
                ->where(fn ($query) => $query->whereNull('effective_to')->orWhereDate('effective_to', '>', $sessionDate))
                ->orderByDesc('effective_from')->lockForUpdate()->first();

            if (! $agreement) {
                throw new BusinessRuleViolation('No compensation agreement is effective on the session date.');
            }

            $studentCount = match ($agreement->student_count_basis) {
                'enrolled' => Enrollment::query()->where('training_group_id', $session->training_group_id)
                    ->where('status', 'active')->lockForUpdate()->count(),
                'present' => DB::table('attendance_records')->where('training_session_id', $session->id)
                    ->whereIn('status', ['present', 'late'])->count(),
                default => null,
            };
            $amountCents = $this->calculateAmount($agreement, $session->actual_minutes, $studentCount);

            return TrainerCompensation::query()->create([
                'training_session_id' => $session->id,
                'trainer_id' => $session->trainer_id,
                'agreement_id' => $agreement->id,
                'method' => $agreement->method,
                'actual_minutes' => $session->actual_minutes,
                'student_count' => $studentCount,
                'student_count_basis' => $agreement->student_count_basis,
                'hourly_rate' => $agreement->hourly_rate,
                'per_student_rate' => $agreement->per_student_rate,
                'per_session_rate' => $agreement->per_session_rate,
                'earned_amount' => Money::decimal($amountCents),
                'currency_code' => $agreement->currency_code,
                'status' => 'calculated',
                'calculated_at' => now(),
            ]);
        }, 5);
    }

    public function approve(int $compensationId, int $approvedBy): TrainerCompensation
    {
        return DB::transaction(function () use ($compensationId, $approvedBy): TrainerCompensation {
            $initial = TrainerCompensation::query()->findOrFail($compensationId);
            $session = TrainingSession::query()->findOrFail($initial->training_session_id);
            TrainingGroup::query()->lockForUpdate()->findOrFail($session->training_group_id);
            Trainer::query()->lockForUpdate()->findOrFail($initial->trainer_id);
            $compensation = TrainerCompensation::query()->lockForUpdate()->findOrFail($compensationId);

            if ($compensation->status !== 'calculated') {
                throw new BusinessRuleViolation('Only unapproved compensation can be approved.');
            }

            $compensation->status = 'approved';
            $compensation->approved_by = $approvedBy;
            $compensation->approved_at = now();
            $compensation->save();

            return $compensation->refresh();
        }, 5);
    }

    public function adjust(int $compensationId, string $amount, string $reason, ?int $recordedBy): TrainerCompensationAdjustment
    {
        return DB::transaction(function () use ($compensationId, $amount, $reason, $recordedBy): TrainerCompensationAdjustment {
            $compensation = TrainerCompensation::query()->lockForUpdate()->findOrFail($compensationId);
            $adjustmentCents = Money::signedCents($amount);

            if ($adjustmentCents === 0) {
                throw new BusinessRuleViolation('Adjustment must be nonzero.');
            }

            $existingAdjustments = TrainerCompensationAdjustment::query()->where('trainer_compensation_id', $compensationId)
                ->lockForUpdate()->get(['amount'])->sum(fn ($row): int => Money::signedCents($row->amount));
            $allocated = DB::table('trainer_payment_allocations')->where('trainer_compensation_id', $compensationId)
                ->selectRaw("COALESCE(SUM(CASE WHEN operation = 'apply' THEN amount ELSE -amount END), 0) AS total")
                ->value('total');
            $allocatedCents = Money::signedCents((string) ($allocated ?? '0.00'));

            if (Money::cents($compensation->earned_amount) + $existingAdjustments + $adjustmentCents < $allocatedCents) {
                throw new BusinessRuleViolation('Adjustment would create a negative payable balance.');
            }

            return TrainerCompensationAdjustment::query()->create([
                'trainer_compensation_id' => $compensation->id,
                'trainer_id' => $compensation->trainer_id,
                'currency_code' => $compensation->currency_code,
                'amount' => Money::decimal($adjustmentCents),
                'reason' => $reason,
                'recorded_by' => $recordedBy,
            ]);
        }, 5);
    }

    private function calculateAmount(TrainerCompensationAgreement $agreement, ?int $minutes, ?int $students): int
    {
        $hourly = $agreement->hourly_rate === null ? 0 : Money::cents($agreement->hourly_rate);
        $perStudent = $agreement->per_student_rate === null ? 0 : Money::cents($agreement->per_student_rate);
        $perSession = $agreement->per_session_rate === null ? 0 : Money::cents($agreement->per_session_rate);

        return match ($agreement->method) {
            'hourly' => Money::hourlyCents($hourly, (int) $minutes),
            'per_student' => $perStudent * (int) $students,
            'hourly_plus_per_student' => Money::combinedCents($hourly, (int) $minutes, $perStudent, (int) $students),
            'per_session' => $perSession,
            default => throw new BusinessRuleViolation('Unknown trainer compensation method.'),
        };
    }
}
