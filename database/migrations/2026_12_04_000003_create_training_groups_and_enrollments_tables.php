<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('capacity');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('planned')->index();
            $table->timestamps();
            $table->index(['trainer_id', 'start_date', 'end_date']);
        });

        Schema::create('enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('training_group_id')->constrained()->restrictOnDelete();
            $table->decimal('agreed_price', 12, 2);
            $table->char('currency_code', 3)->default('MAD');
            $table->string('status', 20)->default('active')->index();
            $table->date('enrolled_at');
            $table->timestamps();
            $table->unique(['student_id', 'training_group_id'], 'enrollments_student_group_unique');
            $table->unique(['id', 'training_group_id'], 'enrollments_id_group_unique');
            $table->unique(['id', 'currency_code'], 'enrollments_id_currency_unique');
            $table->index(['training_group_id', 'status']);
            $table->index(['student_id', 'enrolled_at']);
        });

        DB::statement('ALTER TABLE training_groups ADD CONSTRAINT training_groups_capacity_positive CHECK (capacity > 0)');
        DB::statement('ALTER TABLE training_groups ADD CONSTRAINT training_groups_dates_valid CHECK (end_date >= start_date)');
        DB::statement('ALTER TABLE enrollments ADD CONSTRAINT enrollments_price_nonnegative CHECK (agreed_price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('training_groups');
    }
};
