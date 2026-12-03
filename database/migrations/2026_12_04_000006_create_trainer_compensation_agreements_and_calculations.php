<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainer_compensation_agreements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->string('method', 32);
            $table->decimal('hourly_rate', 12, 2)->nullable();
            $table->decimal('per_student_rate', 12, 2)->nullable();
            $table->decimal('per_session_rate', 12, 2)->nullable();
            $table->string('student_count_basis', 16)->nullable();
            $table->char('currency_code', 3)->default('MAD');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['trainer_id', 'effective_from'], 'trainer_agreement_start_unique');
            $table->unique(['id', 'trainer_id', 'currency_code'], 'trainer_agreement_identity_unique');
            $table->index(['trainer_id', 'effective_from', 'effective_to'], 'trainer_agreement_period_idx');
        });

        Schema::create('trainer_compensations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('training_session_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('agreement_id');
            $table->string('method', 32);
            $table->unsignedSmallInteger('actual_minutes')->nullable();
            $table->unsignedSmallInteger('student_count')->nullable();
            $table->string('student_count_basis', 16)->nullable();
            $table->decimal('hourly_rate', 12, 2)->nullable();
            $table->decimal('per_student_rate', 12, 2)->nullable();
            $table->decimal('per_session_rate', 12, 2)->nullable();
            $table->decimal('earned_amount', 12, 2);
            $table->char('currency_code', 3);
            $table->string('status', 16)->default('calculated')->index();
            $table->dateTime('calculated_at');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
            $table->foreign(['agreement_id', 'trainer_id', 'currency_code'], 'comp_agreement_trainer_currency_fk')
                ->references(['id', 'trainer_id', 'currency_code'])->on('trainer_compensation_agreements')->restrictOnDelete();
            $table->unique(['id', 'trainer_id', 'currency_code'], 'comp_identity_trainer_currency_unique');
            $table->index(['trainer_id', 'status', 'calculated_at']);
        });

        Schema::create('trainer_compensation_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('trainer_compensation_id');
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->char('currency_code', 3);
            $table->decimal('amount', 12, 2);
            $table->string('reason', 500);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign(['trainer_compensation_id', 'trainer_id', 'currency_code'], 'adjustment_comp_trainer_currency_fk')
                ->references(['id', 'trainer_id', 'currency_code'])->on('trainer_compensations')->restrictOnDelete();
            $table->index(['trainer_compensation_id', 'created_at'], 'adjustments_comp_created_idx');
        });

        DB::statement("ALTER TABLE trainer_compensation_agreements ADD CONSTRAINT trainer_agreement_period_valid CHECK (effective_to IS NULL OR effective_to > effective_from)");
        DB::statement("ALTER TABLE trainer_compensation_agreements ADD CONSTRAINT trainer_agreement_method_valid CHECK (
            (method = 'hourly' AND hourly_rate > 0 AND per_student_rate IS NULL AND per_session_rate IS NULL AND student_count_basis IS NULL) OR
            (method = 'per_student' AND hourly_rate IS NULL AND per_student_rate > 0 AND per_session_rate IS NULL AND student_count_basis IN ('enrolled', 'present')) OR
            (method = 'hourly_plus_per_student' AND hourly_rate > 0 AND per_student_rate > 0 AND per_session_rate IS NULL AND student_count_basis IN ('enrolled', 'present')) OR
            (method = 'per_session' AND hourly_rate IS NULL AND per_student_rate IS NULL AND per_session_rate > 0 AND student_count_basis IS NULL)
        )");
        DB::statement("ALTER TABLE trainer_compensations ADD CONSTRAINT trainer_comp_earned_nonnegative CHECK (earned_amount >= 0)");
        DB::statement("ALTER TABLE trainer_compensations ADD CONSTRAINT trainer_comp_status_valid CHECK ((status = 'calculated' AND approved_at IS NULL) OR (status = 'approved' AND approved_at IS NOT NULL))");
        DB::statement('ALTER TABLE trainer_compensation_adjustments ADD CONSTRAINT trainer_adjustment_nonzero CHECK (amount <> 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('trainer_compensation_adjustments');
        Schema::dropIfExists('trainer_compensations');
        Schema::dropIfExists('trainer_compensation_agreements');
    }
};
