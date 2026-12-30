<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\PaymentMethod;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\TrainingGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_training_group_pages_show_course_and_trainer_names(): void
    {
        $course = Course::factory()->create(['name' => 'Business French']);
        $trainer = Trainer::factory()->create(['first_name' => 'Amina', 'last_name' => 'Idrissi']);
        $group = TrainingGroup::factory()->create([
            'course_id' => $course->id,
            'trainer_id' => $trainer->id,
        ]);

        $this->get(route('admin.training-groups.index'))
            ->assertOk()
            ->assertSee('Business French')
            ->assertSee('Amina Idrissi');

        $this->get(route('admin.training-groups.show', $group))
            ->assertOk()
            ->assertSee('Business French')
            ->assertSee('Amina Idrissi');
    }

    public function test_duplicate_enrollment_returns_a_validation_error(): void
    {
        $student = Student::factory()->create();
        $group = TrainingGroup::factory()->create();
        $data = [
            'student_id' => $student->id,
            'training_group_id' => $group->id,
            'status' => 'active',
        ];

        $this->post(route('admin.enrollments.store'), $data)->assertRedirect();

        $this->from(route('admin.enrollments.create'))
            ->post(route('admin.enrollments.store'), $data)
            ->assertSessionHasErrors('student_id');

        $this->assertDatabaseCount('enrollments', 1);
    }

    public function test_admin_can_schedule_a_session_for_a_group_and_classroom(): void
    {
        $group = TrainingGroup::factory()->create();
        $classroom = Classroom::factory()->create();
        $sessionDate = $group->start_date->toDateString();

        $response = $this->post(route('admin.schedules.store'), [
            'training_group_id' => $group->id,
            'classroom_id' => $classroom->id,
            'starts_at' => $sessionDate.'T09:00',
            'ends_at' => $sessionDate.'T10:00',
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('training_sessions', [
            'training_group_id' => $group->id,
            'classroom_id' => $classroom->id,
            'status' => 'scheduled',
        ]);
    }

    public function test_admin_can_record_a_payment_and_open_each_report(): void
    {
        $enrollment = Enrollment::factory()->create();
        $method = PaymentMethod::factory()->create();

        $this->post(route('admin.payments.store'), [
            'enrollment_id' => $enrollment->id,
            'payment_method_id' => $method->id,
            'amount' => '100.00',
            'paid_at' => now()->format('Y-m-d\\TH:i'),
        ])->assertRedirect();

        $this->assertDatabaseHas('payments', [
            'enrollment_id' => $enrollment->id,
            'payment_method_id' => $method->id,
            'amount' => '100.00',
        ]);

        foreach (['registrations', 'enrollments', 'revenue', 'outstanding', 'attendance', 'trainers'] as $report) {
            $this->get(route('admin.reports.index', ['report' => $report]))->assertOk();
            $this->get(route('admin.reports.export', ['report' => $report]))
                ->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        }
    }
}
