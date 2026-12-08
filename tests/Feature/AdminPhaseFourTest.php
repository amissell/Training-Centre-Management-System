<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\TrainingGroup;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPhaseFourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_can_create_a_student_and_review_the_profile(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $response = $this->post(route('admin.students.store'), [
            'first_name' => 'Amina',
            'last_name' => 'Idrissi',
            'email' => 'amina@example.test',
            'phone' => '+212600000001',
            'date_of_birth' => '2000-01-10',
            'address' => 'Casablanca',
        ]);

        $student = Student::query()->where('email', 'amina@example.test')->firstOrFail();
        $response->assertRedirect(route('admin.students.show', $student));
        $this->get(route('admin.students.show', $student))->assertOk()->assertSee('Amina')->assertSee('Enrollment history')->assertSee('Payment history');
    }

    public function test_admin_management_lists_and_workflow_forms_render(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach ([
            'admin.students.index',
            'admin.trainers.index',
            'admin.courses.index',
            'admin.classrooms.index',
            'admin.training-groups.index',
            'admin.enrollments.index',
            'admin.schedules.index',
            'admin.attendance.index',
            'admin.payments.index',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }

        foreach ([
            'admin.students.create',
            'admin.trainers.create',
            'admin.courses.create',
            'admin.classrooms.create',
            'admin.training-groups.create',
            'admin.enrollments.create',
            'admin.schedules.create',
            'admin.payments.create',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_attendance_batch_save_is_repeatable_and_updates_the_existing_record(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $course = Course::factory()->create();
        $trainer = Trainer::factory()->create();
        $group = TrainingGroup::factory()->create([
            'course_id' => $course->id,
            'trainer_id' => $trainer->id,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
        ]);
        $enrollment = Enrollment::factory()->create(['training_group_id' => $group->id]);
        $classroom = Classroom::factory()->create();
        $session = TrainingSession::factory()->create([
            'training_group_id' => $group->id,
            'trainer_id' => $trainer->id,
            'classroom_id' => $classroom->id,
            'starts_at' => $group->start_date->toDateString().' 09:00:00',
            'ends_at' => $group->start_date->toDateString().' 10:00:00',
        ]);
        $service = app(AttendanceService::class);

        $service->saveForSession($session->id, [$enrollment->id => ['status' => 'present', 'notes' => 'On time']]);
        $service->saveForSession($session->id, [$enrollment->id => ['status' => 'late', 'notes' => 'Arrived after start']]);

        $this->assertDatabaseCount('attendance_records', 1);
        $this->assertDatabaseHas('attendance_records', [
            'training_session_id' => $session->id,
            'enrollment_id' => $enrollment->id,
            'status' => 'late',
            'notes' => 'Arrived after start',
        ]);
    }
}
