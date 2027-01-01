<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRuleViolation;
use App\Models\AttendanceRecord;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\PaymentMethod;
use App\Models\PaymentReversal;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\TrainerCompensationAgreement;
use App\Models\TrainingGroup;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\StudentPaymentService;
use App\Services\TrainerCompensationAgreementService;
use App\Services\TrainerCompensationService;
use App\Services\TrainerPaymentService;
use App\Services\TrainingGroupService;
use App\Services\TrainingSessionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_relationships_allow_reusable_student_email_and_enrollment_price_is_a_snapshot(): void
    {
        [$group] = $this->group(capacity: 3, price: '1750.00');
        $student = Student::factory()->create(['email' => 'shared@example.test']);
        $sameEmail = Student::factory()->create(['email' => 'shared@example.test']);

        $enrollment = app(EnrollmentService::class)->enroll($student->id, $group->id);
        $group->course->update(['default_price' => '2200.00']);

        $this->assertSame('1750.00', $enrollment->fresh()->agreed_price);
        $this->assertCount(2, Student::where('email', 'shared@example.test')->get());
        $this->assertTrue($enrollment->student->is($student));
        $this->assertTrue($student->enrollments()->first()->is($enrollment));
        $this->assertSame(0, $sameEmail->enrollments()->count());

        $this->expectException(QueryException::class);
        Enrollment::factory()->create(['student_id' => $student->id, 'training_group_id' => $group->id]);
    }

    public function test_group_and_classroom_capacity_dates_and_overlap_rules(): void
    {
        [$group, $trainer, $course] = $this->group(capacity: 2);
        $classroom = Classroom::factory()->create(['capacity' => 2]);
        $enrollment = app(EnrollmentService::class)->enroll(Student::factory()->create()->id, $group->id);
        app(EnrollmentService::class)->enroll(Student::factory()->create()->id, $group->id, 'pending');

        try {
            app(EnrollmentService::class)->enroll(Student::factory()->create()->id, $group->id);
            $this->fail('Group capacity should reject a third reserving enrollment.');
        } catch (BusinessRuleViolation) {
            $this->assertDatabaseCount('enrollments', 2);
        }

        try {
            app(TrainingGroupService::class)->updateCapacity($group->id, 1);
            $this->fail('The service must reject capacity below current reservations.');
        } catch (BusinessRuleViolation) {
            $this->assertSame(2, $group->fresh()->capacity);
        }

        // MySQL trigger also protects writes that bypass the service.
        try {
            $group->update(['capacity' => 1]);
            $this->fail('The database must reject capacity below current reservations.');
        } catch (QueryException) {
            $this->assertSame(2, $group->fresh()->capacity);
        }
    }

    public function test_session_scheduling_and_attendance_constraints_and_completion(): void
    {
        [$group, $trainer] = $this->group(capacity: 2);
        $room = Classroom::factory()->create(['capacity' => 2]);
        $student = Student::factory()->create();
        $enrollment = app(EnrollmentService::class)->enroll($student->id, $group->id);
        $sessionService = app(TrainingSessionService::class);
        $session = $sessionService->create([
            'training_group_id' => $group->id, 'classroom_id' => $room->id,
            'starts_at' => $group->start_date->toDateString().' 09:00:00',
            'ends_at' => $group->start_date->toDateString().' 10:00:00',
        ]);

        try {
            $sessionService->create([
                'training_group_id' => $group->id, 'classroom_id' => $room->id,
                'starts_at' => $group->start_date->toDateString().' 09:30:00',
                'ends_at' => $group->start_date->toDateString().' 10:30:00',
            ]);
            $this->fail('Overlapping trainer/classroom booking should fail.');
        } catch (BusinessRuleViolation) {
            $this->assertDatabaseCount('training_sessions', 1);
        }

        $differentRoom = Classroom::factory()->create(['capacity' => 2]);
        try {
            $sessionService->create([
                'training_group_id' => $group->id, 'classroom_id' => $differentRoom->id,
                'starts_at' => $group->start_date->toDateString().' 09:30:00',
                'ends_at' => $group->start_date->toDateString().' 10:30:00',
            ]);
            $this->fail('The assigned trainer cannot be booked in another room at the same time.');
        } catch (BusinessRuleViolation) {
            $this->assertDatabaseCount('training_sessions', 1);
        }

        $attendance = AttendanceRecord::query()->create([
            'training_group_id' => $group->id, 'training_session_id' => $session->id,
            'enrollment_id' => $enrollment->id, 'status' => 'present',
        ]);
        $this->assertTrue($attendance->trainingSession->is($session));
        $this->assertTrue($attendance->enrollment->is($enrollment));
        $this->expectException(QueryException::class);
        AttendanceRecord::query()->create([
            'training_group_id' => $group->id, 'training_session_id' => $session->id,
            'enrollment_id' => $enrollment->id, 'status' => 'late',
        ]);
    }

    public function test_classroom_capacity_and_group_date_window_are_enforced(): void
    {
        [$group] = $this->group(capacity: 4);
        foreach (range(1, 2) as $i) {
            app(EnrollmentService::class)->enroll(Student::factory()->create()->id, $group->id);
        }
        $smallRoom = Classroom::factory()->create(['capacity' => 1]);
        $day = $group->start_date->toDateString();

        try {
            app(TrainingSessionService::class)->create([
                'training_group_id' => $group->id, 'classroom_id' => $smallRoom->id,
                'starts_at' => "$day 09:00:00", 'ends_at' => "$day 10:00:00",
            ]);
            $this->fail('Session creation must enforce classroom capacity.');
        } catch (BusinessRuleViolation) {
            $this->assertDatabaseCount('training_sessions', 0);
        }

        $largeRoom = Classroom::factory()->create(['capacity' => 10]);
        $outsideGroup = $group->end_date->copy()->addDay()->toDateString();
        $this->expectException(BusinessRuleViolation::class);
        app(TrainingSessionService::class)->create([
            'training_group_id' => $group->id, 'classroom_id' => $largeRoom->id,
            'starts_at' => "$outsideGroup 09:00:00", 'ends_at' => "$outsideGroup 10:00:00",
        ]);
    }

    public function test_student_payments_are_capped_and_reversals_are_append_only_and_capped(): void
    {
        [$group] = $this->group(capacity: 2, price: '1000.00');
        $enrollment = Enrollment::factory()->create(['training_group_id' => $group->id, 'agreed_price' => '1000.00']);
        $method = PaymentMethod::factory()->create();
        $service = app(StudentPaymentService::class);
        $payment = $service->record(['enrollment_id' => $enrollment->id, 'payment_method_id' => $method->id, 'amount' => '700.00']);

        try {
            $service->record(['enrollment_id' => $enrollment->id, 'payment_method_id' => $method->id, 'amount' => '300.01']);
            $this->fail('Payment above remaining enrollment balance should fail.');
        } catch (BusinessRuleViolation) {
            $this->assertDatabaseCount('payments', 1);
        }

        $service->reverse($payment->id, '250.00', 'Customer refund');
        try {
            $service->reverse($payment->id, '450.01', 'Over reversal');
            $this->fail('Cumulative reversal above original payment should fail.');
        } catch (BusinessRuleViolation) {
            $this->assertDatabaseCount('payment_reversals', 1);
        }

        try {
            PaymentReversal::query()->create([
                'payment_id' => $payment->id, 'amount' => '450.01',
                'reversed_at' => now(), 'reason' => 'Direct database over-reversal',
            ]);
            $this->fail('The database trigger must reject cumulative reversals above the original payment.');
        } catch (QueryException) {
            $this->assertDatabaseCount('payment_reversals', 1);
        }

        $this->expectException(QueryException::class);
        $payment->update(['amount' => '1.00']);
    }

    public function test_compensation_is_calculated_from_session_date_and_snapshots_rates_count_and_amount(): void
    {
        [$group, $trainer] = $this->group(capacity: 5);
        $room = Classroom::factory()->create(['capacity' => 5]);
        foreach (range(1, 3) as $i) {
            app(EnrollmentService::class)->enroll(Student::factory()->create()->id, $group->id);
        }
        $session = app(TrainingSessionService::class)->create([
            'training_group_id' => $group->id, 'classroom_id' => $room->id,
            'starts_at' => $group->start_date->toDateString().' 09:00:00',
            'ends_at' => $group->start_date->toDateString().' 11:00:00',
        ]);
        app(TrainingSessionService::class)->complete($session->id, 90);
        $agreement = TrainerCompensationAgreement::factory()->perStudent('12.34', 'enrolled')->create([
            'trainer_id' => $trainer->id, 'effective_from' => $group->start_date->toDateString(),
        ]);
        $service = app(TrainerCompensationService::class);
        $compensation = $service->calculateForSession($session->id);
        $this->assertSame('37.02', $compensation->earned_amount);
        $this->assertSame(3, $compensation->student_count);
        $this->assertSame('12.34', $compensation->per_student_rate);
        $this->assertSame($agreement->id, $compensation->agreement_id);

        $approver = User::factory()->create();
        $service->approve($compensation->id, $approver->id);
        app(TrainerCompensationAgreementService::class)->create([
            'trainer_id' => $trainer->id, 'method' => 'per_student', 'per_student_rate' => '99.00',
            'student_count_basis' => 'enrolled', 'effective_from' => $group->start_date->copy()->addDay()->toDateString(),
        ]);
        $this->assertSame('37.02', $compensation->fresh()->earned_amount);
        $this->assertSame('12.34', $compensation->fresh()->per_student_rate);
    }

    public function test_trainer_payment_allocations_and_adjustments_cannot_exceed_balances(): void
    {
        [$group, $trainer] = $this->group(capacity: 2);
        $room = Classroom::factory()->create(['capacity' => 2]);
        $session = app(TrainingSessionService::class)->create([
            'training_group_id' => $group->id, 'classroom_id' => $room->id,
            'starts_at' => $group->start_date->toDateString().' 09:00:00',
            'ends_at' => $group->start_date->toDateString().' 10:00:00',
        ]);
        app(TrainingSessionService::class)->complete($session->id, 60);
        TrainerCompensationAgreement::factory()->perSession('500.00')->create([
            'trainer_id' => $trainer->id, 'effective_from' => $group->start_date->toDateString(),
        ]);
        $comp = app(TrainerCompensationService::class)->calculateForSession($session->id);
        $approver = User::factory()->create();
        app(TrainerCompensationService::class)->approve($comp->id, $approver->id);
        $method = PaymentMethod::factory()->create();
        $service = app(TrainerPaymentService::class);
        $payment = $service->recordCompensationPayment([
            'trainer_id' => $trainer->id, 'payment_method_id' => $method->id, 'amount' => '400.00',
        ], [['compensation_id' => $comp->id, 'amount' => '400.00']]);
        $summary = $service->summary($trainer->id);
        $this->assertSame('500.00', $summary['total_earned']);
        $this->assertSame('400.00', $summary['total_paid']);
        $this->assertSame('100.00', $summary['remaining_balance']);

        $advance = $service->recordAdvancePayment([
            'trainer_id' => $trainer->id, 'payment_method_id' => $method->id, 'amount' => '80.00',
        ]);
        $summary = $service->summary($trainer->id);
        $this->assertSame('400.00', $summary['total_paid'], 'Unallocated advances are not compensation paid.');
        $this->assertSame('100.00', $summary['remaining_balance']);
        $this->assertSame('80.00', $summary['advance_credit']);

        $advanceAllocation = $service->applyAdvance($advance->id, $comp->id, '80.00', (string) Str::uuid());
        $summary = $service->summary($trainer->id);
        $this->assertSame('480.00', $summary['total_paid']);
        $this->assertSame('20.00', $summary['remaining_balance']);
        $this->assertSame('0.00', $summary['advance_credit']);

        $service->releaseAllocation($advanceAllocation->id, (string) Str::uuid());
        $summary = $service->summary($trainer->id);
        $this->assertSame('400.00', $summary['total_paid'], 'A released allocation reverses its payment application.');
        $this->assertSame('100.00', $summary['remaining_balance']);
        $this->assertSame('80.00', $summary['advance_credit']);

        app(TrainerCompensationService::class)->adjust($comp->id, '25.00', 'Approved correction', null);
        $summary = $service->summary($trainer->id);
        $this->assertSame('25.00', $summary['total_adjustments']);
        $this->assertSame('125.00', $summary['remaining_balance']);

        $this->expectException(BusinessRuleViolation::class);
        app(TrainerCompensationService::class)->adjust($comp->id, '-126.00', 'Correction', null);
    }

    public function test_agreement_periods_reject_overlaps_and_cancelled_sessions_do_not_earn_compensation(): void
    {
        [$group, $trainer] = $this->group(capacity: 2);
        TrainerCompensationAgreement::factory()->perSession()->create([
            'trainer_id' => $trainer->id, 'effective_from' => $group->start_date->toDateString(),
            'effective_to' => $group->start_date->copy()->addDays(10)->toDateString(),
        ]);
        try {
            TrainerCompensationAgreement::factory()->perSession()->create([
                'trainer_id' => $trainer->id, 'effective_from' => $group->start_date->copy()->addDays(5)->toDateString(),
            ]);
            $this->fail('The database must reject overlapping agreement periods.');
        } catch (QueryException) {
            $this->assertDatabaseCount('trainer_compensation_agreements', 1);
        }

        $room = Classroom::factory()->create(['capacity' => 2]);
        $session = app(TrainingSessionService::class)->create([
            'training_group_id' => $group->id, 'classroom_id' => $room->id,
            'starts_at' => $group->start_date->toDateString().' 09:00:00',
            'ends_at' => $group->start_date->toDateString().' 10:00:00',
        ]);
        app(TrainingSessionService::class)->cancel($session->id);
        $this->expectException(BusinessRuleViolation::class);
        app(TrainerCompensationService::class)->calculateForSession($session->id);
    }

    private function group(int $capacity = 20, string $price = '1800.00'): array
    {
        $course = Course::factory()->create(['default_price' => $price]);
        $trainer = Trainer::factory()->create();
        $start = now()->addDays(14)->startOfDay();
        $group = TrainingGro up::factory()->create([
            'course_id' => $course->id, 'trainer_id' => $trainer->id, 'capacity' => $capacity,
            'start_date' => $start->toDateString(), 'end_date' => $start->copy()->addMonths(2)->toDateString(),
        ]);

        return [$group, $trainer, $course];
    }
}
