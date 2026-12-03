<?php

namespace App\Services;

use App\Exceptions\BusinessRuleViolation;
use App\Models\Trainer;
use App\Models\TrainerCompensationAgreement;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class TrainerCompensationAgreementService
{
    public function create(array $attributes): TrainerCompensationAgreement
    {
        return DB::transaction(function () use ($attributes): TrainerCompensationAgreement {
            $trainer = Trainer::query()->lockForUpdate()->findOrFail((int) $attributes['trainer_id']);
            $start = $attributes['effective_from'];
            $end = $attributes['effective_to'] ?? null;
            $this->validateMethodRates($attributes);

            $previous = TrainerCompensationAgreement::query()->where('trainer_id', $trainer->id)
                ->where('effective_from', '<', $start)
                ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>', $start))
                ->orderByDesc('effective_from')->lockForUpdate()->first();

            $next = TrainerCompensationAgreement::query()->where('trainer_id', $trainer->id)
                ->where('effective_from', '>', $start)->orderBy('effective_from')->lockForUpdate()->first();

            if ($next && ($end === null || $end > $next->effective_from->toDateString())) {
                $end = $next->effective_from->toDateString();
            }
            if ($previous) {
                $previous->effective_to = $start;
                $previous->save();
            }

            if ($end !== null && $end <= $start) {
                throw new BusinessRuleViolation('Agreement end date must be after its start date.');
            }

            return TrainerCompensationAgreement::query()->create([
                'trainer_id' => $trainer->id,
                'method' => $attributes['method'],
                'hourly_rate' => $attributes['hourly_rate'] ?? null,
                'per_student_rate' => $attributes['per_student_rate'] ?? null,
                'per_session_rate' => $attributes['per_session_rate'] ?? null,
                'student_count_basis' => $attributes['student_count_basis'] ?? null,
                'currency_code' => $attributes['currency_code'] ?? 'MAD',
                'effective_from' => $start,
                'effective_to' => $end,
                'created_by' => $attributes['created_by'] ?? null,
            ]);
        }, 5);
    }

    private function validateMethodRates(array $attributes): void
    {
        $method = $attributes['method'] ?? null;
        $hourly = $attributes['hourly_rate'] ?? null;
        $student = $attributes['per_student_rate'] ?? null;
        $session = $attributes['per_session_rate'] ?? null;
        $basis = $attributes['student_count_basis'] ?? null;
        $hasStudentRate = in_array($method, ['per_student', 'hourly_plus_per_student'], true);
        $hasHourlyRate = in_array($method, ['hourly', 'hourly_plus_per_student'], true);

        if (! in_array($method, ['hourly', 'per_student', 'hourly_plus_per_student', 'per_session'], true)
            || ($hasHourlyRate !== ($hourly !== null))
            || ($hasStudentRate !== ($student !== null))
            || (($method === 'per_session') !== ($session !== null))
            || ($hasStudentRate !== in_array($basis, ['enrolled', 'present'], true))) {
            throw new BusinessRuleViolation('Compensation method and configured rates do not match.');
        }

        foreach ([$hourly, $student, $session] as $rate) {
            if ($rate !== null && Money::cents((string) $rate) <= 0) {
                throw new BusinessRuleViolation('Configured compensation rates must be positive.');
            }
        }
    }
}
