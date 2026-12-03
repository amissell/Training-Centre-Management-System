<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\TrainerCompensationAgreement;
use App\Models\TrainingGroup;
use App\Models\TrainingSession;
use App\Services\TrainingSessionService;
use Illuminate\Database\Seeder;

class TrainingCentreDemoSeeder extends Seeder
{
    public function run(): void
    {
        $course = Course::query()->firstOrCreate(['name' => 'French for Business'], [
            'description' => 'Practical French communication for professional settings.',
            'duration_hours' => 48,
            'default_price' => '1800.00',
            'currency_code' => 'MAD',
            'status' => 'active',
        ]);

        $trainer = Trainer::query()->firstOrCreate(['email' => 'amina.elidrissi@example.test'], [
            'first_name' => 'Amina', 'last_name' => 'El Idrissi', 'phone' => '+212600000101',
            'specialty' => 'Business French', 'status' => 'active',
        ]);

        $classroom = Classroom::query()->firstOrCreate(['code' => 'ATLAS-01'], [
            'name' => 'Atlas Classroom', 'capacity' => 18, 'status' => 'active',
        ]);

        $group = TrainingGroup::query()->firstOrCreate(['code' => 'FR-BUS-2027-A'], [
            'course_id' => $course->id, 'trainer_id' => $trainer->id, 'capacity' => 16,
            'start_date' => '2027-01-10', 'end_date' => '2027-03-31', 'status' => 'planned',
        ]);

        $learners = [
            ['Nadia', 'Bennani', '+212600000201', 'nadia.bennani@example.test'],
            ['Youssef', 'Amrani', '+212600000202', 'youssef.amrani@example.test'],
            ['Salma', 'Tazi', '+212600000203', 'salma.tazi@example.test'],
        ];

        foreach ($learners as [$first, $last, $phone, $email]) {
            $student = Student::query()->firstOrCreate(['phone' => $phone], [
                'first_name' => $first, 'last_name' => $last, 'email' => $email, 'status' => 'active',
            ]);

            Enrollment::query()->firstOrCreate(
                ['student_id' => $student->id, 'training_group_id' => $group->id],
                ['agreed_price' => $course->default_price, 'currency_code' => $course->currency_code,
                    'status' => 'active', 'enrolled_at' => '2026-12-04'],
            );
        }

        TrainerCompensationAgreement::query()->firstOrCreate(
            ['trainer_id' => $trainer->id, 'effective_from' => '2027-01-10'],
            ['method' => 'per_session', 'per_session_rate' => '450.00', 'currency_code' => 'MAD'],
        );

        if (! TrainingSession::query()->where('training_group_id', $group->id)->exists()) {
            app(TrainingSessionService::class)->create([
                'training_group_id' => $group->id,
                'trainer_id' => $trainer->id,
                'classroom_id' => $classroom->id,
                'starts_at' => '2027-01-11 09:00:00',
                'ends_at' => '2027-01-11 11:00:00',
            ]);
        }
    }
}
