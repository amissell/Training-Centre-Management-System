<?php

namespace Database\Factories;

use App\Models\Trainer;
use App\Models\TrainerCompensationAgreement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainerCompensationAgreement> */
class TrainerCompensationAgreementFactory extends Factory
{
    protected $model = TrainerCompensationAgreement::class;

    public function definition(): array
    {
        return [
            'trainer_id' => Trainer::factory(),
            'method' => 'hourly',
            'hourly_rate' => '150.00',
            'currency_code' => 'MAD',
            'effective_from' => now()->subYear()->toDateString(),
        ];
    }

    public function perStudent(string $rate = '25.00', string $basis = 'present'): static
    {
        return $this->state(fn () => [
            'method' => 'per_student', 'hourly_rate' => null, 'per_student_rate' => $rate,
            'per_session_rate' => null, 'student_count_basis' => $basis,
        ]);
    }

    public function hourlyPlusStudents(string $hourly = '100.00', string $student = '10.00', string $basis = 'present'): static
    {
        return $this->state(fn () => [
            'method' => 'hourly_plus_per_student', 'hourly_rate' => $hourly,
            'per_student_rate' => $student, 'per_session_rate' => null,
            'student_count_basis' => $basis,
        ]);
    }

    public function perSession(string $rate = '400.00'): static
    {
        return $this->state(fn () => [
            'method' => 'per_session', 'hourly_rate' => null, 'per_student_rate' => null,
            'per_session_rate' => $rate, 'student_count_basis' => null,
        ]);
    }
}
