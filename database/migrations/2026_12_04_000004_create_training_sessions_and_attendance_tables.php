<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_group_id')->constrained()->restrictOnDelete();
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('actual_minutes')->nullable();
            $table->string('status', 20)->default('scheduled')->index();
            $table->timestamps();
            $table->unique(['id', 'training_group_id'], 'training_sessions_id_group_unique');
            $table->index(['trainer_id', 'status', 'starts_at', 'ends_at'], 'sessions_trainer_time_idx');
            $table->index(['classroom_id', 'status', 'starts_at', 'ends_at'], 'sessions_classroom_time_idx');
            $table->index(['training_group_id', 'starts_at']);
        });

        Schema::create('attendance_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_group_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('training_session_id');
            $table->unsignedBigInteger('enrollment_id');
            $table->string('status', 12);
            $table->text('notes')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['training_session_id', 'enrollment_id'], 'attendance_session_enrollment_unique');
            $table->foreign(['training_session_id', 'training_group_id'], 'attendance_session_group_fk')
                ->references(['id', 'training_group_id'])->on('training_sessions')->restrictOnDelete();
            $table->foreign(['enrollment_id', 'training_group_id'], 'attendance_enrollment_group_fk')
                ->references(['id', 'training_group_id'])->on('enrollments')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE training_sessions ADD CONSTRAINT sessions_valid_duration CHECK (ends_at > starts_at)');
        DB::statement("ALTER TABLE training_sessions ADD CONSTRAINT completed_session_has_minutes CHECK (status <> 'completed' OR actual_minutes > 0)");
        DB::statement("ALTER TABLE attendance_records ADD CONSTRAINT attendance_valid_status CHECK (status IN ('present', 'absent', 'late'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('training_sessions');
    }
};
