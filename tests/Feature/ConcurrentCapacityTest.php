<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\TrainingGroup;
use App\Services\EnrollmentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrentCapacityTest extends TestCase
{
    use DatabaseMigrations;

    public function test_group_lock_serializes_simultaneous_enrollments_at_capacity(): void
    {
        $course = Course::factory()->create();
        $trainer = Trainer::factory()->create();
        $group = TrainingGroup::factory()->create([
            'course_id' => $course->id, 'trainer_id' => $trainer->id, 'capacity' => 1,
        ]);
        $parentStudent = Student::factory()->create();
        $childStudent = Student::factory()->create();
        $process = null;

        try {
            DB::beginTransaction();
            TrainingGroup::query()->lockForUpdate()->findOrFail($group->id);
            $process = new Process([
                PHP_BINARY,
                base_path('tests/Support/enrollment_worker.php'),
                (string) $childStudent->id,
                (string) $group->id,
            ], base_path(), null, null, 15);
            $process->start();
            usleep(400000);

            $this->assertTrue($process->isRunning(), 'The competing enrollment should wait on the locked group row.');
            app(EnrollmentService::class)->enroll($parentStudent->id, $group->id);
            DB::commit();
            $process->wait();

            $this->assertSame(2, $process->getExitCode());
            $this->assertStringContainsString('capacity', strtolower($process->getOutput()));
            $this->assertSame(1, Enrollment::query()->where('training_group_id', $group->id)->count());
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            if ($process?->isRunning()) {
                $process->stop(1);
            }
            Enrollment::query()->where('training_group_id', $group->id)->delete();
            Student::query()->whereIn('id', [$parentStudent->id, $childStudent->id])->delete();
            $group->delete();
            $course->delete();
            $trainer->delete();
        }
    }
}
