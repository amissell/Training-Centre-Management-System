<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\PaymentMethod;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\TrainerCompensationAgreement;
use App\Models\TrainingGroup;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\EnrollmentService;
use App\Services\StudentPaymentService;
use App\Services\TrainerCompensationService;
use App\Services\TrainerPaymentService;
use App\Services\TrainingSessionService;
use App\Support\MadFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_dashboard_uses_database_values_and_cash_period_financial_rules(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(5)->setTime(12, 0));
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $course = Course::factory()->create(['default_price' => '1000.00']);
        $trainer = Trainer::factory()->create();
        $group = TrainingGroup::factory()->create([
            'course_id' => $course->id,
            'trainer_id' => $trainer->id,
            'status' => 'active',
            'start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(45)->toDateString(),
        ]);
        $student = Student::factory()->create();
        $pendingStudent = Student::factory()->create();
        $cancelledStudent = Student::factory()->create();
        $enrollment = app(EnrollmentService::class)->enroll($student->id, $group->id);
        $pendingEnrollment = app(EnrollmentService::class)->enroll($pendingStudent->id, $group->id, 'pending');
        $cancelled = app(EnrollmentService::class)->enroll($cancelledStudent->id, $group->id);
        app(EnrollmentService::class)->changeStatus($cancelled->id, 'cancelled');

        $method = PaymentMethod::factory()->create();
        $payment = app(StudentPaymentService::class)->record([
            'enrollment_id' => $enrollment->id,
            'payment_method_id' => $method->id,
            'amount' => '400.00',
            'paid_at' => now(),
        ]);
        app(StudentPaymentService::class)->reverse($payment->id, '50.00', 'Test reversal');

        $classroom = Classroom::factory()->create(['capacity' => 20]);
        $session = app(TrainingSessionService::class)->create([
            'training_group_id' => $group->id,
            'classroom_id' => $classroom->id,
            'starts_at' => now()->addDays(2)->setTime(9, 0),
            'ends_at' => now()->addDays(2)->setTime(11, 0),
        ]);
        app(TrainingSessionService::class)->complete($session->id, 120);
        app(AttendanceService::class)->mark($session->id, $enrollment->id, 'present');
        app(AttendanceService::class)->mark($session->id, $pendingEnrollment->id, 'late');
        TrainerCompensationAgreement::factory()->perSession('500.00')->create([
            'trainer_id' => $trainer->id,
            'effective_from' => $group->start_date->toDateString(),
        ]);
        $compensationService = app(TrainerCompensationService::class);
        $compensation = $compensationService->calculateForSession($session->id);
        $compensationService->approve($compensation->id, $admin->id);
        app(TrainerPaymentService::class)->recordCompensationPayment([
            'trainer_id' => $trainer->id,
            'payment_method_id' => $method->id,
            'amount' => '100.00',
        ], [['compensation_id' => $compensation->id, 'amount' => '100.00']]);
        app(TrainerPaymentService::class)->recordAdvancePayment([
            'trainer_id' => $trainer->id,
            'payment_method_id' => $method->id,
            'amount' => '75.00',
        ]);

        $response = $this->get(route('admin.dashboard'));
        $response->assertOk()
            ->assertSee('Net revenue')
            ->assertSee('MAD 350.00')
            ->assertSee('MAD 1,650.00')
            ->assertSee('MAD 400.00')
            ->assertSee('Unallocated advances: MAD 75.00')
            ->assertSee('Recent enrollments')
            ->assertSee('Recent payments')
            ->assertSee('Upcoming training sessions')
            ->assertSee('Monthly revenue')
            ->assertSee('Student enrollment trend')
            ->assertSee('Attendance statistics')
            ->assertSee('Payment status');

        $this->assertSame(3, $response->viewData('dashboard')['counts']['students']);
        $this->assertSame(1, $response->viewData('dashboard')['counts']['active_training_groups']);
        $this->assertSame(3, $response->viewData('dashboard')['counts']['total_enrollments']);
        $this->assertSame(1, $response->viewData('dashboard')['counts']['active_enrollments']);
        $this->assertSame(now()->subMonths(11)->startOfMonth()->toDateString(), $response->viewData('dashboard')['period']['from']);
        $dashboard = $response->viewData('dashboard');
        $this->assertSame(['present' => 1, 'late' => 1, 'absent' => 0], $dashboard['attendance_statistics']);
        $this->assertSame(['paid' => 0, 'partial' => 1, 'unpaid' => 1], $dashboard['payment_status_distribution']);
        $this->assertSame('350.00', collect($dashboard['monthly_revenue'])->firstWhere('month', now()->format('Y-m'))['value']);
        $this->assertSame(3, collect($dashboard['monthly_enrollments'])->firstWhere('month', now()->format('Y-m'))['value']);
    }

    public function test_dashboard_groups_enrollments_by_full_partial_and_unpaid_balances(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $course = Course::factory()->create(['default_price' => '500.00']);
        $group = TrainingGroup::factory()->create(['course_id' => $course->id]);
        $method = PaymentMethod::factory()->create();

        $paidEnrollment = app(EnrollmentService::class)->enroll(Student::factory()->create()->id, $group->id);
        $partialEnrollment = app(EnrollmentService::class)->enroll(Student::factory()->create()->id, $group->id);
        app(EnrollmentService::class)->enroll(Student::factory()->create()->id, $group->id);

        app(StudentPaymentService::class)->record([
            'enrollment_id' => $paidEnrollment->id,
            'payment_method_id' => $method->id,
            'amount' => '500.00',
        ]);
        app(StudentPaymentService::class)->record([
            'enrollment_id' => $partialEnrollment->id,
            'payment_method_id' => $method->id,
            'amount' => '125.00',
        ]);

        $response = $this->get(route('admin.dashboard'));

        $response->assertOk();
        $this->assertSame(['paid' => 1, 'partial' => 1, 'unpaid' => 1], $response->viewData('dashboard')['payment_status_distribution']);
    }

    public function test_dashboard_filters_are_validated_and_only_mad_is_aggregated(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->get(route('admin.dashboard', ['from' => '2026-13-45', 'to' => '2026-12-01']))
            ->assertSessionHasErrors('from');
        $this->get(route('admin.dashboard', ['from' => '2026-12-10', 'to' => '2026-12-01']))
            ->assertRedirect();
        $this->get(route('admin.dashboard', ['from' => '2025-12-01', 'to' => '2026-12-02']))
            ->assertSessionHasErrors('to');

        $this->assertSame('MAD 1,234.56', MadFormatter::format('1234.56'));
        $this->expectException(\InvalidArgumentException::class);
        MadFormatter::format('1234.56', 'EUR');
    }

    public function test_empty_database_dashboard_renders_zero_values_and_empty_activity_states(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $response = $this->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('MAD 0.00')
            ->assertSee('No enrollments have been recorded.')
            ->assertSee('No MAD payments have been recorded.')
            ->assertSee('Nothing on the schedule yet');
        $dashboard = $response->viewData('dashboard');
        $this->assertSame(['present' => 0, 'late' => 0, 'absent' => 0], $dashboard['attendance_statistics']);
        $this->assertSame(['paid' => 0, 'partial' => 0, 'unpaid' => 0], $dashboard['payment_status_distribution']);
    }

    public function test_reversal_in_the_selected_period_is_counted_even_when_payment_was_earlier(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(4)->setTime(12, 0));
        $this->actingAs(User::factory()->admin()->create());
        $course = Course::factory()->create(['default_price' => '1000.00']);
        $group = TrainingGroup::factory()->create(['course_id' => $course->id]);
        $enrollment = app(EnrollmentService::class)->enroll(Student::factory()->create()->id, $group->id);
        $method = PaymentMethod::factory()->create();
        $payment = app(StudentPaymentService::class)->record([
            'enrollment_id' => $enrollment->id,
            'payment_method_id' => $method->id,
            'amount' => '400.00',
            'paid_at' => now()->subMonth()->startOfMonth()->addDays(3),
        ]);
        app(StudentPaymentService::class)->reverse($payment->id, '50.00', 'Later-period reversal');

        $response = $this->get(route('admin.dashboard', [
            'from' => now()->startOfMonth()->toDateString(),
            'to' => now()->endOfMonth()->toDateString(),
        ]));

        $response->assertOk()->assertSee('-MAD 50.00')->assertSee('MAD 650.00');
    }

    public function test_custom_date_boundaries_include_endpoints_and_exclude_other_currencies(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(10)->setTime(12, 0));
        $this->actingAs(User::factory()->admin()->create());
        $method = PaymentMethod::factory()->create();
        $from = now()->startOfMonth();
        $to = now()->endOfMonth();
        $course = Course::factory()->create(['default_price' => '100.00', 'currency_code' => 'MAD']);
        $group = TrainingGroup::factory()->create(['course_id' => $course->id]);
        $timesAndAmounts = [
            [$from, '10.00'],
            [$to->copy()->endOfDay(), '20.00'],
            [$from->copy()->subSecond(), '30.00'],
            [$to->copy()->addDay()->startOfDay(), '40.00'],
        ];

        foreach ($timesAndAmounts as [$paidAt, $amount]) {
            $enrollment = app(EnrollmentService::class)->enroll(Student::factory()->create()->id, $group->id);
            app(StudentPaymentService::class)->record([
                'enrollment_id' => $enrollment->id,
                'payment_method_id' => $method->id,
                'amount' => $amount,
                'paid_at' => $paidAt,
            ]);
        }

        $euroCourse = Course::factory()->create(['default_price' => '100.00', 'currency_code' => 'EUR']);
        $euroGroup = TrainingGroup::factory()->create(['course_id' => $euroCourse->id]);
        $euroEnrollment = app(EnrollmentService::class)->enroll(Student::factory()->create()->id, $euroGroup->id);
        app(StudentPaymentService::class)->record([
            'enrollment_id' => $euroEnrollment->id,
            'payment_method_id' => $method->id,
            'amount' => '90.00',
            'paid_at' => $from->copy()->startOfDay(),
        ]);

        $response = $this->get(route('admin.dashboard', ['from' => $from->toDateString(), 'to' => $to->toDateString()]));

        $response->assertOk()->assertSee('MAD 30.00');
        $this->assertSame('300.00', $response->viewData('dashboard')['outstanding_balances']);
    }

    public function test_dashboard_revenue_aggregate_can_exceed_single_decimal_column_limit(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(2)->setTime(12, 0));
        $this->actingAs(User::factory()->admin()->create());
        $course = Course::factory()->create(['default_price' => '9999999999.99']);
        $group = TrainingGroup::factory()->create(['course_id' => $course->id, 'capacity' => 4]);
        $method = PaymentMethod::factory()->create();

        foreach (range(1, 4) as $index) {
            $enrollment = app(EnrollmentService::class)->enroll(Student::factory()->create()->id, $group->id);
            if ($index <= 2) {
                app(StudentPaymentService::class)->record([
                    'enrollment_id' => $enrollment->id,
                    'payment_method_id' => $method->id,
                    'amount' => '9999999999.99',
                    'paid_at' => now(),
                ]);
            }
        }

        $response = $this->get(route('admin.dashboard'));

        $response->assertOk()->assertSee('MAD 19,999,999,999.98');
        $this->assertSame('19999999999.98', $response->viewData('dashboard')['outstanding_balances']);
    }
}
